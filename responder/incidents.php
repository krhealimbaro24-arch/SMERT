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
    | HELPER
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

        $stmt =
            executeQuery(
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


        $result =
            $stmt->get_result();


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
        $rows =
            fetchAllRows(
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
    | LOAD RESPONDER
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
    | SEARCH / FILTERS
    |--------------------------------------------------------------------------
    */

    $search =
        trim(
            $_GET['search']
            ?? ''
        );


    $statusFilter =
        strtolower(
            trim(
                $_GET['status']
                ?? ''
            )
        );


    $priorityFilter =
        strtolower(
            trim(
                $_GET['priority']
                ?? ''
            )
        );


    $view =
        strtolower(
            trim(
                $_GET['view']
                ?? 'assigned'
            )
        );


    /*
    |--------------------------------------------------------------------------
    | VALID FILTER VALUES
    |--------------------------------------------------------------------------
    */

    $allowedStatuses = [

        'pending',
        'new',
        'reported',
        'assigned',
        'responding',
        'in_progress',
        'on_scene',
        'resolved',
        'completed',
        'closed',
        'cancelled'

    ];


    $allowedPriorities = [

        'critical',
        'high',
        'medium',
        'low',
        'normal'

    ];


    if (
        $statusFilter !== '' &&
        !in_array(
            $statusFilter,
            $allowedStatuses,
            true
        )
    ) {

        $statusFilter = '';
    }


    if (
        $priorityFilter !== '' &&
        !in_array(
            $priorityFilter,
            $allowedPriorities,
            true
        )
    ) {

        $priorityFilter = '';
    }


    if (
        !in_array(
            $view,
            [
                'assigned',
                'available',
                'all'
            ],
            true
        )
    ) {

        $view = 'assigned';
    }


    /*
    |--------------------------------------------------------------------------
    | BUILD INCIDENT QUERY
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            i.id,
            i.title,
            i.description,
            i.location,
            i.status,
            i.priority,
            i.assigned_to,
            i.assigned_group_id,
            i.authorized_person,
            (SELECT rr.evidence_image FROM incident_resolution_requests rr
             WHERE rr.incident_id = i.id ORDER BY rr.id DESC LIMIT 1) AS resolution_evidence_image,
            (SELECT rr.request_status FROM incident_resolution_requests rr
             WHERE rr.incident_id = i.id ORDER BY rr.id DESC LIMIT 1) AS resolution_request_status,
            g.name AS assigned_group_name,
            i.created_at,
            i.updated_at,
            i.facebook_post_id,
            i.facebook_post_url,
            i.source
        FROM incidents i
        LEFT JOIN responder_groups g ON g.id = i.assigned_group_id
        WHERE 1 = 1
    ";


    $params = [];


    /*
    |--------------------------------------------------------------------------
    | INCIDENT VISIBILITY
    |--------------------------------------------------------------------------
    */

    if ($view === 'assigned') {

        $sql .= "
            AND i.assigned_to = ?
        ";

        $params[] =
            $responderId;


    } elseif ($view === 'available') {

        $sql .= "
            AND i.assigned_to IS NULL
            AND LOWER(i.status) IN (
                'pending',
                'new',
                'reported'
            )
        ";


    } else {

        /*
        |--------------------------------------------------------------------------
        | ALL INCIDENTS
        |--------------------------------------------------------------------------
        |
        | Responder can see:
        | - incidents assigned to themselves
        | - unassigned incidents
        |
        */

        $sql .= "
            AND (
                i.assigned_to = ?
                OR i.assigned_to IS NULL
            )
        ";

        $params[] =
            $responderId;
    }


    /*
    |--------------------------------------------------------------------------
    | SEARCH
    |--------------------------------------------------------------------------
    */

    if ($search !== '') {

        $sql .= "
            AND (
                i.title LIKE ?
                OR i.description LIKE ?
                OR i.location LIKE ?
                OR CAST(i.id AS CHAR) LIKE ?
            )
        ";


        $searchTerm =
            '%' . $search . '%';


        $params[] =
            $searchTerm;

        $params[] =
            $searchTerm;

        $params[] =
            $searchTerm;

        $params[] =
            $searchTerm;
    }


    /*
    |--------------------------------------------------------------------------
    | STATUS FILTER
    |--------------------------------------------------------------------------
    */

    if ($statusFilter !== '') {

        $sql .= "
            AND LOWER(i.status) = ?
        ";

        $params[] =
            $statusFilter;
    }


    /*
    |--------------------------------------------------------------------------
    | PRIORITY FILTER
    |--------------------------------------------------------------------------
    */

    if ($priorityFilter !== '') {

        $sql .= "
            AND LOWER(i.priority) = ?
        ";

        $params[] =
            $priorityFilter;
    }


    /*
    |--------------------------------------------------------------------------
    | ORDER
    |--------------------------------------------------------------------------
    */

    $sql .= "
        ORDER BY
            CASE
                WHEN LOWER(i.priority) = 'critical'
                    THEN 1
                WHEN LOWER(i.priority) = 'high'
                    THEN 2
                WHEN LOWER(i.priority) = 'medium'
                    THEN 3
                WHEN LOWER(i.priority) = 'low'
                    THEN 4
                ELSE 5
            END,
            COALESCE(i.updated_at, i.created_at) DESC
    ";


    /*
    |--------------------------------------------------------------------------
    | GET INCIDENTS
    |--------------------------------------------------------------------------
    */

    $incidents =
        fetchAllRows(
            $sql,
            $params
        );


    /*
    |--------------------------------------------------------------------------
    | TOTAL ASSIGNED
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
    | TOTAL AVAILABLE
    |--------------------------------------------------------------------------
    */

    $totalAvailableRow =
        fetchOneRow(
            "SELECT COUNT(*) AS total
            FROM incidents
            WHERE assigned_to IS NULL
            AND LOWER(status) IN (
                'pending',
                'new',
                'reported'
            )"
        );


    $totalAvailable =
        (int) (
            $totalAvailableRow['total']
            ?? 0
        );


    /*
    |--------------------------------------------------------------------------
    | ACTIVE ASSIGNED
    |--------------------------------------------------------------------------
    */

    $totalActiveRow =
        fetchOneRow(
            "SELECT COUNT(*) AS total
            FROM incidents
            WHERE assigned_to = ?
            AND LOWER(status) NOT IN (
                'resolved',
                'completed',
                'closed',
                'cancelled'
            )",
            [
                $responderId
            ]
        );


    $totalActive =
        (int) (
            $totalActiveRow['total']
            ?? 0
        );


    /*
    |--------------------------------------------------------------------------
    | UNREAD NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    $notificationCount = 0;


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
    | SELECTED INCIDENT
    |--------------------------------------------------------------------------
    */

    $selectedIncident = null;


    if (
        isset(
            $_GET['id']
        ) &&
        is_numeric(
            $_GET['id']
        )
    ) {

        $incidentId =
            (int) $_GET['id'];


        /*
        |--------------------------------------------------------------------------
        | RESPONDER CAN OPEN:
        | - Own assigned incidents
        | - Unassigned incidents
        |--------------------------------------------------------------------------
        */

        $selectedIncident =
            fetchOneRow(
                "SELECT
                    i.id,
                    i.title,
                    i.description,
                    i.location,
                    i.status,
                    i.priority,
                    i.assigned_to,
                    i.assigned_group_id,
                    i.authorized_person,
                    g.name AS assigned_group_name,
                    i.created_at,
                    i.updated_at,
                    i.facebook_post_id,
                    i.facebook_post_url,
                    i.source,
                    u.name AS responder_name
                FROM incidents i
                LEFT JOIN users u
                    ON u.id = i.assigned_to
                LEFT JOIN responder_groups g
                    ON g.id = i.assigned_group_id
                WHERE i.id = ?
                AND (
                    i.assigned_to = ?
                    OR i.assigned_to IS NULL
                )
                LIMIT 1",
                [
                    $incidentId,
                    $responderId
                ]
            );
    }


    /*
    |--------------------------------------------------------------------------
    | PAGE TITLE
    |--------------------------------------------------------------------------
    */

    $pageTitle =
        'My Incidents';


    /*
    |--------------------------------------------------------------------------
    | INCLUDE HEADER
    |--------------------------------------------------------------------------
    */


    ?>


    
    <style>
        .facebook-source-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-width: 105px;
            padding: 7px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .facebook-source-link:hover {
            transform: translateY(-1px);
            opacity: 0.92;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }
        .facebook-source-post {
            background: #eaf3ff;
            border: 1px solid #bfdbfe;
            color: #1877f2;
        }
        .facebook-source-live {
            background: #fff1f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        .facebook-source-none {
            color: var(--text-muted, #6b7280);
            font-size: 12px;
        }
        @media (max-width: 900px) {
            .facebook-source-link {
                min-width: 0;
                padding: 6px 8px;
                font-size: 10px;
            }
        }
    </style>

<main class="responder-incidents-page">


        <!-- ============================================================
            PAGE HEADER
            ============================================================ -->

        <section class="page-header responder-incidents-header">

            <div class="page-header-content">

                <div>

                    <span class="page-eyebrow">
                        SMERT RESPONDER PORTAL
                    </span>

                    <h1>
                        Incidents
                    </h1>

                    <p>
                        Monitor emergency incidents and update
                        the status of incidents assigned to you.
                    </p>

                </div>


                <div class="dashboard-header-actions">

                    <a href="responder_groups.php" class="btn btn-secondary">
                        Response Groups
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
            NOTIFICATION
            ============================================================ -->

        <?php if ($notificationCount > 0): ?>

            <section class="notification-banner">

                <div class="notification-banner-icon">
                    !
                </div>

                <div class="notification-banner-content">

                    <strong>
                        <?= e(
                            $notificationCount
                        ) ?>

                        unread notification<?= $notificationCount !== 1 ? 's' : '' ?>
                    </strong>

                    <p>
                        There are new incident updates available.
                    </p>

                </div>

            </section>

        <?php endif; ?>


        <!-- ============================================================
            SUMMARY CARDS
            ============================================================ -->

        <section class="stats-grid responder-incident-stats">


            <div class="stat-card stat-card-blue">

                <div class="stat-card-content">

                    <span class="stat-label">
                        My Incidents
                    </span>

                    <strong class="stat-value">
                        <?= e(
                            $totalAssigned
                        ) ?>
                    </strong>

                    <small>
                        Assigned to you
                    </small>

                </div>

                <div class="stat-card-icon">
                    📋
                </div>

            </div>


            <div class="stat-card stat-card-orange">

                <div class="stat-card-content">

                    <span class="stat-label">
                        Active
                    </span>

                    <strong class="stat-value">
                        <?= e(
                            $totalActive
                        ) ?>
                    </strong>

                    <small>
                        Need response
                    </small>

                </div>

                <div class="stat-card-icon">
                    🚨
                </div>

            </div>


            <div class="stat-card stat-card-yellow">

                <div class="stat-card-content">

                    <span class="stat-label">
                        Available
                    </span>

                    <strong class="stat-value">
                        <?= e(
                            $totalAvailable
                        ) ?>
                    </strong>

                    <small>
                        Unassigned reports
                    </small>

                </div>

                <div class="stat-card-icon">
                    ⚡
                </div>

            </div>

        </section>


        <!-- ============================================================
            FILTERS
            ============================================================ -->

        <section class="dashboard-panel incident-filter-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        INCIDENT SEARCH
                    </span>

                    <h2>
                        Find Incidents
                    </h2>

                </div>

            </div>


            <form
                method="GET"
                action="incidents.php"
                class="incident-filter-form"
            >


                <!-- VIEW -->

                <div class="form-group">

                    <label for="view">
                        View
                    </label>

                    <select
                        id="view"
                        name="view"
                    >

                        <option
                            value="assigned"
                            <?= $view === 'assigned'
                                ? 'selected'
                                : '' ?>
                        >
                            My Incidents
                        </option>

                        <option
                            value="available"
                            <?= $view === 'available'
                                ? 'selected'
                                : '' ?>
                        >
                            Available Incidents
                        </option>

                        <option
                            value="all"
                            <?= $view === 'all'
                                ? 'selected'
                                : '' ?>
                        >
                            All Visible
                        </option>

                    </select>

                </div>


                <!-- SEARCH -->

                <div class="form-group filter-search">

                    <label for="search">
                        Search
                    </label>

                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= e(
                            $search
                        ) ?>"
                        placeholder="Search incident, location..."
                    >

                </div>


                <!-- STATUS -->

                <div class="form-group">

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

                        <?php foreach (
                            $allowedStatuses
                            as $status
                        ): ?>

                            <option
                                value="<?= e($status) ?>"
                                <?= $statusFilter === $status
                                    ? 'selected'
                                    : '' ?>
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
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- PRIORITY -->

                <div class="form-group">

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

                        <?php foreach (
                            $allowedPriorities
                            as $priority
                        ): ?>

                            <option
                                value="<?= e($priority) ?>"
                                <?= $priorityFilter === $priority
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


                <!-- BUTTON -->

                <div class="form-group filter-action">

                    <label>
                        &nbsp;
                    </label>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Search
                    </button>

                </div>


                <!-- CLEAR -->

                <?php if (
                    $search !== '' ||
                    $statusFilter !== '' ||
                    $priorityFilter !== '' ||
                    $view !== 'assigned'
                ): ?>

                    <div class="form-group filter-action">

                        <label>
                            &nbsp;
                        </label>

                        <a
                            href="incidents.php"
                            class="btn btn-secondary"
                        >
                            Clear
                        </a>

                    </div>

                <?php endif; ?>


            </form>

        </section>


        <!-- ============================================================
            INCIDENT DETAILS
            ============================================================ -->

        <?php if ($selectedIncident): ?>

            <?php

            $selectedStatus =
                strtolower(
                    $selectedIncident['status']
                    ?? 'pending'
                );


            $selectedPriority =
                strtolower(
                    $selectedIncident['priority']
                    ?? 'normal'
                );

            ?>


            <section
                class="dashboard-panel incident-detail-panel"
                id="incident-details"
            >

                <div class="panel-header">

                    <div>

                        <span class="panel-eyebrow">
                            INCIDENT DETAILS
                        </span>

                        <h2>
                            Incident #<?= e(
                                $selectedIncident['id']
                            ) ?>
                        </h2>

                    </div>


                    <a
                        href="incidents.php?<?= e(
                            http_build_query(
                                [
                                    'view' =>
                                        $view,
                                    'search' =>
                                        $search,
                                    'status' =>
                                        $statusFilter,
                                    'priority' =>
                                        $priorityFilter
                                ]
                            )
                        ) ?>"
                        class="btn btn-secondary"
                    >
                        Close
                    </a>

                </div>


                <div class="incident-detail-content">


                    <!-- TITLE -->

                    <div class="incident-detail-title">

                        <div>

                            <span class="incident-id">
                                Incident #<?= e(
                                    $selectedIncident['id']
                                ) ?>
                            </span>

                            <h3>
                                <?= e(
                                    $selectedIncident['title']
                                    ?? 'Emergency Incident'
                                ) ?>
                            </h3>

                        </div>


                        <div class="incident-detail-badges">

                            <span
                                class="priority-badge priority-<?= e(
                                    $selectedPriority
                                ) ?>"
                            >
                                <?= e(
                                    ucfirst(
                                        $selectedPriority
                                    )
                                ) ?>
                            </span>


                            <span
                                class="status-badge status-<?= e(
                                    str_replace(
                                        ' ',
                                        '_',
                                        $selectedStatus
                                    )
                                ) ?>"
                            >
                                <?= e(
                                    ucwords(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $selectedStatus
                                        )
                                    )
                                ) ?>
                            </span>

                        </div>

                    </div>


                    <!-- INFORMATION -->

                    <div class="incident-detail-grid">


                        <div class="incident-detail-field">

                            <span>
                                Location
                            </span>

                            <strong>
                                📍
                                <?= e(
                                    $selectedIncident['location']
                                    ?? 'Location unavailable'
                                ) ?>
                            </strong>

                        </div>


                        <div class="incident-detail-field">

                            <span>
                                Assigned Responder
                            </span>

                            <strong>

                                <?php if (
                                    !empty(
                                        $selectedIncident[
                                            'responder_name'
                                        ]
                                    )
                                ): ?>

                                    <?= e(
                                        $selectedIncident[
                                            'responder_name'
                                        ]
                                    ) ?>

                                <?php else: ?>

                                    Unassigned

                                <?php endif; ?>

                            </strong>

                        </div>


                        <div class="incident-detail-field">
                            <span>Assigned Group</span>
                            <strong><?= e($selectedIncident['assigned_group_name'] ?? 'No group assigned') ?></strong>
                        </div>

                        <div class="incident-detail-field">

                            <span>
                                Reported
                            </span>

                            <strong>

                                <?php if (
                                    !empty(
                                        $selectedIncident[
                                            'created_at'
                                        ]
                                    )
                                ): ?>

                                    <?= e(
                                        date(
                                            'M d, Y h:i A',
                                            strtotime(
                                                $selectedIncident[
                                                    'created_at'
                                                ]
                                            )
                                        )
                                    ) ?>

                                <?php else: ?>

                                    —

                                <?php endif; ?>

                            </strong>

                        </div>


                        <div class="incident-detail-field">

                            <span>
                                Last Updated
                            </span>

                            <strong>

                                <?php if (
                                    !empty(
                                        $selectedIncident[
                                            'updated_at'
                                        ]
                                    )
                                ): ?>

                                    <?= e(
                                        date(
                                            'M d, Y h:i A',
                                            strtotime(
                                                $selectedIncident[
                                                    'updated_at'
                                                ]
                                            )
                                        )
                                    ) ?>

                                <?php else: ?>

                                    —

                                <?php endif; ?>

                            </strong>

                        </div>


                    </div>


                    <!-- DESCRIPTION -->

                    <div class="incident-description">

                        <span>
                            Description
                        </span>

                        <p>

                            <?php if (
                                !empty(
                                    $selectedIncident[
                                        'description'
                                    ]
                                )
                            ): ?>

                                <?= nl2br(
                                    e(
                                        $selectedIncident[
                                            'description'
                                        ]
                                    )
                                ) ?>

                            <?php else: ?>

                                No description provided.

                            <?php endif; ?>

                        </p>

                    </div>


                    <!-- ACTION -->

                    <div class="incident-detail-actions">

                        <a
                            href="update_status.php?id=<?= e(
                                $selectedIncident['id']
                            ) ?>"
                            class="btn btn-primary"
                        >
                            Update Incident Status
                        </a>


                        <?php if (
                            empty(
                                $selectedIncident[
                                    'assigned_to'
                                ]
                            )
                        ): ?>

                            <a
                                href="update_status.php?id=<?= e(
                                    $selectedIncident['id']
                                ) ?>&action=accept"
                                class="btn btn-success"
                            >
                                Accept Incident
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

        <?php endif; ?>


        <!-- ============================================================
            INCIDENT LIST
            ============================================================ -->

        <section class="dashboard-panel incidents-list-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        <?= $view === 'assigned'
                            ? 'MY ASSIGNED INCIDENTS'
                            : (
                                $view === 'available'
                                    ? 'AVAILABLE INCIDENTS'
                                    : 'ALL VISIBLE INCIDENTS'
                            ) ?>
                    </span>

                    <h2>
                        Incident List
                    </h2>

                </div>


                <span class="incident-result-count">

                    <?= e(
                        count(
                            $incidents
                        )
                    ) ?>

                    result<?= count($incidents) !== 1 ? 's' : '' ?>

                </span>

            </div>


            <?php if (!empty($incidents)): ?>


                <!-- ====================================================
                    DESKTOP TABLE
                    ==================================================== -->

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
                                    Assigned To
                                </th>

                                <th>
                                    Assigned Group
                                </th>
                                <th>Authorized Person</th>
                                <th>Resolution Evidence</th>

                                <th>
                                    Reported
                                </th>

                                <th>
                                    Facebook Source <br>Live / Post
                                </th>

                                <th>
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach (
                                $incidents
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


                                $isMine =
                                    (
                                        (int) (
                                            $incident[
                                                'assigned_to'
                                            ]
                                            ?? 0
                                        )
                                        ===
                                        $responderId
                                    );


                                ?>


                                <tr
                                    class="<?= $isMine
                                        ? 'incident-row-assigned'
                                        : 'incident-row-available' ?>"
                                >


                                    <!-- INCIDENT -->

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


                                    <!-- LOCATION -->

                                    <td>

                                        <span class="table-location">

                                            📍

                                            <?= e(
                                                $incident['location']
                                                ?? 'Unavailable'
                                            ) ?>

                                        </span>

                                    </td>


                                    <!-- PRIORITY -->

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


                                    <!-- STATUS -->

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


                                    <!-- ASSIGNED -->

                                    <td>

                                        <?php if ($isMine): ?>

                                            <span
                                                class="assignment-badge assignment-mine"
                                            >
                                                You
                                            </span>

                                        <?php elseif (
                                            empty(
                                                $incident[
                                                    'assigned_to'
                                                ]
                                            )
                                        ): ?>

                                            <span
                                                class="assignment-badge assignment-unassigned"
                                            >
                                                Unassigned
                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="assignment-badge"
                                            >
                                                Assigned
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ASSIGNED GROUP -->
                                    <td>
                                        <?php if (!empty($incident['assigned_group_name'])): ?>
                                            <span class="assignment-badge"><?= e($incident['assigned_group_name']) ?></span>
                                        <?php else: ?>
                                            <span class="facebook-source-none">No group</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($incident['authorized_person'] ?? '—') ?></td>
                                    <td>
                                        <?php if (!empty($incident['resolution_evidence_image'])): ?>
                                            <a href="../<?= e(ltrim($incident['resolution_evidence_image'], '/')) ?>" target="_blank" rel="noopener noreferrer">
                                                <img src="../<?= e(ltrim($incident['resolution_evidence_image'], '/')) ?>" alt="Resolution evidence" loading="lazy" style="width:76px;height:58px;object-fit:cover;border-radius:7px;border:1px solid #cbd5e1">
                                            </a>
                                            <small><?= e(ucfirst($incident['resolution_request_status'] ?? 'submitted')) ?></small>
                                        <?php else: ?>
                                            <span>—</span>
                                        <?php endif; ?>
                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $incident[
                                                    'created_at'
                                                ]
                                            )
                                        ): ?>

                                            <time
                                                datetime="<?= e(
                                                    $incident[
                                                        'created_at'
                                                    ]
                                                ) ?>"
                                            >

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


                                    <!-- FACEBOOK SOURCE -->

                                    <td>

                                        <?php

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

                                        $isFacebookLive = in_array(
                                            $facebookSource,
                                            [
                                                'facebook_live',
                                                'facebook-live',
                                                'live'
                                            ],
                                            true
                                        );

                                        ?>

                                        <?php if ($facebookUrl !== ''): ?>

                                            <a
                                                href="<?= e($facebookUrl) ?>"
                                                class="facebook-source-link <?= $isFacebookLive
                                                    ? 'facebook-source-live'
                                                    : 'facebook-source-post' ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Open Facebook <?= $isFacebookLive
                                                    ? 'Live'
                                                    : 'post' ?>"
                                            >

                                                <?php if ($isFacebookLive): ?>

                                                    <span aria-hidden="true">🔴</span>
                                                    Facebook Live

                                                <?php else: ?>

                                                    <span aria-hidden="true">f</span>
                                                    Facebook Post /<br> Click to View

                                                <?php endif; ?>

                                            </a>

                                        <?php else: ?>

                                            <span class="facebook-source-none">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <div class="table-actions">

                                            <a
                                                href="incidents.php?<?= e(
                                                    http_build_query(
                                                        array_merge(
                                                            [
                                                                'id' =>
                                                                    $incident['id']
                                                            ],
                                                            [
                                                                'view' =>
                                                                    $view
                                                            ],
                                                            [
                                                                'search' =>
                                                                    $search
                                                            ],
                                                            [
                                                                'status' =>
                                                                    $statusFilter
                                                            ],
                                                            [
                                                                'priority' =>
                                                                    $priorityFilter
                                                            ]
                                                        )
                                                    )
                                                ) ?>#incident-details"
                                                class="btn btn-small btn-secondary"
                                            >
                                                View
                                            </a>


                                            <?php if ($isMine): ?>

                                                <a
                                                    href="update_status.php?id=<?= e(
                                                        $incident['id']
                                                    ) ?>"
                                                    class="btn btn-small btn-primary"
                                                >
                                                    Update
                                                </a>

                                            <?php elseif (
                                                empty(
                                                    $incident[
                                                        'assigned_to'
                                                    ]
                                                )
                                            ): ?>

                                                <a
                                                    href="update_status.php?id=<?= e(
                                                        $incident['id']
                                                    ) ?>&action=accept"
                                                    class="btn btn-small btn-success"
                                                >
                                                    Accept
                                                </a>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


                <!-- ====================================================
                    MOBILE INCIDENT CARDS
                    ==================================================== -->

                <div class="mobile-incident-list">

                    <?php foreach (
                        $incidents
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


                        $isMine =
                            (
                                (int) (
                                    $incident[
                                        'assigned_to'
                                    ]
                                    ?? 0
                                )
                                ===
                                $responderId
                            );

                        ?>


                        <article
                            class="mobile-incident-card priority-<?= e(
                                $priority
                            ) ?>"
                        >

                            <div class="mobile-incident-card-header">

                                <span class="incident-id">

                                    #<?= e(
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


                            <div class="mobile-incident-info">

                                <span>

                                    📍

                                    <?= e(
                                        $incident['location']
                                        ?? 'Unavailable'
                                    ) ?>

                                </span>


                                <span>

                                    Status:

                                    <strong>

                                        <?= e(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $status
                                                )
                                            )
                                        ) ?>

                                    </strong>

                                </span>


                                <span>

                                    Assigned:

                                    <strong>

                                        <?= $isMine
                                            ? 'You'
                                            : (
                                                empty(
                                                    $incident[
                                                        'assigned_to'
                                                    ]
                                                )
                                                    ? 'Unassigned'
                                                    : 'Another responder'
                                            ) ?>

                                    </strong>

                                </span>

                            </div>


                            <div class="mobile-incident-actions">

                                <a
                                    href="incidents.php?id=<?= e(
                                        $incident['id']
                                    ) ?>&view=<?= e(
                                        $view
                                    ) ?>#incident-details"
                                    class="btn btn-small btn-secondary"
                                >
                                    View
                                </a>


                                <?php if ($isMine): ?>

                                    <a
                                        href="update_status.php?id=<?= e(
                                            $incident['id']
                                        ) ?>"
                                        class="btn btn-small btn-primary"
                                    >
                                        Update
                                    </a>

                                <?php elseif (
                                    empty(
                                        $incident[
                                            'assigned_to'
                                        ]
                                    )
                                ): ?>

                                    <a
                                        href="update_status.php?id=<?= e(
                                            $incident['id']
                                        ) ?>&action=accept"
                                        class="btn btn-small btn-success"
                                    >
                                        Accept
                                    </a>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


            <?php else: ?>


                <!-- ====================================================
                    EMPTY STATE
                    ==================================================== -->

                <div class="empty-state">

                    <div class="empty-state-icon">
                        ✓
                    </div>

                    <h3>
                        No incidents found
                    </h3>

                    <p>

                        <?php if (
                            $search !== '' ||
                            $statusFilter !== '' ||
                            $priorityFilter !== ''
                        ): ?>

                            No incidents match your current
                            search and filter settings.

                        <?php elseif (
                            $view === 'available'
                        ): ?>

                            There are currently no available
                            incidents.

                        <?php else: ?>

                            You currently have no assigned incidents.

                        <?php endif; ?>

                    </p>


                    <?php if (
                        $search !== '' ||
                        $statusFilter !== '' ||
                        $priorityFilter !== '' ||
                        $view !== 'assigned'
                    ): ?>

                        <a
                            href="incidents.php"
                            class="btn btn-secondary"
                        >
                            Clear Filters
                        </a>

                    <?php endif; ?>

                </div>


            <?php endif; ?>

        </section>


        <!-- ============================================================
            RESPONSE INFORMATION
            ============================================================ -->

        <section class="responder-reminder">

            <div class="responder-reminder-icon">
                🚨
            </div>


            <div class="responder-reminder-content">

                <strong>
                    Response Reminder
                </strong>

                <p>
                    Keep your incident status updated while responding.
                    This allows the SMERT command center to monitor
                    emergency response activity in real time.
                </p>

            </div>

        </section>


    </main>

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




    <script>

    /*
    |--------------------------------------------------------------------------
    | AUTO REFRESH
    |--------------------------------------------------------------------------
    |
    | Refresh the incident list every 30 seconds only when the user
    | is not viewing a specific incident.
    |--------------------------------------------------------------------------
    */

    (function () {

        const hasSelectedIncident =
            <?= $selectedIncident
                ? 'true'
                : 'false' ?>;


        if (hasSelectedIncident) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Do not refresh while user is typing.
        |--------------------------------------------------------------------------
        */

        let isTyping = false;


        const searchInput =
            document.getElementById(
                'search'
            );


        if (searchInput) {

            searchInput.addEventListener(
                'focus',
                function () {
                    isTyping = true;
                }
            );


            searchInput.addEventListener(
                'blur',
                function () {
                    isTyping = false;
                }
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Refresh
        |--------------------------------------------------------------------------
        */

        setInterval(
            function () {

                if (isTyping) {
                    return;
                }


                /*
                |--------------------------------------------------------------
                | Only refresh when page is visible.
                |--------------------------------------------------------------
                */

                if (
                    document.visibilityState !==
                    'visible'
                ) {
                    return;
                }


                /*
                |--------------------------------------------------------------
                | Preserve current filters.
                |--------------------------------------------------------------
                */

                const currentUrl =
                    new URL(
                        window.location.href
                    );


                /*
                |--------------------------------------------------------------
                | Reload the page.
                |--------------------------------------------------------------
                */

                window.location.reload();

            },
            30000
        );

    })();

    </script>


    <?php

    require_once __DIR__ . '/../includes/footer.php';

    ?>