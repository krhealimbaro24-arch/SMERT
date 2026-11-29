<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/header1.php';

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


function fetchOne($sql, $params = [])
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


function fetchAll($sql, $params = [])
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


function getCount($sql, $params = [])
{
    $row = fetchOne(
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
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (
    empty(
        $_SESSION['csrf_token']
    )
) {

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}

$csrfToken =
    $_SESSION['csrf_token'];


/*
|--------------------------------------------------------------------------
| CURRENT ADMIN
|--------------------------------------------------------------------------
*/

$currentAdminId =
    (int) (
        $_SESSION['user_id'] ?? 0
    );

$adminName =
    $_SESSION['name']
    ?? $_SESSION['username']
    ?? $_SESSION['full_name']
    ?? 'Administrator';


/*
|--------------------------------------------------------------------------
| ACTION MESSAGES
|--------------------------------------------------------------------------
*/

$successMessage = '';
$errorMessage = '';


/*
|--------------------------------------------------------------------------
| HANDLE POST ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken =
        $_POST['csrf_token'] ?? '';


    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $postedToken
        )
    ) {

        $errorMessage =
            'Invalid security token. Please try again.';

    } else {

        $action =
            $_POST['action'] ?? '';


        /*
        |--------------------------------------------------------------------------
        | CREATE RESPONDER
        |--------------------------------------------------------------------------
        */

        if ($action === 'create') {

            $name =
                trim(
                    $_POST['name'] ?? ''
                );

            $username =
                trim(
                    $_POST['username'] ?? ''
                );

            $email =
                trim(
                    $_POST['email'] ?? ''
                );

            $password =
                $_POST['password'] ?? '';

            $status =
                strtolower(
                    trim(
                        $_POST['status'] ?? 'active'
                    )
                );


            if ($name === '') {

                $errorMessage =
                    'Full name is required.';

            } elseif ($username === '') {

                $errorMessage =
                    'Username is required.';

            } elseif (!preg_match(
                '/^[A-Za-z0-9._-]{3,50}$/',
                $username
            )) {

                $errorMessage =
                    'Username may only contain letters, numbers, dots, underscores, and hyphens.';

            } elseif (
                $email !== '' &&
                !filter_var(
                    $email,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                $errorMessage =
                    'Please enter a valid email address.';

            } elseif (
                strlen($password) < 8
            ) {

                $errorMessage =
                    'Password must be at least 8 characters.';

            } elseif (
                !in_array(
                    $status,
                    ['active', 'inactive'],
                    true
                )
            ) {

                $errorMessage =
                    'Invalid account status.';

            } else {

                $existingUser =
                    fetchOne(
                        "SELECT id
                         FROM users
                         WHERE username = ?
                         LIMIT 1",
                        [$username]
                    );


                if ($existingUser) {

                    $errorMessage =
                        'That username is already in use.';

                } else {

                    if ($email !== '') {

                        $existingEmail =
                            fetchOne(
                                "SELECT id
                                 FROM users
                                 WHERE email = ?
                                 LIMIT 1",
                                [$email]
                            );

                        if ($existingEmail) {

                            $errorMessage =
                                'That email address is already in use.';
                        }
                    }


                    if ($errorMessage === '') {

                        $hashedPassword =
                            password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            );


                        $stmt =
                            executeQuery(
                                "INSERT INTO users
                                (
                                    name,
                                    username,
                                    email,
                                    password,
                                    role,
                                    status,
                                    created_at
                                )
                                VALUES
                                (?, ?, ?, ?, 'responder', ?, NOW())",
                                [
                                    $name,
                                    $username,
                                    $email !== ''
                                        ? $email
                                        : null,
                                    $hashedPassword,
                                    $status
                                ]
                            );


                        if ($stmt) {

                            $successMessage =
                                'Responder account created successfully.';

                        } else {

                            $errorMessage =
                                'Unable to create responder account.';
                        }
                    }
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | UPDATE RESPONDER
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'update') {

            $userId =
                (int) (
                    $_POST['user_id'] ?? 0
                );

            $name =
                trim(
                    $_POST['name'] ?? ''
                );

            $username =
                trim(
                    $_POST['username'] ?? ''
                );

            $email =
                trim(
                    $_POST['email'] ?? ''
                );

            $password =
                $_POST['password'] ?? '';

            $status =
                strtolower(
                    trim(
                        $_POST['status'] ?? 'active'
                    )
                );


            if ($userId <= 0) {

                $errorMessage =
                    'Invalid user ID.';

            } elseif ($name === '') {

                $errorMessage =
                    'Full name is required.';

            } elseif ($username === '') {

                $errorMessage =
                    'Username is required.';

            } elseif (!preg_match(
                '/^[A-Za-z0-9._-]{3,50}$/',
                $username
            )) {

                $errorMessage =
                    'Username contains invalid characters.';

            } elseif (
                $email !== '' &&
                !filter_var(
                    $email,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                $errorMessage =
                    'Please enter a valid email address.';

            } elseif (
                !in_array(
                    $status,
                    ['active', 'inactive'],
                    true
                )
            ) {

                $errorMessage =
                    'Invalid account status.';

            } else {

                $existingUser =
                    fetchOne(
                        "SELECT id
                         FROM users
                         WHERE username = ?
                         AND id != ?
                         LIMIT 1",
                        [
                            $username,
                            $userId
                        ]
                    );


                if ($existingUser) {

                    $errorMessage =
                        'That username is already in use.';

                } else {

                    if ($email !== '') {

                        $existingEmail =
                            fetchOne(
                                "SELECT id
                                 FROM users
                                 WHERE email = ?
                                 AND id != ?
                                 LIMIT 1",
                                [
                                    $email,
                                    $userId
                                ]
                            );

                        if ($existingEmail) {

                            $errorMessage =
                                'That email address is already in use.';
                        }
                    }


                    if ($errorMessage === '') {

                        if ($password !== '') {

                            if (
                                strlen($password) < 8
                            ) {

                                $errorMessage =
                                    'New password must be at least 8 characters.';

                            } else {

                                $hashedPassword =
                                    password_hash(
                                        $password,
                                        PASSWORD_DEFAULT
                                    );

                                $stmt =
                                    executeQuery(
                                        "UPDATE users
                                         SET
                                            name = ?,
                                            username = ?,
                                            email = ?,
                                            password = ?,
                                            status = ?
                                         WHERE id = ?
                                         AND LOWER(role) = 'responder'",
                                        [
                                            $name,
                                            $username,
                                            $email !== ''
                                                ? $email
                                                : null,
                                            $hashedPassword,
                                            $status,
                                            $userId
                                        ]
                                    );
                            }

                        } else {

                            $stmt =
                                executeQuery(
                                    "UPDATE users
                                     SET
                                        name = ?,
                                        username = ?,
                                        email = ?,
                                        status = ?
                                     WHERE id = ?
                                     AND LOWER(role) = 'responder'",
                                    [
                                        $name,
                                        $username,
                                        $email !== ''
                                            ? $email
                                            : null,
                                        $status,
                                        $userId
                                    ]
                                );
                        }


                        if (
                            $errorMessage === ''
                        ) {

                            if ($stmt) {

                                $successMessage =
                                    'Responder account updated successfully.';

                            } else {

                                $errorMessage =
                                    'Unable to update responder account.';
                            }
                        }
                    }
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | DELETE RESPONDER
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'delete') {

            $userId =
                (int) (
                    $_POST['user_id'] ?? 0
                );


            if ($userId <= 0) {

                $errorMessage =
                    'Invalid user ID.';

            } elseif (
                $userId === $currentAdminId
            ) {

                $errorMessage =
                    'You cannot delete your own account from this page.';

            } else {

                $responder =
                    fetchOne(
                        "SELECT id
                         FROM users
                         WHERE id = ?
                         AND LOWER(role) = 'responder'
                         LIMIT 1",
                        [$userId]
                    );


                if (!$responder) {

                    $errorMessage =
                        'Responder account not found.';

                } else {

                    /*
                     * Remove responder assignment from incidents first.
                     * This prevents foreign-key problems if responder_id
                     * is linked to the users table.
                     */

                    executeQuery(
                        "UPDATE incidents
                         SET responder_id = NULL
                         WHERE responder_id = ?",
                        [$userId]
                    );


                    $stmt =
                        executeQuery(
                            "DELETE FROM users
                             WHERE id = ?
                             AND LOWER(role) = 'responder'",
                            [$userId]
                        );


                    if ($stmt) {

                        $successMessage =
                            'Responder account deleted successfully.';

                    } else {

                        $errorMessage =
                            'Unable to delete responder account.';
                    }
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | TOGGLE ACCOUNT STATUS
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'toggle_status') {

            $userId =
                (int) (
                    $_POST['user_id'] ?? 0
                );


            if ($userId <= 0) {

                $errorMessage =
                    'Invalid user ID.';

            } else {

                $user =
                    fetchOne(
                        "SELECT id, status
                         FROM users
                         WHERE id = ?
                         AND LOWER(role) = 'responder'
                         LIMIT 1",
                        [$userId]
                    );


                if (!$user) {

                    $errorMessage =
                        'Responder account not found.';

                } else {

                    $currentStatus =
                        strtolower(
                            $user['status']
                            ?? 'active'
                        );

                    $newStatus =
                        $currentStatus === 'active'
                            ? 'inactive'
                            : 'active';


                    $stmt =
                        executeQuery(
                            "UPDATE users
                             SET status = ?
                             WHERE id = ?
                             AND LOWER(role) = 'responder'",
                            [
                                $newStatus,
                                $userId
                            ]
                        );


                    if ($stmt) {

                        $successMessage =
                            'Responder account status changed to ' .
                            ucfirst($newStatus) .
                            '.';

                    } else {

                        $errorMessage =
                            'Unable to change account status.';
                    }
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

$search =
    trim(
        $_GET['search'] ?? ''
    );

$statusFilter =
    strtolower(
        trim(
            $_GET['status'] ?? ''
        )
    );


$where = [
    "LOWER(u.role) = 'responder'"
];

$params = [];


if ($search !== '') {

    $where[] =
        "(
            u.name LIKE ?
            OR u.username LIKE ?
            OR u.email LIKE ?
        )";

    $searchValue =
        '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}


if (
    in_array(
        $statusFilter,
        ['active', 'inactive'],
        true
    )
) {

    $where[] =
        "LOWER(u.status) = ?";

    $params[] =
        $statusFilter;
}


$whereSql =
    'WHERE ' .
    implode(
        ' AND ',
        $where
    );


/*
|--------------------------------------------------------------------------
| GET RESPONDERS
|--------------------------------------------------------------------------
*/

$responders =
    fetchAll(
        "SELECT
            u.id,
            u.name,
            u.username,
            u.email,
            u.role,
            u.status,
            u.created_at,
            COUNT(i.id) AS assigned_incidents
         FROM users u
         LEFT JOIN incidents i
            ON i.responder_id = u.id
            AND LOWER(i.status) NOT IN
            ('resolved', 'closed', 'cancelled')
         $whereSql
         GROUP BY
            u.id,
            u.name,
            u.username,
            u.email,
            u.role,
            u.status,
            u.created_at
         ORDER BY u.created_at DESC",
        $params
    );


/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalResponders =
    getCount(
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(role) = 'responder'"
    );


$activeResponders =
    getCount(
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(role) = 'responder'
         AND LOWER(status) = 'active'"
    );


$inactiveResponders =
    getCount(
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(role) = 'responder'
         AND LOWER(status) = 'inactive'"
    );


$assignedResponders =
    getCount(
        "SELECT COUNT(DISTINCT responder_id) AS total
         FROM incidents
         WHERE responder_id IS NOT NULL
         AND LOWER(status) NOT IN
         ('resolved', 'closed', 'cancelled')"
    );


/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/


?>


<main class="admin-users-page">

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
                    Responder Management
                </h1>

                <p>
                    Create, manage, update, and remove
                    emergency responder accounts.
                </p>

            </div>


            <div class="page-header-actions">

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="openCreateUserModal()"
                >
                    + Add Responder
                </button>

            </div>

        </div>

    </section>


    <!-- ============================================================
         ALERTS
         ============================================================ -->

    <?php if ($successMessage !== ''): ?>

        <div class="alert alert-success">

            <span class="alert-icon">
                ✓
            </span>

            <div>
                <?= e($successMessage) ?>
            </div>

        </div>

    <?php endif; ?>


    <?php if ($errorMessage !== ''): ?>

        <div class="alert alert-danger">

            <span class="alert-icon">
                !
            </span>

            <div>
                <?= e($errorMessage) ?>
            </div>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         STATISTICS
         ============================================================ -->

    <section class="user-statistics">

        <div class="stat-card">

            <div class="stat-card-icon">
                👥
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Total Responders
                </span>

                <strong class="stat-value">
                    <?= e($totalResponders) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                ✓
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Active
                </span>

                <strong class="stat-value">
                    <?= e($activeResponders) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                —
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Inactive
                </span>

                <strong class="stat-value">
                    <?= e($inactiveResponders) ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-icon">
                ↻
            </div>

            <div class="stat-card-content">

                <span class="stat-label">
                    Currently Assigned
                </span>

                <strong class="stat-value">
                    <?= e($assignedResponders) ?>
                </strong>

            </div>

        </div>

    </section>


    <!-- ============================================================
         SEARCH / FILTER
         ============================================================ -->

    <section class="dashboard-panel user-filter-panel">

        <form
            method="GET"
            action="users.php"
            class="user-filter-form"
        >

            <div class="filter-group filter-search">

                <label for="userSearch">
                    Search Responders
                </label>

                <input
                    type="search"
                    id="userSearch"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Name, username, or email..."
                >

            </div>


            <div class="filter-group">

                <label for="userStatus">
                    Account Status
                </label>

                <select
                    id="userStatus"
                    name="status"
                >

                    <option value="">
                        All Statuses
                    </option>

                    <option
                        value="active"
                        <?= $statusFilter === 'active'
                            ? 'selected'
                            : '' ?>
                    >
                        Active
                    </option>

                    <option
                        value="inactive"
                        <?= $statusFilter === 'inactive'
                            ? 'selected'
                            : '' ?>
                    >
                        Inactive
                    </option>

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
                    href="users.php"
                    class="btn btn-secondary"
                >
                    Clear
                </a>

            </div>

        </form>

    </section>


    <!-- ============================================================
         RESPONDER TABLE
         ============================================================ -->

    <section class="dashboard-panel users-table-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    RESPONSE TEAM
                </span>

                <h2>
                    Responders
                </h2>

            </div>


            <span class="panel-count">
                <?= e(count($responders)) ?>
                responder(s)
            </span>

        </div>


        <div class="table-responsive">

            <table class="data-table users-table">

                <thead>

                    <tr>

                        <th>
                            Responder
                        </th>

                        <th>
                            Username
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Active Incidents
                        </th>

                        <th>
                            Created
                        </th>

                        <th>
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($responders)): ?>

                        <tr>

                            <td
                                colspan="7"
                                class="table-empty"
                            >

                                <div class="empty-state">

                                    <div class="empty-state-icon">
                                        👥
                                    </div>

                                    <h3>
                                        No responders found
                                    </h3>

                                    <p>
                                        Create a responder account
                                        to begin building your
                                        response team.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach (
                            $responders
                            as $responder
                        ): ?>

                            <?php

                            $responderId =
                                (int) (
                                    $responder['id']
                                    ?? 0
                                );

                            $responderStatus =
                                strtolower(
                                    $responder['status']
                                    ?? 'active'
                                );

                            $statusClass =
                                $responderStatus ===
                                'active'
                                    ? 'status-active'
                                    : 'status-inactive';

                            ?>

                            <tr>

                                <!-- NAME -->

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
                                            Responder
                                        </span>

                                    </div>

                                </td>


                                <!-- USERNAME -->

                                <td data-label="Username">

                                    <?= e(
                                        $responder[
                                            'username'
                                        ]
                                        ?? '—'
                                    ) ?>

                                </td>


                                <!-- EMAIL -->

                                <td data-label="Email">

                                    <?= e(
                                        $responder[
                                            'email'
                                        ]
                                        ?? '—'
                                    ) ?>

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
                                                $responderStatus
                                            )
                                        ) ?>

                                    </span>

                                </td>


                                <!-- ASSIGNED INCIDENTS -->

                                <td data-label="Active Incidents">

                                    <span
                                        class="incident-count-badge"
                                    >
                                        <?= e(
                                            $responder[
                                                'assigned_incidents'
                                            ]
                                            ?? 0
                                        ) ?>
                                    </span>

                                </td>


                                <!-- CREATED -->

                                <td data-label="Created">

                                    <?php if (
                                        !empty(
                                            $responder[
                                                'created_at'
                                            ]
                                        )
                                    ): ?>

                                        <time>

                                            <?= e(
                                                date(
                                                    'M d, Y',
                                                    strtotime(
                                                        $responder[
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
                                                            $responder[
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


                                <!-- ACTIONS -->

                                <td
                                    data-label="Actions"
                                    class="user-actions"
                                >

                                    <button
                                        type="button"
                                        class="btn btn-small btn-primary"
                                        onclick="openEditUserModal(<?= e(
                                            $responderId
                                        ) ?>)"
                                    >
                                        Edit
                                    </button>


                                    <form
                                        method="POST"
                                        action="users.php"
                                        class="inline-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(
                                                $csrfToken
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= e(
                                                $responderId
                                            ) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="btn btn-small btn-secondary"
                                        >

                                            <?= $responderStatus ===
                                                'active'
                                                ? 'Deactivate'
                                                : 'Activate' ?>

                                        </button>

                                    </form>


                                    <button
                                        type="button"
                                        class="btn btn-small btn-danger"
                                        onclick="deleteUser(<?= e(
                                            $responderId
                                        ) ?>)"
                                    >
                                        Delete
                                    </button>


                                    <form
                                        method="POST"
                                        action="users.php"
                                        id="deleteUserForm<?= e(
                                            $responderId
                                        ) ?>"
                                        class="hidden-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(
                                                $csrfToken
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= e(
                                                $responderId
                                            ) ?>"
                                        >

                                    </form>

                                </td>

                            </tr>


                            <!-- ==================================================
                                 EDIT USER MODAL
                                 ================================================== -->

                            <div
                                class="user-modal"
                                id="editUserModal<?= e(
                                    $responderId
                                ) ?>"
                                aria-hidden="true"
                            >

                                <div
                                    class="user-modal-overlay"
                                    onclick="closeEditUserModal(<?= e(
                                        $responderId
                                    ) ?>)"
                                ></div>


                                <div
                                    class="user-modal-content"
                                    role="dialog"
                                    aria-modal="true"
                                >

                                    <div class="modal-header">

                                        <div>

                                            <span class="panel-eyebrow">
                                                RESPONDER ACCOUNT
                                            </span>

                                            <h2>
                                                Edit Responder
                                            </h2>

                                        </div>


                                        <button
                                            type="button"
                                            class="modal-close"
                                            onclick="closeEditUserModal(<?= e(
                                                $responderId
                                            ) ?>)"
                                        >
                                            ×
                                        </button>

                                    </div>


                                    <div class="modal-body">

                                        <form
                                            method="POST"
                                            action="users.php"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(
                                                    $csrfToken
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= e(
                                                    $responderId
                                                ) ?>"
                                            >


                                            <div class="form-grid">

                                                <div class="form-group">

                                                    <label>
                                                        Responder
                                    
                                                    </label>

                                                    <input
                                                        type="text"
                                                        name="name"
                                                        value="<?= e(
                                                            $responder[
                                                                'name'
                                                            ]
                                                            ?? ''
                                                        ) ?>"
                                                        required
                                                    >

                                                </div>


                                                <div class="form-group">

                                                    <label>
                                                        Username
                                                    </label>

                                                    <input
                                                        type="text"
                                                        name="username"
                                                        value="<?= e(
                                                            $responder[
                                                                'username'
                                                            ]
                                                            ?? ''
                                                        ) ?>"
                                                        required
                                                    >

                                                </div>


                                                <div class="form-group">

                                                    <label>
                                                        Email
                                                    </label>

                                                    <input
                                                        type="email"
                                                        name="email"
                                                        value="<?= e(
                                                            $responder[
                                                                'email'
                                                            ]
                                                            ?? ''
                                                        ) ?>"
                                                    >

                                                </div>


                                                <div class="form-group">

                                                    <label>
                                                        Account Status
                                                    </label>

                                                    <select
                                                        name="status"
                                                    >

                                                        <option
                                                            value="active"
                                                            <?= $responderStatus ===
                                                                'active'
                                                                ? 'selected'
                                                                : '' ?>
                                                        >
                                                            Active
                                                        </option>

                                                        <option
                                                            value="inactive"
                                                            <?= $responderStatus ===
                                                                'inactive'
                                                                ? 'selected'
                                                                : '' ?>
                                                        >
                                                            Inactive
                                                        </option>

                                                    </select>

                                                </div>


                                                <div class="form-group form-group-full">

                                                    <label>
                                                        New Password
                                                    </label>

                                                    <input
                                                        type="password"
                                                        name="password"
                                                        minlength="8"
                                                        autocomplete="new-password"
                                                        placeholder="Leave blank to keep current password"
                                                    >

                                                    <small>
                                                        Only enter a password
                                                        if you want to change it.
                                                    </small>

                                                </div>

                                            </div>


                                            <div class="modal-actions">

                                                <button
                                                    type="button"
                                                    class="btn btn-secondary"
                                                    onclick="closeEditUserModal(<?= e(
                                                        $responderId
                                                    ) ?>)"
                                                >
                                                    Cancel
                                                </button>


                                                <button
                                                    type="submit"
                                                    class="btn btn-primary"
                                                >
                                                    Save Changes
                                                </button>

                                            </div>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>


<!-- ================================================================
     CREATE RESPONDER MODAL
     ================================================================ -->

<div
    class="user-modal"
    id="createUserModal"
    aria-hidden="true"
>

    <div
        class="user-modal-overlay"
        onclick="closeCreateUserModal()"
    ></div>


    <div
        class="user-modal-content"
        role="dialog"
        aria-modal="true"
    >

        <div class="modal-header">

            <div>

                <span class="panel-eyebrow">
                    RESPONSE TEAM
                </span>

                <h2>
                    Add Responder
                </h2>

            </div>


            <button
                type="button"
                class="modal-close"
                onclick="closeCreateUserModal()"
            >
                ×
            </button>

        </div>


        <div class="modal-body">

            <form
                method="POST"
                action="users.php"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(
                        $csrfToken
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="create"
                >


                <div class="form-grid">

                    <div class="form-group">

                        <label for="createName">
                            Responder
                        </label>

                        <input
                            type="text"
                            id="createName"
                            name="name"
                            placeholder="Enter responder name"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="createUsername">
                            Username
                        </label>

                        <input
                            type="text"
                            id="createUsername"
                            name="username"
                            placeholder="Enter username"
                            minlength="3"
                            maxlength="50"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="createEmail">
                            Email
                        </label>

                        <input
                            type="email"
                            id="createEmail"
                            name="email"
                            placeholder="Enter email address"
                        >

                    </div>


                    <div class="form-group">

                        <label for="createStatus">
                            Account Status
                        </label>

                        <select
                            id="createStatus"
                            name="status"
                        >

                            <option
                                value="active"
                                selected
                            >
                                Active
                            </option>

                            <option value="inactive">
                                Inactive
                            </option>

                        </select>

                    </div>


                    <div class="form-group form-group-full">

                        <label for="createPassword">
                            Password
                        </label>

                        <input
                            type="password"
                            id="createPassword"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimum 8 characters"
                            required
                        >

                        <small>
                            The password will be securely hashed
                            before being stored.
                        </small>

                    </div>

                </div>


                <div class="modal-actions">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        onclick="closeCreateUserModal()"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Create Responder
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
/*
|--------------------------------------------------------------------------
| CREATE USER MODAL
|--------------------------------------------------------------------------
*/

function openCreateUserModal() {

    const modal =
        document.getElementById(
            'createUserModal'
        );

    if (!modal) {
        return;
    }

    modal.classList.add('active');

    modal.setAttribute(
        'aria-hidden',
        'false'
    );

    document.body.classList.add(
        'modal-open'
    );
}


function closeCreateUserModal() {

    const modal =
        document.getElementById(
            'createUserModal'
        );

    if (!modal) {
        return;
    }

    modal.classList.remove(
        'active'
    );

    modal.setAttribute(
        'aria-hidden',
        'true'
    );

    document.body.classList.remove(
        'modal-open'
    );
}


/*
|--------------------------------------------------------------------------
| EDIT USER MODAL
|--------------------------------------------------------------------------
*/

function openEditUserModal(id) {

    const modal =
        document.getElementById(
            'editUserModal' + id
        );

    if (!modal) {
        return;
    }

    modal.classList.add('active');

    modal.setAttribute(
        'aria-hidden',
        'false'
    );

    document.body.classList.add(
        'modal-open'
    );
}


function closeEditUserModal(id) {

    const modal =
        document.getElementById(
            'editUserModal' + id
        );

    if (!modal) {
        return;
    }

    modal.classList.remove(
        'active'
    );

    modal.setAttribute(
        'aria-hidden',
        'true'
    );

    document.body.classList.remove(
        'modal-open'
    );
}


/*
|--------------------------------------------------------------------------
| DELETE USER
|--------------------------------------------------------------------------
*/

function deleteUser(id) {

    const confirmed =
        window.confirm(
            'Are you sure you want to delete this responder account? Any active incident assignments will be removed. This action cannot be undone.'
        );

    if (!confirmed) {
        return;
    }

    const form =
        document.getElementById(
            'deleteUserForm' + id
        );

    if (form) {
        form.submit();
    }
}


/*
|--------------------------------------------------------------------------
| ESCAPE KEY
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'keydown',
    function (event) {

        if (event.key !== 'Escape') {
            return;
        }


        document
            .querySelectorAll(
                '.user-modal.active'
            )
            .forEach(
                function (modal) {

                    modal.classList.remove(
                        'active'
                    );

                    modal.setAttribute(
                        'aria-hidden',
                        'true'
                    );

                }
            );


        document.body.classList.remove(
            'modal-open'
        );

    }
);
</script>


<?php
require_once __DIR__ . '/../includes/footer.php';
?>