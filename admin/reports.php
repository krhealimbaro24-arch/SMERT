<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/header.php';

/* Shared SMERT visual theme */
echo '<link rel="stylesheet" href="../assets/smert-theme.css?v=20261020">';

/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (function_exists('requireAdmin')) {
    requireAdmin();
} elseif (function_exists('require_admin')) {
    require_admin();
} else {
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role']) ||
        strtolower($_SESSION['role']) !== 'admin'
    ) {
        header('Location: ../login.php');
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$db = null;
$dbType = null;

if (isset($pdo) && $pdo instanceof PDO) {
    $db = $pdo;
    $dbType = 'pdo';
} elseif (isset($conn) && $conn instanceof mysqli) {
    $db = $conn;
    $dbType = 'mysqli';
}

if (!$db) {
    die('Database connection is not available.');
}


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/




function executeQuery($sql, $params = [])
{
    global $db, $dbType;

    try {

        if ($dbType === 'pdo') {

            $stmt = $db->prepare($sql);

            if (!$stmt) {
                return false;
            }

            $stmt->execute($params);

            return $stmt;
        }


        if ($dbType === 'mysqli') {

            $stmt = $db->prepare($sql);

            if (!$stmt) {
                return false;
            }

            if (!empty($params)) {

                $types = '';

                foreach ($params as $param) {

                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }

                $stmt->bind_param(
                    $types,
                    ...$params
                );
            }

            $stmt->execute();

            return $stmt;
        }

    } catch (Throwable $e) {

        return false;
    }

    return false;
}


function fetchAllRows($sql, $params = [])
{
    global $dbType;

    $stmt = executeQuery(
        $sql,
        $params
    );

    if (!$stmt) {
        return [];
    }


    if ($dbType === 'pdo') {

        return $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }


    $result = $stmt->get_result();

    if (!$result) {
        return [];
    }

    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}


function fetchOneRow($sql, $params = [])
{
    global $dbType;

    $stmt = executeQuery(
        $sql,
        $params
    );

    if (!$stmt) {
        return null;
    }


    if ($dbType === 'pdo') {

        $row = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        return $row ?: null;
    }


    $result = $stmt->get_result();

    if (!$result) {
        return null;
    }

    $row = $result->fetch_assoc();

    return $row ?: null;
}


function getCount($sql, $params = [])
{
    $row = fetchOneRow(
        $sql,
        $params
    );

    if (!$row) {
        return 0;
    }

    return (int) (
        $row['total'] ?? 0
    );
}


/*
|--------------------------------------------------------------------------
| DATE VALIDATION
|--------------------------------------------------------------------------
*/

function validDate($date)
{
    if (
        !preg_match(
            '/^\d{4}-\d{2}-\d{2}$/',
            $date
        )
    ) {
        return false;
    }

    $parts = explode(
        '-',
        $date
    );

    return checkdate(
        (int) $parts[1],
        (int) $parts[2],
        (int) $parts[0]
    );
}


/*
|--------------------------------------------------------------------------
| REPORT FILTERS
|--------------------------------------------------------------------------
*/

$search =
    trim(
        $_GET['search'] ?? ''
    );


$startDate =
    trim(
        $_GET['start_date'] ?? ''
    );


$endDate =
    trim(
        $_GET['end_date'] ?? ''
    );


$statusFilter =
    strtolower(
        trim(
            $_GET['status'] ?? ''
        )
    );


$priorityFilter =
    strtolower(
        trim(
            $_GET['priority'] ?? ''
        )
    );


$responderFilter =
    (int) (
        $_GET['responder_id'] ?? 0
    );


/*
|--------------------------------------------------------------------------
| DEFAULT DATE RANGE
|--------------------------------------------------------------------------
|
| If no dates are selected, show the current month.
|--------------------------------------------------------------------------
*/

if ($startDate === '') {

    $startDate =
        date(
            'Y-m-01'
        );
}

if ($endDate === '') {

    $endDate =
        date(
            'Y-m-d'
        );
}


/*
|--------------------------------------------------------------------------
| VALIDATE DATES
|--------------------------------------------------------------------------
*/

if (!validDate($startDate)) {

    $startDate =
        date(
            'Y-m-01'
        );
}


if (!validDate($endDate)) {

    $endDate =
        date(
            'Y-m-d'
        );
}


/*
|--------------------------------------------------------------------------
| CORRECT REVERSED DATE RANGE
|--------------------------------------------------------------------------
*/

if ($startDate > $endDate) {

    $temporaryDate =
        $startDate;

    $startDate =
        $endDate;

    $endDate =
        $temporaryDate;
}


/*
|--------------------------------------------------------------------------
| ALLOWED FILTER VALUES
|--------------------------------------------------------------------------
*/

$allowedStatuses = [
    'pending',
    'reported',
    'assigned',
    'responding',
    'in_progress',
    'resolved',
    'closed',
    'cancelled'
];


$allowedPriorities = [
    'low',
    'medium',
    'high',
    'critical'
];


/*
|--------------------------------------------------------------------------
| BUILD WHERE CONDITIONS
|--------------------------------------------------------------------------
*/

$where = [
    "DATE(i.created_at) BETWEEN ? AND ?"
];

$params = [
    $startDate,
    $endDate
];


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

if ($search !== '') {

    $where[] =
        "(
            i.title LIKE ?
            OR i.description LIKE ?
            OR i.location LIKE ?
            OR u.name LIKE ?
            OR u.username LIKE ?
        )";

    $searchValue =
        '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}


/*
|--------------------------------------------------------------------------
| STATUS
|--------------------------------------------------------------------------
*/

if (
    in_array(
        $statusFilter,
        $allowedStatuses,
        true
    )
) {

    $where[] =
        "LOWER(i.status) = ?";

    $params[] =
        $statusFilter;
}


/*
|--------------------------------------------------------------------------
| PRIORITY
|--------------------------------------------------------------------------
*/

if (
    in_array(
        $priorityFilter,
        $allowedPriorities,
        true
    )
) {

    $where[] =
        "LOWER(i.priority) = ?";

    $params[] =
        $priorityFilter;
}


/*
|--------------------------------------------------------------------------
| RESPONDER
|--------------------------------------------------------------------------
*/

if ($responderFilter > 0) {

    $where[] =
        "i.responder_id = ?";

    $params[] =
        $responderFilter;
}


$whereSql =
    'WHERE ' .
    implode(
        ' AND ',
        $where
    );


/*
|--------------------------------------------------------------------------
| RESPONDERS
|--------------------------------------------------------------------------
*/

$responders =
    fetchAllRows(
        "SELECT
            id,
            name,
            username
         FROM users
         WHERE LOWER(role) = 'responder'
         ORDER BY name ASC"
    );


/*
|--------------------------------------------------------------------------
| TOTAL INCIDENTS
|--------------------------------------------------------------------------
*/

$totalIncidents =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql",
        $params
    );


/*
|--------------------------------------------------------------------------
| PENDING
|--------------------------------------------------------------------------
*/

$pendingCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND LOWER(i.status)
         IN ('pending', 'reported')",
        $params
    );


/*
|--------------------------------------------------------------------------
| ACTIVE
|--------------------------------------------------------------------------
*/

$activeCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND LOWER(i.status)
         IN (
             'assigned',
             'responding',
             'in_progress'
         )",
        $params
    );


/*
|--------------------------------------------------------------------------
| RESOLVED
|--------------------------------------------------------------------------
*/

$resolvedCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND LOWER(i.status)
         IN ('resolved', 'closed')",
        $params
    );


/*
|--------------------------------------------------------------------------
| CANCELLED
|--------------------------------------------------------------------------
*/

$cancelledCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND LOWER(i.status) = 'cancelled'",
        $params
    );


/*
|--------------------------------------------------------------------------
| HIGH PRIORITY
|--------------------------------------------------------------------------
*/

$highPriorityCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND LOWER(i.priority)
         IN ('high', 'critical')",
        $params
    );


/*
|--------------------------------------------------------------------------
| UNASSIGNED
|--------------------------------------------------------------------------
*/

$unassignedCount =
    getCount(
        "SELECT COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         AND i.responder_id IS NULL",
        $params
    );


/*
|--------------------------------------------------------------------------
| RESPONSE RATE
|--------------------------------------------------------------------------
*/

$responseRate = 0;

if ($totalIncidents > 0) {

    $responseRate =
        round(
            (
                $resolvedCount /
                $totalIncidents
            ) * 100,
            1
        );
}


/*
|--------------------------------------------------------------------------
| INCIDENT REPORT DATA
|--------------------------------------------------------------------------
*/

$incidents =
    fetchAllRows(
        "SELECT
            i.id,
            i.title,
            i.description,
            i.location,
            i.priority,
            i.status,
            i.responder_id,
            i.created_at,
            u.name AS responder_name,
            u.username AS responder_username
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         ORDER BY i.created_at DESC",
        $params
    );


/*
|--------------------------------------------------------------------------
| STATUS SUMMARY
|--------------------------------------------------------------------------
*/

$statusSummary =
    fetchAllRows(
        "SELECT
            LOWER(i.status) AS status,
            COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         GROUP BY LOWER(i.status)
         ORDER BY total DESC",
        $params
    );


/*
|--------------------------------------------------------------------------
| PRIORITY SUMMARY
|--------------------------------------------------------------------------
*/

$prioritySummary =
    fetchAllRows(
        "SELECT
            LOWER(i.priority) AS priority,
            COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         GROUP BY LOWER(i.priority)
         ORDER BY total DESC",
        $params
    );


/*
|--------------------------------------------------------------------------
| RESPONDER SUMMARY
|--------------------------------------------------------------------------
*/

$responderSummary =
    fetchAllRows(
        "SELECT
            u.id,
            u.name,
            u.username,
            COUNT(i.id) AS total_incidents,
            SUM(
                CASE
                    WHEN LOWER(i.status)
                    IN ('resolved', 'closed')
                    THEN 1
                    ELSE 0
                END
            ) AS resolved_incidents,
            SUM(
                CASE
                    WHEN LOWER(i.status)
                    IN (
                        'assigned',
                        'responding',
                        'in_progress'
                    )
                    THEN 1
                    ELSE 0
                END
            ) AS active_incidents
         FROM incidents i
         INNER JOIN users u
            ON u.id = i.responder_id
         $whereSql
         GROUP BY
            u.id,
            u.name,
            u.username
         ORDER BY total_incidents DESC",
        $params
    );



/*
|--------------------------------------------------------------------------
| ANALYTICAL REPORT DATA
|--------------------------------------------------------------------------
|
| The analytical section is calculated from the same filtered incident
| dataset used by the report. This keeps the analysis consistent with
| the selected date, search, status, priority, and responder filters.
|--------------------------------------------------------------------------
*/

$reportDays = 1;

try {
    $startTimestamp = new DateTime($startDate);
    $endTimestamp = new DateTime($endDate);
    $reportDays = max(
        1,
        (int) $startTimestamp->diff($endTimestamp)->days + 1
    );
} catch (Throwable $e) {
    $reportDays = 1;
}

$averageIncidentsPerDay =
    $totalIncidents > 0
        ? round($totalIncidents / $reportDays, 1)
        : 0;

$pendingRate =
    $totalIncidents > 0
        ? round(($pendingCount / $totalIncidents) * 100, 1)
        : 0;

$activeRate =
    $totalIncidents > 0
        ? round(($activeCount / $totalIncidents) * 100, 1)
        : 0;

$resolvedRate =
    $totalIncidents > 0
        ? round(($resolvedCount / $totalIncidents) * 100, 1)
        : 0;

$highCriticalRate =
    $totalIncidents > 0
        ? round(($highPriorityCount / $totalIncidents) * 100, 1)
        : 0;

$unassignedRate =
    $totalIncidents > 0
        ? round(($unassignedCount / $totalIncidents) * 100, 1)
        : 0;

$assignedCount =
    max(
        0,
        $totalIncidents - $unassignedCount
    );

$assignmentRate =
    $totalIncidents > 0
        ? round(($assignedCount / $totalIncidents) * 100, 1)
        : 0;

/*
 * Daily incident analysis.
 */
$dailyAnalysis =
    fetchAllRows(
        "SELECT
            DATE(i.created_at) AS incident_date,
            COUNT(*) AS total
         FROM incidents i
         LEFT JOIN users u
            ON u.id = i.responder_id
         $whereSql
         GROUP BY DATE(i.created_at)
         ORDER BY total DESC, incident_date DESC",
        $params
    );

$peakDay = null;
$peakDayCount = 0;

if (!empty($dailyAnalysis)) {
    $peakDay = $dailyAnalysis[0]['incident_date'] ?? null;
    $peakDayCount = (int) (
        $dailyAnalysis[0]['total'] ?? 0
    );
}

/*
 * Find the most common status and priority.
 */
$topStatus = 'No dominant status';
$topStatusCount = 0;

foreach ($statusSummary as $summary) {
    $count = (int) ($summary['total'] ?? 0);

    if ($count > $topStatusCount) {
        $topStatusCount = $count;
        $topStatus =
            ucfirst(
                str_replace(
                    '_',
                    ' ',
                    strtolower(
                        (string) ($summary['status'] ?? 'Unknown')
                    )
                )
            );
    }
}

$topPriority = 'No dominant priority';
$topPriorityCount = 0;

foreach ($prioritySummary as $summary) {
    $count = (int) ($summary['total'] ?? 0);

    if ($count > $topPriorityCount) {
        $topPriorityCount = $count;
        $topPriority =
            ucfirst(
                strtolower(
                    (string) ($summary['priority'] ?? 'Unknown')
                )
            );
    }
}

/*
 * Busiest responder.
 */
$topResponder = 'No responder activity';
$topResponderCount = 0;

foreach ($responderSummary as $summary) {
    $count = (int) ($summary['total_incidents'] ?? 0);

    if ($count > $topResponderCount) {
        $topResponderCount = $count;
        $topResponder =
            (string) (
                $summary['name']
                ?? $summary['username']
                ?? 'Responder'
            );
    }
}

/*
 * Automatically generate a plain-language assessment.
 */
$analyticalFindings = [];

if ($totalIncidents === 0) {

    $analyticalFindings[] =
        'No incidents were recorded for the selected filters and reporting period.';

} else {

    $analyticalFindings[] =
        'The report contains ' .
        number_format($totalIncidents) .
        ' incident(s) across ' .
        $reportDays .
        ' day(s), averaging ' .
        number_format($averageIncidentsPerDay, 1) .
        ' incident(s) per day.';

    if ($resolvedCount > 0) {
        $analyticalFindings[] =
            number_format($resolvedRate, 1) .
            '% of incidents were resolved or closed, indicating the current level of completed response activity.';
    } else {
        $analyticalFindings[] =
            'No incidents reached the resolved or closed status during the selected period, indicating that follow-up response activity may still be required.';
    }

    if ($highCriticalRate >= 50) {
        $analyticalFindings[] =
            'High and critical incidents represent ' .
            number_format($highCriticalRate, 1) .
            '% of all records, showing a substantial concentration of higher-severity emergencies.';
    } elseif ($highCriticalRate > 0) {
        $analyticalFindings[] =
            'High and critical incidents account for ' .
            number_format($highCriticalRate, 1) .
            '% of all records, so priority handling should remain focused on these cases.';
    } else {
        $analyticalFindings[] =
            'No high or critical incidents were recorded in the selected period.';
    }

    if ($unassignedRate > 0) {
        $analyticalFindings[] =
            number_format($unassignedRate, 1) .
            '% of incidents remain unassigned, which may indicate a need for additional responder allocation or faster assignment.';
    } else {
        $analyticalFindings[] =
            'All incidents in the selected report are assigned to a responder.';
    }

    if ($pendingRate >= 40) {
        $analyticalFindings[] =
            'Pending and reported incidents make up ' .
            number_format($pendingRate, 1) .
            '% of the records, suggesting that a significant portion of incidents may still require action.';
    }

    if ($peakDay !== null) {
        $analyticalFindings[] =
            'The highest incident volume occurred on ' .
            date('F d, Y', strtotime($peakDay)) .
            ' with ' .
            number_format($peakDayCount) .
            ' incident(s).';
    }
}


/*
|--------------------------------------------------------------------------
| EXPORT CSV
|--------------------------------------------------------------------------
*/

if (
    isset(
        $_GET['export']
    ) &&
    $_GET['export'] === 'csv'
) {

    header(
        'Content-Type: text/csv; charset=utf-8'
    );

    header(
        'Content-Disposition: attachment; filename="smert_incident_report_' .
        $startDate .
        '_to_' .
        $endDate .
        '.csv"'
    );


    $output =
        fopen(
            'php://output',
            'w'
        );


    /*
     * CSV header.
     */

    fputcsv(
        $output,
        [
            'Incident ID',
            'Title',
            'Description',
            'Location',
            'Priority',
            'Status',
            'Responder',
            'Reported Date'
        ]
    );


    foreach (
        $incidents
        as $incident
    ) {

        fputcsv(
            $output,
            [
                $incident['id']
                    ?? '',
                $incident['title']
                    ?? '',
                $incident['description']
                    ?? '',
                $incident['location']
                    ?? '',
                $incident['priority']
                    ?? '',
                $incident['status']
                    ?? '',
                $incident['responder_name']
                    ?? 'Unassigned',
                $incident['created_at']
                    ?? ''
            ]
        );
    }


    /*
     * Analytical summary appended after the incident records.
     */
    fputcsv($output, []);
    fputcsv($output, ['ANALYTICAL REPORT']);
    fputcsv($output, ['Reporting Period', $startDate . ' to ' . $endDate]);
    fputcsv($output, ['Total Incidents', $totalIncidents]);
    fputcsv($output, ['Average Incidents Per Day', $averageIncidentsPerDay]);
    fputcsv($output, ['Resolution Rate', $resolvedRate . '%']);
    fputcsv($output, ['Pending / Reported Rate', $pendingRate . '%']);
    fputcsv($output, ['High / Critical Rate', $highCriticalRate . '%']);
    fputcsv($output, ['Assignment Rate', $assignmentRate . '%']);
    fputcsv($output, ['Unassigned Rate', $unassignedRate . '%']);
    fputcsv($output, ['Most Common Status', $topStatus]);
    fputcsv($output, ['Most Common Priority', $topPriority]);
    fputcsv($output, ['Busiest Responder', $topResponder]);
    fputcsv(
        $output,
        [
            'Peak Incident Day',
            $peakDay
                ? date('F d, Y', strtotime($peakDay))
                : 'No data'
        ]
    );
    fputcsv($output, []);
    fputcsv($output, ['KEY FINDINGS']);

    foreach ($analyticalFindings as $finding) {
        fputcsv($output, [$finding]);
    }

    fclose(
        $output
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/


?>


<main class="admin-reports-page">

    <!-- ============================================================
         PAGE HEADER
         ============================================================ -->

    <section class="page-header report-page-header">

        <div class="page-header-content">

            <div>

                <span class="page-eyebrow">
                    SMERT ADMINISTRATION
                </span>

                <h1>
                    Incident Reports
                </h1>

                <p>
                    Generate and review emergency incident
                    reports and response statistics.
                </p>

            </div>


            <div class="page-header-actions">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="window.print()"
                >
                    Print Report
                </button>


                <?php

                $exportParams = [
                    'export' => 'csv',
                    'search' => $search,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => $statusFilter,
                    'priority' => $priorityFilter,
                    'responder_id' => $responderFilter
                ];

                ?>

                <a
                    href="reports.php?<?= e(
                        http_build_query(
                            $exportParams
                        )
                    ) ?>"
                    class="btn btn-primary"
                >
                    Export CSV
                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         REPORT FILTERS
         ============================================================ -->

    <section class="dashboard-panel report-filter-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    REPORT FILTERS
                </span>

                <h2>
                    Generate Report
                </h2>

            </div>

        </div>


        <form
            method="GET"
            action="reports.php"
            class="report-filter-form"
        >

            <div class="filter-group filter-search">

                <label for="reportSearch">
                    Search
                </label>

                <input
                    type="search"
                    id="reportSearch"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Title, location, description, responder..."
                >

            </div>


            <div class="filter-group">

                <label for="startDate">
                    From
                </label>

                <input
                    type="date"
                    id="startDate"
                    name="start_date"
                    value="<?= e($startDate) ?>"
                >

            </div>


            <div class="filter-group">

                <label for="endDate">
                    To
                </label>

                <input
                    type="date"
                    id="endDate"
                    name="end_date"
                    value="<?= e($endDate) ?>"
                >

            </div>


            <div class="filter-group">

                <label for="reportStatus">
                    Status
                </label>

                <select
                    id="reportStatus"
                    name="status"
                >

                    <option value="">
                        All Statuses
                    </option>

                    <?php foreach (
                        $allowedStatuses
                        as $status
                    ): ?>

                        <option
                            value="<?= e($status) ?>"
                            <?= $statusFilter ===
                                $status
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e(
                                ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $status
                                    )
                                )
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="filter-group">

                <label for="reportPriority">
                    Priority
                </label>

                <select
                    id="reportPriority"
                    name="priority"
                >

                    <option value="">
                        All Priorities
                    </option>

                    <?php foreach (
                        $allowedPriorities
                        as $priority
                    ): ?>

                        <option
                            value="<?= e($priority) ?>"
                            <?= $priorityFilter ===
                                $priority
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e(
                                ucfirst(
                                    $priority
                                )
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="filter-group">

                <label for="reportResponder">
                    Responder
                </label>

                <select
                    id="reportResponder"
                    name="responder_id"
                >

                    <option value="">
                        All Responders
                    </option>

                    <option
                        value="-1"
                        <?= $responderFilter === -1
                            ? 'selected'
                            : '' ?>
                    >
                        Unassigned
                    </option>

                    <?php foreach (
                        $responders
                        as $responder
                    ): ?>

                        <option
                            value="<?= e(
                                $responder['id']
                            ) ?>"
                            <?= $responderFilter ===
                                (int) $responder['id']
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e(
                                $responder['name']
                                ?? $responder['username']
                                ?? 'Responder'
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="filter-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Generate
                </button>


                <a
                    href="reports.php"
                    class="btn btn-secondary"
                >
                    Reset
                </a>

            </div>

        </form>

    </section>


    <!-- ============================================================
         REPORT PERIOD
         ============================================================ -->

    <section class="report-period">

        <span>
            Report period
        </span>

        <strong>
            <?= e(
                date(
                    'F d, Y',
                    strtotime($startDate)
                )
            ) ?>

            —

            <?= e(
                date(
                    'F d, Y',
                    strtotime($endDate)
                )
            ) ?>
        </strong>

    </section>


    <!-- ============================================================
         STATISTICS
         ============================================================ -->

    <section class="report-statistics">

        <div class="stat-card">

            <div class="stat-card-icon">
                !
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Total Incidents
                </span>

                <strong class="stat-value">
                    <?= e($totalIncidents) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                !
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Pending
                </span>

                <strong class="stat-value">
                    <?= e($pendingCount) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                ↻
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Active
                </span>

                <strong class="stat-value">
                    <?= e($activeCount) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                ✓
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Resolved
                </span>

                <strong class="stat-value">
                    <?= e($resolvedCount) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                !
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    High / Critical
                </span>

                <strong class="stat-value">
                    <?= e($highPriorityCount) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                %
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Resolution Rate
                </span>

                <strong class="stat-value">
                    <?= e($responseRate) ?>%
                </strong>

            </div>

        </div>

    </section>


    <!-- ============================================================
         SUMMARY GRID
         ============================================================ -->

    <section class="report-summary-grid">

        <!-- STATUS SUMMARY -->

        <div class="dashboard-panel report-summary-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        STATUS
                    </span>

                    <h2>
                        Incident Status
                    </h2>

                </div>

            </div>


            <div class="report-summary-list">

                <?php if (
                    empty(
                        $statusSummary
                    )
                ): ?>

                    <div class="empty-state">

                        <h3>
                            No data
                        </h3>

                        <p>
                            No incidents match
                            the selected filters.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach (
                        $statusSummary
                        as $summary
                    ): ?>

                        <?php

                        $summaryStatus =
                            strtolower(
                                $summary['status']
                                ?? 'unknown'
                            );

                        $statusClass =
                            'status-default';

                        if (
                            in_array(
                                $summaryStatus,
                                [
                                    'pending',
                                    'reported'
                                ],
                                true
                            )
                        ) {
                            $statusClass =
                                'status-pending';

                        } elseif (
                            in_array(
                                $summaryStatus,
                                [
                                    'assigned',
                                    'responding',
                                    'in_progress'
                                ],
                                true
                            )
                        ) {
                            $statusClass =
                                'status-active';

                        } elseif (
                            in_array(
                                $summaryStatus,
                                [
                                    'resolved',
                                    'closed'
                                ],
                                true
                            )
                        ) {
                            $statusClass =
                                'status-resolved';

                        } elseif (
                            $summaryStatus ===
                            'cancelled'
                        ) {
                            $statusClass =
                                'status-cancelled';
                        }

                        ?>

                        <div class="report-summary-row">

                            <span
                                class="status-badge <?= e(
                                    $statusClass
                                ) ?>"
                            >
                                <?= e(
                                    ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $summaryStatus
                                        )
                                    )
                                ) ?>
                            </span>


                            <strong>
                                <?= e(
                                    $summary['total']
                                    ?? 0
                                ) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>


        <!-- PRIORITY SUMMARY -->

        <div class="dashboard-panel report-summary-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        PRIORITY
                    </span>

                    <h2>
                        Incident Priority
                    </h2>

                </div>

            </div>


            <div class="report-summary-list">

                <?php if (
                    empty(
                        $prioritySummary
                    )
                ): ?>

                    <div class="empty-state">

                        <h3>
                            No data
                        </h3>

                        <p>
                            No incidents match
                            the selected filters.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach (
                        $prioritySummary
                        as $summary
                    ): ?>

                        <?php

                        $summaryPriority =
                            strtolower(
                                $summary['priority']
                                ?? 'unknown'
                            );

                        $priorityClass =
                            'priority-default';

                        if (
                            $summaryPriority ===
                            'critical'
                        ) {
                            $priorityClass =
                                'priority-critical';

                        } elseif (
                            $summaryPriority ===
                            'high'
                        ) {
                            $priorityClass =
                                'priority-high';

                        } elseif (
                            $summaryPriority ===
                            'medium'
                        ) {
                            $priorityClass =
                                'priority-medium';

                        } elseif (
                            $summaryPriority ===
                            'low'
                        ) {
                            $priorityClass =
                                'priority-low';
                        }

                        ?>

                        <div class="report-summary-row">

                            <span
                                class="priority-badge <?= e(
                                    $priorityClass
                                ) ?>"
                            >
                                <?= e(
                                    ucfirst(
                                        $summaryPriority
                                    )
                                ) ?>
                            </span>


                            <strong>
                                <?= e(
                                    $summary['total']
                                    ?? 0
                                ) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>


        <!-- UNASSIGNED -->

        <div class="dashboard-panel report-summary-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        RESPONSE
                    </span>

                    <h2>
                        Assignment
                    </h2>

                </div>

            </div>


            <div class="assignment-summary">

                <div class="assignment-summary-item">

                    <span>
                        Assigned
                    </span>

                    <strong>
                        <?= e(
                            $totalIncidents -
                            $unassignedCount
                        ) ?>
                    </strong>

                </div>


                <div class="assignment-summary-item">

                    <span>
                        Unassigned
                    </span>

                    <strong>
                        <?= e(
                            $unassignedCount
                        ) ?>
                    </strong>

                </div>

            </div>

        </div>

    </section>


    <!-- ============================================================
         RESPONDER PERFORMANCE
         ============================================================ -->


    <!-- ============================================================
         ANALYTICAL REPORT
         ============================================================ -->

    <section class="analytical-report-section">

        <div class="dashboard-panel analytical-panel">

            <div class="panel-header analytical-header">

                <div>
                    <span class="panel-eyebrow">
                        ANALYTICAL REPORT
                    </span>

                    <h2>
                        Incident Analysis &amp; Findings
                    </h2>

                    <p class="analytical-subtitle">
                        A data-driven interpretation of the selected
                        reporting period and filters.
                    </p>
                </div>

                <div class="analysis-period-badge">
                    <?= e($reportDays) ?> day<?= $reportDays === 1 ? '' : 's' ?>
                </div>

            </div>


            <div class="analysis-metric-grid">

                <div class="analysis-metric">
                    <span>Average Incidents / Day</span>
                    <strong><?= e(number_format($averageIncidentsPerDay, 1)) ?></strong>
                    <small><?= e($totalIncidents) ?> total incident(s)</small>
                </div>

                <div class="analysis-metric">
                    <span>Resolution Rate</span>
                    <strong><?= e(number_format($resolvedRate, 1)) ?>%</strong>
                    <small><?= e($resolvedCount) ?> resolved / closed</small>
                </div>

                <div class="analysis-metric">
                    <span>Pending / Reported Rate</span>
                    <strong><?= e(number_format($pendingRate, 1)) ?>%</strong>
                    <small><?= e($pendingCount) ?> incident(s)</small>
                </div>

                <div class="analysis-metric">
                    <span>High / Critical Rate</span>
                    <strong><?= e(number_format($highCriticalRate, 1)) ?>%</strong>
                    <small><?= e($highPriorityCount) ?> high / critical</small>
                </div>

                <div class="analysis-metric">
                    <span>Assignment Rate</span>
                    <strong><?= e(number_format($assignmentRate, 1)) ?>%</strong>
                    <small><?= e($assignedCount) ?> assigned</small>
                </div>

                <div class="analysis-metric">
                    <span>Unassigned Rate</span>
                    <strong><?= e(number_format($unassignedRate, 1)) ?>%</strong>
                    <small><?= e($unassignedCount) ?> unassigned</small>
                </div>

            </div>


            <div class="analysis-overview-grid">

                <div class="analysis-highlight">

                    <span class="analysis-highlight-label">
                        Most Common Status
                    </span>

                    <strong>
                        <?= e($topStatus) ?>
                    </strong>

                    <small>
                        <?= e($topStatusCount) ?> incident(s)
                    </small>

                </div>


                <div class="analysis-highlight">

                    <span class="analysis-highlight-label">
                        Most Common Priority
                    </span>

                    <strong>
                        <?= e($topPriority) ?>
                    </strong>

                    <small>
                        <?= e($topPriorityCount) ?> incident(s)
                    </small>

                </div>


                <div class="analysis-highlight">

                    <span class="analysis-highlight-label">
                        Busiest Responder
                    </span>

                    <strong>
                        <?= e($topResponder) ?>
                    </strong>

                    <small>
                        <?= e($topResponderCount) ?> incident(s)
                    </small>

                </div>


                <div class="analysis-highlight">

                    <span class="analysis-highlight-label">
                        Peak Incident Day
                    </span>

                    <strong>
                        <?= $peakDay
                            ? e(date('M d, Y', strtotime($peakDay)))
                            : 'No data'
                        ?>
                    </strong>

                    <small>
                        <?= e($peakDayCount) ?> incident(s)
                    </small>

                </div>

            </div>


            <!-- ============================================================
                 GRAPHICAL ANALYSIS
                 ============================================================ -->

            <div class="analysis-graphs">

                <div class="analysis-graph-card analysis-graph-wide">
                    <div class="analysis-graph-header">
                        <div>
                            <span class="panel-eyebrow">INCIDENT TREND</span>
                            <h3>Daily Incident Volume</h3>
                        </div>
                        <span class="analysis-graph-note">Selected reporting period</span>
                    </div>
                    <div class="analysis-chart-wrap analysis-chart-line">
                        <canvas id="incidentTrendChart"></canvas>
                    </div>
                </div>

                <div class="analysis-graph-card">
                    <div class="analysis-graph-header">
                        <div>
                            <span class="panel-eyebrow">STATUS</span>
                            <h3>Status Distribution</h3>
                        </div>
                    </div>
                    <div class="analysis-chart-wrap analysis-chart-doughnut">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <div class="analysis-graph-card">
                    <div class="analysis-graph-header">
                        <div>
                            <span class="panel-eyebrow">PRIORITY</span>
                            <h3>Priority Distribution</h3>
                        </div>
                    </div>
                    <div class="analysis-chart-wrap analysis-chart-bar">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>

                <div class="analysis-graph-card analysis-graph-wide">
                    <div class="analysis-graph-header">
                        <div>
                            <span class="panel-eyebrow">RESPONDER WORKLOAD</span>
                            <h3>Incidents Handled by Responder</h3>
                        </div>
                        <span class="analysis-graph-note">Assigned incidents in the selected report</span>
                    </div>
                    <div class="analysis-chart-wrap analysis-chart-responder">
                        <canvas id="responderChart"></canvas>
                    </div>
                </div>

            </div>

            <div class="analysis-findings">

                <div class="analysis-findings-header">
                    <span class="panel-eyebrow">
                        INTERPRETATION
                    </span>

                    <h3>
                        Key Findings
                    </h3>
                </div>


                <?php if (!empty($analyticalFindings)): ?>

                    <ol class="analysis-findings-list">

                        <?php foreach (
                            $analyticalFindings
                            as $findingIndex => $finding
                        ): ?>

                            <li>
                                <span class="finding-number">
                                    <?= e($findingIndex + 1) ?>
                                </span>

                                <p>
                                    <?= e($finding) ?>
                                </p>
                            </li>

                        <?php endforeach; ?>

                    </ol>

                <?php endif; ?>

            </div>


            <div class="analysis-distribution">

                <div class="analysis-distribution-column">

                    <div class="analysis-findings-header">
                        <span class="panel-eyebrow">
                            STATUS DISTRIBUTION
                        </span>
                        <h3>Incident Status</h3>
                    </div>

                    <?php if (!empty($statusSummary)): ?>

                        <div class="analysis-bars">

                            <?php foreach ($statusSummary as $summary): ?>

                                <?php
                                $barValue = (int) ($summary['total'] ?? 0);
                                $barPercent =
                                    $totalIncidents > 0
                                        ? ($barValue / $totalIncidents) * 100
                                        : 0;
                                ?>

                                <div class="analysis-bar-row">

                                    <div class="analysis-bar-label">
                                        <span>
                                            <?= e(
                                                ucfirst(
                                                    str_replace(
                                                        '_',
                                                        ' ',
                                                        strtolower(
                                                            (string) (
                                                                $summary['status']
                                                                ?? 'Unknown'
                                                            )
                                                        )
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                        <strong>
                                            <?= e($barValue) ?>
                                        </strong>
                                    </div>

                                    <div class="analysis-bar-track">
                                        <span
                                            style="width: <?= e(
                                                number_format(
                                                    min(100, $barPercent),
                                                    2,
                                                    '.',
                                                    ''
                                                )
                                            ) ?>%;"
                                        ></span>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="analysis-no-data">
                            No status data is available.
                        </p>

                    <?php endif; ?>

                </div>


                <div class="analysis-distribution-column">

                    <div class="analysis-findings-header">
                        <span class="panel-eyebrow">
                            PRIORITY DISTRIBUTION
                        </span>
                        <h3>Incident Priority</h3>
                    </div>

                    <?php if (!empty($prioritySummary)): ?>

                        <div class="analysis-bars">

                            <?php foreach ($prioritySummary as $summary): ?>

                                <?php
                                $barValue = (int) ($summary['total'] ?? 0);
                                $barPercent =
                                    $totalIncidents > 0
                                        ? ($barValue / $totalIncidents) * 100
                                        : 0;
                                ?>

                                <div class="analysis-bar-row">

                                    <div class="analysis-bar-label">
                                        <span>
                                            <?= e(
                                                ucfirst(
                                                    strtolower(
                                                        (string) (
                                                            $summary['priority']
                                                            ?? 'Unknown'
                                                        )
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                        <strong>
                                            <?= e($barValue) ?>
                                        </strong>
                                    </div>

                                    <div class="analysis-bar-track">
                                        <span
                                            style="width: <?= e(
                                                number_format(
                                                    min(100, $barPercent),
                                                    2,
                                                    '.',
                                                    ''
                                                )
                                            ) ?>%;"
                                        ></span>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="analysis-no-data">
                            No priority data is available.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <style>
        .analytical-report-section {
            margin: 28px 0;
        }

        .analytical-panel {
            overflow: hidden;
        }

        .analytical-header {
            align-items: flex-start;
            gap: 20px;
        }

        .analytical-subtitle {
            margin: 6px 0 0;
            opacity: .72;
            max-width: 760px;
        }

        .analysis-period-badge {
            white-space: nowrap;
            border: 1px solid rgba(220, 38, 38, .18);
            background: rgba(220, 38, 38, .08);
            color: #b91c1c;
            border-radius: 999px;
            padding: 8px 13px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .04em;
        }

        .analysis-metric-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 14px;
            margin-top: 22px;
        }

        .analysis-metric {
            min-width: 0;
            padding: 18px;
            border: 1px solid rgba(0, 0, 0, .07);
            border-radius: 16px;
            background: rgba(255, 255, 255, .72);
        }

        .analysis-metric span,
        .analysis-metric small {
            display: block;
        }

        .analysis-metric span {
            font-size: 12px;
            font-weight: 750;
            opacity: .68;
            margin-bottom: 8px;
        }

        .analysis-metric strong {
            display: block;
            font-size: 26px;
            line-height: 1.1;
            margin-bottom: 6px;
        }

        .analysis-metric small {
            font-size: 11px;
            opacity: .6;
        }

        .analysis-overview-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-top: 14px;
        }

        .analysis-highlight {
            padding: 17px;
            border-radius: 16px;
            background: rgba(0, 0, 0, .025);
            border: 1px solid rgba(0, 0, 0, .06);
        }

        .analysis-highlight-label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            opacity: .6;
            margin-bottom: 8px;
        }

        .analysis-highlight strong {
            display: block;
            font-size: 17px;
            margin-bottom: 4px;
            overflow-wrap: anywhere;
        }

        .analysis-highlight small {
            opacity: .62;
        }

        .analysis-findings {
            margin-top: 20px;
            padding: 20px;
            border-radius: 18px;
            background: rgba(220, 38, 38, .045);
            border: 1px solid rgba(220, 38, 38, .10);
        }

        .analysis-findings-header .panel-eyebrow {
            display: block;
            font-size: 10px;
            font-weight: 850;
            letter-spacing: .08em;
            opacity: .65;
        }

        .analysis-findings-header h3 {
            margin: 4px 0 0;
        }

        .analysis-findings-list {
            list-style: none;
            margin: 16px 0 0;
            padding: 0;
            display: grid;
            gap: 11px;
        }

        .analysis-findings-list li {
            display: grid;
            grid-template-columns: 30px minmax(0, 1fr);
            gap: 10px;
            align-items: start;
        }

        .analysis-findings-list p {
            margin: 4px 0 0;
            line-height: 1.6;
        }

        .finding-number {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #dc2626;
            color: #fff;
            font-size: 12px;
            font-weight: 800;
        }

        .analysis-distribution {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-top: 20px;
        }

        .analysis-distribution-column {
            padding: 20px;
            border: 1px solid rgba(0, 0, 0, .07);
            border-radius: 18px;
        }

        .analysis-bars {
            display: grid;
            gap: 14px;
            margin-top: 18px;
        }

        .analysis-bar-label {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .analysis-bar-track {
            width: 100%;
            height: 8px;
            overflow: hidden;
            border-radius: 99px;
            background: rgba(0, 0, 0, .08);
        }

        .analysis-bar-track span {
            display: block;
            height: 100%;
            min-width: 2px;
            border-radius: inherit;
            background: #dc2626;
        }

        .analysis-no-data {
            margin: 18px 0 0;
            opacity: .62;
        }

        .analysis-graphs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-top: 22px;
        }

        .analysis-graph-card {
            min-width: 0;
            padding: 22px;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.06);
        }

        .analysis-graph-wide {
            grid-column: 1 / -1;
        }

        .analysis-graph-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .analysis-graph-header h3 {
            margin: 5px 0 0;
            font-size: 1.05rem;
            font-weight: 800;
        }

        .analysis-graph-note {
            color: #64748b;
            font-size: 0.78rem;
            text-align: right;
        }

        .analysis-chart-wrap {
            position: relative;
            width: 100%;
        }

        .analysis-chart-line { height: 320px; }
        .analysis-chart-doughnut { height: 300px; }
        .analysis-chart-bar { height: 300px; }
        .analysis-chart-responder { height: 340px; }

        .analysis-chart-wrap canvas {
            width: 100% !important;
            height: 100% !important;
        }

        @media (max-width: 1200px) {
            .analysis-metric-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .analysis-overview-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .analysis-graphs {
                grid-template-columns: 1fr;
            }

            .analysis-graph-wide {
                grid-column: auto;
            }

            .analysis-graph-header {
                flex-direction: column;
            }

            .analysis-graph-note {
                text-align: left;
            }

            .analysis-chart-line { height: 260px; }
            .analysis-chart-doughnut { height: 270px; }
            .analysis-chart-bar { height: 270px; }
            .analysis-chart-responder { height: 300px; }

            .analysis-metric-grid,
            .analysis-overview-grid,
            .analysis-distribution {
                grid-template-columns: 1fr;
            }

            .analytical-header {
                flex-direction: column;
            }

            .analysis-period-badge {
                align-self: flex-start;
            }

            .analysis-metric strong {
                font-size: 23px;
            }
        }

        @media print {
            .analysis-graphs {
                grid-template-columns: 1fr 1fr;
                break-inside: avoid;
            }

            .analysis-graph-wide {
                grid-column: 1 / -1;
            }

            .analysis-graph-card {
                box-shadow: none;
                border: 1px solid #d1d5db;
            }

            .analytical-report-section {
                break-inside: avoid;
            }

            .analysis-metric-grid,
            .analysis-overview-grid,
            .analysis-distribution {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .analysis-findings {
                background: #fff !important;
            }
        }
    </style>


    <section class="dashboard-panel responder-report-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    RESPONSE TEAM
                </span>

                <h2>
                    Responder Activity
                </h2>

            </div>

        </div>


        <div class="table-responsive">

            <table class="data-table responder-report-table">

                <thead>

                    <tr>

                        <th>
                            Responder
                        </th>

                        <th>
                            Total Incidents
                        </th>

                        <th>
                            Active
                        </th>

                        <th>
                            Resolved
                        </th>

                        <th>
                            Resolution Rate
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (
                        empty(
                            $responderSummary
                        )
                    ): ?>

                        <tr>

                            <td
                                colspan="5"
                                class="table-empty"
                            >

                                <div class="empty-state">

                                    <h3>
                                        No responder activity
                                    </h3>

                                    <p>
                                        No responder incidents
                                        match the selected period.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach (
                            $responderSummary
                            as $responder
                        ): ?>

                            <?php

                            $responderTotal =
                                (int) (
                                    $responder[
                                        'total_incidents'
                                    ]
                                    ?? 0
                                );

                            $responderResolved =
                                (int) (
                                    $responder[
                                        'resolved_incidents'
                                    ]
                                    ?? 0
                                );

                            $responderActive =
                                (int) (
                                    $responder[
                                        'active_incidents'
                                    ]
                                    ?? 0
                                );

                            $responderRate = 0;

                            if (
                                $responderTotal > 0
                            ) {

                                $responderRate =
                                    round(
                                        (
                                            $responderResolved /
                                            $responderTotal
                                        ) * 100,
                                        1
                                    );
                            }

                            ?>

                            <tr>

                                <td
                                    data-label="Responder"
                                    class="user-information"
                                >

                                    <div class="user-avatar">

                                        <?= e(
                                            strtoupper(
                                                substr(
                                                    $responder[
                                                        'name'
                                                    ]
                                                    ?? 'R',
                                                    0,
                                                    1
                                                )
                                            )
                                        ) ?>

                                    </div>


                                    <div class="user-name-block">

                                        <strong>
                                            <?= e(
                                                $responder[
                                                    'name'
                                                ]
                                                ?? 'Responder'
                                            ) ?>
                                        </strong>

                                        <span>
                                            <?= e(
                                                $responder[
                                                    'username'
                                                ]
                                                ?? ''
                                            ) ?>
                                        </span>

                                    </div>

                                </td>


                                <td
                                    data-label="Total Incidents"
                                >
                                    <?= e(
                                        $responderTotal
                                    ) ?>
                                </td>


                                <td
                                    data-label="Active"
                                >
                                    <?= e(
                                        $responderActive
                                    ) ?>
                                </td>


                                <td
                                    data-label="Resolved"
                                >
                                    <?= e(
                                        $responderResolved
                                    ) ?>
                                </td>


                                <td
                                    data-label="Resolution Rate"
                                >

                                    <strong>
                                        <?= e(
                                            $responderRate
                                        ) ?>%
                                    </strong>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- ============================================================
         DETAILED INCIDENT REPORT
         ============================================================ -->

    <section class="dashboard-panel detailed-report-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    DETAILED REPORT
                </span>

                <h2>
                    Incident Records
                </h2>

            </div>


            <span class="panel-count">
                <?= e(
                    count($incidents)
                ) ?>
                record(s)
            </span>

        </div>


        <div class="table-responsive">

            <table class="data-table detailed-report-table">

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Incident
                        </th>

                        <th>
                            Location
                        </th>

                        <th>
                            Priority
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Responder
                        </th>

                        <th>
                            Reported
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (
                        empty(
                            $incidents
                        )
                    ): ?>

                        <tr>

                            <td
                                colspan="7"
                                class="table-empty"
                            >

                                <div class="empty-state">

                                    <div class="empty-state-icon">
                                        ✓
                                    </div>

                                    <h3>
                                        No incidents found
                                    </h3>

                                    <p>
                                        No records match
                                        your selected filters.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach (
                            $incidents
                            as $incident
                        ): ?>

                            <?php

                            $incidentStatus =
                                strtolower(
                                    trim(
                                        $incident[
                                            'status'
                                        ]
                                        ?? 'pending'
                                    )
                                );

                            $incidentPriority =
                                strtolower(
                                    trim(
                                        $incident[
                                            'priority'
                                        ]
                                        ?? 'medium'
                                    )
                                );


                            $statusClass =
                                'status-default';

                            if (
                                in_array(
                                    $incidentStatus,
                                    [
                                        'pending',
                                        'reported'
                                    ],
                                    true
                                )
                            ) {

                                $statusClass =
                                    'status-pending';

                            } elseif (
                                in_array(
                                    $incidentStatus,
                                    [
                                        'assigned',
                                        'responding',
                                        'in_progress'
                                    ],
                                    true
                                )
                            ) {

                                $statusClass =
                                    'status-active';

                            } elseif (
                                in_array(
                                    $incidentStatus,
                                    [
                                        'resolved',
                                        'closed'
                                    ],
                                    true
                                )
                            ) {

                                $statusClass =
                                    'status-resolved';

                            } elseif (
                                $incidentStatus ===
                                'cancelled'
                            ) {

                                $statusClass =
                                    'status-cancelled';
                            }


                            $priorityClass =
                                'priority-default';

                            if (
                                $incidentPriority ===
                                'critical'
                            ) {

                                $priorityClass =
                                    'priority-critical';

                            } elseif (
                                $incidentPriority ===
                                'high'
                            ) {

                                $priorityClass =
                                    'priority-high';

                            } elseif (
                                $incidentPriority ===
                                'medium'
                            ) {

                                $priorityClass =
                                    'priority-medium';

                            } elseif (
                                $incidentPriority ===
                                'low'
                            ) {

                                $priorityClass =
                                    'priority-low';
                            }


                            $responderName =
                                $incident[
                                    'responder_name'
                                ]
                                ?? $incident[
                                    'responder_username'
                                ]
                                ?? 'Unassigned';

                            ?>

                            <tr>

                                <td
                                    data-label="ID"
                                >
                                    #<?= e(
                                        $incident[
                                            'id'
                                        ]
                                        ?? 0
                                    ) ?>
                                </td>


                                <td
                                    data-label="Incident"
                                    class="incident-information"
                                >

                                    <strong>
                                        <?= e(
                                            $incident[
                                                'title'
                                            ]
                                            ?? 'Emergency Incident'
                                        ) ?>
                                    </strong>

                                </td>


                                <td
                                    data-label="Location"
                                >
                                    <?= e(
                                        $incident[
                                            'location'
                                        ]
                                        ?? 'Unknown'
                                    ) ?>
                                </td>


                                <td
                                    data-label="Priority"
                                >

                                    <span
                                        class="priority-badge <?= e(
                                            $priorityClass
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucfirst(
                                                $incidentPriority
                                            )
                                        ) ?>
                                    </span>

                                </td>


                                <td
                                    data-label="Status"
                                >

                                    <span
                                        class="status-badge <?= e(
                                            $statusClass
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucfirst(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $incidentStatus
                                                )
                                            )
                                        ) ?>
                                    </span>

                                </td>


                                <td
                                    data-label="Responder"
                                >
                                    <?= e(
                                        $responderName
                                    ) ?>
                                </td>


                                <td
                                    data-label="Reported"
                                >

                                    <?php if (
                                        !empty(
                                            $incident[
                                                'created_at'
                                            ]
                                        )
                                    ): ?>

                                        <time>

                                            <?= e(
                                                date(
                                                    'M d, Y',
                                                    strtotime(
                                                        $incident[
                                                            'created_at'
                                                        ]
                                                    )
                                                )
                                            ) ?>

                                            <small>

                                                <?= e(
                                                    date(
                                                        'h:i A',
                                                        strtotime(
                                                            $incident[
                                                                'created_at'
                                                            ]
                                                        )
                                                    )
                                                ) ?>

                                            </small>

                                        </time>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- ============================================================
         REPORT FOOTER
         ============================================================ -->

    <section class="report-footer">

        <div>

            <span>
                Generated
            </span>

            <strong>
                <?= e(
                    date(
                        'F d, Y h:i A'
                    )
                ) ?>
            </strong>

        </div>


        <div>

            <span>
                Generated by
            </span>

            <strong>
                <?= e(
                    $_SESSION['name']
                    ?? $_SESSION['username']
                    ?? 'Administrator'
                ) ?>
            </strong>

        </div>


        <div>

            <span>
                SMERT
            </span>

            <strong>
                Emergency Response Management System
            </strong>

        </div>

    </section>

</main>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
/*
|--------------------------------------------------------------------------
| ANALYTICAL REPORT CHARTS
|--------------------------------------------------------------------------
*/

document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        console.warn('Chart.js could not be loaded.');
        return;
    }

    const statusData = <?= json_encode(array_map(function ($row) {
        return [
            'label' => ucwords(str_replace('_', ' ', strtolower((string) ($row['status'] ?? 'Unknown')))),
            'value' => (int) ($row['total'] ?? 0)
        ];
    }, $statusSummary), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const priorityData = <?= json_encode(array_map(function ($row) {
        return [
            'label' => ucfirst(strtolower((string) ($row['priority'] ?? 'Unknown'))),
            'value' => (int) ($row['total'] ?? 0)
        ];
    }, $prioritySummary), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const trendData = <?= json_encode(array_map(function ($row) {
        $date = (string) ($row['incident_date'] ?? '');
        return [
            'label' => $date !== '' ? date('M d', strtotime($date)) : 'Unknown',
            'fullLabel' => $date !== '' ? date('M d, Y', strtotime($date)) : 'Unknown date',
            'value' => (int) ($row['total'] ?? 0)
        ];
    }, array_reverse($dailyAnalysis)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const responderData = <?= json_encode(array_map(function ($row) {
        return [
            'label' => (string) ($row['name'] ?? $row['username'] ?? 'Responder'),
            'value' => (int) ($row['total_incidents'] ?? 0)
        ];
    }, $responderSummary), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const commonPlugins = {
        legend: {
            labels: {
                usePointStyle: true,
                padding: 16,
                font: { size: 12 }
            }
        }
    };

    const commonScaleGrid = { color: 'rgba(148, 163, 184, 0.18)' };

    const trendCanvas = document.getElementById('incidentTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendData.map(item => item.label),
                datasets: [{
                    label: 'Incidents',
                    data: trendData.map(item => item.value),
                    borderWidth: 3,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    ...commonPlugins,
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                return trendData[items[0].dataIndex]?.fullLabel || '';
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: commonScaleGrid },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusData.map(item => item.label),
                datasets: [{
                    data: statusData.map(item => item.value),
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    ...commonPlugins,
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    const priorityCanvas = document.getElementById('priorityChart');
    if (priorityCanvas) {
        new Chart(priorityCanvas, {
            type: 'bar',
            data: {
                labels: priorityData.map(item => item.label),
                datasets: [{
                    label: 'Incidents',
                    data: priorityData.map(item => item.value),
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { ...commonPlugins, legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: commonScaleGrid },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const responderCanvas = document.getElementById('responderChart');
    if (responderCanvas) {
        new Chart(responderCanvas, {
            type: 'bar',
            data: {
                labels: responderData.map(item => item.label),
                datasets: [{
                    label: 'Assigned Incidents',
                    data: responderData.map(item => item.value),
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { ...commonPlugins, legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: commonScaleGrid },
                    y: { grid: { display: false } }
                }
            }
        });
    }
});
</script>

<script>
/*
|--------------------------------------------------------------------------
| REPORT DATE VALIDATION
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const startDate =
            document.getElementById(
                'startDate'
            );

        const endDate =
            document.getElementById(
                'endDate'
            );


        if (
            !startDate ||
            !endDate
        ) {
            return;
        }


        startDate.addEventListener(
            'change',
            function () {

                if (
                    endDate.value &&
                    startDate.value >
                    endDate.value
                ) {

                    endDate.value =
                        startDate.value;
                }

            }
        );


        endDate.addEventListener(
            'change',
            function () {

                if (
                    startDate.value &&
                    endDate.value <
                    startDate.value
                ) {

                    startDate.value =
                        endDate.value;
                }

            }
        );

    }
);
</script>


<?php
require_once __DIR__ . '/../includes/footer.php';
?>