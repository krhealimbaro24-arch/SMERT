<?php

/*
|--------------------------------------------------------------------------
| SMERT - Authentication & Authorization
|--------------------------------------------------------------------------
|
| File:
|   includes/auth.php
|
| Purpose:
|   - Start and manage sessions
|   - Check whether a user is logged in
|   - Protect admin pages
|   - Protect responder pages
|   - Provide role checking helpers
|   - Redirect unauthorized users
|
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| START SESSION
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| SESSION TIMEOUT
|--------------------------------------------------------------------------
|
| Automatically logs the user out after 2 hours of inactivity.
|
*/

$sessionTimeout = 7200; // 2 hours


if (
    isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity']) > $sessionTimeout
) {

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header(
        'Location: ../login.php?timeout=1'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| UPDATE LAST ACTIVITY
|--------------------------------------------------------------------------
*/

$_SESSION['last_activity'] = time();


/*
|--------------------------------------------------------------------------
| AUTHENTICATION CHECK
|--------------------------------------------------------------------------
*/

function isLoggedIn()
{
    return (
        !empty($_SESSION['user_id']) &&
        !empty($_SESSION['role'])
    );
}


/*
|--------------------------------------------------------------------------
| CURRENT USER ID
|--------------------------------------------------------------------------
*/

function currentUserId()
{
    return (int) (
        $_SESSION['user_id'] ?? 0
    );
}


/*
|--------------------------------------------------------------------------
| CURRENT USER ROLE
|--------------------------------------------------------------------------
*/

function currentUserRole()
{
    return strtolower(
        trim(
            $_SESSION['role'] ?? ''
        )
    );
}


/*
|--------------------------------------------------------------------------
| CURRENT USER NAME
|--------------------------------------------------------------------------
*/

function currentUserName()
{
    return $_SESSION['name']
        ?? $_SESSION['username']
        ?? 'User';
}


/*
|--------------------------------------------------------------------------
| CHECK ADMIN
|--------------------------------------------------------------------------
*/

function isAdmin()
{
    return (
        isLoggedIn() &&
        currentUserRole() === 'admin'
    );
}


/*
|--------------------------------------------------------------------------
| CHECK RESPONDER
|--------------------------------------------------------------------------
*/

function isResponder()
{
    return (
        isLoggedIn() &&
        currentUserRole() === 'responder'
    );
}


/*
|--------------------------------------------------------------------------
| CHECK ROLE
|--------------------------------------------------------------------------
*/

function hasRole($role)
{
    return (
        isLoggedIn() &&
        currentUserRole() === strtolower(
            trim($role)
        )
    );
}


/*
|--------------------------------------------------------------------------
| REQUIRE LOGIN
|--------------------------------------------------------------------------
|
| Use on any page that requires authentication.
|
| Example:
|
| require_once '../includes/auth.php';
| requireLogin();
|
*/

function requireLogin()
{
    if (!isLoggedIn()) {

        header(
            'Location: ../login.php'
        );

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REQUIRE ADMIN
|--------------------------------------------------------------------------
|
| Use inside:
|
| admin/dashboard.php
| admin/incidents.php
| admin/users.php
| admin/reports.php
| admin/settings.php
|
*/

function requireAdmin()
{
    if (!isLoggedIn()) {

        header(
            'Location: ../login.php'
        );

        exit;
    }


    if (!isAdmin()) {

        /*
        | If a responder attempts to open an admin page,
        | send them to their own dashboard.
        */

        if (isResponder()) {

            header(
                'Location: ../responder/dashboard.php'
            );

        } else {

            header(
                'Location: ../login.php?error=unauthorized'
            );
        }

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REQUIRE RESPONDER
|--------------------------------------------------------------------------
|
| Use inside:
|
| responder/dashboard.php
| responder/incidents.php
| responder/update_status.php
|
*/

function requireResponder()
{
    if (!isLoggedIn()) {

        header(
            'Location: ../login.php'
        );

        exit;
    }


    if (!isResponder()) {

        /*
        | If an admin attempts to open a responder-only page,
        | send them to the admin dashboard.
        */

        if (isAdmin()) {

            header(
                'Location: ../admin/dashboard.php'
            );

        } else {

            header(
                'Location: ../login.php?error=unauthorized'
            );
        }

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REQUIRE ADMIN OR RESPONDER
|--------------------------------------------------------------------------
|
| Useful for pages accessible by both roles.
|
*/

function requireStaff()
{
    if (!isLoggedIn()) {

        header(
            'Location: ../login.php'
        );

        exit;
    }


    if (
        !isAdmin() &&
        !isResponder()
    ) {

        header(
            'Location: ../login.php?error=unauthorized'
        );

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REDIRECT USER TO CORRECT DASHBOARD
|--------------------------------------------------------------------------
*/

function redirectToDashboard()
{
    if (isAdmin()) {

        header(
            'Location: ../admin/dashboard.php'
        );

        exit;
    }


    if (isResponder()) {

        header(
            'Location: ../responder/dashboard.php'
        );

        exit;
    }


    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| GET DASHBOARD URL
|--------------------------------------------------------------------------
|
| Useful for navigation links.
|
*/

function dashboardUrl()
{
    if (isAdmin()) {
        return '../admin/dashboard.php';
    }


    if (isResponder()) {
        return '../responder/dashboard.php';
    }


    return '../login.php';
}


/*
|--------------------------------------------------------------------------
| GET LOGIN URL
|--------------------------------------------------------------------------
*/

function loginUrl()
{
    return '../login.php';
}


/*
|--------------------------------------------------------------------------
| LOGOUT USER
|--------------------------------------------------------------------------
*/

function logoutUser()
{
    /*
    | Clear all session variables.
    */

    $_SESSION = [];


    /*
    | Remove session cookie.
    */

    if (ini_get('session.use_cookies')) {

        $params =
            session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }


    /*
    | Destroy session.
    */

    session_destroy();
}


/*
|--------------------------------------------------------------------------
| GET CSRF TOKEN
|--------------------------------------------------------------------------
|
| Creates a CSRF token when one does not already exist.
|
*/

function csrfToken()
{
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


    return $_SESSION['csrf_token'];
}


/*
|--------------------------------------------------------------------------
| VERIFY CSRF TOKEN
|--------------------------------------------------------------------------
*/

function verifyCsrfToken($token)
{
    if (
        empty(
            $_SESSION['csrf_token']
        )
    ) {
        return false;
    }


    if (
        empty($token)
    ) {
        return false;
    }


    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}


/*
|--------------------------------------------------------------------------
| REQUIRE VALID CSRF TOKEN
|--------------------------------------------------------------------------
*/

function requireCsrfToken($token)
{
    if (
        !verifyCsrfToken($token)
    ) {

        http_response_code(403);

        die(
            'Invalid security token. Please refresh the page and try again.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| FLASH MESSAGE
|--------------------------------------------------------------------------
*/

function setFlashMessage(
    $type,
    $message
) {

    $_SESSION['flash'] = [

        'type' => $type,

        'message' => $message

    ];
}


/*
|--------------------------------------------------------------------------
| GET FLASH MESSAGE
|--------------------------------------------------------------------------
*/

function getFlashMessage()
{
    if (
        empty(
            $_SESSION['flash']
        )
    ) {
        return null;
    }


    $flash =
        $_SESSION['flash'];


    unset(
        $_SESSION['flash']
    );


    return $flash;
}


/*
|--------------------------------------------------------------------------
| SANITIZE OUTPUT
|--------------------------------------------------------------------------
|
| Prevents XSS when displaying database/session values.
|
*/

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| CHECK SESSION USER
|--------------------------------------------------------------------------
|
| Useful for debugging authentication.
|
*/

function getAuthUser()
{
    if (!isLoggedIn()) {
        return null;
    }


    return [

        'id' =>
            currentUserId(),

        'name' =>
            currentUserName(),

        'role' =>
            currentUserRole(),

        'username' =>
            $_SESSION['username']
            ?? '',

        'email' =>
            $_SESSION['email']
            ?? ''

    ];
}


/*
|--------------------------------------------------------------------------
| PREVENT LOGGED-IN USERS FROM OPENING LOGIN PAGE
|--------------------------------------------------------------------------
|
| Call this from login.php if desired:
|
| redirectIfLoggedIn();
|
*/

function redirectIfLoggedIn()
{
    if (isLoggedIn()) {

        redirectToDashboard();
    }
}


/*
|--------------------------------------------------------------------------
| SESSION SECURITY
|--------------------------------------------------------------------------
|
| Regenerate the session ID after login.
| Call this after successfully authenticating a user.
|
*/

function regenerateSession()
{
    if (
        session_status() ===
        PHP_SESSION_ACTIVE
    ) {

        session_regenerate_id(true);
    }
}


/*
|--------------------------------------------------------------------------
| LOGIN USER
|--------------------------------------------------------------------------
|
| Call this after verifying the username/password against
| the database.
|
| Example:
|
| loginUser(
|     $user['id'],
|     $user['name'],
|     $user['username'],
|     $user['email'],
|     $user['role']
| );
|
*/

function loginUser(
    $userId,
    $name,
    $username,
    $email,
    $role
) {

    regenerateSession();


    $_SESSION['user_id'] =
        (int) $userId;


    $_SESSION['name'] =
        $name;


    $_SESSION['username'] =
        $username;


    $_SESSION['email'] =
        $email;


    $_SESSION['role'] =
        strtolower(
            trim($role)
        );


    $_SESSION['last_activity'] =
        time();


    /*
    | Generate CSRF token after login.
    */

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


/*
|--------------------------------------------------------------------------
| CHECK WHETHER USER CAN ACCESS INCIDENT
|--------------------------------------------------------------------------
|
| Admins can access every incident.
| Responders can only modify incidents assigned to them.
|
*/

function canAccessIncident(
    $assignedTo
) {

    if (isAdmin()) {
        return true;
    }


    if (isResponder()) {

        return (
            (int) $assignedTo ===
            currentUserId()
        );
    }


    return false;
}


/*
|--------------------------------------------------------------------------
| CHECK WHETHER RESPONDER OWNS INCIDENT
|--------------------------------------------------------------------------
*/

function responderOwnsIncident(
    $assignedTo
) {

    return (
        isResponder() &&
        (int) $assignedTo ===
        currentUserId()
    );
}


/*
|--------------------------------------------------------------------------
| CHECK AJAX AUTHENTICATION
|--------------------------------------------------------------------------
|
| Useful for API files.
|
*/

function requireApiLogin()
{
    if (!isLoggedIn()) {

        http_response_code(401);

        header(
            'Content-Type: application/json'
        );

        echo json_encode([
            'success' => false,
            'message' => 'Authentication required.'
        ]);

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REQUIRE API ADMIN
|--------------------------------------------------------------------------
*/

function requireApiAdmin()
{
    requireApiLogin();


    if (!isAdmin()) {

        http_response_code(403);

        header(
            'Content-Type: application/json'
        );

        echo json_encode([
            'success' => false,
            'message' => 'Administrator access required.'
        ]);

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| REQUIRE API RESPONDER
|--------------------------------------------------------------------------
*/

function requireApiResponder()
{
    requireApiLogin();


    if (!isResponder()) {

        http_response_code(403);

        header(
            'Content-Type: application/json'
        );

        echo json_encode([
            'success' => false,
            'message' => 'Responder access required.'
        ]);

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| API JSON RESPONSE
|--------------------------------------------------------------------------
*/

function jsonResponse(
    $success,
    $message = '',
    $data = []
) {

    header(
        'Content-Type: application/json'
    );


    echo json_encode([

        'success' =>
            (bool) $success,

        'message' =>
            $message,

        'data' =>
            $data

    ]);

    exit;
}