<?php
require_once __DIR__ . '/includes/audit.php';

smertAuditLog(
    'logout',
    'users',
    isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null,
    'User logged out.'
);
/**
 * ============================================================
 * SMERT
 * Social Media Emergency Response Tracker
 * ============================================================
 *
 * File:
 * logout.php
 *
 * Purpose:
 * - Log out admin/responder
 * - Destroy the active session
 * - Remove session cookies
 * - Prevent returning to protected pages using the old session
 */


/*
|--------------------------------------------------------------------------
| Start Session
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| Unset All Session Variables
|--------------------------------------------------------------------------
*/

$_SESSION = [];


/*
|--------------------------------------------------------------------------
| Destroy Session Cookie
|--------------------------------------------------------------------------
|
| Remove the browser's PHP session cookie if cookies are being used.
|
*/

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


/*
|--------------------------------------------------------------------------
| Destroy Session
|--------------------------------------------------------------------------
*/

session_destroy();


/*
|--------------------------------------------------------------------------
| Start a New Session for Logout Message
|--------------------------------------------------------------------------
|
| We create a fresh session so login.php can display a message.
|
*/

session_start();

$_SESSION['logout_message'] = 'You have been successfully logged out.';


/*
|--------------------------------------------------------------------------
| Redirect to Login
|--------------------------------------------------------------------------
*/

header('Location: login.php');
exit;