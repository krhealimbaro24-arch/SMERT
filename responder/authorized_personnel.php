<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (function_exists('requireResponder')) {
    requireResponder();
} elseif (function_exists('require_responder')) {
    require_responder();
} elseif (
    empty($_SESSION['user_id']) ||
    strtolower((string)($_SESSION['role'] ?? '')) !== 'responder'
) {
    header('Location: ../login.php');
    exit;
}

$db = ($pdo ?? null) instanceof PDO
    ? $pdo
    : ((($conn ?? null) instanceof mysqli) ? $conn : null);

$dbType = $db instanceof PDO ? 'pdo' : ($db instanceof mysqli ? 'mysqli' : null);

if (!$db) {
    http_response_code(500);
    exit('Database connection is not available.');
}

$responderId = (int)$_SESSION['user_id'];

/* =========================================================
   DATABASE HELPERS
========================================================= */

function apExec(string $sql, array $params = [])
{
    global $db, $dbType;

    if ($dbType === 'pdo') {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error);
    }

    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

function apAll(string $sql, array $params = []): array
{
    global $dbType;

    $stmt = apExec($sql, $params);

    if ($dbType === 'pdo') {
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function apE($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Resolve the short agency label from the logged-in account.
 *
 * The database currently has some responder accounts with blank agency
 * values or a generic agency value. Their account usernames identify the
 * agency reliably (BFP, PNP, MDRRMO), so username is checked first.
 */
function apAgencyLabel(array $account): string
{
    $username = strtoupper(trim((string)($account['username'] ?? '')));

    $knownAgencies = [
        'BFP' => 'BFP',
        'PNP' => 'PNP',
        'MDRRMO' => 'MDRRMO',
    ];

    if (isset($knownAgencies[$username])) {
        return $knownAgencies[$username];
    }

    $agency = trim((string)($account['agency'] ?? ''));

    // Also recognize full agency names if the username is not an agency code.
    $agencyUpper = strtoupper($agency);
    if (strpos($agencyUpper, 'BUREAU OF FIRE PROTECTION') !== false) {
        return 'BFP';
    }
    if (strpos($agencyUpper, 'PHILIPPINE NATIONAL POLICE') !== false) {
        return 'PNP';
    }
    if (
        strpos($agencyUpper, 'MUNICIPAL DISASTER RISK REDUCTION') !== false ||
        strpos($agencyUpper, 'MDRRMO') !== false
    ) {
        return 'MDRRMO';
    }

    return $agency !== '' ? $agency : 'Agency not specified';
}

function apPositionLabel(array $account): string
{
    $position = trim((string)($account['position'] ?? ''));
    return $position !== '' ? $position : 'Responder';
}

function apAgencyPosition(array $account): string
{
    return apAgencyLabel($account) . '/' . apPositionLabel($account);
}

/* =========================================================
   CREATE TABLE IF IT DOES NOT EXIST
========================================================= */

try {
    apExec("
        CREATE TABLE IF NOT EXISTS authorized_personnel (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL DEFAULT NULL,
            full_name VARCHAR(200) NOT NULL,
            designation VARCHAR(150) NOT NULL DEFAULT 'Authorized Personnel',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_authorized_personnel_creator (created_by),
            KEY idx_authorized_personnel_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Keep compatibility with older versions of this table.
    $columns = apAll("SHOW COLUMNS FROM authorized_personnel");
    $columnNames = array_column($columns, 'Field');

    if (!in_array('full_name', $columnNames, true)) {
        apExec("ALTER TABLE authorized_personnel ADD COLUMN full_name VARCHAR(200) NULL");
    }

    if (in_array('user_id', $columnNames, true)) {
        apExec("
            ALTER TABLE authorized_personnel
            MODIFY user_id INT UNSIGNED NULL DEFAULT NULL
        ");
    }

    // Fill missing legacy names from the linked user account, where possible.
    if (in_array('user_id', $columnNames, true)) {
        apExec("
            UPDATE authorized_personnel ap
            LEFT JOIN users u ON u.id = ap.user_id
            SET ap.full_name = COALESCE(
                NULLIF(ap.full_name, ''),
                NULLIF(u.full_name, ''),
                NULLIF(u.name, ''),
                'Unnamed Personnel'
            )
            WHERE ap.full_name IS NULL OR ap.full_name = ''
        ");
    }
} catch (Throwable $e) {
    http_response_code(500);
    exit('Database initialization error: ' . apE($e->getMessage()));
}

/* =========================================================
   GET THE CURRENTLY LOGGED-IN RESPONDER
========================================================= */

$responderRows = apAll("
    SELECT id, name, full_name, username, agency, position, role
    FROM users
    WHERE id = ?
    LIMIT 1
", [$responderId]);

if (!$responderRows) {
    http_response_code(403);
    exit('Responder account not found.');
}

$responder = $responderRows[0];

if (strtolower((string)($responder['role'] ?? '')) !== 'responder') {
    http_response_code(403);
    exit('This page is available only to responder accounts.');
}

$responderName = trim((string)(
    ($responder['full_name'] ?? '') !== ''
        ? $responder['full_name']
        : ($responder['name'] ?? 'Responder')
));

$agencyPosition = apAgencyPosition($responder);

/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = (string)$_SESSION['csrf_token'];

$message = '';
$error = '';

/* =========================================================
   HANDLE FORM ACTIONS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid security token. Please refresh the page.');
        }

        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save') {
            $fullName = trim((string)($_POST['full_name'] ?? ''));

            if ($fullName === '') {
                throw new RuntimeException('Please enter the full name of the authorized personnel.');
            }

            if (mb_strlen($fullName) > 200) {
                throw new RuntimeException('Full name must not exceed 200 characters.');
            }

            $existing = apAll("
                SELECT id
                FROM authorized_personnel
                WHERE created_by = ?
                  AND LOWER(TRIM(full_name)) = LOWER(TRIM(?))
                LIMIT 1
            ", [$responderId, $fullName]);

            if ($existing) {
                throw new RuntimeException('This authorized personnel is already registered in your list.');
            }

            apExec("
                INSERT INTO authorized_personnel
                    (user_id, full_name, designation, is_active, created_by)
                VALUES
                    (NULL, ?, 'Authorized Personnel', 1, ?)
            ", [$fullName, $responderId]);

            $message = 'Authorized personnel successfully added.';
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid personnel record.');
            }

            $record = apAll("
                SELECT id
                FROM authorized_personnel
                WHERE id = ? AND created_by = ?
                LIMIT 1
            ", [$id, $responderId]);

            if (!$record) {
                throw new RuntimeException('Personnel record not found or access denied.');
            }

            apExec("
                UPDATE authorized_personnel
                SET is_active = IF(is_active = 1, 0, 1)
                WHERE id = ? AND created_by = ?
            ", [$id, $responderId]);

            $message = 'Personnel status successfully updated.';
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid personnel record.');
            }

            apExec("
                DELETE FROM authorized_personnel
                WHERE id = ? AND created_by = ?
            ", [$id, $responderId]);

            $message = 'Authorized personnel successfully removed.';
        } else {
            throw new RuntimeException('Invalid action.');
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

/* =========================================================
   LOAD ONLY PERSONNEL ADDED BY THIS RESPONDER
========================================================= */

$people = apAll("
    SELECT
        ap.id,
        ap.full_name,
        ap.designation,
        ap.is_active,
        ap.created_at,
        u.username AS responder_username,
        u.agency AS responder_agency,
        u.position AS responder_position
    FROM authorized_personnel ap
    LEFT JOIN users u ON u.id = ap.created_by
    WHERE ap.created_by = ?
    ORDER BY ap.is_active DESC, ap.full_name ASC
", [$responderId]);

// Calculate the displayed agency/position for each row using its creator's account.
foreach ($people as &$person) {
    $person['agency_position'] = apAgencyPosition([
        'username' => $person['responder_username'] ?? '',
        'agency' => $person['responder_agency'] ?? '',
        'position' => $person['responder_position'] ?? '',
    ]);
}
unset($person);

require_once __DIR__ . '/header.php';
?>

<style>
.ap-wrap{max-width:1100px;margin:28px auto;padding:0 18px;color:#102a43}
.ap-wrap h1{font-size:28px;margin-bottom:8px}
.ap-card{background:#fff;border:1px solid #dbe4ef;border-radius:14px;padding:22px;margin:16px 0;box-shadow:0 4px 14px rgba(15,23,42,.04)}
.ap-card h2{margin-top:0;font-size:20px}
.ap-grid{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end}
.ap-wrap label{display:block;font-weight:700;margin-bottom:7px}
.ap-wrap input[type=text]{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
.ap-wrap input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.ap-btn{padding:10px 14px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:700;cursor:pointer}
.ap-btn:hover{opacity:.88}
.ap-btn.danger{background:#b91c1c}
.ap-btn.muted{background:#475569}
.ap-msg{padding:12px;border-radius:8px;margin:12px 0;background:#ecfdf5;color:#065f46}
.ap-error{background:#fef2f2;color:#991b1b}
.ap-account{padding:14px;background:#f1f5f9;border-radius:9px;margin:15px 0}
.ap-account strong{display:block;margin-bottom:5px}
.ap-table{width:100%;border-collapse:collapse;min-width:700px}
.ap-table th,.ap-table td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0}
.ap-table th{background:#f8fafc}
.ap-active{color:#15803d;font-weight:700}
.ap-inactive{color:#b91c1c;font-weight:700}
.ap-actions{display:flex;gap:6px;flex-wrap:wrap}
.ap-empty{text-align:center;color:#64748b;padding:25px!important}
.ap-agency{font-weight:700;color:#1e3a8a;white-space:nowrap}
@media(max-width:700px){
    .ap-grid{grid-template-columns:1fr}
    .ap-grid button{width:100%}
    .ap-card{padding:16px}
}
</style>

<main class="ap-wrap">
    <h1>Authorized Personnel</h1>
    <p>
        Register the authorized personnel who can review and approve
        incident resolution requests under your responder account.
    </p>

    <?php if ($message): ?>
        <div class="ap-msg"><?= apE($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="ap-msg ap-error"><?= apE($error) ?></div>
    <?php endif; ?>

    <section class="ap-card">
        <h2>Responder Account Information</h2>
        <div class="ap-account">
            <strong>Logged-in Responder: <?= apE($responderName) ?></strong>
            <span>
                Agency / Position:
                <strong class="ap-agency" style="display:inline">
                    <?= apE($agencyPosition) ?>
                </strong>
            </span>
        </div>
        <small>
            Agency and position are automatically retrieved from your currently
            logged-in responder account. No manual selection is needed.
        </small>
    </section>

    <section class="ap-card">
        <h2>Add Authorized Personnel</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= apE($csrf) ?>">
            <input type="hidden" name="action" value="save">

            <div class="ap-grid">
                <div>
                    <label for="full_name">Authorized Personnel Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="200"
                        placeholder="Enter full name of authorized personnel"
                        required
                    >
                </div>

                <button type="submit" class="ap-btn">Add Personnel</button>
            </div>
        </form>
    </section>

    <section class="ap-card">
        <h2>Designated Authorized Personnel</h2>
        <p>
            The following list contains only personnel registered under your
            responder account.
        </p>

        <div style="overflow-x:auto">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Authorized Personnel Full Name</th>
                        <th>Agency / Position</th>
                        <th>Status</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($people)): ?>
                    <tr>
                        <td colspan="6" class="ap-empty">
                            No authorized personnel registered yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($people as $index => $person): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= apE($person['full_name']) ?></strong></td>
                            <td class="ap-agency"><?= apE($person['agency_position']) ?></td>
                            <td class="<?= $person['is_active'] ? 'ap-active' : 'ap-inactive' ?>">
                                <?= $person['is_active'] ? 'Active' : 'Inactive' ?>
                            </td>
                            <td>
                                <?= apE(date('M d, Y', strtotime((string)$person['created_at']))) ?>
                            </td>
                            <td>
                                <div class="ap-actions">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= apE($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$person['id'] ?>">
                                        <button
                                            type="submit"
                                            name="action"
                                            value="toggle"
                                            class="ap-btn muted"
                                        >
                                            <?= $person['is_active'] ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to remove this authorized personnel?');"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= apE($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$person['id'] ?>">
                                        <button
                                            type="submit"
                                            name="action"
                                            value="delete"
                                            class="ap-btn danger"
                                        >
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
