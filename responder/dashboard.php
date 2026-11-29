<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/header.php';

/*
|--------------------------------------------------------------------------
| RESPONDER AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (function_exists('requireResponder')) {

    requireResponder();

} elseif (function_exists('require_responder')) {

    require_responder();

} else {

    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role']) ||
        strtolower($_SESSION['role']) !== 'responder'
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



/*
|--------------------------------------------------------------------------
| EXECUTE QUERY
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


/*
|--------------------------------------------------------------------------
| FETCH ALL
|--------------------------------------------------------------------------
*/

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

    return $result->fetch_all(
        MYSQLI_ASSOC
    );
}


/*
|--------------------------------------------------------------------------
| FETCH ONE
|--------------------------------------------------------------------------
*/

function fetchOneRow($sql, $params = [])
{
    $rows = fetchAllRows(
        $sql,
        $params
    );

    return $rows[0] ?? null;
}


/*
|--------------------------------------------------------------------------
| RESPONDER ID
|--------------------------------------------------------------------------
*/

$responderId =
    (int) (
        $_SESSION['user_id']
        ?? 0
    );


if ($responderId <= 0) {

    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| LOAD RESPONDER ACCOUNT
|--------------------------------------------------------------------------
*/

$responder =
    fetchOneRow(
        "SELECT
            id,
            name,
            username,
            email,
            role
         FROM users
         WHERE id = ?
         LIMIT 1",
        [
            $responderId
        ]
    );


if (!$responder) {

    session_unset();
    session_destroy();

    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| RESPONDER NAME
|--------------------------------------------------------------------------
*/

$responderName =
    $responder['name']
    ?? $responder['username']
    ?? 'Responder';


/*
|--------------------------------------------------------------------------
| INCIDENT STATISTICS
|--------------------------------------------------------------------------
|
| The queries below use common incident status names:
|
| pending
| assigned
| in_progress
| resolved
| cancelled
|
| If your smert.sql uses different status names, adjust these values.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| TOTAL ASSIGNED INCIDENTS
|--------------------------------------------------------------------------
*/

$totalAssignedRow =
    fetchOneRow(
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE assigned_to = ?",
        [
            $responderId
        ]
    );


$totalAssigned =
    (int) (
        $totalAssignedRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| ACTIVE ASSIGNED INCIDENTS
|--------------------------------------------------------------------------
*/

$activeAssignedRow =
    fetchOneRow(
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE assigned_to = ?
         AND LOWER(status) IN (
             'assigned',
             'in_progress',
             'responding',
             'on_scene'
         )",
        [
            $responderId
        ]
    );


$activeAssigned =
    (int) (
        $activeAssignedRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| RESOLVED INCIDENTS
|--------------------------------------------------------------------------
*/

$resolvedRow =
    fetchOneRow(
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE assigned_to = ?
         AND LOWER(status) IN (
             'resolved',
             'completed',
             'closed'
         )",
        [
            $responderId
        ]
    );


$resolvedIncidents =
    (int) (
        $resolvedRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| PENDING INCIDENTS
|--------------------------------------------------------------------------
*/

$pendingRow =
    fetchOneRow(
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE assigned_to = ?
         AND LOWER(status) IN (
             'pending',
             'assigned'
         )",
        [
            $responderId
        ]
    );


$pendingIncidents =
    (int) (
        $pendingRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| RECENT ASSIGNED INCIDENTS
|--------------------------------------------------------------------------
*/

$recentIncidents =
    fetchAllRows(
        "SELECT
            id,
            title,
            description,
            location,
            status,
            priority,
            created_at,
            updated_at
         FROM incidents
         WHERE assigned_to = ?
         ORDER BY
            COALESCE(updated_at, created_at) DESC
         LIMIT 8",
        [
            $responderId
        ]
    );


/*
|--------------------------------------------------------------------------
| ACTIVE EMERGENCY INCIDENTS
|--------------------------------------------------------------------------
|
| These are incidents that need responder attention.
|--------------------------------------------------------------------------
*/

$activeIncidents =
    fetchAllRows(
        "SELECT
            id,
            title,
            description,
            location,
            status,
            priority,
            created_at
         FROM incidents
         WHERE assigned_to = ?
         AND LOWER(status) NOT IN (
             'resolved',
             'completed',
             'closed',
             'cancelled'
         )
         ORDER BY
            CASE
                WHEN LOWER(priority) = 'critical'
                    THEN 1
                WHEN LOWER(priority) = 'high'
                    THEN 2
                WHEN LOWER(priority) = 'medium'
                    THEN 3
                ELSE 4
            END,
            created_at DESC
         LIMIT 5",
        [
            $responderId
        ]
    );


/*
|--------------------------------------------------------------------------
| UNASSIGNED EMERGENCY INCIDENTS
|--------------------------------------------------------------------------
|
| This section allows responders to see newly reported incidents
| if your workflow allows responders to accept/handle incidents.
|
|--------------------------------------------------------------------------
*/

$unassignedIncidents =
    fetchAllRows(
        "SELECT
            id,
            title,
            description,
            location,
            status,
            priority,
            created_at
         FROM incidents
         WHERE assigned_to IS NULL
         AND LOWER(status) IN (
             'pending',
             'new',
             'reported'
         )
         ORDER BY
            CASE
                WHEN LOWER(priority) = 'critical'
                    THEN 1
                WHEN LOWER(priority) = 'high'
                    THEN 2
                WHEN LOWER(priority) = 'medium'
                    THEN 3
                ELSE 4
            END,
            created_at DESC
         LIMIT 5"
    );


/*
|--------------------------------------------------------------------------
| NOTIFICATION COUNT
|--------------------------------------------------------------------------
*/

$notificationCount = 0;


/*
|--------------------------------------------------------------------------
| CHECK NOTIFICATIONS TABLE
|--------------------------------------------------------------------------
|
| If the notifications table exists and contains responder_id,
| retrieve unread notifications.
|--------------------------------------------------------------------------
*/

try {

    $notificationRow =
        fetchOneRow(
            "SELECT COUNT(*) AS total
             FROM notifications
             WHERE user_id = ?
             AND (
                 is_read = 0
                 OR is_read IS NULL
             )",
            [
                $responderId
            ]
        );


    if ($notificationRow) {

        $notificationCount =
            (int) (
                $notificationRow['total']
                ?? 0
            );
    }

} catch (Throwable $e) {

    $notificationCount = 0;
}


/*
|--------------------------------------------------------------------------
| PAGE TITLE
|--------------------------------------------------------------------------
*/

$pageTitle =
    'Responder Dashboard';


/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/


?>


<main class="responder-dashboard-page">

    <!-- ============================================================
         DASHBOARD HEADER
         ============================================================ -->

    <section class="page-header responder-dashboard-header">

        <div class="page-header-content">

            <div>

                <span class="page-eyebrow">
                    CANTILAN SMERT RESPONDER PORTAL
                </span>

                <h1>
                    Welcome,
                    <?= e($responderName) ?>
                </h1>

                <p>
                    Monitor your assigned emergency incidents
                    and respond to active situations.
                </p>

            </div>


            <div class="dashboard-header-actions">

                <a
                    href="incidents.php"
                    class="btn btn-primary"
                >
                    View Incidents
                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         NOTIFICATION BANNER
         ============================================================ -->

   


    <!-- ============================================================
         STATISTICS
         ============================================================ -->

    <section class="stats-grid responder-stats-grid">


        <!-- ASSIGNED -->

        <div class="stat-card stat-card-blue">

            <div class="stat-card-content">

                <span class="stat-label">
                    Total Assigned
                </span>

                <strong class="stat-value">
                    <?= e($totalAssigned) ?>
                </strong>

                <small>
                    Incidents assigned to you
                </small>

            </div>


            <div class="stat-card-icon">
                📋
            </div>

        </div>


        <!-- ACTIVE -->

        <div class="stat-card stat-card-orange">

            <div class="stat-card-content">

                <span class="stat-label">
                    Active Incidents
                </span>

                <strong class="stat-value">
                    <?= e($activeAssigned) ?>
                </strong>

                <small>
                    Require your attention
                </small>

            </div>


            <div class="stat-card-icon">
                🚨
            </div>

        </div>


        <!-- PENDING -->

        <div class="stat-card stat-card-yellow">

            <div class="stat-card-content">

                <span class="stat-label">
                    Pending
                </span>

                <strong class="stat-value">
                    <?= e($pendingIncidents) ?>
                </strong>

                <small>
                    Waiting for response
                </small>

            </div>


            <div class="stat-card-icon">
                ⏱
            </div>

        </div>


        <!-- RESOLVED -->

        <div class="stat-card stat-card-green">

            <div class="stat-card-content">

                <span class="stat-label">
                    Resolved
                </span>

                <strong class="stat-value">
                    <?= e($resolvedIncidents) ?>
                </strong>

                <small>
                    Completed incidents
                </small>

            </div>


            <div class="stat-card-icon">
                ✓
            </div>

        </div>

    </section>


    <!-- ============================================================
         MAIN DASHBOARD GRID
         ============================================================ -->

    <section class="dashboard-content-grid">


        <!-- ========================================================
             ACTIVE INCIDENTS
             ======================================================== -->

        <div class="dashboard-panel active-incidents-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        PRIORITY RESPONSE
                    </span>

                    <h2>
                        Active Incidents
                    </h2>

                </div>


                <a
                    href="incidents.php"
                    class="panel-action"
                >
                    View All
                </a>

            </div>


            <?php if (!empty($activeIncidents)): ?>

                <div class="incident-list">

                    <?php foreach (
                        $activeIncidents
                        as $incident
                    ): ?>

                        <?php

                        $priority =
                            strtolower(
                                $incident['priority']
                                ?? 'normal'
                            );

                        $status =
                            strtolower(
                                $incident['status']
                                ?? 'pending'
                            );

                        ?>


                        <article
                            class="incident-list-item priority-<?= e($priority) ?>"
                        >

                            <div class="incident-list-indicator"></div>


                            <div class="incident-list-content">

                                <div class="incident-list-top">

                                    <span class="incident-id">
                                        Incident #<?= e(
                                            $incident['id']
                                        ) ?>
                                    </span>


                                    <span
                                        class="priority-badge priority-<?= e(
                                            $priority
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucfirst(
                                                $priority
                                            )
                                        ) ?>
                                    </span>

                                </div>


                                <h3>
                                    <?= e(
                                        $incident['title']
                                        ?? 'Emergency Incident'
                                    ) ?>
                                </h3>


                                <?php if (
                                    !empty(
                                        $incident['description']
                                    )
                                ): ?>

                                    <p>
                                        <?= e(
                                            mb_strimwidth(
                                                $incident['description'],
                                                0,
                                                130,
                                                '...'
                                            )
                                        ) ?>
                                    </p>

                                <?php endif; ?>


                                <div class="incident-list-meta">

                                    <?php if (
                                        !empty(
                                            $incident['location']
                                        )
                                    ): ?>

                                        <span>
                                            📍
                                            <?= e(
                                                $incident['location']
                                            ) ?>
                                        </span>

                                    <?php endif; ?>


                                    <span
                                        class="status-badge status-<?= e(
                                            str_replace(
                                                ' ',
                                                '_',
                                                $status
                                            )
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $status
                                                )
                                            )
                                        ) ?>
                                    </span>

                                </div>

                            </div>


                            <div class="incident-list-action">

                                <a
                                    href="incidents.php?id=<?= e(
                                        $incident['id']
                                    ) ?>"
                                    class="btn btn-small btn-secondary"
                                >
                                    Open
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <div class="empty-state-icon">
                        ✓
                    </div>

                    <h3>
                        No active incidents
                    </h3>

                    <p>
                        You currently have no active incidents
                        requiring your response.
                    </p>

                </div>

            <?php endif; ?>

        </div>


        <!-- ========================================================
             QUICK ACTIONS
             ======================================================== -->

        <div class="dashboard-panel quick-actions-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        RESPONDER TOOLS
                    </span>

                    <h2>
                        Quick Actions
                    </h2>

                </div>

            </div>


            <div class="quick-actions-grid">


                <a
                    href="incidents.php"
                    class="quick-action"
                >

                    <span class="quick-action-icon">
                        🚨
                    </span>

                    <span class="quick-action-content">

                        <strong>
                            My Incidents
                        </strong>

                        <small>
                            View assigned incidents
                        </small>

                    </span>

                </a>


                <a
                    href="incidents.php?status=active"
                    class="quick-action"
                >

                    <span class="quick-action-icon">
                        ⚡
                    </span>

                    <span class="quick-action-content">

                        <strong>
                            Active Response
                        </strong>

                        <small>
                            View incidents needing action
                        </small>

                    </span>

                </a>


                <a
                    href="incidents.php?status=pending"
                    class="quick-action"
                >

                    <span class="quick-action-icon">
                        ⏱
                    </span>

                    <span class="quick-action-content">

                        <strong>
                            Pending
                        </strong>

                        <small>
                            Check pending incidents
                        </small>

                    </span>

                </a>


                
            </div>

        </div>


    </section>


    <!-- ============================================================
         RECENT INCIDENTS
         ============================================================ -->

    <section class="dashboard-panel recent-incidents-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    INCIDENT HISTORY
                </span>

                <h2>
                    Recent Assigned Incidents
                </h2>

            </div>


            <a
                href="incidents.php"
                class="panel-action"
            >
                View All Incidents
            </a>

        </div>


        <?php if (!empty($recentIncidents)): ?>

            <div class="table-responsive">

                <table class="data-table responder-incidents-table">

                    <thead>

                        <tr>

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
                                Date
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach (
                            $recentIncidents
                            as $incident
                        ): ?>

                            <?php

                            $priority =
                                strtolower(
                                    $incident['priority']
                                    ?? 'normal'
                                );

                            $status =
                                strtolower(
                                    $incident['status']
                                    ?? 'pending'
                                );

                            $incidentDate =
                                $incident['created_at']
                                ?? $incident['updated_at']
                                ?? null;

                            ?>


                            <tr>

                                <td>

                                    <div class="table-incident-title">

                                        <strong>
                                            <?= e(
                                                $incident['title']
                                                ?? 'Emergency Incident'
                                            ) ?>
                                        </strong>

                                        <span>
                                            #<?= e(
                                                $incident['id']
                                            ) ?>
                                        </span>

                                    </div>

                                </td>


                                <td>

                                    <span class="table-location">

                                        📍

                                        <?= e(
                                            $incident['location']
                                            ?? 'Location unavailable'
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <span
                                        class="priority-badge priority-<?= e(
                                            $priority
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucfirst(
                                                $priority
                                            )
                                        ) ?>
                                    </span>

                                </td>


                                <td>

                                    <span
                                        class="status-badge status-<?= e(
                                            str_replace(
                                                ' ',
                                                '_',
                                                $status
                                            )
                                        ) ?>"
                                    >
                                        <?= e(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $status
                                                )
                                            )
                                        ) ?>
                                    </span>

                                </td>


                                <td>

                                    <?php if ($incidentDate): ?>

                                        <time
                                            datetime="<?= e(
                                                $incidentDate
                                            ) ?>"
                                        >
                                            <?= e(
                                                date(
                                                    'M d, Y h:i A',
                                                    strtotime(
                                                        $incidentDate
                                                    )
                                                )
                                            ) ?>
                                        </time>

                                    <?php else: ?>

                                        —
                                        
                                    <?php endif; ?>

                                </td>


                                <td>

                                    <a
                                        href="incidents.php?id=<?= e(
                                            $incident['id']
                                        ) ?>"
                                        class="btn btn-small btn-secondary"
                                    >
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <div class="empty-state-icon">
                    📋
                </div>

                <h3>
                    No assigned incidents
                </h3>

                <p>
                    You have not been assigned any incidents yet.
                </p>

            </div>

        <?php endif; ?>

    </section>


    <!-- ============================================================
         AVAILABLE INCIDENTS
         ============================================================ -->

    <?php if (!empty($unassignedIncidents)): ?>

        <section class="dashboard-panel available-incidents-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        AVAILABLE RESPONSE
                    </span>

                    <h2>
                        New Reported Incidents
                    </h2>

                </div>


                <a
                    href="incidents.php?status=pending"
                    class="panel-action"
                >
                    View All
                </a>

            </div>


            <div class="available-incidents-list">

                <?php foreach (
                    $unassignedIncidents
                    as $incident
                ): ?>

                    <?php

                    $priority =
                        strtolower(
                            $incident['priority']
                            ?? 'normal'
                        );

                    ?>


                    <article
                        class="available-incident-card priority-<?= e(
                            $priority
                        ) ?>"
                    >

                        <div class="available-incident-priority">

                            <span>
                                <?= e(
                                    strtoupper(
                                        $priority
                                    )
                                ) ?>
                            </span>

                        </div>


                        <div class="available-incident-content">

                            <span class="incident-id">
                                #<?= e(
                                    $incident['id']
                                ) ?>
                            </span>

                            <h3>
                                <?= e(
                                    $incident['title']
                                    ?? 'Emergency Incident'
                                ) ?>
                            </h3>


                            <?php if (
                                !empty(
                                    $incident['location']
                                )
                            ): ?>

                                <p>
                                    📍
                                    <?= e(
                                        $incident['location']
                                    ) ?>
                                </p>

                            <?php endif; ?>

                        </div>


                        <div class="available-incident-action">

                            <a
                                href="incidents.php?id=<?= e(
                                    $incident['id']
                                ) ?>"
                                class="btn btn-small btn-primary"
                            >
                                View Incident
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- ============================================================
         RESPONDER INFORMATION
         ============================================================ -->

    <section class="dashboard-panel responder-profile-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    MY ACCOUNT
                </span>

                <h2>
                    Responder Information
                </h2>

            </div>

        </div>


        <div class="responder-profile">

            <div class="responder-profile-avatar">

                <?= e(
                    strtoupper(
                        substr(
                            $responderName,
                            0,
                            1
                        )
                    )
                ) ?>

            </div>


            <div class="responder-profile-details">

                <h3>
                    <?= e(
                        $responderName
                    ) ?>
                </h3>


                <div class="responder-profile-meta">

                    <span>

                        <strong>
                            Username:
                        </strong>

                        <?= e(
                            $responder['username']
                            ?? '—'
                        ) ?>

                    </span>


                    <span>

                        <strong>
                            Email:
                        </strong>

                        <?= e(
                            $responder['email']
                            ?? '—'
                        ) ?>

                    </span>


                    <span>

                        <strong>
                            Role:
                        </strong>

                        Responder

                    </span>

                </div>

            </div>


            <div class="responder-profile-status">

                <span class="online-status">

                    <span></span>

                    Online

                </span>

            </div>

        </div>

    </section>


    <!-- ============================================================
         RESPONSE REMINDER
         ============================================================ -->

    <section class="responder-reminder">

        <div class="responder-reminder-icon">
            🚨
        </div>


        <div class="responder-reminder-content">

            <strong>
                Emergency Response Reminder
            </strong>

            <p>
                Always verify the incident location and
                situation details before responding.
                Keep your status updated so the command
                center can monitor your response.
            </p>

        </div>

    </section>


</main>


<script>

/*
|--------------------------------------------------------------------------
| RESPONDER DASHBOARD NOTIFICATION POLLING
|--------------------------------------------------------------------------
|
| This checks the notification API periodically.
| It will silently stop if the endpoint is unavailable.
|--------------------------------------------------------------------------
*/

(function () {

    const notificationBadge =
        document.querySelector(
            '.notification-count'
        );


    function checkNotifications()
    {

        fetch(
            '../api/notifications.php',
            {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept':
                        'application/json'
                }
            }
        )

        .then(
            function (response) {

                if (!response.ok) {
                    throw new Error(
                        'Notification request failed.'
                    );
                }

                return response.json();

            }
        )

        .then(
            function (data) {

                if (
                    !data ||
                    typeof data !==
                    'object'
                ) {
                    return;
                }


                /*
                |----------------------------------------------------------
                | Support several possible API response formats.
                |----------------------------------------------------------
                */

                let count = 0;


                if (
                    typeof data.unread_count !==
                    'undefined'
                ) {

                    count =
                        parseInt(
                            data.unread_count,
                            10
                        );

                } else if (
                    typeof data.count !==
                    'undefined'
                ) {

                    count =
                        parseInt(
                            data.count,
                            10
                        );

                } else if (
                    Array.isArray(
                        data.notifications
                    )
                ) {

                    count =
                        data.notifications.length;
                }


                if (
                    notificationBadge &&
                    !isNaN(count)
                ) {

                    notificationBadge.textContent =
                        count > 99
                            ? '99+'
                            : count;

                    notificationBadge.style.display =
                        count > 0
                            ? ''
                            : 'none';
                }

            }
        )

        .catch(
            function () {

                /*
                |----------------------------------------------------------
                | Notification API is optional.
                | Do not interrupt the dashboard if unavailable.
                |----------------------------------------------------------
                */

            }
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK EVERY 30 SECONDS
    |--------------------------------------------------------------------------
    */

    setInterval(
        checkNotifications,
        30000
    );

})();

</script>



<style id="smert-login-inspired-theme">
/* SMERT responder pages: inspired by the supplied login screen */
:root {
  --smert-navy:#103b68;
  --smert-blue:#155a96;
  --smert-red:#df303b;
  --smert-ink:#172b4d;
  --smert-muted:#71819b;
  --smert-border:#e1e8f1;
  --smert-surface:#fff;
}
html { min-height:100%; }
body {
  min-height:100vh;
  background:
    radial-gradient(ellipse at 15% 12%, rgba(255,255,255,.08), transparent 32%),
    linear-gradient(125deg,#142f4d 0%,#0d416e 52%,#293451 100%) !important;
  color:var(--smert-ink);
}
main, .responder-dashboard-page, .responder-incidents-page {
  background:transparent !important;
}
.responder-dashboard-page, .responder-incidents-page, .rg-wrap {
  max-width:1320px;
  margin-left:auto !important;
  margin-right:auto !important;
  padding-left:24px !important;
  padding-right:24px !important;
}
.page-header, .responder-dashboard-header, .responder-incidents-header, .rg-hero {
  color:#fff !important;
  background:linear-gradient(120deg,#103b68,#17609d) !important;
  border:1px solid rgba(255,255,255,.14) !important;
  border-radius:18px !important;
  box-shadow:0 14px 35px rgba(0,0,0,.16) !important;
  overflow:hidden;
}
.page-header h1, .page-header h2, .page-header p,
.page-header .page-eyebrow, .rg-hero h1, .rg-hero p { color:#fff !important; }
.page-eyebrow, .panel-eyebrow, .stat-label {
  letter-spacing:.08em;
  text-transform:uppercase;
  font-weight:800;
}
.stats-grid, .responder-stats-grid, .responder-incident-stats { gap:18px !important; }
.stat-card, .dashboard-panel, .notification-banner,
.incident-filter-panel, .rg-section, .rg-card, .rg-panel {
  background:#fff !important;
  border:1px solid rgba(222,231,242,.95) !important;
  border-radius:16px !important;
  box-shadow:0 10px 28px rgba(4,23,48,.13) !important;
  color:var(--smert-ink);
}
.stat-card { padding:22px !important; }
.stat-value { color:var(--smert-ink) !important; }
.stat-label, .stat-card small, .dashboard-panel p { color:var(--smert-muted); }
.panel-header { border-bottom:1px solid #edf1f6; }
.panel-header h2, .dashboard-panel h2, .dashboard-panel h3,
.rg-section h2, .rg-card h2 { color:var(--smert-ink); }
.btn-primary, .rg-btn.primary, button.btn-primary {
  background:var(--smert-red) !important;
  border-color:var(--smert-red) !important;
  color:#fff !important;
  border-radius:9px !important;
  box-shadow:0 6px 14px rgba(223,48,59,.18);
}
.btn-primary:hover, .rg-btn.primary:hover { filter:brightness(.95); transform:translateY(-1px); }
.btn-secondary, .rg-btn.secondary {
  border-radius:9px !important;
}
.quick-action, .incident-list-item, .rg-group-card {
  border-radius:12px !important;
}
input, select, textarea {
  border-color:#d8e2ef !important;
  border-radius:9px !important;
}
input:focus, select:focus, textarea:focus {
  outline:0;
  border-color:#397fc0 !important;
  box-shadow:0 0 0 3px rgba(57,127,192,.12) !important;
}
.smert-footer, footer.smert-footer {
  margin-top:48px;
  background:#fff !important;
  border-top:4px solid var(--smert-red) !important;
}
@media(max-width:700px) {
  .responder-dashboard-page, .responder-incidents-page, .rg-wrap {
    padding-left:14px !important; padding-right:14px !important;
  }
  .page-header, .rg-hero { border-radius:13px !important; }
}
</style>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>