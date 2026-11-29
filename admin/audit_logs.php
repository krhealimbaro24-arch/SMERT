
<?php

/**
 * ============================================================
 * SMERT - REAL-TIME ADMIN SYSTEM AUDIT LOGS
 * File: /admin/audit_logs.php
 *
 * Features:
 * - Admin and responder activity monitoring
 * - Login and logout history
 * - Incident activity and status changes
 * - Resolution and evidence activities
 * - Responsible personnel and user roles
 * - Date, action, user and keyword filters
 * - Live AJAX refresh every 2 seconds
 * - CSV export
 * - Print support
 *
 * Database: existing audit_logs and users tables
 * ============================================================
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

/* ============================================================
   ADMIN AUTHENTICATION
   ============================================================ */

if (function_exists('requireAdmin')) {
    requireAdmin();
} elseif (function_exists('require_admin')) {
    require_admin();
} elseif (
    empty($_SESSION['user_id']) ||
    strtolower((string)($_SESSION['role'] ?? '')) !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

/* ============================================================
   DATABASE CONNECTION
   ============================================================ */

$db = null;
$dbType = null;

if (isset($pdo) && $pdo instanceof PDO) {
    $db = $pdo;
    $dbType = 'pdo';

    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} elseif (isset($conn) && $conn instanceof mysqli) {
    $db = $conn;
    $dbType = 'mysqli';
}

if (!$db) {
    http_response_code(500);
    exit('SMERT database connection is unavailable.');
}

/* ============================================================
   DATABASE HELPERS
   ============================================================ */

function auditDbRows(string $sql, array $params = []): array
{
    global $db, $dbType;

    try {
        if ($dbType === 'pdo') {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $db->prepare($sql);

        if (!$stmt) {
            throw new RuntimeException($db->error);
        }

        if ($params) {
            $types = '';
            $bindValues = [];

            foreach ($params as $key => $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }

                $bindValues[$key] = $value;
            }

            $bindArguments = [$types];

            foreach ($bindValues as $key => &$value) {
                $bindArguments[] = &$value;
            }
            unset($value);

            call_user_func_array(
                [$stmt, 'bind_param'],
                $bindArguments
            );
        }

        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result) {
            $stmt->close();
            return [];
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $rows;

    } catch (Throwable $e) {
        error_log('SMERT audit database error: ' . $e->getMessage());
        return [];
    }
}

function auditDbScalar(string $sql, array $params = []): int
{
    $rows = auditDbRows($sql, $params);

    return (int)($rows[0]['total'] ?? 0);
}

function auditEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function auditValidDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed !== false &&
        $parsed->format('Y-m-d') === $date;
}

/* ============================================================
   FILTERS
   ============================================================ */

$today = date('Y-m-d');

$startDate = trim(
    (string)($_GET['start_date'] ?? date('Y-m-01'))
);

$endDate = trim(
    (string)($_GET['end_date'] ?? $today)
);

if (!auditValidDate($startDate)) {
    $startDate = date('Y-m-01');
}

if (!auditValidDate($endDate)) {
    $endDate = $today;
}

if ($startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$search = trim((string)($_GET['search'] ?? ''));

$actionFilter = trim(
    (string)($_GET['action'] ?? '')
);

$roleFilter = strtolower(
    trim((string)($_GET['role'] ?? ''))
);

$userFilter = (int)($_GET['user_id'] ?? 0);

$allowedRoles = [
    'admin',
    'responder',
    'civilian'
];

if (!in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = '';
}

$limit = 300;

/* ============================================================
   WHERE CONDITIONS
   ============================================================ */

$where = [
    'a.created_at >= ?',
    'a.created_at < DATE_ADD(?, INTERVAL 1 DAY)'
];

$params = [
    $startDate . ' 00:00:00',
    $endDate . ' 00:00:00'
];

if ($actionFilter !== '') {
    $where[] = 'a.action = ?';
    $params[] = $actionFilter;
}

if ($userFilter > 0) {
    $where[] = 'a.user_id = ?';
    $params[] = $userFilter;
}

if ($roleFilter !== '') {
    $where[] = 'LOWER(u.role) = ?';
    $params[] = $roleFilter;
}

if ($search !== '') {

    $where[] = "(
        a.description LIKE ?
        OR a.action LIKE ?
        OR a.table_name LIKE ?
        OR CAST(a.record_id AS CHAR) LIKE ?
        OR u.name LIKE ?
        OR u.full_name LIKE ?
        OR u.username LIKE ?
        OR a.ip_address LIKE ?
    )";

    $like = '%' . $search . '%';

    for ($i = 0; $i < 8; $i++) {
        $params[] = $like;
    }
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

/* ============================================================
   PERSONNEL LIST
   ============================================================ */

$users = auditDbRows(
    "SELECT id, name, full_name, username, role
     FROM users
     ORDER BY name ASC"
);

/* ============================================================
   ACTION LIST
   ============================================================ */

$actions = auditDbRows(
    "SELECT action, COUNT(*) AS total
     FROM audit_logs
     WHERE created_at >= ?
       AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY action
     ORDER BY action ASC",
    [
        $startDate . ' 00:00:00',
        $endDate . ' 00:00:00'
    ]
);

/* ============================================================
   STATISTICS
   ============================================================ */

$baseSql = "
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.user_id
    $whereSql
";

$total = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql",
    $params
);

$loginTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND LOWER(a.action) IN (
        'login',
        'user_login',
        'auth_login'
     )",
    $params
);

$logoutTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND LOWER(a.action) IN (
        'logout',
        'user_logout'
     )",
    $params
);

$incidentTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND (
        LOWER(a.table_name) = 'incidents'
        OR LOWER(a.action) LIKE '%incident%'
        OR LOWER(a.action) LIKE '%responder%'
     )",
    $params
);

$statusTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND (
        LOWER(a.action) LIKE '%status%'
        OR LOWER(a.action) LIKE '%resolv%'
        OR LOWER(a.action) LIKE '%approv%'
        OR LOWER(a.action) LIKE '%reject%'
     )",
    $params
);

// Incident assignment activities. Matches assignment-related audit action/description text.
$assignedTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND (
        LOWER(a.action) LIKE '%assign%'
        OR LOWER(a.description) LIKE '%assign%'
        OR LOWER(a.action) LIKE '%assigned%'
     )",
    $params
);

// Facebook importer activity (start, completed, summary, failures and imports).
$fetchTotal = auditDbScalar(
    "SELECT COUNT(*) AS total $baseSql
     AND (
        LOWER(a.action) LIKE 'facebook_fetch%'
        OR LOWER(a.action) LIKE 'facebook_import%'
        OR LOWER(a.action) LIKE 'facebook_incident_inserted%'
     )",
    $params
);

/* ============================================================
   FETCH AUDIT RECORDS
   ============================================================ */

$logsSql = "
    SELECT
        a.id,
        a.user_id,
        a.action,
        a.table_name,
        a.record_id,
        a.description,
        a.ip_address,
        a.user_agent,
        a.created_at,

        u.name AS actor_name,
        u.full_name AS actor_full_name,
        u.username AS actor_username,
        u.role AS actor_role

    FROM audit_logs a

    LEFT JOIN users u
        ON u.id = a.user_id

    $whereSql

    ORDER BY
        a.created_at DESC,
        a.id DESC

    LIMIT $limit
";

$logs = auditDbRows($logsSql, $params);

/* ============================================================
   AJAX LIVE REFRESH
   ============================================================ */

if (
    isset($_GET['ajax']) &&
    $_GET['ajax'] === '1'
) {
    header('Content-Type: application/json; charset=utf-8');

    header(
        'Cache-Control: no-store, no-cache, must-revalidate, max-age=0'
    );

    echo json_encode(
        [
            'success' => true,

            'server_time' => date('Y-m-d H:i:s'),

            'total' => $total,

            'logins' => $loginTotal,

            'logouts' => $logoutTotal,

            'incidents' => $incidentTotal,

            'status_changes' => $statusTotal,

            'fetch_activities' => $fetchTotal,

            'assigned_activities' => $assignedTotal,

            'logs' => $logs
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/* ============================================================
   CSV EXPORT
   ============================================================ */

if (($_GET['export'] ?? '') === 'csv') {

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="SMERT_Audit_Logs_' .
        $startDate . '_to_' . $endDate . '.csv"'
    );

    $output = fopen('php://output', 'w');

    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Log ID',
        'Date and Time',
        'User ID',
        'Responsible Personnel',
        'Username',
        'Role',
        'Activity',
        'Database Table',
        'Record ID',
        'Description',
        'IP Address',
        'Browser'
    ]);

    foreach ($logs as $log) {

        fputcsv($output, [
            $log['id'],
            $log['created_at'],
            $log['user_id'],

            $log['actor_full_name']
                ?: ($log['actor_name'] ?: 'System / Unknown'),

            $log['actor_username'],
            $log['actor_role'],
            $log['action'],
            $log['table_name'],
            $log['record_id'],
            $log['description'],
            $log['ip_address'],
            $log['user_agent']
        ]);
    }

    fclose($output);
    exit;
}

/* ============================================================
   RECORD ADMIN VISITING THE AUDIT PAGE
   ============================================================ */

if (empty($_SESSION['smert_audit_page_view_logged'])) {

    smertAuditLog(
        'view_audit_logs',
        'audit_logs',
        null,
        'Administrator opened the system audit logs.'
    );

    $_SESSION['smert_audit_page_view_logged'] = true;
}

/* ============================================================
   PAGE HEADER
   ============================================================ */

require_once __DIR__ . '/header.php';

?>

<link
    rel="stylesheet"
    href="../assets/smert-theme.css?v=20261120"
>

<style>
.audit-wrap {
    max-width: 1550px;
    margin: 25px auto;
    padding: 0 20px;
    color: #172033;
}

.audit-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.audit-head h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 850;
}

.audit-head p {
    color: #64748b;
    margin: 6px 0 0;
}

.audit-head-actions {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
    align-items: center;
}

.audit-live {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 9px 13px;
    border-radius: 30px;
    background: #e8fff3;
    color: #087443;
    font-size: 12px;
    font-weight: 850;
}

.audit-dot {
    width: 9px;
    height: 9px;
    background: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 0 4px #bbf7d0;
}

.audit-cards {
    display: grid;
    grid-template-columns: repeat(8, minmax(110px, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.audit-card {
    background: #fff;
    border: 1px solid #e5eaf1;
    border-radius: 13px;
    padding: 17px;
    box-shadow: 0 3px 12px rgba(15,23,42,.04);
}

.audit-card span {
    display: block;
    color: #64748b;
    font-size: 12px;
    font-weight: 700;
}

.audit-card strong {
    display: block;
    color: #102c4d;
    font-size: 27px;
    margin-top: 7px;
    font-weight: 900;
}

.audit-panel {
    background: #fff;
    border: 1px solid #e5eaf1;
    border-radius: 14px;
    padding: 20px;
    box-shadow: 0 3px 12px rgba(15,23,42,.04);
}

.audit-filters {
    display: grid;
    grid-template-columns: repeat(5, minmax(130px, 1fr));
    gap: 12px;
    align-items: end;
    margin-bottom: 20px;
}

.audit-filters label {
    display: flex;
    flex-direction: column;
    gap: 7px;
    color: #475569;
    font-size: 12px;
    font-weight: 800;
}

.audit-filters input,
.audit-filters select {
    width: 100%;
    height: 41px;
    padding: 8px 10px;
    border: 1px solid #d5dce6;
    border-radius: 8px;
    background: #fff;
    color: #172033;
    box-sizing: border-box;
}

.audit-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    grid-column: 1 / -1;
}

.audit-btn {
    min-height: 39px;
    border: 0;
    border-radius: 8px;
    padding: 9px 15px;
    background: #087fa4;
    color: #fff;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.audit-btn.secondary {
    background: #e9eef5;
    color: #263449;
}

.audit-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.audit-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
}

.audit-table th {
    padding: 13px 11px;
    background: #edf3f8;
    color: #344256;
    text-align: left;
    font-size: 12px;
    white-space: nowrap;
}

.audit-table td {
    padding: 12px 11px;
    border-bottom: 1px solid #edf0f4;
    font-size: 12px;
    vertical-align: top;
}

.audit-table tbody tr:hover td {
    background: #f8fbfd;
}

.audit-user strong {
    display: block;
    color: #172033;
    font-size: 12px;
}

.audit-user small,
.audit-muted {
    display: block;
    color: #78869a;
    margin-top: 4px;
    font-size: 11px;
}

.audit-action {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 20px;
    background: #e8f4f8;
    color: #087b98;
    font-weight: 850;
    white-space: nowrap;
}

.audit-action.login {
    background: #dcfce7;
    color: #15803d;
}

.audit-action.logout {
    background: #f1f5f9;
    color: #475569;
}

.audit-action.delete {
    background: #fee2e2;
    color: #b91c1c;
}

.audit-action.resolution {
    background: #fef3c7;
    color: #92400e;
}

.audit-desc {
    min-width: 270px;
    max-width: 450px;
    overflow-wrap: anywhere;
}

.audit-ip {
    white-space: nowrap;
    font-family: monospace;
}

.audit-empty {
    text-align: center !important;
    padding: 40px !important;
    color: #64748b;
}

.audit-foot {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    color: #64748b;
    font-size: 12px;
    margin-top: 16px;
}

.audit-section-title {
    font-size: 17px;
    font-weight: 850;
    margin: 0 0 17px;
}

.audit-loading {
    opacity: .65;
}

@media(max-width:1100px) {
    .audit-cards {
        grid-template-columns: repeat(3, 1fr);
    }

    .audit-filters {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:600px) {
    .audit-cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .audit-filters {
        grid-template-columns: 1fr;
    }

    .audit-panel {
        padding: 12px;
    }

    .audit-head h1 {
        font-size: 23px;
    }
}

@media print {
    .audit-filters,
    .audit-head-actions,
    .admin-sidebar,
    .sidebar,
    .audit-live {
        display: none !important;
    }

    .audit-wrap {
        max-width: 100%;
    }

    .audit-panel,
    .audit-card {
        box-shadow: none;
    }
}
</style>

<main class="audit-wrap">

    <!-- PAGE HEADER -->

    <section class="audit-head">

        <div>
            <h1>System Audit Logs</h1>

            <p>
                Monitor administrator and responder activities,
                login history, emergency incidents and resolution actions.
            </p>
        </div>

        <div class="audit-head-actions">

            <span class="audit-live">
                <span class="audit-dot"></span>
                LIVE · AUTO REFRESH 2 SEC
            </span>

            <a
                class="audit-btn"
                id="exportCsv"
                href="#"
            >
                Export CSV
            </a>

            <button
                class="audit-btn secondary"
                type="button"
                onclick="window.print()"
            >
                Print
            </button>

        </div>

    </section>

    <!-- STATISTICS -->

    <section class="audit-cards">

        <div class="audit-card">
            <span>Total Activities</span>
            <strong id="statTotal">
                <?= number_format($total) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Successful Logins</span>
            <strong id="statLogins">
                <?= number_format($loginTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Logouts</span>
            <strong id="statLogouts">
                <?= number_format($logoutTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Incident Activities</span>
            <strong id="statIncidents">
                <?= number_format($incidentTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Status / Resolution</span>
            <strong id="statStatus">
                <?= number_format($statusTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Assigned Activities</span>
            <strong id="statAssigned">
                <?= number_format($assignedTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Facebook Fetch Activities</span>
            <strong id="statFetch">
                <?= number_format($fetchTotal) ?>
            </strong>
        </div>

        <div class="audit-card">
            <span>Last Updated</span>
            <strong id="statLive" style="font-size:15px">
                LIVE
            </strong>
        </div>

    </section>

    <!-- ACTIVITY TABLE -->

    <section class="audit-panel">

        <h2 class="audit-section-title">
            Personnel Activity History
        </h2>

        <!-- FILTERS -->

        <form
            class="audit-filters"
            id="auditFilters"
            method="GET"
        >

            <label>
                Search Activity

                <input
                    type="search"
                    name="search"
                    value="<?= auditEscape($search) ?>"
                    placeholder="Name, action, incident, IP..."
                >
            </label>

            <label>
                Start Date

                <input
                    type="date"
                    name="start_date"
                    value="<?= auditEscape($startDate) ?>"
                >
            </label>

            <label>
                End Date

                <input
                    type="date"
                    name="end_date"
                    value="<?= auditEscape($endDate) ?>"
                >
            </label>

            <label>
                Responsible Personnel

                <select name="user_id">

                    <option value="0">
                        All Personnel
                    </option>

                    <?php foreach ($users as $person): ?>

                        <option
                            value="<?= (int)$person['id'] ?>"
                            <?= $userFilter === (int)$person['id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= auditEscape(
                                ($person['full_name'] ?: $person['name']) .
                                ' (' . $person['username'] . ')'
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <label>
                User Role

                <select name="role">

                    <option value="">
                        All Roles
                    </option>

                    <option
                        value="admin"
                        <?= $roleFilter === 'admin' ? 'selected' : '' ?>
                    >
                        Admin
                    </option>

                    <option
                        value="responder"
                        <?= $roleFilter === 'responder' ? 'selected' : '' ?>
                    >
                        Responder
                    </option>

                    <option
                        value="civilian"
                        <?= $roleFilter === 'civilian' ? 'selected' : '' ?>
                    >
                        Civilian
                    </option>

                </select>
            </label>

            <label>
                Activity Type

                <select name="action">

                    <option value="">
                        All Activities
                    </option>

                    <?php foreach ($actions as $item): ?>

                        <option
                            value="<?= auditEscape($item['action']) ?>"
                            <?= $actionFilter === $item['action']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= auditEscape(
                                ucwords(
                                    str_replace(
                                        ['_', '-'],
                                        ' ',
                                        $item['action']
                                    )
                                )
                            ) ?>
                            (<?= (int)$item['total'] ?>)
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <div class="audit-buttons">

                <button
                    class="audit-btn"
                    type="submit"
                >
                    Apply Filters
                </button>

                <a
                    class="audit-btn secondary"
                    href="audit_logs.php"
                >
                    Clear Filters
                </a>

            </div>

        </form>

        <!-- TABLE -->

        <div class="audit-table-wrap">

            <table class="audit-table">

                <thead>

                    <tr>
                        <th>Date / Time</th>
                        <th>Responsible Personnel</th>
                        <th>Role</th>
                        <th>Activity</th>
                        <th>Database Record</th>
                        <th>Activity Details</th>
                        <th>IP Address</th>
                    </tr>

                </thead>

                <tbody id="auditRows">

                    <?php if (empty($logs)): ?>

                        <tr>
                            <td colspan="7" class="audit-empty">
                                No audit activities found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($logs as $log): ?>

                            <?php
                            $action = strtolower(
                                (string)$log['action']
                            );

                            $actionClass = '';

                            if (strpos($action, 'login') !== false) {
                                $actionClass = 'login';
                            } elseif (strpos($action, 'logout') !== false) {
                                $actionClass = 'logout';
                            } elseif (
                                strpos($action, 'delete') !== false ||
                                strpos($action, 'remove') !== false
                            ) {
                                $actionClass = 'delete';
                            } elseif (
                                strpos($action, 'resolv') !== false ||
                                strpos($action, 'approv') !== false ||
                                strpos($action, 'reject') !== false
                            ) {
                                $actionClass = 'resolution';
                            }

                            $personnel =
                                $log['actor_full_name']
                                ?: ($log['actor_name'] ?: 'System / Unknown User');

                            ?>

                            <tr>

                                <td>
                                    <?= auditEscape($log['created_at']) ?>
                                </td>

                                <td class="audit-user">

                                    <strong>
                                        <?= auditEscape($personnel) ?>
                                    </strong>

                                    <small>
                                        <?= auditEscape(
                                            $log['actor_username']
                                            ?: ('User ID: ' . ($log['user_id'] ?? 'System'))
                                        ) ?>
                                    </small>

                                </td>

                                <td>
                                    <?= auditEscape(
                                        ucfirst($log['actor_role'] ?: 'System')
                                    ) ?>
                                </td>

                                <td>

                                    <span class="audit-action <?= auditEscape($actionClass) ?>">
                                        <?= auditEscape(
                                            ucwords(
                                                str_replace(
                                                    ['_', '-'],
                                                    ' ',
                                                    $action
                                                )
                                            )
                                        ) ?>
                                    </span>

                                </td>

                                <td>

                                    <?= auditEscape(
                                        $log['table_name'] ?: '—'
                                    ) ?>

                                    <?php if (!empty($log['record_id'])): ?>

                                        <small class="audit-muted">
                                            #<?= (int)$log['record_id'] ?>
                                        </small>

                                    <?php endif; ?>

                                </td>

                                <td class="audit-desc">
                                    <?= auditEscape(
                                        $log['description'] ?: '—'
                                    ) ?>
                                </td>

                                <td class="audit-ip">
                                    <?= auditEscape(
                                        $log['ip_address'] ?: '—'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="audit-foot">

            <span id="showingText">
                Showing <?= count($logs) ?> latest matching records.
                Maximum 300.
            </span>

            <span>
                Last checked:
                <strong id="lastUpdated">Waiting...</strong>
            </span>

        </div>

    </section>

</main>

<script>
(() => {

    'use strict';

    const form = document.getElementById('auditFilters');
    const rows = document.getElementById('auditRows');
    const exportLink = document.getElementById('exportCsv');

    let busy = false;
    let timer = null;

    function currentParams() {
        return new URLSearchParams(new FormData(form));
    }

    function escapeHtml(value) {

        return String(value ?? '').replace(
            /[&<>"']/g,
            character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[character]
        );
    }

    function getActionClass(action) {

        const value = String(action || '').toLowerCase();

        if (value.includes('login')) return 'login';
        if (value.includes('logout')) return 'logout';

        if (
            value.includes('delete') ||
            value.includes('remove')
        ) {
            return 'delete';
        }

        if (
            value.includes('resolv') ||
            value.includes('approv') ||
            value.includes('reject')
        ) {
            return 'resolution';
        }

        return '';
    }

    function renderLogs(data) {

        document.getElementById('statTotal').textContent =
            Number(data.total || 0).toLocaleString();

        document.getElementById('statLogins').textContent =
            Number(data.logins || 0).toLocaleString();

        document.getElementById('statLogouts').textContent =
            Number(data.logouts || 0).toLocaleString();

        document.getElementById('statIncidents').textContent =
            Number(data.incidents || 0).toLocaleString();

        document.getElementById('statStatus').textContent =
            Number(data.status_changes || 0).toLocaleString();

        const assignedStat = document.getElementById('statAssigned');
        if (assignedStat) {
            assignedStat.textContent = Number(data.assigned_activities || 0).toLocaleString();
        }

        const fetchStat = document.getElementById('statFetch');
        if (fetchStat) {
            fetchStat.textContent = Number(data.fetch_activities || 0).toLocaleString();
        }

        const logs = Array.isArray(data.logs) ? data.logs : [];

        if (logs.length === 0) {

            rows.innerHTML = `
                <tr>
                    <td colspan="7" class="audit-empty">
                        No audit activities found.
                    </td>
                </tr>
            `;

        } else {

            rows.innerHTML = logs.map(log => {

                const personnel =
                    log.actor_full_name ||
                    log.actor_name ||
                    'System / Unknown User';

                const username =
                    log.actor_username ||
                    ('User ID: ' + (log.user_id ?? 'System'));

                const action = String(log.action || '');

                const actionLabel = action.replace(/[_-]/g, ' ');

                const record =
                    escapeHtml(log.table_name || '—') +
                    (
                        log.record_id
                            ? '<small class="audit-muted">#' +
                              Number(log.record_id) +
                              '</small>'
                            : ''
                    );

                return `
                    <tr>

                        <td>${escapeHtml(log.created_at)}</td>

                        <td class="audit-user">
                            <strong>${escapeHtml(personnel)}</strong>
                            <small>${escapeHtml(username)}</small>
                        </td>

                        <td>${escapeHtml(log.actor_role || 'System')}</td>

                        <td>
                            <span class="audit-action ${getActionClass(action)}">
                                ${escapeHtml(actionLabel)}
                            </span>
                        </td>

                        <td>${record}</td>

                        <td class="audit-desc">
                            ${escapeHtml(log.description || '—')}
                        </td>

                        <td class="audit-ip">
                            ${escapeHtml(log.ip_address || '—')}
                        </td>

                    </tr>
                `;

            }).join('');

        }

        document.getElementById('showingText').textContent =
            'Showing ' + logs.length +
            ' latest matching records. Maximum 300.';

        document.getElementById('lastUpdated').textContent =
            new Date().toLocaleTimeString();

        document.getElementById('statLive').textContent =
            'LIVE';
    }

    async function refreshLogs() {

        if (busy || document.hidden) {
            return;
        }

        busy = true;

        try {

            const params = currentParams();

            params.set('ajax', '1');

            const response = await fetch(
                'audit_logs.php?' + params.toString(),
                {
                    method: 'GET',

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },

                    cache: 'no-store',
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const data = await response.json();

            if (data.success) {
                renderLogs(data);
            } else {
                throw new Error('Audit refresh failed.');
            }

        } catch (error) {

            document.getElementById('lastUpdated').textContent =
                'Connection error';

            console.error(
                'SMERT audit refresh error:',
                error
            );

        } finally {

            busy = false;

        }
    }

    function updateExportLink() {

        const params = currentParams();

        params.set('export', 'csv');

        exportLink.href =
            'audit_logs.php?' + params.toString();
    }

    form.addEventListener('input', updateExportLink);
    form.addEventListener('change', updateExportLink);

    form.addEventListener('submit', event => {

        event.preventDefault();

        const params = currentParams();

        const url = new URL(window.location.href);

        url.search = params.toString();

        window.history.replaceState(
            {},
            '',
            url.toString()
        );

        updateExportLink();

        refreshLogs();
    });

    document.addEventListener('visibilitychange', () => {

        if (!document.hidden) {
            refreshLogs();
        }

    });

    updateExportLink();

    refreshLogs();

    timer = window.setInterval(
        refreshLogs,
        2000
    );

})();
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
