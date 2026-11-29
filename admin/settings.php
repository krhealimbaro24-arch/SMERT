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
| FETCH ONE
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['smert_csrf_token'])) {

    $_SESSION['smert_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


$csrfToken =
    $_SESSION['smert_csrf_token'];


/*
|--------------------------------------------------------------------------
| CURRENT ADMIN ID
|--------------------------------------------------------------------------
*/

$adminId =
    (int) (
        $_SESSION['user_id']
        ?? 0
    );


if ($adminId <= 0) {

    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| LOAD ADMIN ACCOUNT
|--------------------------------------------------------------------------
*/

$admin =
    fetchOne(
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
            $adminId
        ]
    );


if (!$admin) {

    session_unset();
    session_destroy();

    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| MESSAGE VARIABLES
|--------------------------------------------------------------------------
*/

$successMessage = '';
$errorMessage = '';


/*
|--------------------------------------------------------------------------
| HANDLE SETTINGS FORM
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | CSRF VALIDATION
    |--------------------------------------------------------------------------
    */

    $submittedToken =
        $_POST['csrf_token']
        ?? '';

    if (
        !hash_equals(
            $csrfToken,
            $submittedToken
        )
    ) {

        $errorMessage =
            'Invalid security token. Please refresh the page and try again.';

    } else {

        $action =
            $_POST['action']
            ?? '';


        /*
        |--------------------------------------------------------------------------
        | UPDATE PROFILE
        |--------------------------------------------------------------------------
        */

        if ($action === 'update_profile') {

            $name =
                trim(
                    $_POST['name']
                    ?? ''
                );

            $username =
                trim(
                    $_POST['username']
                    ?? ''
                );

            $email =
                trim(
                    $_POST['email']
                    ?? ''
                );


            /*
            |--------------------------------------------------------------
            | VALIDATION
            |--------------------------------------------------------------
            */

            if ($name === '') {

                $errorMessage =
                    'Name is required.';

            } elseif ($username === '') {

                $errorMessage =
                    'Username is required.';

            } elseif (
                $email !== '' &&
                !filter_var(
                    $email,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                $errorMessage =
                    'Please enter a valid email address.';

            } else {

                /*
                |----------------------------------------------------------
                | CHECK DUPLICATE USERNAME
                |----------------------------------------------------------
                */

                $existingUsername =
                    fetchOne(
                        "SELECT id
                         FROM users
                         WHERE username = ?
                         AND id != ?
                         LIMIT 1",
                        [
                            $username,
                            $adminId
                        ]
                    );


                if ($existingUsername) {

                    $errorMessage =
                        'That username is already being used.';

                } else {

                    /*
                    |------------------------------------------------------
                    | CHECK DUPLICATE EMAIL
                    |------------------------------------------------------
                    */

                    $existingEmail = null;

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
                                    $adminId
                                ]
                            );
                    }


                    if ($existingEmail) {

                        $errorMessage =
                            'That email address is already being used.';

                    } else {

                        /*
                        |--------------------------------------------------
                        | UPDATE
                        |--------------------------------------------------
                        */

                        $stmt =
                            executeQuery(
                                "UPDATE users
                                 SET
                                    name = ?,
                                    username = ?,
                                    email = ?
                                 WHERE id = ?",
                                [
                                    $name,
                                    $username,
                                    $email,
                                    $adminId
                                ]
                            );


                        if ($stmt) {

                            /*
                            |--------------------------------------------------
                            | UPDATE SESSION INFORMATION
                            |--------------------------------------------------
                            */

                            $_SESSION['name'] =
                                $name;

                            $_SESSION['username'] =
                                $username;


                            $admin['name'] =
                                $name;

                            $admin['username'] =
                                $username;

                            $admin['email'] =
                                $email;


                            $successMessage =
                                'Your profile has been updated successfully.';

                        } else {

                            $errorMessage =
                                'Unable to update your profile. Please try again.';
                        }
                    }
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CHANGE PASSWORD
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'change_password') {

            $currentPassword =
                $_POST['current_password']
                ?? '';

            $newPassword =
                $_POST['new_password']
                ?? '';

            $confirmPassword =
                $_POST['confirm_password']
                ?? '';


            /*
            |--------------------------------------------------------------
            | GET CURRENT PASSWORD
            |--------------------------------------------------------------
            */

            $passwordRecord =
                fetchOne(
                    "SELECT password
                     FROM users
                     WHERE id = ?
                     LIMIT 1",
                    [
                        $adminId
                    ]
                );


            if (!$passwordRecord) {

                $errorMessage =
                    'Unable to verify your account.';

            } elseif (
                $currentPassword === ''
            ) {

                $errorMessage =
                    'Please enter your current password.';

            } elseif (
                !password_verify(
                    $currentPassword,
                    $passwordRecord['password']
                )
            ) {

                $errorMessage =
                    'Your current password is incorrect.';

            } elseif (
                strlen($newPassword) < 8
            ) {

                $errorMessage =
                    'Your new password must contain at least 8 characters.';

            } elseif (
                $newPassword !== $confirmPassword
            ) {

                $errorMessage =
                    'The new passwords do not match.';

            } elseif (
                password_verify(
                    $newPassword,
                    $passwordRecord['password']
                )
            ) {

                $errorMessage =
                    'Your new password must be different from your current password.';

            } else {

                /*
                |----------------------------------------------------------
                | HASH PASSWORD
                |----------------------------------------------------------
                */

                $hashedPassword =
                    password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );


                $stmt =
                    executeQuery(
                        "UPDATE users
                         SET password = ?
                         WHERE id = ?",
                        [
                            $hashedPassword,
                            $adminId
                        ]
                    );


                if ($stmt) {

                    $successMessage =
                        'Your password has been changed successfully.';

                } else {

                    $errorMessage =
                        'Unable to change your password. Please try again.';
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | NOTIFICATION SETTINGS
        |--------------------------------------------------------------------------
        */

        elseif (
            $action === 'save_notifications'
        ) {

            /*
            |--------------------------------------------------------------------------
            | NOTE
            |--------------------------------------------------------------------------
            |
            | These preferences are stored in the PHP session for now.
            |
            | If your database later gets a notification_preferences
            | column/table, this section can be changed to permanently
            | store them.
            |
            |--------------------------------------------------------------------------
            */

            $newIncidentNotifications =
                isset(
                    $_POST[
                        'new_incident_notifications'
                    ]
                );

            $statusNotifications =
                isset(
                    $_POST[
                        'status_notifications'
                    ]
                );

            $responderNotifications =
                isset(
                    $_POST[
                        'responder_notifications'
                    ]
                );


            $_SESSION[
                'smert_notification_settings'
            ] = [

                'new_incident' =>
                    $newIncidentNotifications,

                'status_update' =>
                    $statusNotifications,

                'responder_activity' =>
                    $responderNotifications

            ];


            $successMessage =
                'Notification preferences have been saved.';
        }


        /*
        |--------------------------------------------------------------------------
        | UNKNOWN ACTION
        |--------------------------------------------------------------------------
        */

        else {

            $errorMessage =
                'Invalid settings action.';
        }
    }
}


/*
|--------------------------------------------------------------------------
| LOAD NOTIFICATION SETTINGS
|--------------------------------------------------------------------------
*/

$notificationSettings =
    $_SESSION[
        'smert_notification_settings'
    ]
    ?? [

        'new_incident' =>
            true,

        'status_update' =>
            true,

        'responder_activity' =>
            true
    ];


/*
|--------------------------------------------------------------------------
| SYSTEM INFORMATION
|--------------------------------------------------------------------------
*/

$systemVersion =
    '1.0.0';


$phpVersion =
    PHP_VERSION;


$databaseStatus =
    'Connected';


$serverTime =
    date(
        'F d, Y h:i:s A'
    );


/*
|--------------------------------------------------------------------------
| COUNT RESPONDERS
|--------------------------------------------------------------------------
*/

$responderCountRow =
    fetchOne(
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(role) = 'responder'"
    );


$responderCount =
    (int) (
        $responderCountRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| COUNT INCIDENTS
|--------------------------------------------------------------------------
*/

$incidentCountRow =
    fetchOne(
        "SELECT COUNT(*) AS total
         FROM incidents"
    );


$incidentCount =
    (int) (
        $incidentCountRow['total']
        ?? 0
    );


/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/



?>

<main class="admin-settings-page">

    <!-- ============================================================
         PAGE HEADER
         ============================================================ -->

    <section class="page-header settings-page-header">

        <div class="page-header-content">

            <div>

                <span class="page-eyebrow">
                    SMERT ADMINISTRATION
                </span>

                <h1>
                    Settings
                </h1>

                <p>
                    Manage your administrator account,
                    notification preferences, and system information.
                </p>

            </div>

        </div>

    </section>


    <!-- ============================================================
         ALERTS
         ============================================================ -->

    <?php if ($successMessage !== ''): ?>

        <div
            class="alert alert-success"
            role="alert"
        >

            <div class="alert-icon">
                ✓
            </div>

            <div class="alert-content">

                <strong>
                    Success
                </strong>

                <p>
                    <?= e($successMessage) ?>
                </p>

            </div>

        </div>

    <?php endif; ?>


    <?php if ($errorMessage !== ''): ?>

        <div
            class="alert alert-error"
            role="alert"
        >

            <div class="alert-icon">
                !
            </div>

            <div class="alert-content">

                <strong>
                    Error
                </strong>

                <p>
                    <?= e($errorMessage) ?>
                </p>

            </div>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         SETTINGS GRID
         ============================================================ -->

    <section class="settings-grid">

        <!-- ========================================================
             PROFILE SETTINGS
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        ACCOUNT
                    </span>

                    <h2>
                        Administrator Profile
                    </h2>

                </div>

            </div>


            <form
                method="POST"
                action="settings.php"
                class="settings-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="update_profile"
                >


                <div class="settings-profile-header">

                    <div class="settings-avatar">

                        <?= e(
                            strtoupper(
                                substr(
                                    $admin['name']
                                    ?? 'A',
                                    0,
                                    1
                                )
                            )
                        ) ?>

                    </div>


                    <div>

                        <strong>
                            <?= e(
                                $admin['name']
                                ?? 'Administrator'
                            ) ?>
                        </strong>

                        <span>
                            Administrator
                        </span>

                    </div>

                </div>


                <div class="form-group">

                    <label for="adminName">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="adminName"
                        name="name"
                        value="<?= e(
                            $admin['name']
                            ?? ''
                        ) ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="adminUsername">
                        Username
                    </label>

                    <input
                        type="text"
                        id="adminUsername"
                        name="username"
                        value="<?= e(
                            $admin['username']
                            ?? ''
                        ) ?>"
                        maxlength="50"
                        autocomplete="username"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="adminEmail">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="adminEmail"
                        name="email"
                        value="<?= e(
                            $admin['email']
                            ?? ''
                        ) ?>"
                        maxlength="150"
                        autocomplete="email"
                    >

                </div>


                <div class="form-group">

                    <label>
                        Account Role
                    </label>

                    <div class="readonly-field">

                        <span class="role-badge role-admin">
                            Administrator
                        </span>

                    </div>

                </div>


                <div class="settings-form-actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Save Profile
                    </button>

                </div>

            </form>

        </div>


        <!-- ========================================================
             PASSWORD SETTINGS
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        SECURITY
                    </span>

                    <h2>
                        Change Password
                    </h2>

                </div>

            </div>


            <form
                method="POST"
                action="settings.php"
                class="settings-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="change_password"
                >


                <div class="settings-security-message">

                    <div class="security-icon">
                        🔒
                    </div>

                    <div>

                        <strong>
                            Keep your account secure
                        </strong>

                        <p>
                            Use a strong password with at least
                            8 characters.
                        </p>

                    </div>

                </div>


                <div class="form-group">

                    <label for="currentPassword">
                        Current Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="currentPassword"
                            name="current_password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-target="currentPassword"
                            aria-label="Show or hide password"
                        >
                            Show
                        </button>

                    </div>

                </div>


                <div class="form-group">

                    <label for="newPassword">
                        New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="newPassword"
                            name="new_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-target="newPassword"
                            aria-label="Show or hide password"
                        >
                            Show
                        </button>

                    </div>

                </div>


                <div class="form-group">

                    <label for="confirmPassword">
                        Confirm New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirm_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-target="confirmPassword"
                            aria-label="Show or hide password"
                        >
                            Show
                        </button>

                    </div>

                </div>


                <div
                    id="passwordMatchMessage"
                    class="password-match-message"
                ></div>


                <div class="settings-form-actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Change Password
                    </button>

                </div>

            </form>

        </div>


        <!-- ========================================================
             NOTIFICATION SETTINGS
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        NOTIFICATIONS
                    </span>

                    <h2>
                        Notification Preferences
                    </h2>

                </div>

            </div>


            <form
                method="POST"
                action="settings.php"
                class="settings-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="save_notifications"
                >


                <div class="settings-option">

                    <div class="settings-option-content">

                        <strong>
                            New Incident Alerts
                        </strong>

                        <p>
                            Notify the administrator when
                            a new emergency incident is reported.
                        </p>

                    </div>


                    <label class="switch">

                        <input
                            type="checkbox"
                            name="new_incident_notifications"
                            value="1"
                            <?= !empty(
                                $notificationSettings[
                                    'new_incident'
                                ]
                            )
                                ? 'checked'
                                : '' ?>
                        >

                        <span class="switch-slider"></span>

                    </label>

                </div>


                <div class="settings-option">

                    <div class="settings-option-content">

                        <strong>
                            Incident Status Updates
                        </strong>

                        <p>
                            Notify when an incident changes
                            its response status.
                        </p>

                    </div>


                    <label class="switch">

                        <input
                            type="checkbox"
                            name="status_notifications"
                            value="1"
                            <?= !empty(
                                $notificationSettings[
                                    'status_update'
                                ]
                            )
                                ? 'checked'
                                : '' ?>
                        >

                        <span class="switch-slider"></span>

                    </label>

                </div>


                <div class="settings-option">

                    <div class="settings-option-content">

                        <strong>
                            Responder Activity
                        </strong>

                        <p>
                            Notify when responders are assigned
                            or update emergency incidents.
                        </p>

                    </div>


                    <label class="switch">

                        <input
                            type="checkbox"
                            name="responder_notifications"
                            value="1"
                            <?= !empty(
                                $notificationSettings[
                                    'responder_activity'
                                ]
                            )
                                ? 'checked'
                                : '' ?>
                        >

                        <span class="switch-slider"></span>

                    </label>

                </div>


                <div class="settings-form-actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Save Notifications
                    </button>

                </div>

            </form>

        </div>


        <!-- ========================================================
             SYSTEM INFORMATION
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        SYSTEM
                    </span>

                    <h2>
                        System Information
                    </h2>

                </div>

            </div>


            <div class="system-information">

                <div class="system-info-row">

                    <span>
                        Application
                    </span>

                    <strong>
                        SMERT
                    </strong>

                </div>


                <div class="system-info-row">

                    <span>
                        Version
                    </span>

                    <strong>
                        <?= e(
                            $systemVersion
                        ) ?>
                    </strong>

                </div>


                <div class="system-info-row">

                    <span>
                        System Status
                    </span>

                    <strong
                        class="system-status online"
                    >
                        <span></span>
                        Operational
                    </strong>

                </div>


                <div class="system-info-row">

                    <span>
                        Database
                    </span>

                    <strong
                        class="system-status online"
                    >
                        <span></span>
                        <?= e(
                            $databaseStatus
                        ) ?>
                    </strong>

                </div>


                <div class="system-info-row">

                    <span>
                        PHP Version
                    </span>

                    <strong>
                        <?= e(
                            $phpVersion
                        ) ?>
                    </strong>

                </div>


                <div class="system-info-row">

                    <span>
                        Server Time
                    </span>

                    <strong>
                        <?= e(
                            $serverTime
                        ) ?>
                    </strong>

                </div>

            </div>

        </div>


        <!-- ========================================================
             SYSTEM STATISTICS
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        OVERVIEW
                    </span>

                    <h2>
                        System Statistics
                    </h2>

                </div>

            </div>


            <div class="settings-stat-grid">

                <div class="settings-stat-card">

                    <span>
                        Responders
                    </span>

                    <strong>
                        <?= e(
                            $responderCount
                        ) ?>
                    </strong>

                    <small>
                        Registered responders
                    </small>

                </div>


                <div class="settings-stat-card">

                    <span>
                        Incidents
                    </span>

                    <strong>
                        <?= e(
                            $incidentCount
                        ) ?>
                    </strong>

                    <small>
                        Total recorded incidents
                    </small>

                </div>

            </div>


            <div class="settings-information-note">

                <strong>
                    SMERT Emergency Response System
                </strong>

                <p>
                    This administration panel is used to
                    manage emergency response operations,
                    responders, incidents, and system settings.
                </p>

            </div>

        </div>


        <!-- ========================================================
             SECURITY INFORMATION
             ======================================================== -->

        <div class="dashboard-panel settings-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        SECURITY
                    </span>

                    <h2>
                        Account Security
                    </h2>

                </div>

            </div>


            <div class="security-check-list">

                <div class="security-check">

                    <span class="security-check-icon">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Administrator Access
                        </strong>

                        <p>
                            Your account has administrator privileges.
                        </p>

                    </div>

                </div>


                <div class="security-check">

                    <span class="security-check-icon">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Password Protection
                        </strong>

                        <p>
                            Passwords are stored using secure hashing.
                        </p>

                    </div>

                </div>


                <div class="security-check">

                    <span class="security-check-icon">
                        ✓
                    </span>

                    <div>

                        <strong>
                            CSRF Protection
                        </strong>

                        <p>
                            Settings forms are protected against
                            cross-site request forgery.
                        </p>

                    </div>

                </div>


                <div class="security-check">

                    <span class="security-check-icon">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Session Authentication
                        </strong>

                        <p>
                            Administrative pages require an
                            authenticated administrator session.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- ============================================================
         SETTINGS FOOTER
         ============================================================ -->

    <section class="settings-page-footer">

        <span>
            SMERT
        </span>

        <p>
            Emergency Response Management System
        </p>

    </section>

</main>


<script>

/*
|--------------------------------------------------------------------------
| PASSWORD VISIBILITY
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const toggleButtons =
            document.querySelectorAll(
                '.password-toggle'
            );


        toggleButtons.forEach(
            function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const targetId =
                            button.dataset.target;

                        const input =
                            document.getElementById(
                                targetId
                            );


                        if (!input) {
                            return;
                        }


                        if (
                            input.type ===
                            'password'
                        ) {

                            input.type =
                                'text';

                            button.textContent =
                                'Hide';

                        } else {

                            input.type =
                                'password';

                            button.textContent =
                                'Show';
                        }

                    }
                );

            }
        );


        /*
        |--------------------------------------------------------------------------
        | PASSWORD MATCH
        |--------------------------------------------------------------------------
        */

        const newPassword =
            document.getElementById(
                'newPassword'
            );

        const confirmPassword =
            document.getElementById(
                'confirmPassword'
            );

        const matchMessage =
            document.getElementById(
                'passwordMatchMessage'
            );


        function checkPasswordMatch()
        {
            if (
                !newPassword ||
                !confirmPassword ||
                !matchMessage
            ) {
                return;
            }


            if (
                confirmPassword.value === ''
            ) {

                matchMessage.textContent =
                    '';

                matchMessage.className =
                    'password-match-message';

                return;
            }


            if (
                newPassword.value ===
                confirmPassword.value
            ) {

                matchMessage.textContent =
                    'Passwords match.';

                matchMessage.className =
                    'password-match-message password-match-success';

            } else {

                matchMessage.textContent =
                    'Passwords do not match.';

                matchMessage.className =
                    'password-match-message password-match-error';
            }
        }


        if (newPassword) {

            newPassword.addEventListener(
                'input',
                checkPasswordMatch
            );
        }


        if (confirmPassword) {

            confirmPassword.addEventListener(
                'input',
                checkPasswordMatch
            );
        }


        /*
        |--------------------------------------------------------------------------
        | PASSWORD FORM VALIDATION
        |--------------------------------------------------------------------------
        */

        const passwordForm =
            confirmPassword
                ? confirmPassword.closest('form')
                : null;


        if (passwordForm) {

            passwordForm.addEventListener(
                'submit',
                function (event) {

                    if (
                        newPassword.value !==
                        confirmPassword.value
                    ) {

                        event.preventDefault();

                        matchMessage.textContent =
                            'Passwords do not match.';

                        matchMessage.className =
                            'password-match-message password-match-error';

                        confirmPassword.focus();
                    }

                }
            );
        }

    }
);

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>