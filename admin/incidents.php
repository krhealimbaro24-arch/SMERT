<?php

// Display emergency incident timestamps in Philippine Standard Time (UTC+08:00).
date_default_timezone_set('Asia/Manila');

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
| DATABASE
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


// Match dashboard.php: keep MySQL TIMESTAMP operations in Philippine time.
try {
    if ($dbType === 'pdo' && $db instanceof PDO) {
        $db->exec("SET time_zone = '+08:00'");
    } elseif ($dbType === 'mysqli' && $db instanceof mysqli) {
        $db->query("SET time_zone = '+08:00'");
    }
} catch (Throwable $e) {
    error_log('SMERT Incidents Timezone Error: ' . $e->getMessage());
}


/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function redirectToIncidents($params = [])
{
    $url = 'incidents.php';

    if (!empty($params)) {

        $url .= '?' . http_build_query($params);
    }

    header('Location: ' . $url);
    exit;
}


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

            $stmt->bind_param($types, ...$params);
        }


        $stmt->execute();

        return $stmt;

    } catch (Throwable $e) {

        return false;
    }
}


function fetchAllRows($sql, $params = [])
{
    global $dbType;

    $stmt = executeQuery($sql, $params);

    if (!$stmt) {

        return [];
    }


    if ($dbType === 'pdo') {

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    $stmt = executeQuery($sql, $params);

    if (!$stmt) {

        return null;
    }


    if ($dbType === 'pdo') {

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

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
    $row = fetchOneRow($sql, $params);

    if (!$row) {

        return 0;
    }

    return (int) ($row['total'] ?? 0);
}


/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

$csrfToken = $_SESSION['csrf_token'];


/*
|--------------------------------------------------------------------------
| CURRENT ADMIN
|--------------------------------------------------------------------------
*/

$adminName =
    $_SESSION['name']
    ?? $_SESSION['username']
    ?? $_SESSION['full_name']
    ?? 'Administrator';


/*
|--------------------------------------------------------------------------
| HANDLE INCIDENT ACTIONS
|--------------------------------------------------------------------------
*/

$actionMessage = '';
$actionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';


    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $postedToken
        )
    ) {

        $actionError =
            'Invalid security token. Please try again.';

    } else {

        $action = $_POST['action'] ?? '';


        /*
        |--------------------------------------------------------------------------
        | UPDATE STATUS
        |--------------------------------------------------------------------------
        */

        if ($action === 'update_status') {

            $incidentId =
                (int) ($_POST['incident_id'] ?? 0);

            $status = strtolower(
                trim(
                    $_POST['status'] ?? ''
                )
            );


            $allowedStatuses = [
                'pending',
                'reported',
                'assigned',
                'responding',
                'in_progress',
                'closed',
                'cancelled'
            ];


            if ($incidentId <= 0) {

                $actionError =
                    'Invalid incident ID.';

            } elseif (
                !in_array(
                    $status,
                    $allowedStatuses,
                    true
                )
            ) {

                $actionError =
                    'Invalid incident status.';

            } else {

                $stmt = executeQuery(
                    "UPDATE incidents
                     SET status = ?
                     WHERE id = ?",
                    [
                        $status,
                        $incidentId
                    ]
                );


                if ($stmt) {

                    $actionMessage =
                        'Incident status updated successfully.';

                } else {

                    $actionError =
                        'Unable to update incident status.';
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | DELETE INCIDENT
        |--------------------------------------------------------------------------
        */

        if ($action === 'delete_incident') {

            $incidentId =
                (int) ($_POST['incident_id'] ?? 0);


            if ($incidentId <= 0) {

                $actionError =
                    'Invalid incident ID.';

            } else {

                $stmt = executeQuery(
                    "DELETE FROM incidents
                     WHERE id = ?",
                    [
                        $incidentId
                    ]
                );


                if ($stmt) {

                    $actionMessage =
                        'Incident deleted successfully.';

                } else {

                    $actionError =
                        'Unable to delete incident.';
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| SEARCH / FILTERS
|--------------------------------------------------------------------------
*/

$search = trim(
    $_GET['search'] ?? ''
);

$statusFilter = strtolower(
    trim(
        $_GET['status'] ?? ''
    )
);

$priorityFilter = strtolower(
    trim(
        $_GET['priority'] ?? ''
    )
);


/*
|--------------------------------------------------------------------------
| PAGINATION
|--------------------------------------------------------------------------
*/

$perPage = 10;

$page = max(
    1,
    (int) ($_GET['page'] ?? 1)
);


$where = [];
$params = [];


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

if ($search !== '') {

    $where[] = "(
        title LIKE ?
        OR description LIKE ?
        OR location LIKE ?
        OR emergency_keyword LIKE ?
    )";


    $searchValue =
        '%' . $search . '%';


    $params[] =
        $searchValue;

    $params[] =
        $searchValue;

    $params[] =
        $searchValue;

    $params[] =
        $searchValue;
}


/*
|--------------------------------------------------------------------------
| STATUS FILTER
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


if (
    $statusFilter !== '' &&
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
| PRIORITY FILTER
|--------------------------------------------------------------------------
*/

$allowedPriorities = [
    'low',
    'medium',
    'high',
    'critical'
];


if (
    $priorityFilter !== '' &&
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
| WHERE CLAUSE
|--------------------------------------------------------------------------
*/

$whereSql = '';

if (!empty($where)) {

    $whereSql =
        ' WHERE ' .
        implode(
            ' AND ',
            $where
        );
}


/*
|--------------------------------------------------------------------------
| TOTAL INCIDENT COUNT
|--------------------------------------------------------------------------
*/

$totalFilteredIncidents = getCount(
    "SELECT COUNT(*) AS total
     FROM incidents i
     $whereSql",
    $params
);


$totalPages = max(
    1,
    (int) ceil(
        $totalFilteredIncidents /
        $perPage
    )
);


if ($page > $totalPages) {

    $page = $totalPages;
}


$offset =
    ($page - 1) *
    $perPage;


/*
|--------------------------------------------------------------------------
| FETCH INCIDENTS
|--------------------------------------------------------------------------
*/

$incidentSql = "
    SELECT
        i.*,
        (SELECT rr.evidence_image FROM incident_resolution_requests rr
         WHERE rr.incident_id = i.id ORDER BY rr.id DESC LIMIT 1) AS resolution_evidence_image,
        (SELECT rr.request_status FROM incident_resolution_requests rr
         WHERE rr.incident_id = i.id ORDER BY rr.id DESC LIMIT 1) AS resolution_request_status,
        u.name AS responder_name,
        u.username AS responder_username
    FROM incidents i
    LEFT JOIN users u
        ON u.id = i.responder_id
    $whereSql
    ORDER BY i.created_at DESC
    LIMIT $perPage OFFSET $offset
";


$incidents = fetchAllRows(
    $incidentSql,
    $params
);


/*
|--------------------------------------------------------------------------
| CANTILAN INCIDENT MAP DATA
|--------------------------------------------------------------------------
| Only the official Cantilan barangay values used by the Facebook
| detector are allowed on the map. This keeps the Google Map Cantilan-only.
*/

$cantilanBarangays = [
    'Bugsukan',
    'Buntalid',
    'Cabangahan',
    'Cabas-an',
    'Calagdaan',
    'Consuelo',
    'General Island',
    'Lininti-an (Poblacion)',
    'Lobo',
    'Magasang',
    'Magosilom (Poblacion)',
    'Pag-Antayan',
    'Palasao',
    'Parang',
    'San Pedro',
    'Tapi',
    'Tigabong'
];

$cantilanLookup = [];
foreach ($cantilanBarangays as $barangayName) {
    $cantilanLookup[mb_strtolower($barangayName, 'UTF-8')] = $barangayName;
}

/*
 * Database / Facebook location aliases.
 * PSA lists the official names as Lininti-an and Magosilom;
 * the incident UI may also use the Poblacion form.
 */
$cantilanLocationAliases = [
    'lininti-an' => 'Lininti-an (Poblacion)',
    'linintian' => 'Lininti-an (Poblacion)',
    'linintian (poblacion)' => 'Lininti-an (Poblacion)',
    'lininti-an (pob.)' => 'Lininti-an (Poblacion)',
    'magosilom' => 'Magosilom (Poblacion)',
    'magosilom (pob.)' => 'Magosilom (Poblacion)',
];

foreach ($cantilanLocationAliases as $alias => $canonical) {
    $cantilanLookup[mb_strtolower($alias, 'UTF-8')] = $canonical;
}

$mapIncidentRows = fetchAllRows(
    "SELECT
        id,
        title,
        location,
        status,
        priority,
        created_at
     FROM incidents
     WHERE location IS NOT NULL
       AND TRIM(location) <> ''
     ORDER BY created_at DESC"
);

$mapIncidents = [];
foreach ($mapIncidentRows as $mapRow) {
    $rawMapLocation = trim((string)($mapRow['location'] ?? ''));
    $canonicalMapLocation = $cantilanLookup[mb_strtolower($rawMapLocation, 'UTF-8')] ?? null;

    if ($canonicalMapLocation === null) {
        continue;
    }

    $mapIncidents[] = [
        'id' => (int)($mapRow['id'] ?? 0),
        'title' => (string)($mapRow['title'] ?? 'Emergency Incident'),
        'location' => $canonicalMapLocation,
        'status' => strtolower(trim((string)($mapRow['status'] ?? 'pending'))),
        'priority' => strtolower(trim((string)($mapRow['priority'] ?? 'medium'))),
        'created_at' => (string)($mapRow['created_at'] ?? '')
    ];
}

/*
/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalIncidents = getCount(
    "SELECT COUNT(*) AS total
     FROM incidents"
);


$pendingIncidents = getCount(
    "SELECT COUNT(*) AS total
     FROM incidents
     WHERE LOWER(status) IN
     ('pending', 'reported')"
);


$activeIncidents = getCount(
    "SELECT COUNT(*) AS total
     FROM incidents
     WHERE LOWER(status) IN
     ('assigned', 'responding', 'on_scene', 'in_progress')"
);


$resolvedIncidents = getCount(
    "SELECT COUNT(*) AS total
     FROM incidents
     WHERE LOWER(status) IN
     ('resolved', 'closed')"
);


/*
|--------------------------------------------------------------------------
| NOTIFICATIONS
|--------------------------------------------------------------------------
*/

$notificationCount = 0;

$notificationRows = fetchAllRows(
    "SELECT *
     FROM notifications
     ORDER BY created_at DESC
     LIMIT 5"
);

$notificationCount =
    count($notificationRows);

?>


<main class="admin-incidents-page">


    <!-- ============================================================
         PAGE HEADER
         ============================================================ -->

    <section class="page-header">

        <div class="page-header-content">

            <div>

                <span class="page-eyebrow">
                    SMERT ADMINISTRATION
                </span>

                <h1>
                    Incident Management
                </h1>

                <p>
                    Monitor, manage, and delete
                    emergency incidents.
                </p>

            </div>


            <div class="page-header-actions">

                <a
                    href="resolution_reviews.php"
                    class="btn btn-primary"
                >
                    Resolution Reviews
                </a>

                <a
                    href="dashboard.php"
                    class="btn btn-secondary"
                >
                    Dashboard
                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         ALERT MESSAGES
         ============================================================ -->

    <?php if ($actionMessage !== ''): ?>

        <div class="alert alert-success">

            <span class="alert-icon">
                ✓
            </span>

            <div>
                <?= e($actionMessage) ?>
            </div>

        </div>

    <?php endif; ?>


    <?php if ($actionError !== ''): ?>

        <div class="alert alert-danger">

            <span class="alert-icon">
                !
            </span>

            <div>
                <?= e($actionError) ?>
            </div>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         STATISTICS
         ============================================================ -->

    <section class="incident-statistics">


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
                    <?= e($pendingIncidents) ?>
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
                    <?= e($activeIncidents) ?>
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
                    <?= e($resolvedIncidents) ?>
                </strong>

            </div>

        </div>


    </section>


    <!-- ============================================================
         NOTIFICATION BAR
         ============================================================ -->

    <section class="incident-notification-bar">

        <div class="notification-bar-content">

            <div class="notification-bar-icon">
                !
            </div>

            <div>

                <strong>
                    Incident Notifications
                </strong>

                <p>
                    <?= e($notificationCount) ?>
                    recent notification(s) available.
                </p>

            </div>

        </div>


        <button
            type="button"
            class="btn btn-secondary notification-refresh"
            id="refreshNotifications"
        >
            Refresh
        </button>

    </section>


    <!-- ============================================================
         FILTERS
         ============================================================ -->

    <section class="incident-filters dashboard-panel">

        <form
            method="GET"
            action="incidents.php"
            class="incident-filter-form"
        >


            <div class="filter-group filter-search">

                <label for="search">
                    Search Incidents
                </label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Search title, description, barangay..."
                >

            </div>


            <div class="filter-group">

                <label for="status">
                    Status
                </label>

                <select
                    id="status"
                    name="status"
                >

                    <option value="">
                        All Statuses
                    </option>


                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= e($status) ?>"
                            <?= $statusFilter === $status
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

                <label for="priority">
                    Priority
                </label>

                <select
                    id="priority"
                    name="priority"
                >

                    <option value="">
                        All Priorities
                    </option>


                    <?php foreach ($allowedPriorities as $priority): ?>

                        <option
                            value="<?= e($priority) ?>"
                            <?= $priorityFilter === $priority
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e(
                                ucfirst($priority)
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
                    Search
                </button>


                <a
                    href="incidents.php"
                    class="btn btn-secondary"
                >
                    Clear
                </a>

            </div>

        </form>

    </section>


    <!-- ============================================================
         CANTILAN INCIDENT MAP
         ============================================================ -->

    <section class="dashboard-panel incident-map-panel">

        <div class="panel-header incident-map-header">
            <div>
                <span class="panel-eyebrow">CANTILAN EMERGENCY MAP</span>
                <h2>Incident Location Map</h2>
                <p class="incident-map-subtitle">
                    The supplied Cantilan map image is used as the map surface. Incident markers stay attached to their barangay positions while dragging and zooming.
                </p>
            </div>

            <div class="map-total-badge">
                <strong><?= e(count($mapIncidents)) ?></strong>
                <span>Mapped Incident(s)</span>
            </div>
        </div>

        <div class="incident-map-wrap">
            <div id="smertIncidentMap" class="smert-incident-map">
                <div class="map-loading-message">
                    <span class="map-loading-dot"></span>
                    Loading Cantilan image map...
                </div>
            </div>
        </div>

        <div class="incident-map-legend" aria-label="Incident status legend">
            <div class="map-legend-title">Status</div>
            <div class="map-legend-item"><span class="map-status-dot assigned"></span> Assigned</div>
            <div class="map-legend-item"><span class="map-status-dot responding"></span> Responding</div>
            <div class="map-legend-item"><span class="map-status-dot on-scene"></span> On Scene</div>
            <div class="map-legend-item"><span class="map-status-dot in-progress"></span> In Progress</div>
            <div class="map-legend-item"><span class="map-status-dot resolved"></span> Resolved</div>
        </div>

        <div class="incident-map-note">
            <span>⌖</span>
            <span>Markers are anchored to the corresponding barangay positions on the supplied Cantilan map image. Drag the image to pan and use the controls or mouse wheel to zoom.</span>
        </div>

    </section>


    <!-- ============================================================
         INCIDENT TABLE
         ============================================================ -->

    <section class="dashboard-panel incidents-table-panel">


        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    EMERGENCY REPORTS
                </span>

                <h2>
                    Incidents
                </h2>

            </div>


            <div class="incident-results-count">

                Showing

                <strong>
                    <?= e(count($incidents)) ?>
                </strong>

                of

                <strong>
                    <?= e($totalFilteredIncidents) ?>
                </strong>

                incident(s)

            </div>

        </div>


        <div class="table-responsive">

            <table class="data-table incidents-table">


                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Incident
                        </th>

                        <th>
                            Emergency Keyword
                        </th>

                        <th>
                            Barangay
                        </th>

                        <th>
                            Facebook Source
                        </th>

                        <th>
                            Tagged Account Check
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
                        <th>Authorized Person</th>
                        <th>Resolution Evidence</th>

                        <th>
                            Retrieved Time (PHT)
                        </th>

                        <th>
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php if (empty($incidents)): ?>


                        <tr>

                            <td
                                colspan="13"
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
                                        Try changing your search
                                        or filter settings.
                                    </p>

                                </div>

                            </td>

                        </tr>


                    <?php else: ?>


                        <?php foreach ($incidents as $incident): ?>


                            <?php

                            $incidentId =
                                (int) (
                                    $incident['id'] ?? 0
                                );


                            $incidentStatus =
                                strtolower(
                                    trim(
                                        $incident['status']
                                        ?? 'pending'
                                    )
                                );


                            $incidentPriority =
                                strtolower(
                                    trim(
                                        $incident['priority']
                                        ?? 'medium'
                                    )
                                );


                            /*
                            |--------------------------------------------------------------------------
                            | STATUS CLASS
                            |--------------------------------------------------------------------------
                            */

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


                            /*
                            |--------------------------------------------------------------------------
                            | PRIORITY CLASS
                            |--------------------------------------------------------------------------
                            */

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


                            /*
                            |--------------------------------------------------------------------------
                            | RESPONDER
                            |--------------------------------------------------------------------------
                            */

                            $responderName =
                                $incident['responder_name']
                                ?? $incident['responder_username']
                                ?? 'Unassigned';

                            /*
                            |--------------------------------------------------------------------------
                            | FACEBOOK SOURCE / MESSAGE TYPE
                            |--------------------------------------------------------------------------
                            */

                            $facebookUrl = trim(
                                (string) (
                                    $incident['facebook_post_url']
                                    ?? ''
                                )
                            );

                            $facebookSource = strtolower(
                                trim(
                                    (string) (
                                        $incident['source']
                                        ?? ''
                                    )
                                )
                            );

                            $facebookType = 'Facebook Post';

                            if (
                                $facebookSource === 'facebook_live'
                                || $facebookSource === 'live'
                                || strpos($facebookSource, 'live') !== false
                                || preg_match(
                                    '~/(?:live|videos?)(?:/|\?|$)~i',
                                    $facebookUrl
                                )
                            ) {
                                $facebookType = 'Facebook Live';
                            }

                            /*
                             * Account metadata must be populated by the Facebook
                             * importer/webhook. Missing metadata is NOT proof of a fake account.
                             */
                            $sourceAccountName = trim((string)($incident['source_account_name'] ?? ''));
                            $sourceAccountType = strtolower(trim((string)($incident['source_account_type'] ?? 'unknown')));
                            $profilePictureStatus = strtolower(trim((string)($incident['source_profile_picture_status'] ?? 'unknown')));
                            $profilePictureUrl = trim((string)($incident['source_profile_picture_url'] ?? ''));

                            if (!in_array($sourceAccountType, ['person', 'page', 'unknown'], true)) {
                                $sourceAccountType = 'unknown';
                            }
                            if (!in_array($profilePictureStatus, ['present', 'missing', 'unknown'], true)) {
                                $profilePictureStatus = 'unknown';
                            }

                            if ($profilePictureStatus === 'missing') {
                                $accountAssessment = 'Likely Fake — review';
                                $accountAssessmentClass = 'account-check-warning';
                            } elseif ($profilePictureStatus === 'present') {
                                $accountAssessment = 'Unverified';
                                $accountAssessmentClass = 'account-check-neutral';
                            } else {
                                $accountAssessment = 'Insufficient data';
                                $accountAssessmentClass = 'account-check-neutral';
                            }

                            ?>


                            <tr>


                                <!-- ID -->

                                <td
                                    data-label="ID"
                                    class="incident-id"
                                >

                                    #<?= e($incidentId) ?>

                                </td>


                                <!-- INCIDENT -->

                                <td
                                    data-label="Incident"
                                    class="incident-information"
                                >

                                    <strong>

                                        <?= e(
                                            $incident['title']
                                            ?? 'Emergency Incident'
                                        ) ?>

                                    </strong>


                                    <?php if (
                                        !empty(
                                            $incident['description']
                                        )
                                    ): ?>

                                        <span>

                                            <?= e(
                                                mb_strimwidth(
                                                    $incident[
                                                        'description'
                                                    ],
                                                    0,
                                                    80,
                                                    '...'
                                                )
                                            ) ?>

                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- EMERGENCY KEYWORD -->

                                <td
                                    data-label="Emergency Keyword"
                                    class="incident-emergency-keyword"
                                >

                                    <?php
                                    $emergencyKeywordValue = trim(
                                        (string) (
                                            $incident['emergency_keyword']
                                            ?? ''
                                        )
                                    );

                                    $emergencyKeywords = preg_split(
                                        '/\\s+/',
                                        $emergencyKeywordValue,
                                        -1,
                                        PREG_SPLIT_NO_EMPTY
                                    );

                                    ?>

                                    <?php if (!empty($emergencyKeywords)): ?>

                                        <div class="emergency-keyword-list">

                                            <?php foreach ($emergencyKeywords as $keyword): ?>

                                                <span class="emergency-keyword-badge">
                                                    <?= e($keyword) ?>
                                                </span>

                                            <?php endforeach; ?>

                                        </div>

                                    <?php else: ?>

                                        <span class="emergency-keyword-empty">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- BARANGAY LOCATION -->

                                <td
                                    data-label="Barangay"
                                    class="incident-location incident-barangay"
                                >

                                    <?php
                                    $incidentLocation = trim(
                                        (string) (
                                            $incident['location']
                                            ?? ''
                                        )
                                    );

                                    if ($incidentLocation === '') {
                                        $incidentLocation = 'Unknown barangay';
                                    }
                                    ?>

                                    <span class="barangay-location-badge">
                                        <span class="barangay-location-icon">⌖</span>
                                        <span>
                                            <?= e($incidentLocation) ?>
                                        </span>
                                    </span>

                                </td>


                                <!-- FACEBOOK SOURCE -->

                                <td
                                    data-label="Facebook Source"
                                    class="incident-facebook-source"
                                >

                                    <div class="facebook-source-cell">

                                        <span class="facebook-type-badge">
                                            <?= e($facebookType) ?>
                                        </span>

                                        <?php if (
                                            !empty($incident['facebook_post_id'])
                                            || !empty($incident['facebook_post_url'])
                                        ): ?>

                                            <a
                                                href="<?= e($facebookUrl) ?>"
                                                class="facebook-source-link"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Open this incident on Facebook"
                                            >
                                                <span>View on Facebook</span>
                                                <span class="facebook-external-icon">↗</span>
                                            </a>

                                        <?php else: ?>

                                            <span class="facebook-source-unavailable">
                                                No Facebook link
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <!-- TAGGED ACCOUNT CHECK -->
                                <td data-label="Tagged Account Check" class="incident-account-check">
                                    <div class="facebook-source-cell">
                                        <strong><?= e($sourceAccountName !== '' ? $sourceAccountName : 'Account details unavailable') ?></strong>
                                        <span class="facebook-type-badge">
                                            <?= e(ucfirst($sourceAccountType)) ?>
                                        </span>
                                        <?php if ($profilePictureUrl !== '' && $profilePictureStatus === 'present'): ?>
                                            <img
                                                src="<?= e($profilePictureUrl) ?>"
                                                alt="Facebook profile picture"
                                                width="40"
                                                height="40"
                                                loading="lazy"
                                                referrerpolicy="no-referrer"
                                                style="width:40px;height:40px;border-radius:50%;object-fit:cover"
                                            >
                                        <?php elseif ($profilePictureStatus === 'missing'): ?>
                                            <span class="account-check-warning">No profile picture — possible fake</span>
                                        <?php else: ?>
                                            <span class="account-check-neutral">Profile picture status unknown</span>
                                        <?php endif; ?>
                                        <span class="<?= e($accountAssessmentClass) ?>"><?= e($accountAssessment) ?></span>
                                    </div>
                                </td>

                                <!-- PRIORITY -->

                                <td data-label="Priority">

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


                                <!-- STATUS -->

                                <td data-label="Status">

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


                                <!-- RESPONDER -->

                                <td data-label="Responder">

                                    <?php if (
                                        $responderName !==
                                        'Unassigned'
                                    ): ?>

                                        <span
                                            class="assigned-responder"
                                        >

                                            <?= e(
                                                $responderName
                                            ) ?>

                                        </span>

                                    <?php else: ?>

                                        <span
                                            class="unassigned-responder"
                                        >
                                            Unassigned
                                        </span>

                                    <?php endif; ?>

                                </td>
                                <td data-label="Authorized Person"><?= e($incident['authorized_person'] ?? '—') ?></td>
                                <td data-label="Resolution Evidence">
                                    <?php if (!empty($incident['resolution_evidence_image'])): ?>
                                        <a href="../<?= e(ltrim($incident['resolution_evidence_image'], '/')) ?>" target="_blank" rel="noopener noreferrer">
                                            <img src="../<?= e(ltrim($incident['resolution_evidence_image'], '/')) ?>" alt="Resolution evidence" loading="lazy" style="width:76px;height:58px;object-fit:cover;border-radius:7px;border:1px solid #cbd5e1">
                                        </a>
                                        <small><?= e(ucfirst($incident['resolution_request_status'] ?? 'submitted')) ?></small>
                                    <?php else: ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                </td>


                                <!-- RETRIEVED / RECORDED TIME: PHILIPPINE TIME -->

                                <td data-label="Retrieved Time (PHT)" class="incident-retrieved-time">

                                    <?php
                                    $retrievedAtRaw = trim((string)($incident['created_at'] ?? ''));
                                    $retrievedAt = null;

                                    if ($retrievedAtRaw !== '') {
                                        try {
                                            // Treat the database DATETIME as Philippine local time.
                                            // If your database stores UTC values, convert them from UTC here instead.
                                            $retrievedAt = new DateTimeImmutable(
                                                $retrievedAtRaw,
                                                new DateTimeZone('Asia/Manila')
                                            );
                                            $retrievedAt = $retrievedAt->setTimezone(
                                                new DateTimeZone('Asia/Manila')
                                            );
                                        } catch (Throwable $e) {
                                            $retrievedAt = null;
                                        }
                                    }
                                    ?>

                                    <?php if ($retrievedAt instanceof DateTimeImmutable): ?>
                                        <time datetime="<?= e($retrievedAt->format(DateTimeInterface::ATOM)) ?>">
                                            <strong><?= e($retrievedAt->format('M d, Y')) ?></strong>
                                            <small><?= e($retrievedAt->format('h:i:s A')) ?></small>
                                            <span class="pht-timezone-label">Philippine Time (UTC+8)</span>
                                        </time>
                                    <?php else: ?>
                                        <span>—</span>
                                    <?php endif; ?>

                                </td>


                                <!-- ACTIONS -->

                                <td
                                    data-label="Actions"
                                    class="incident-actions"
                                >



                                    <form
                                        method="POST"
                                        action="incidents.php"
                                        onsubmit="return confirm('Are you sure you want to delete this incident?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >


                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_incident"
                                        >


                                        <input
                                            type="hidden"
                                            name="incident_id"
                                            value="<?= e($incidentId) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="btn btn-small btn-danger"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                    <?php endif; ?>


                </tbody>

            </table>

        </div>


        <!-- ============================================================
             PAGINATION
             ============================================================ -->

        <?php if ($totalPages > 1): ?>

            <div class="pagination">


                <?php if ($page > 1): ?>

                    <?php

                    $previousParams = [
                        'page' =>
                            $page - 1,

                        'search' =>
                            $search,

                        'status' =>
                            $statusFilter,

                        'priority' =>
                            $priorityFilter
                    ];

                    ?>


                    <a
                        href="incidents.php?<?= e(
                            http_build_query(
                                $previousParams
                            )
                        ) ?>"
                        class="pagination-link"
                    >
                        Previous
                    </a>


                <?php endif; ?>


                <?php

                $startPage =
                    max(
                        1,
                        $page - 2
                    );


                $endPage =
                    min(
                        $totalPages,
                        $page + 2
                    );

                ?>


                <?php for (
                    $paginationPage = $startPage;
                    $paginationPage <= $endPage;
                    $paginationPage++
                ): ?>


                    <?php

                    $pageParams = [
                        'page' =>
                            $paginationPage,

                        'search' =>
                            $search,

                        'status' =>
                            $statusFilter,

                        'priority' =>
                            $priorityFilter
                    ];

                    ?>


                    <a
                        href="incidents.php?<?= e(
                            http_build_query(
                                $pageParams
                            )
                        ) ?>"
                        class="pagination-link <?= $paginationPage === $page
                            ? 'active'
                            : '' ?>"
                    >

                        <?= e($paginationPage) ?>

                    </a>


                <?php endfor; ?>


                <?php if ($page < $totalPages): ?>


                    <?php

                    $nextParams = [
                        'page' =>
                            $page + 1,

                        'search' =>
                            $search,

                        'status' =>
                            $statusFilter,

                        'priority' =>
                            $priorityFilter
                    ];

                    ?>


                    <a
                        href="incidents.php?<?= e(
                            http_build_query(
                                $nextParams
                            )
                        ) ?>"
                        class="pagination-link"
                    >
                        Next
                    </a>


                <?php endif; ?>


            </div>

        <?php endif; ?>


    </section>

</main>


<style>
    .incident-retrieved-time {
        min-width: 165px;
        white-space: nowrap;
        vertical-align: middle;
    }

    .incident-retrieved-time time {
        display: flex;
        flex-direction: column;
        gap: 3px;
        line-height: 1.3;
    }

    .incident-retrieved-time time strong {
        color: #1f2937;
        font-size: 12px;
        font-weight: 800;
    }

    .incident-retrieved-time time small {
        color: #374151;
        font-size: 12px;
        font-weight: 700;
    }

    .pht-timezone-label {
        color: #64748b;
        font-size: 10px;
        font-weight: 700;
    }
    /* Emergency keyword column */
    .incident-emergency-keyword {
        min-width: 190px;
        max-width: 280px;
        vertical-align: top;
    }

    .emergency-keyword-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .emergency-keyword-badge {
        display: inline-flex;
        align-items: center;
        max-width: 100%;
        padding: 5px 9px;
        border-radius: 999px;
        background: rgba(220, 38, 38, 0.10);
        border: 1px solid rgba(220, 38, 38, 0.22);
        color: #b91c1c;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .emergency-keyword-empty {
        color: #9ca3af;
        font-weight: 700;
    }

    /* Facebook source column */
    .incident-facebook-source {
        min-width: 165px;
    }

    .facebook-source-cell {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 7px;
    }

    .facebook-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 9px;
        border-radius: 999px;
        background: rgba(24, 119, 242, 0.10);
        border: 1px solid rgba(24, 119, 242, 0.20);
        color: #1877f2;
        font-size: 11px;
        font-weight: 800;
        line-height: 1;
        white-space: nowrap;
    }

    .facebook-type-badge::before {
        content: 'f';
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #1877f2;
        color: #fff;
        font-family: Arial, sans-serif;
        font-size: 11px;
        font-weight: 900;
    }

    .facebook-source-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #1877f2;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: opacity .2s ease, transform .2s ease;
    }

    .facebook-source-link:hover {
        opacity: .78;
        transform: translateY(-1px);
        text-decoration: underline;
    }

    .facebook-external-icon {
        font-size: 14px;
        line-height: 1;
    }

    .facebook-source-unavailable {
        color: #8a8f98;
        font-size: 12px;
    }

    @media (max-width: 900px) {
        .incident-facebook-source {
            min-width: 0;
        }

        .facebook-source-cell {
            align-items: flex-start;
        }
    }

    /* ============================================================
       CANTILAN INCIDENT MAP
       ============================================================ */

    /* ============================================================
       CANTILAN IMAGE MAP
       ============================================================ */

    .incident-map-panel {
        overflow: hidden;
    }

    .incident-map-header {
        align-items: flex-start;
        gap: 20px;
    }

    .incident-map-subtitle {
        margin: 6px 0 0;
        color: #6b7280;
        font-size: 13px;
        line-height: 1.5;
    }

    .map-total-badge {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 115px;
        padding: 10px 14px;
        border: 1px solid rgba(15, 23, 42, .10);
        border-radius: 14px;
        background: rgba(255, 255, 255, .92);
        box-shadow: 0 8px 24px rgba(15, 23, 42, .07);
    }

    .map-total-badge strong {
        font-size: 20px;
        line-height: 1;
        color: #111827;
    }

    .map-total-badge span {
        margin-top: 5px;
        color: #6b7280;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        white-space: nowrap;
    }

    .incident-map-wrap {
        position: relative;
        width: 100%;
        min-height: 470px;
        margin-top: 18px;
        overflow: hidden;
        border: 1px solid rgba(15, 23, 42, .10);
        border-radius: 20px;
        background: #dff3f8;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,.45);
    }

    .smert-incident-map {
        position: relative;
        width: 100%;
        height: 470px;
        overflow: hidden;
        background: #dff3f8;
        touch-action: none;
        user-select: none;
        -webkit-user-select: none;
    }

    .smert-image-map-stage {
        position: absolute;
        left: 0;
        top: 0;
        width: 1790px;
        height: 917px;
        transform-origin: 0 0;
        will-change: transform;
    }

    .smert-image-map-image {
        position: absolute;
        inset: 0;
        display: block;
        width: 1790px;
        height: 917px;
        max-width: none;
        object-fit: fill;
        pointer-events: none;
        user-select: none;
        -webkit-user-drag: none;
    }

    .smert-image-marker-layer {
        position: absolute;
        inset: 0;
        width: 1790px;
        height: 917px;
        pointer-events: none;
    }

    /*
     * Formal incident marker
     * ------------------------------------------------------------
     * The button itself is completely transparent. This prevents the
     * browser's default white button rectangle from appearing around
     * the marker. The visible marker is small and clean so the supplied
     * map remains easy to read.
     */
    .smert-image-marker {
        position: absolute;
        width: 24px;
        height: 31px;
        margin-left: -12px;
        margin-top: -31px;
        padding: 0;
        border: 0;
        outline: 0;
        background: transparent !important;
        appearance: none;
        -webkit-appearance: none;
        box-shadow: none !important;
        pointer-events: auto;
        cursor: pointer;
        transform-origin: 50% 100%;
        transition: transform .12s ease, filter .12s ease;
        z-index: 20;
        font: inherit;
    }

    .smert-image-marker:hover,
    .smert-image-marker:focus-visible {
        transform: scale(1.10);
        outline: none;
        filter: brightness(.92);
    }

    .smert-image-marker-pin {
        position: absolute;
        left: 3px;
        top: 1px;
        width: 20px;
        height: 20px;
        border-radius: 50% 50% 50% 0;
        transform: rotate(-45deg);
        border: 2px solid #fff;
        box-shadow: 0 1px 4px rgba(15,23,42,.38);
        pointer-events: none;
    }

    .smert-image-marker-core {
        position: absolute;
        left: 8px;
        top: 6px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 3px rgba(15,23,42,.18);
        pointer-events: none;
    }

    .smert-image-marker-core::after {
        content: '';
        position: absolute;
        left: 3px;
        top: 3px;
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: currentColor;
    }

    .smert-image-map-cantilan {
        position: absolute;
        transform: translate(-50%, -50%);
        z-index: 15;
        pointer-events: auto;
        cursor: pointer;
    }

    .smert-image-map-cantilan-dot {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: #2563eb;
        border: 3px solid #fff;
        box-shadow: 0 3px 8px rgba(15,23,42,.38);
    }

    .smert-image-map-cantilan-dot::after {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #fff;
    }

    .smert-image-map-cantilan-label {
        position: absolute;
        left: 19px;
        top: -8px;
        padding: 0;
        border-radius: 0;
        background: transparent;
        color: #1d4ed8;
        font-size: 10px;
        font-weight: 900;
        white-space: nowrap;
        text-shadow: 0 1px 2px rgba(255,255,255,.95);
        box-shadow: none;
    }

    .image-map-controls {
        position: absolute;
        z-index: 50;
        top: 14px;
        left: 14px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .image-map-control-btn {
        width: 40px;
        height: 40px;
        border: 1px solid rgba(15,23,42,.12);
        border-radius: 10px;
        background: rgba(255,255,255,.96);
        color: #1f2937;
        font-size: 21px;
        font-weight: 900;
        line-height: 1;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(15,23,42,.18);
    }

    .image-map-control-btn:hover {
        background: #fff;
        transform: translateY(-1px);
    }

    .image-map-drag-hint {
        position: absolute;
        z-index: 50;
        right: 14px;
        bottom: 14px;
        padding: 7px 10px;
        border-radius: 9px;
        background: rgba(255,255,255,.92);
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        box-shadow: 0 3px 12px rgba(15,23,42,.12);
        pointer-events: none;
    }

    .image-map-info {
        position: absolute;
        z-index: 60;
        display: none;
        min-width: 180px;
        max-width: 235px;
        padding: 8px 10px;
        border: 1px solid rgba(15,23,42,.10);
        border-radius: 9px;
        background: rgba(255,255,255,.98);
        box-shadow: 0 8px 22px rgba(15,23,42,.18);
        pointer-events: none;
    }

    .image-map-info.show {
        display: block;
    }

    .image-map-info-title {
        margin: 0 0 3px;
        color: #111827;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.25;
    }

    .image-map-info-row {
        margin-top: 2px;
        color: #4b5563;
        font-size: 9px;
        line-height: 1.3;
    }

    .image-map-info-status {
        font-weight: 900;
    }

    .image-map-loading {
        position: absolute;
        z-index: 70;
        inset: 50% auto auto 50%;
        transform: translate(-50%, -50%);
        padding: 11px 15px;
        border-radius: 999px;
        background: rgba(255,255,255,.94);
        color: #374151;
        font-size: 13px;
        font-weight: 800;
        box-shadow: 0 10px 30px rgba(15,23,42,.16);
    }

    .incident-map-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 18px;
        margin-top: 15px;
        padding: 12px 14px;
        border: 1px solid rgba(15, 23, 42, .08);
        border-radius: 14px;
        background: rgba(248,250,252,.86);
    }

    .map-legend-title {
        color: #111827;
        font-size: 12px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    .map-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: #4b5563;
        font-size: 12px;
        font-weight: 750;
        white-space: nowrap;
    }

    .map-status-dot {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 1px 4px rgba(15,23,42,.35);
    }

    .map-status-dot.assigned { background: #2563eb; }
    .map-status-dot.responding { background: #dc2626; }
    .map-status-dot.on-scene { background: #eab308; }
    .map-status-dot.in-progress { background: #f97316; }
    .map-status-dot.resolved { background: #16a34a; }

    .incident-map-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        margin-top: 11px;
        color: #6b7280;
        font-size: 11px;
        line-height: 1.45;
    }

    .incident-map-note > span:first-child {
        color: #2563eb;
        font-size: 16px;
        line-height: 1;
    }

    @media (max-width: 700px) {
        .incident-map-header {
            flex-direction: column;
        }

        .map-total-badge {
            align-self: stretch;
            min-width: 0;
        }

        .incident-map-wrap,
        .smert-incident-map {
            min-height: 360px;
            height: 360px;
        }

        .incident-map-legend {
            gap: 9px 14px;
        }

        .image-map-drag-hint {
            right: 10px;
            bottom: 10px;
            font-size: 10px;
        }
    }
</style>

<script>


const SMERT_MAP_INCIDENTS = <?= json_encode(
    $mapIncidents,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
) ?>;

/*
 * Cantilan image map
 * ------------------------------------------------------------
 * The uploaded map image is used as the actual map surface.
 * Markers use pixel coordinates from the supplied 1790 x 917 image,
 * so dragging and zooming never changes their geographic relationship
 * to the labels/features in the image.
 */
const SMERT_MAP_IMAGE = '../assets/maps/cantilan-map.png';
const SMERT_MAP_IMAGE_WIDTH = 1790;
const SMERT_MAP_IMAGE_HEIGHT = 917;

/*
 * Pixel coordinates on the supplied Cantilan map image.
 * Coordinates are the tip/anchor location for each barangay marker.
 * Visible labels in the supplied image were used as the primary anchors.
 */
/*
 * VERIFIED CANTILAN MAP MARKER POSITIONS
 * ------------------------------------------------------------
 * These are pixel anchor points on the supplied 1790 x 917
 * Cantilan map image. The positions are aligned to the barangay
 * labels/features visible in that exact image.
 *
 * The geographic reference used to verify the barangays is the
 * official PSA list of 17 Cantilan barangays. The image itself is
 * used for the final pixel placement so the incident pin stays
 * attached to the correct place when the image is panned/zoomed.
 */
const SMERT_CANTILAN_POINTS = {
    'Bugsukan':              { x: 1074, y: 845 },
    'Buntalid':              { x: 791,  y: 701 },
    'Cabangahan':            { x: 604,  y: 876 },
    'Cabas-an':              { x: 750,  y: 814 },
    'Calagdaan':             { x: 912,  y: 633 },
    'Consuelo':              { x: 1013, y: 309 },
    'General Island':        { x: 1241, y: 14  },
    'Lininti-an (Poblacion)':{ x: 1042, y: 484 },
    'Lobo':                  { x: 56,   y: 739 },
    'Magasang':              { x: 914,  y: 469 },
    'Magosilom (Poblacion)': { x: 1071, y: 646 },
    'Pag-Antayan':           { x: 950,  y: 555 },
    'Palasao':               { x: 1014, y: 755 },
    'Parang':                { x: 843,  y: 859 },
    'San Pedro':             { x: 1036, y: 466 },
    'Tapi':                  { x: 1105, y: 723 },
    'Tigabong':              { x: 765,  y: 615 }
};

/* Actual Cantilan town position on this supplied image. */
const SMERT_CANTILAN_CENTER = { x: 1060, y: 510 };

const SMERT_STATUS_COLORS = {
    pending: '#6b7280',
    reported: '#6b7280',
    assigned: '#2563eb',
    responding: '#dc2626',
    on_scene: '#eab308',
    in_progress: '#f97316',
    resolved: '#16a34a',
    closed: '#16a34a',
    cancelled: '#64748b'
};

function smertMapStatusColor(status) {
    const normalized = String(status || '').toLowerCase().trim();
    return SMERT_STATUS_COLORS[normalized] || '#6b7280';
}

function smertMapStatusLabel(status) {
    return String(status || 'pending')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, function (letter) {
            return letter.toUpperCase();
        });
}

function smertMapPointForBarangay(barangay) {
    return SMERT_CANTILAN_POINTS[barangay] || SMERT_CANTILAN_CENTER;
}

function smertEscapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = String(value ?? '');
    return div.innerHTML;
}

function smertIncidentInfoHtml(incident) {
    const color = smertMapStatusColor(incident.status);

    return `
        <div class="image-map-info-title">
            ${smertEscapeHtml(incident.title || 'Emergency Incident')}
        </div>
        <div class="image-map-info-row">
            ⌖ ${smertEscapeHtml(incident.location || 'Unknown barangay')}
        </div>
        <div class="image-map-info-row image-map-info-status" style="color:${color}">
            ● ${smertEscapeHtml(smertMapStatusLabel(incident.status))}
        </div>
        <div class="image-map-info-row">
            Priority: ${smertEscapeHtml(smertMapStatusLabel(incident.priority))}
        </div>
    `;
}

function smertCreateStaticMap() {
    const mapElement = document.getElementById('smertIncidentMap');

    if (!mapElement) {
        return;
    }

    const incidentGroups = {};

    SMERT_MAP_INCIDENTS.forEach(function (incident, index) {
        const location = String(incident.location || '').trim();
        if (!location) return;

        if (!incidentGroups[location]) {
            incidentGroups[location] = [];
        }

        incidentGroups[location].push({
            incident: incident,
            index: index
        });
    });

    const markerData = [];

    Object.keys(incidentGroups).forEach(function (location) {
        const items = incidentGroups[location];
        const base = smertMapPointForBarangay(location);

        items.forEach(function (item, localIndex) {
            /*
             * Keep the marker anchored close to the real barangay point.
             * Multiple incidents are spread by only a few pixels so they
             * remain visible without moving far from the actual location.
             */
            const offset = items.length > 1
                ? (localIndex - (items.length - 1) / 2) * 22
                : 0;

            markerData.push({
                incident: item.incident,
                index: item.index,
                x: base.x + offset,
                y: base.y
            });
        });
    });

    const markersHtml = markerData.map(function (item) {
        const incident = item.incident;
        const color = smertMapStatusColor(incident.status);
        const title = smertEscapeHtml(incident.title || 'Emergency Incident');
        const location = smertEscapeHtml(incident.location || 'Unknown');

        return `
            <button
                type="button"
                class="smert-image-marker"
                data-incident-index="${item.index}"
                aria-label="${title} at ${location}"
                title="${title} - ${location}"
                style="left:${item.x}px;top:${item.y}px;color:${color};"
            >
                <span class="smert-image-marker-pin" style="background:${color};"></span>
                <span class="smert-image-marker-core"></span>
            </button>
        `;
    }).join('');

    mapElement.innerHTML = `
        <div class="smert-image-map-stage" id="smertImageMapStage">
            <img
                src="${SMERT_MAP_IMAGE}"
                class="smert-image-map-image"
                width="${SMERT_MAP_IMAGE_WIDTH}"
                height="${SMERT_MAP_IMAGE_HEIGHT}"
                alt="Cantilan, Surigao del Sur map"
                draggable="false"
            >

            <div class="smert-image-marker-layer">
                <button
                    type="button"
                    class="smert-image-map-cantilan"
                    data-cantilan-marker="true"
                    aria-label="Cantilan, Surigao del Sur"
                    style="left:${SMERT_CANTILAN_CENTER.x}px;top:${SMERT_CANTILAN_CENTER.y}px;"
                >
                    <span class="smert-image-map-cantilan-dot"></span>
                    <span class="smert-image-map-cantilan-label">CANTILAN</span>
                </button>
                ${markersHtml}
            </div>
        </div>

        <div class="image-map-loading" id="smertImageMapLoading">
            Loading image map...
        </div>

        <div class="image-map-controls" aria-label="Map controls">
            <button type="button" class="image-map-control-btn" id="smertMapZoomIn" aria-label="Zoom in">+</button>
            <button type="button" class="image-map-control-btn" id="smertMapZoomOut" aria-label="Zoom out">−</button>
            <button type="button" class="image-map-control-btn" id="smertMapReset" aria-label="Reset map">⌂</button>
        </div>

        <div class="image-map-drag-hint">Drag to move • Scroll to zoom</div>
        <div id="smertImageMapInfo" class="image-map-info"></div>
    `;

    const stage = document.getElementById('smertImageMapStage');
    const infoBox = document.getElementById('smertImageMapInfo');
    const loading = document.getElementById('smertImageMapLoading');
    const image = mapElement.querySelector('.smert-image-map-image');

    if (image) {
        image.addEventListener('load', function () {
            if (loading) loading.style.display = 'none';
        }, { once: true });

        image.addEventListener('error', function () {
            if (loading) {
                loading.textContent = 'Unable to load Cantilan map image.';
            }
        }, { once: true });

        if (image.complete && image.naturalWidth > 0 && loading) {
            loading.style.display = 'none';
        }
    }

    if (!stage) return;

    /* ------------------------------------------------------------
       Drag / pan / zoom. The stage, image and markers always move
       together, preserving the exact pixel relationship.
       ------------------------------------------------------------ */
    const MIN_ZOOM = 1;
    const MAX_ZOOM = 4;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let dragging = false;
    let didDrag = false;
    let pointerId = null;
    let startClientX = 0;
    let startClientY = 0;
    let startOffsetX = 0;
    let startOffsetY = 0;

    function getMapSize() {
        return {
            width: mapElement.clientWidth,
            height: mapElement.clientHeight
        };
    }

    function getScaledSize() {
        return {
            width: SMERT_MAP_IMAGE_WIDTH * zoom,
            height: SMERT_MAP_IMAGE_HEIGHT * zoom
        };
    }

    function fitAtZoom() {
        const mapSize = getMapSize();
        const scaled = getScaledSize();

        if (scaled.width <= mapSize.width) {
            offsetX = (mapSize.width - scaled.width) / 2;
        } else {
            offsetX = Math.min(0, Math.max(mapSize.width - scaled.width, offsetX));
        }

        if (scaled.height <= mapSize.height) {
            offsetY = (mapSize.height - scaled.height) / 2;
        } else {
            offsetY = Math.min(0, Math.max(mapSize.height - scaled.height, offsetY));
        }
    }

    function renderStage() {
        fitAtZoom();
        stage.style.transform = `translate3d(${offsetX}px, ${offsetY}px, 0) scale(${zoom})`;
    }

    function setZoom(nextZoom, clientX, clientY) {
        const oldZoom = zoom;
        const next = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, nextZoom));

        if (next === oldZoom) return;

        const rect = mapElement.getBoundingClientRect();
        const pointerX = Math.max(0, Math.min(rect.width, clientX - rect.left));
        const pointerY = Math.max(0, Math.min(rect.height, clientY - rect.top));

        /* Keep the image point under the mouse/finger fixed while zooming. */
        const imageX = (pointerX - offsetX) / oldZoom;
        const imageY = (pointerY - offsetY) / oldZoom;

        zoom = next;
        offsetX = pointerX - imageX * zoom;
        offsetY = pointerY - imageY * zoom;
        renderStage();
    }

    stage.addEventListener('pointerdown', function (event) {
        if (event.button !== 0 && event.pointerType !== 'touch') return;

        dragging = true;
        didDrag = false;
        pointerId = event.pointerId;
        startClientX = event.clientX;
        startClientY = event.clientY;
        startOffsetX = offsetX;
        startOffsetY = offsetY;
        mapElement.style.cursor = 'grabbing';

        try {
            stage.setPointerCapture(pointerId);
        } catch (error) {}

        event.preventDefault();
    });

    stage.addEventListener('pointermove', function (event) {
        if (!dragging || event.pointerId !== pointerId) return;

        const dx = event.clientX - startClientX;
        const dy = event.clientY - startClientY;

        if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
            didDrag = true;
        }

        offsetX = startOffsetX + dx;
        offsetY = startOffsetY + dy;
        renderStage();
        event.preventDefault();
    });

    function stopDragging() {
        dragging = false;
        mapElement.style.cursor = '';

        try {
            if (pointerId !== null && stage.hasPointerCapture(pointerId)) {
                stage.releasePointerCapture(pointerId);
            }
        } catch (error) {}

        pointerId = null;
    }

    stage.addEventListener('pointerup', stopDragging);
    stage.addEventListener('pointercancel', stopDragging);

    stage.addEventListener('click', function (event) {
        if (didDrag) {
            event.preventDefault();
            event.stopPropagation();
            didDrag = false;
        }
    }, true);

    mapElement.addEventListener('wheel', function (event) {
        event.preventDefault();
        setZoom(zoom + (event.deltaY < 0 ? 0.25 : -0.25), event.clientX, event.clientY);
    }, { passive: false });

    const zoomIn = document.getElementById('smertMapZoomIn');
    const zoomOut = document.getElementById('smertMapZoomOut');
    const reset = document.getElementById('smertMapReset');

    if (zoomIn) {
        zoomIn.addEventListener('click', function () {
            const rect = mapElement.getBoundingClientRect();
            setZoom(zoom + 0.5, rect.left + rect.width / 2, rect.top + rect.height / 2);
        });
    }

    if (zoomOut) {
        zoomOut.addEventListener('click', function () {
            const rect = mapElement.getBoundingClientRect();
            setZoom(zoom - 0.5, rect.left + rect.width / 2, rect.top + rect.height / 2);
        });
    }

    if (reset) {
        reset.addEventListener('click', function () {
            zoom = 1;
            offsetX = 0;
            offsetY = 0;
            renderStage();
            if (infoBox) infoBox.classList.remove('show');
        });
    }

    function showInfoForMarker(marker, incident) {
        if (!infoBox || !incident) return;

        infoBox.innerHTML = smertIncidentInfoHtml(incident);
        infoBox.classList.add('show');

        const markerRect = marker.getBoundingClientRect();
        const mapRect = mapElement.getBoundingClientRect();
        let left = markerRect.left - mapRect.left + 20;
        let top = markerRect.top - mapRect.top - 15;

        if (left + 240 > mapRect.width) {
            left = mapRect.width - 250;
        }

        if (top < 8) top = 8;
        if (top + 105 > mapRect.height) top = Math.max(8, mapRect.height - 115);

        infoBox.style.left = Math.max(10, left) + 'px';
        infoBox.style.top = top + 'px';
    }

    mapElement.querySelectorAll('[data-incident-index]').forEach(function (marker) {
        const index = Number(marker.getAttribute('data-incident-index'));
        const incident = SMERT_MAP_INCIDENTS[index];

        if (!incident) return;

        marker.addEventListener('click', function (event) {
            event.stopPropagation();
            showInfoForMarker(marker, incident);
        });
    });

    const cantilanMarker = mapElement.querySelector('[data-cantilan-marker="true"]');

    if (cantilanMarker && infoBox) {
        cantilanMarker.addEventListener('click', function (event) {
            event.stopPropagation();
            infoBox.innerHTML = `
                <div class="image-map-info-title">Cantilan</div>
                <div class="image-map-info-row">📍 Cantilan, Surigao del Sur</div>
                <div class="image-map-info-row image-map-info-status" style="color:#2563eb">● Main Location</div>
                <div class="image-map-info-row">Main marker for the Cantilan incident map.</div>
            `;
            infoBox.classList.add('show');
            infoBox.style.left = '50px';
            infoBox.style.top = '55px';
        });
    }

    mapElement.addEventListener('click', function (event) {
        if (!event.target.closest || !event.target.closest('button')) {
            if (infoBox) infoBox.classList.remove('show');
        }
    });

    function handleResize() {
        renderStage();
    }

    window.addEventListener('resize', handleResize);
    renderStage();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', smertCreateStaticMap);
} else {
    smertCreateStaticMap();
}

/*
|-------------------------------------------------------------------------- 
| NOTIFICATION REFRESH
|-------------------------------------------------------------------------- 
*/

const refreshNotifications =
    document.getElementById(
        'refreshNotifications'
    );


if (refreshNotifications) {

    refreshNotifications.addEventListener(
        'click',
        async function () {

            const originalText =
                refreshNotifications.textContent;


            refreshNotifications.disabled =
                true;


            refreshNotifications.textContent =
                'Refreshing...';


            try {

                const response =
                    await fetch(
                        '../api/notifications.php',
                        {
                            method: 'GET',

                            headers: {
                                'Accept':
                                    'application/json'
                            }
                        }
                    );


                if (!response.ok) {

                    throw new Error(
                        'Notification request failed.'
                    );
                }


                const data =
                    await response.json();


                if (
                    data &&
                    typeof data.count !==
                    'undefined'
                ) {

                    const notificationText =
                        document.querySelector(
                            '.notification-bar-content p'
                        );


                    if (notificationText) {

                        notificationText.textContent =
                            data.count +
                            ' recent notification(s) available.';
                    }
                }


            } catch (error) {

                console.error(
                    'Notification refresh error:',
                    error
                );


            } finally {

                refreshNotifications.disabled =
                    false;


                refreshNotifications.textContent =
                    originalText;
            }

        }
    );

}

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>

<style>
.incident-account-check .facebook-source-cell { display:flex; flex-direction:column; align-items:flex-start; gap:5px; min-width:150px; }
.account-check-warning { color:#b42318; font-weight:700; font-size:.82rem; }
.account-check-neutral { color:#667085; font-size:.82rem; }
</style>

