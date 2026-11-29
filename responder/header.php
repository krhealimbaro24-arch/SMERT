<?php
/**
 * SMERT - Shared Header
 *
 * File:
 * /includes/header.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ----------------------------------------------------
   PAGE TITLE
---------------------------------------------------- */
if (!isset($pageTitle) || empty($pageTitle)) {
    $pageTitle = 'SMERT - Social Media Emergency Response Tracker';
}

/* ----------------------------------------------------
   ROOT PATH
---------------------------------------------------- */
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

if (
    strpos($scriptPath, '/admin/') !== false ||
    strpos($scriptPath, '/responder/') !== false
) {
    $rootPath = '../';
} else {
    $rootPath = './';
}

/* ----------------------------------------------------
   USER INFORMATION
---------------------------------------------------- */
$isLoggedIn = isset($_SESSION['user_id']);

$userId   = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? '';
$userRole = $_SESSION['role'] ?? '';

/* ----------------------------------------------------
   SAFE OUTPUT
---------------------------------------------------- */
$safeUsername = htmlspecialchars(
    $username,
    ENT_QUOTES,
    'UTF-8'
);

$safeRole = htmlspecialchars(
    ucfirst($userRole),
    ENT_QUOTES,
    'UTF-8'
);

/* ----------------------------------------------------
   USER AVATAR LETTER
---------------------------------------------------- */
$avatarLetter = !empty($username)
    ? strtoupper(substr($username, 0, 1))
    : 'U';

/* ----------------------------------------------------
   CURRENT PAGE
---------------------------------------------------- */
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');


/* ----------------------------------------------------
   NOTIFICATION API
---------------------------------------------------- */
if (isset($_GET['smert_notifications']) && $_GET['smert_notifications'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    if (!$isLoggedIn || !$userId) { http_response_code(401); echo json_encode(['success'=>false]); exit; }
    $db = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
    if (!$db) { echo json_encode(['success'=>false,'message'=>'Database connection not available to header.php']); exit; }
    try {
        $limit=50; $notifications=[]; $updates=[]; $deployments=[]; $incidents=[];
        if ($db instanceof PDO) {
            $q=$db->prepare("SELECT n.id,n.title,n.message,n.type,n.incident_id,n.is_read,n.created_at,i.title incident_title,i.priority,i.status FROM notifications n LEFT JOIN incidents i ON i.id=n.incident_id WHERE n.user_id=:uid ORDER BY n.created_at DESC,n.id DESC LIMIT {$limit}");
            $q->execute(['uid'=>(int)$userId]); $notifications=$q->fetchAll(PDO::FETCH_ASSOC);
            $q=$db->prepare("SELECT iu.id,iu.incident_id,iu.old_status,iu.new_status,iu.note,iu.created_at,i.title incident_title,i.priority,i.status,u.full_name responder_name FROM incident_updates iu INNER JOIN incidents i ON i.id=iu.incident_id LEFT JOIN users u ON u.id=iu.user_id WHERE (:role='admin' OR i.assigned_to=:uid1 OR i.responder_id=:uid2) ORDER BY iu.created_at DESC,iu.id DESC LIMIT {$limit}");
            $q->execute(['role'=>$userRole,'uid1'=>(int)$userId,'uid2'=>(int)$userId]); $updates=$q->fetchAll(PDO::FETCH_ASSOC);
            $q=$db->prepare("SELECT d.id,d.incident_id,d.status,d.notes,d.assigned_at,d.updated_at,i.title incident_title,i.priority,r.full_name responder_name,a.full_name assigned_by_name FROM deployments d INNER JOIN incidents i ON i.id=d.incident_id LEFT JOIN users r ON r.id=d.responder_id LEFT JOIN users a ON a.id=d.assigned_by WHERE (:role='admin' OR d.responder_id=:uid) ORDER BY d.updated_at DESC,d.id DESC LIMIT {$limit}");
            $q->execute(['role'=>$userRole,'uid'=>(int)$userId]); $deployments=$q->fetchAll(PDO::FETCH_ASSOC);
            $q=$db->prepare("SELECT id,title,location,priority,status,assigned_to,responder_id,created_at,updated_at FROM incidents WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND (:role='admin' OR assigned_to=:uid1 OR responder_id=:uid2) ORDER BY created_at DESC,id DESC LIMIT {$limit}");
            $q->execute(['role'=>$userRole,'uid1'=>(int)$userId,'uid2'=>(int)$userId]); $incidents=$q->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($db instanceof mysqli) {
            $uid=(int)$userId; $role=$db->real_escape_string($userRole);
            $q=$db->query("SELECT n.id,n.title,n.message,n.type,n.incident_id,n.is_read,n.created_at,i.title incident_title,i.priority,i.status FROM notifications n LEFT JOIN incidents i ON i.id=n.incident_id WHERE n.user_id={$uid} ORDER BY n.created_at DESC,n.id DESC LIMIT {$limit}"); if($q) while($r=$q->fetch_assoc())$notifications[]=$r;
            $q=$db->query("SELECT iu.id,iu.incident_id,iu.old_status,iu.new_status,iu.note,iu.created_at,i.title incident_title,i.priority,i.status,u.full_name responder_name FROM incident_updates iu INNER JOIN incidents i ON i.id=iu.incident_id LEFT JOIN users u ON u.id=iu.user_id WHERE ('{$role}'='admin' OR i.assigned_to={$uid} OR i.responder_id={$uid}) ORDER BY iu.created_at DESC,iu.id DESC LIMIT {$limit}"); if($q) while($r=$q->fetch_assoc())$updates[]=$r;
            $q=$db->query("SELECT d.id,d.incident_id,d.status,d.notes,d.assigned_at,d.updated_at,i.title incident_title,i.priority,r.full_name responder_name,a.full_name assigned_by_name FROM deployments d INNER JOIN incidents i ON i.id=d.incident_id LEFT JOIN users r ON r.id=d.responder_id LEFT JOIN users a ON a.id=d.assigned_by WHERE ('{$role}'='admin' OR d.responder_id={$uid}) ORDER BY d.updated_at DESC,d.id DESC LIMIT {$limit}"); if($q) while($r=$q->fetch_assoc())$deployments[]=$r;
            $q=$db->query("SELECT id,title,location,priority,status,assigned_to,responder_id,created_at,updated_at FROM incidents WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND ('{$role}'='admin' OR assigned_to={$uid} OR responder_id={$uid}) ORDER BY created_at DESC,id DESC LIMIT {$limit}"); if($q) while($r=$q->fetch_assoc())$incidents[]=$r;
        } else { throw new RuntimeException('Unsupported database connection type'); }
        $unread=0; foreach($notifications as $n){if((int)$n['is_read']===0)$unread++;}
        echo json_encode(['success'=>true,'unread'=>$unread,'notifications'=>$notifications,'updates'=>$updates,'deployments'=>$deployments,'incidents'=>$incidents,'server_time'=>date('c')],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
    } catch(Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Unable to load notifications']); exit; }
}

if (isset($_GET['smert_notifications_read']) && $_GET['smert_notifications_read'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    if (!$isLoggedIn || !$userId) { http_response_code(401); echo json_encode(['success'=>false]); exit; }
    $db=$GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
    try {
        if($db instanceof PDO){$q=$db->prepare("UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id=:uid AND is_read=0");$q->execute(['uid'=>(int)$userId]);}
        elseif($db instanceof mysqli){$db->query("UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id=".(int)$userId." AND is_read=0");}
        else throw new RuntimeException('Unsupported database connection type');
        echo json_encode(['success'=>true]); exit;
    } catch(Throwable $e){http_response_code(500);echo json_encode(['success'=>false]);exit;}
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="SMERT - Social Media Emergency Response Tracker"
    >

    <meta
        name="author"
        content="SMERT"
    >

    <meta
        name="theme-color"
        content="#0f172a"
    >

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>
    </title>

    <!-- FAVICON -->
    <link
        rel="icon"
        type="image/png"
        href="<?= $rootPath; ?>assets/images/favicon.png"
    >

    <!-- MAIN CSS -->
   <style>
    /* ============================================================
   SMERT - SOCIAL MEDIA EMERGENCY RESPONSE TRACKER
   DARK BLUE GLASSMORPHISM RESPONSIVE DESIGN
   ============================================================ */


/* ============================================================
   1. ROOT VARIABLES
   ============================================================ */

:root {
    --red-50: #eff6ff;
    --red-100: #dbeafe;
    --red-200: #bfdbfe;
    --red-300: #93c5fd;
    --red-400: #60a5fa;
    --red-500: #2563eb;
    --red-600: #1d4ed8;
    --red-700: #1e40af;
    --red-800: #1e3a8a;
    --red-900: #172554;

    --danger: #ef4444;
    --danger-dark: #b91c1c;
    --danger-light: #fee2e2;

    --orange: #f97316;
    --yellow: #eab308;
    --green: #22c55e;
    --blue: #3b82f6;

    --white: #ffffff;
    --black: #09090b;

    --text: #1f2937;
    --text-light: #64748b;
    --text-muted: #94a3b8;

    --bg: #f8fafc;
    --bg-dark: #0f172a;

    --glass: rgba(255, 255, 255, 0.72);
    --glass-strong: rgba(255, 255, 255, 0.86);
    --glass-dark: rgba(15, 23, 42, 0.82);

    --border: rgba(255, 255, 255, 0.55);
    --border-red: rgba(37, 99, 235, 0.20);

    --shadow-sm:
        0 4px 12px rgba(15, 23, 42, 0.06);

    --shadow:
        0 10px 35px rgba(15, 23, 42, 0.10);

    --shadow-lg:
        0 20px 60px rgba(15, 23, 42, 0.15);

    --red-shadow:
        0 12px 35px rgba(30, 64, 175, 0.22);

    --radius-sm: 10px;
    --radius: 18px;
    --radius-lg: 26px;
    --radius-xl: 32px;

    --header-height: 78px;

    --transition:
        0.25s ease;
}


/* ============================================================
   2. RESET
   ============================================================ */

*,
*::before,
*::after {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

html,
body {
    margin: 0;
    padding: 0;
    min-height: 100%;
}

body {
    font-family:
        Inter,
        -apple-system,
        BlinkMacSystemFont,
        "Segoe UI",
        Roboto,
        Arial,
        sans-serif;

    color: var(--text);

    background:
        radial-gradient(
            circle at 10% 10%,
            rgba(37, 99, 235, 0.12),
            transparent 25%
        ),
        radial-gradient(
            circle at 90% 20%,
            rgba(30, 64, 175, 0.10),
            transparent 25%
        ),
        radial-gradient(
            circle at 50% 100%,
            rgba(96, 165, 250, 0.08),
            transparent 30%
        ),
        #f8fafc;

    overflow-x: hidden;
}

button,
input,
select,
textarea {
    font: inherit;
}

button {
    cursor: pointer;
}

a {
    color: inherit;
    text-decoration: none;
}

img {
    max-width: 100%;
    display: block;
}


/* ============================================================
   3. SMERT BACKGROUND
   ============================================================ */

.smert-body {
    position: relative;
    min-height: 100vh;
    overflow-x: hidden;
}

.smert-body::before,
.smert-body::after {
    content: "";
    position: fixed;

    width: 280px;
    height: 280px;

    border-radius: 50%;

    pointer-events: none;
    z-index: -2;

    filter: blur(10px);

    animation: smertFloat 12s ease-in-out infinite;
}

.smert-body::before {
    top: 80px;
    left: -100px;

    background:
        radial-gradient(
            circle,
            rgba(37, 99, 235, 0.20),
            transparent 70%
        );
}

.smert-body::after {
    right: -100px;
    bottom: 30px;

    background:
        radial-gradient(
            circle,
            rgba(30, 64, 175, 0.18),
            transparent 70%
        );

    animation-delay: -5s;
}

@keyframes smertFloat {

    0%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
    }

    50% {
        transform: translate3d(20px, -30px, 0) scale(1.08);
    }
}


/* ============================================================
   4. DECORATIVE BUBBLES
   ============================================================ */

.smert-app {
    position: relative;
    min-height: 100vh;
}

.smert-app::before,
.smert-app::after {
    content: "";
    position: fixed;

    border-radius: 50%;

    pointer-events: none;

    z-index: -1;

    opacity: 0.7;

    animation: bubbleMove 16s ease-in-out infinite;
}

.smert-app::before {
    width: 100px;
    height: 100px;

    top: 25%;
    right: 5%;

    background:
        radial-gradient(
            circle at 30% 30%,
            rgba(255, 255, 255, 0.9),
            rgba(37, 99, 235, 0.10)
        );

    box-shadow:
        0 0 50px rgba(37, 99, 235, 0.10);
}

.smert-app::after {
    width: 65px;
    height: 65px;

    bottom: 15%;
    left: 4%;

    background:
        radial-gradient(
            circle at 30% 30%,
            rgba(255, 255, 255, 0.85),
            rgba(30, 64, 175, 0.12)
        );

    animation-delay: -7s;
}

@keyframes bubbleMove {

    0%,
    100% {
        transform: translate(0, 0);
    }

    25% {
        transform: translate(20px, -25px);
    }

    50% {
        transform: translate(-10px, -50px);
    }

    75% {
        transform: translate(-25px, -15px);
    }
}


/* ============================================================
   5. HEADER
   ============================================================ */

.site-header {
    position: sticky;
    top: 0;
    z-index: 1000;

    width: 100%;

    background:
        rgba(255, 255, 255, 0.78);

    border-bottom:
        1px solid rgba(255, 255, 255, 0.65);

    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);

    box-shadow:
        0 8px 30px rgba(15, 23, 42, 0.07);
}

.header-container {
    width: min(1400px, calc(100% - 40px));

    min-height: var(--header-height);

    margin: 0 auto;

    display: flex;
    align-items: center;

    gap: 24px;
}


/* ============================================================
   6. LOGO
   ============================================================ */

.site-logo {
    display: inline-flex;
    align-items: center;

    gap: 12px;

    flex-shrink: 0;

    transition:
        transform var(--transition);
}

.site-logo:hover {
    transform: translateY(-2px);
}

.logo-mark {
    width: 46px;
    height: 46px;

    display: grid;
    place-items: center;

    border-radius: 15px;

    color: white;

    font-size: 21px;
    font-weight: 900;

    background:
        linear-gradient(
            135deg,
            var(--red-500),
            var(--red-800)
        );

    box-shadow:
        0 8px 20px rgba(30, 64, 175, 0.30);

    position: relative;

    overflow: hidden;
}

.logo-mark::after {
    content: "";

    position: absolute;

    width: 70px;
    height: 15px;

    background: rgba(255,255,255,0.25);

    transform: rotate(-45deg);

    top: -20px;
    left: -20px;

    animation: logoShine 4s infinite;
}

@keyframes logoShine {

    0% {
        left: -70px;
    }

    35%,
    100% {
        left: 80px;
    }
}

.logo-text {
    display: flex;
    flex-direction: column;

    line-height: 1.1;
}

.logo-text strong {
    color: var(--red-700);

    font-size: 19px;
    font-weight: 900;

    letter-spacing: -0.5px;
}

.logo-text small {
    color: var(--text-muted);

    margin-top: 4px;

    font-size: 10px;
    font-weight: 700;

    letter-spacing: 0.6px;
    text-transform: uppercase;
}


/* ============================================================
   7. MAIN NAVIGATION
   ============================================================ */

.main-navigation,
.public-navigation {
    display: flex;
    align-items: center;

    gap: 5px;
}

.main-navigation {
    margin-left: auto;
}

.nav-link {
    position: relative;

    display: inline-flex;
    align-items: center;

    gap: 8px;

    padding: 10px 13px;

    border-radius: 12px;

    color: #475569;

    font-size: 13px;
    font-weight: 700;

    transition:
        background var(--transition),
        color var(--transition),
        transform var(--transition);
}

.nav-link:hover {
    color: var(--red-600);

    background:
        rgba(37, 99, 235, 0.08);

    transform: translateY(-1px);
}

.nav-link.active {
    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red-500),
            var(--red-700)
        );

    box-shadow:
        0 7px 18px rgba(30, 64, 175, 0.22);
}

.nav-icon {
    font-size: 16px;
    line-height: 1;
}

.notification-badge,
.notification-count {
    min-width: 18px;
    height: 18px;

    padding: 0 5px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    border-radius: 999px;

    color: white;

    background: var(--red-600);

    font-size: 10px;
    font-weight: 900;

    box-shadow:
        0 0 0 3px rgba(37, 99, 235, 0.10);
}


/* ============================================================
   8. HEADER USER
   ============================================================ */

.header-user {
    margin-left: auto;

    display: flex;
    align-items: center;

    gap: 10px;
}

.header-notification {
    width: 42px;
    height: 42px;

    border: 1px solid rgba(226, 232, 240, 0.9);

    border-radius: 13px;

    background:
        rgba(255,255,255,0.72);

    display: grid;
    place-items: center;

    position: relative;

    transition:
        transform var(--transition),
        background var(--transition),
        box-shadow var(--transition);
}

.header-notification:hover {
    transform: translateY(-2px);

    background: white;

    box-shadow:
        0 8px 22px rgba(15, 23, 42, 0.10);
}

.notification-icon {
    font-size: 18px;
}

.notification-count {
    position: absolute;

    top: -5px;
    right: -5px;
}


/* ============================================================
   9. USER MENU
   ============================================================ */

.user-menu {
    position: relative;
}

.user-menu-toggle {
    border: 0;

    background:
        rgba(255,255,255,0.72);

    border:
        1px solid rgba(226,232,240,0.85);

    border-radius: 15px;

    padding: 6px 10px 6px 7px;

    display: flex;
    align-items: center;

    gap: 9px;

    transition:
        background var(--transition),
        box-shadow var(--transition);
}

.user-menu-toggle:hover,
.user-menu-toggle[aria-expanded="true"] {
    background: white;

    box-shadow:
        0 8px 25px rgba(15, 23, 42, 0.09);
}

.user-avatar {
    width: 36px;
    height: 36px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 12px;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red-500),
            var(--red-800)
        );

    font-size: 13px;
    font-weight: 900;

    box-shadow:
        0 5px 14px rgba(30, 64, 175, 0.25);
}

.user-details {
    display: flex;
    flex-direction: column;

    align-items: flex-start;

    min-width: 80px;
}

.user-details strong {
    max-width: 130px;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;

    font-size: 12px;
}

.user-details small {
    margin-top: 2px;

    color: var(--text-muted);

    font-size: 10px;
    font-weight: 700;

    text-transform: uppercase;
}

.user-menu-arrow {
    color: var(--text-muted);
    font-size: 13px;
}


/* ============================================================
   10. USER DROPDOWN
   ============================================================ */

.user-dropdown {
    position: absolute;

    top: calc(100% + 12px);
    right: 0;

    width: 270px;

    padding: 10px;

    background:
        rgba(255,255,255,0.92);

    border:
        1px solid rgba(255,255,255,0.80);

    border-radius: 20px;

    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);

    box-shadow:
        0 20px 60px rgba(15, 23, 42, 0.15);

    animation:
        dropdownIn 0.2s ease;
}

@keyframes dropdownIn {

    from {
        opacity: 0;
        transform: translateY(-7px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.user-dropdown-header {
    display: flex;
    align-items: center;

    gap: 12px;

    padding: 12px;
}

.user-avatar-large {
    width: 44px;
    height: 44px;

    border-radius: 14px;
}

.user-dropdown-header strong {
    display: block;

    font-size: 14px;
}

.user-dropdown-header small {
    display: block;

    margin-top: 4px;

    color: var(--text-muted);

    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.user-dropdown-divider {
    height: 1px;

    margin: 5px 6px;

    background:
        #e2e8f0;
}

.dropdown-link {
    display: flex;
    align-items: center;

    gap: 10px;

    padding: 12px;

    border-radius: 12px;

    color: #475569;

    font-size: 13px;
    font-weight: 700;

    transition:
        background var(--transition),
        color var(--transition);
}

.dropdown-link:hover {
    color: var(--red-600);

    background:
        rgba(37, 99, 235, 0.08);
}

.dropdown-logout:hover {
    color: #b91c1c;

    background:
        rgba(30, 64, 175, 0.10);
}


/* ============================================================
   11. MOBILE MENU BUTTON
   ============================================================ */

.mobile-menu-toggle {
    width: 43px;
    height: 43px;

    display: none;

    flex-direction: column;
    justify-content: center;
    align-items: center;

    gap: 5px;

    border: 0;

    border-radius: 13px;

    background:
        rgba(37, 99, 235, 0.08);
}

.mobile-menu-toggle span {
    width: 20px;
    height: 2px;

    border-radius: 5px;

    background: var(--red-600);

    transition:
        transform var(--transition),
        opacity var(--transition);
}


/* ============================================================
   12. PAGE WRAPPER
   ============================================================ */

.responder-dashboard-page,
.responder-incidents-page,
.responder-update-status-page {
    width: min(1400px, calc(100% - 40px));

    margin: 0 auto;

    padding:
        35px
        0
        70px;
}


/* ============================================================
   13. PAGE HEADER
   ============================================================ */

.page-header {
    position: relative;

    overflow: hidden;

    margin-bottom: 25px;

    padding: 30px;

    border:
        1px solid rgba(255,255,255,0.72);

    border-radius: var(--radius-lg);

    background:
        linear-gradient(
            135deg,
            rgba(255,255,255,0.88),
            rgba(255,245,245,0.74)
        );

    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);

    box-shadow:
        var(--shadow);
}

.page-header::before {
    content: "";

    position: absolute;

    width: 230px;
    height: 230px;

    right: -90px;
    top: -110px;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(239,68,68,0.16),
            transparent 70%
        );
}

.page-header::after {
    content: "";

    position: absolute;

    width: 80px;
    height: 80px;

    right: 180px;
    bottom: -50px;

    border-radius: 50%;

    background:
        rgba(239,68,68,0.07);
}

.page-header-content {
    position: relative;
    z-index: 1;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 25px;
}

.page-eyebrow {
    display: inline-flex;
    align-items: center;

    gap: 7px;

    margin-bottom: 9px;

    color: var(--red-600);

    font-size: 10px;
    font-weight: 900;

    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.page-eyebrow::before {
    content: "";

    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: var(--red-500);

    box-shadow:
        0 0 0 5px rgba(239,68,68,0.10);

    animation:
        emergencyPulse 1.8s infinite;
}

@keyframes emergencyPulse {

    0%,
    100% {
        box-shadow:
            0 0 0 4px rgba(239,68,68,0.10);
    }

    50% {
        box-shadow:
            0 0 0 8px rgba(239,68,68,0.02);
    }
}

.page-header h1 {
    margin: 0;

    color: #111827;

    font-size: clamp(28px, 4vw, 42px);

    line-height: 1.1;

    letter-spacing: -1.5px;
}

.page-header p {
    max-width: 650px;

    margin:
        10px
        0
        0;

    color: var(--text-light);

    font-size: 14px;
    line-height: 1.7;
}

.dashboard-header-actions {
    display: flex;
    align-items: center;

    gap: 10px;

    flex-shrink: 0;
}


/* ============================================================
   14. BUTTONS
   ============================================================ */

.btn {
    min-height: 42px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 8px;

    padding:
        10px
        17px;

    border: 0;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 800;

    cursor: pointer;

    transition:
        transform var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

.btn:hover {
    transform: translateY(-2px);
}

.btn:active {
    transform: translateY(0);
}

.btn-primary {
    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red-500),
            var(--red-700)
        );

    box-shadow:
        0 9px 22px rgba(220,38,38,0.22);
}

.btn-primary:hover {
    box-shadow:
        0 13px 30px rgba(220,38,38,0.30);
}

.btn-secondary {
    color: #475569;

    background:
        rgba(255,255,255,0.85);

    border:
        1px solid #e2e8f0;

    box-shadow:
        0 5px 15px rgba(15,23,42,0.05);
}

.btn-secondary:hover {
    color: var(--red-600);

    border-color:
        rgba(239,68,68,0.25);
}

.btn-success {
    color: white;

    background:
        linear-gradient(
            135deg,
            #22c55e,
            #15803d
        );

    box-shadow:
        0 8px 20px rgba(34,197,94,0.20);
}

.btn-large {
    min-height: 50px;

    padding:
        13px
        22px;
}

.btn-small {
    min-height: 35px;

    padding:
        7px
        11px;

    border-radius: 9px;

    font-size: 11px;
}


/* ============================================================
   15. NOTIFICATION BANNER
   ============================================================ */

.notification-banner {
    display: flex;
    align-items: center;

    gap: 15px;

    margin-bottom: 25px;

    padding: 17px 20px;

    border:
        1px solid rgba(239,68,68,0.18);

    border-radius: 18px;

    background:
        linear-gradient(
            135deg,
            rgba(254,226,226,0.88),
            rgba(255,255,255,0.76)
        );

    box-shadow:
        0 10px 30px rgba(220,38,38,0.08);

    backdrop-filter: blur(15px);
}

.notification-banner-icon {
    width: 43px;
    height: 43px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 13px;

    color: white;

    background:
        var(--red-600);

    font-weight: 900;

    box-shadow:
        0 7px 18px rgba(220,38,38,0.25);
}

.notification-banner-content {
    flex: 1;
}

.notification-banner-content strong {
    display: block;

    color: #7f1d1d;

    font-size: 13px;
}

.notification-banner-content p {
    margin: 3px 0 0;

    color: #991b1b;

    font-size: 12px;
}


/* ============================================================
   16. STATS GRID
   ============================================================ */

.stats-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 18px;

    margin-bottom: 25px;
}

.stat-card {
    position: relative;

    min-height: 145px;

    overflow: hidden;

    padding: 22px;

    border:
        1px solid rgba(255,255,255,0.82);

    border-radius: 21px;

    background:
        rgba(255,255,255,0.72);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    box-shadow:
        var(--shadow);

    transition:
        transform var(--transition),
        box-shadow var(--transition);
}

.stat-card:hover {
    transform: translateY(-5px);

    box-shadow:
        var(--shadow-lg);
}

.stat-card::before {
    content: "";

    position: absolute;

    width: 110px;
    height: 110px;

    right: -35px;
    bottom: -45px;

    border-radius: 50%;

    opacity: 0.7;
}

.stat-card-blue::before {
    background: rgba(59,130,246,0.10);
}

.stat-card-orange::before {
    background: rgba(249,115,22,0.12);
}

.stat-card-yellow::before {
    background: rgba(234,179,8,0.12);
}

.stat-card-green::before {
    background: rgba(34,197,94,0.12);
}

.stat-card-content {
    position: relative;
    z-index: 1;
}

.stat-label {
    display: block;

    color: var(--text-light);

    font-size: 11px;
    font-weight: 800;

    text-transform: uppercase;
    letter-spacing: 0.8px;
}

.stat-value {
    display: block;

    margin-top: 6px;

    color: #111827;

    font-size: 34px;
    font-weight: 900;

    line-height: 1;
}

.stat-card small {
    display: block;

    margin-top: 9px;

    color: var(--text-muted);

    font-size: 11px;
}

.stat-card-icon {
    position: absolute;

    top: 19px;
    right: 19px;

    width: 45px;
    height: 45px;

    display: grid;
    place-items: center;

    border-radius: 14px;

    background:
        rgba(255,255,255,0.85);

    font-size: 20px;

    box-shadow:
        0 7px 20px rgba(15,23,42,0.07);
}


/* ============================================================
   17. DASHBOARD CONTENT
   ============================================================ */

.dashboard-content-grid {
    display: grid;

    grid-template-columns:
        minmax(0, 1.55fr)
        minmax(300px, 0.85fr);

    gap: 20px;
}

.dashboard-panel {
    min-width: 0;

    padding: 23px;

    border:
        1px solid rgba(255,255,255,0.82);

    border-radius: 22px;

    background:
        rgba(255,255,255,0.72);

    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);

    box-shadow:
        var(--shadow);
}

.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    margin-bottom: 20px;
}

.panel-eyebrow {
    display: block;

    margin-bottom: 5px;

    color: var(--red-500);

    font-size: 9px;
    font-weight: 900;

    letter-spacing: 1.2px;
}

.panel-header h2 {
    margin: 0;

    color: #111827;

    font-size: 19px;
    font-weight: 900;
}

.panel-action {
    color: var(--red-600);

    font-size: 12px;
    font-weight: 800;
}

.panel-action:hover {
    text-decoration: underline;
}


/* ============================================================
   18. INCIDENT LIST
   ============================================================ */

.incident-list {
    display: flex;
    flex-direction: column;

    gap: 10px;
}

.incident-list-item {
    display: flex;
    align-items: center;

    gap: 13px;

    padding: 14px;

    border:
        1px solid #edf2f7;

    border-radius: 15px;

    background:
        rgba(255,255,255,0.65);

    transition:
        transform var(--transition),
        background var(--transition),
        border-color var(--transition);
}

.incident-list-item:hover {
    transform: translateX(4px);

    background: white;

    border-color:
        rgba(239,68,68,0.18);
}

.incident-list-indicator {
    width: 7px;
    min-height: 48px;

    align-self: stretch;

    border-radius: 999px;

    background: var(--red-500);
}

.incident-list-content {
    min-width: 0;

    flex: 1;
}

.incident-list-top {
    display: flex;
    align-items: center;

    gap: 8px;

    flex-wrap: wrap;
}

.incident-id {
    color: var(--red-600);

    font-size: 10px;
    font-weight: 900;
}

.incident-list-content strong {
    display: block;

    margin-top: 3px;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;

    font-size: 13px;
}

.incident-list-meta {
    display: flex;

    gap: 12px;

    margin-top: 5px;

    color: var(--text-muted);

    font-size: 10px;
}

.incident-list-action {
    flex-shrink: 0;
}


/* ============================================================
   19. BADGES
   ============================================================ */

.status-badge,
.priority-badge,
.assignment-badge,
.online-status {
    display: inline-flex;
    align-items: center;

    min-height: 25px;

    padding:
        4px
        9px;

    border-radius: 999px;

    font-size: 9px;
    font-weight: 900;

    letter-spacing: 0.3px;

    text-transform: uppercase;
}

.status-assigned {
    color: #1d4ed8;
    background: #dbeafe;
}

.status-responding,
.status-in_progress {
    color: #c2410c;
    background: #ffedd5;
}

.status-on_scene {
    color: #7c2d12;
    background: #fed7aa;
}

.status-resolved,
.status-completed,
.status-closed {
    color: #166534;
    background: #dcfce7;
}

.status-pending,
.status-new,
.status-reported {
    color: #92400e;
    background: #fef3c7;
}

.status-cancelled {
    color: #991b1b;
    background: #fee2e2;
}


/* PRIORITY */

.priority-critical {
    color: #991b1b;

    background: #fee2e2;

    box-shadow:
        inset 0 0 0 1px rgba(239,68,68,0.12);
}

.priority-high {
    color: #c2410c;
    background: #ffedd5;
}

.priority-medium {
    color: #92400e;
    background: #fef3c7;
}

.priority-low,
.priority-normal {
    color: #166534;
    background: #dcfce7;
}


/* ============================================================
   20. QUICK ACTIONS
   ============================================================ */

.quick-actions-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;
}

.quick-action {
    display: flex;
    align-items: center;

    gap: 12px;

    padding: 14px;

    border:
        1px solid #edf2f7;

    border-radius: 15px;

    background:
        rgba(255,255,255,0.60);

    transition:
        transform var(--transition),
        border-color var(--transition),
        background var(--transition);
}

.quick-action:hover {
    transform: translateY(-3px);

    background: white;

    border-color:
        rgba(239,68,68,0.20);
}

.quick-action-icon {
    width: 42px;
    height: 42px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 12px;

    color: var(--red-600);

    background:
        rgba(239,68,68,0.09);

    font-size: 17px;
}

.quick-action-content strong {
    display: block;

    font-size: 12px;
}

.quick-action-content small {
    display: block;

    margin-top: 3px;

    color: var(--text-muted);

    font-size: 10px;
}


/* ============================================================
   21. RESPONDER PROFILE
   ============================================================ */

.responder-profile {
    display: flex;
    align-items: center;

    gap: 13px;
}

.responder-profile-avatar {
    width: 53px;
    height: 53px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 17px;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red-500),
            var(--red-800)
        );

    font-size: 18px;
    font-weight: 900;

    box-shadow:
        var(--red-shadow);
}

.responder-profile-details {
    min-width: 0;
}

.responder-profile-details strong {
    display: block;

    font-size: 14px;
}

.responder-profile-details small {
    display: block;

    margin-top: 4px;

    color: var(--text-muted);

    font-size: 10px;
}

.responder-profile-status {
    margin-left: auto;
}

.online-status {
    color: #166534;

    background: #dcfce7;
}

.online-status::before {
    content: "";

    width: 6px;
    height: 6px;

    margin-right: 5px;

    border-radius: 50%;

    background: #22c55e;
}


/* ============================================================
   22. INCIDENT FILTER PANEL
   ============================================================ */

.incident-filter-panel {
    margin-bottom: 20px;

    padding: 18px;

    border:
        1px solid rgba(255,255,255,0.82);

    border-radius: 20px;

    background:
        rgba(255,255,255,0.72);

    backdrop-filter: blur(20px);

    box-shadow:
        var(--shadow);
}

.incident-filter-form {
    display: grid;

    grid-template-columns:
        minmax(180px, 1.5fr)
        minmax(140px, 1fr)
        minmax(140px, 1fr)
        auto;

    align-items: end;

    gap: 12px;
}

.form-group {
    display: flex;
    flex-direction: column;

    gap: 6px;
}

.form-group label {
    color: #475569;

    font-size: 10px;
    font-weight: 800;

    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group input,
.form-group select,
.filter-search input,
.filter-search select {
    width: 100%;

    min-height: 43px;

    padding:
        10px
        12px;

    border:
        1px solid #e2e8f0;

    border-radius: 11px;

    outline: none;

    color: #334155;

    background:
        rgba(255,255,255,0.80);

    transition:
        border-color var(--transition),
        box-shadow var(--transition);
}

.form-group input:focus,
.form-group select:focus {
    border-color:
        rgba(239,68,68,0.50);

    box-shadow:
        0 0 0 4px rgba(239,68,68,0.08);
}

.filter-action {
    display: flex;
    gap: 8px;
}


/* ============================================================
   23. TABLE
   ============================================================ */

.table-responsive {
    width: 100%;

    overflow-x: auto;

    border-radius: 15px;
}

.data-table {
    width: 100%;

    border-collapse: separate;
    border-spacing: 0;

    min-width: 700px;
}

.data-table th {
    padding: 12px;

    color: #64748b;

    background:
        rgba(248,250,252,0.90);

    border-bottom:
        1px solid #e2e8f0;

    font-size: 9px;
    font-weight: 900;

    text-align: left;

    text-transform: uppercase;
    letter-spacing: 0.7px;
}

.data-table td {
    padding: 14px 12px;

    border-bottom:
        1px solid #f1f5f9;

    color: #475569;

    font-size: 12px;

    vertical-align: middle;
}

.data-table tbody tr {
    transition:
        background var(--transition);
}

.data-table tbody tr:hover {
    background:
        rgba(254,226,226,0.30);
}

.table-incident-title {
    color: #1e293b;

    font-weight: 800;
}

.table-location {
    color: var(--text-muted);

    font-size: 11px;
}

.table-actions {
    display: flex;
    align-items: center;

    gap: 6px;
}


/* ============================================================
   24. AVAILABLE INCIDENT CARDS
   ============================================================ */

.available-incidents-list {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 15px;
}

.available-incident-card {
    position: relative;

    overflow: hidden;

    padding: 18px;

    border:
        1px solid rgba(239,68,68,0.12);

    border-radius: 18px;

    background:
        linear-gradient(
            145deg,
            rgba(255,255,255,0.80),
            rgba(255,245,245,0.65)
        );

    transition:
        transform var(--transition),
        box-shadow var(--transition);
}

.available-incident-card:hover {
    transform: translateY(-4px);

    box-shadow:
        0 15px 35px rgba(220,38,38,0.10);
}

.available-incident-card::before {
    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    top: -50px;
    right: -50px;

    border-radius: 50%;

    background:
        rgba(239,68,68,0.08);
}

.available-incident-content {
    position: relative;
    z-index: 1;
}

.available-incident-priority {
    margin-bottom: 9px;
}


/* ============================================================
   25. INCIDENT DETAIL
   ============================================================ */

.incident-detail-panel {
    padding: 25px;

    border:
        1px solid rgba(255,255,255,0.82);

    border-radius: 22px;

    background:
        rgba(255,255,255,0.75);

    backdrop-filter: blur(20px);

    box-shadow:
        var(--shadow);
}

.incident-detail-title {
    margin: 0;

    color: #111827;

    font-size: clamp(22px, 3vw, 30px);
    font-weight: 900;
}

.incident-detail-badges {
    display: flex;
    flex-wrap: wrap;

    gap: 7px;

    margin-top: 12px;
}

.incident-detail-content {
    margin-top: 25px;
}

.incident-description {
    color: #475569;

    font-size: 14px;
    line-height: 1.8;
}

.incident-detail-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;

    margin-top: 22px;
}

.incident-detail-field {
    padding: 15px;

    border-radius: 15px;

    background:
        rgba(248,250,252,0.80);

    border:
        1px solid #edf2f7;
}

.incident-detail-field strong {
    display: block;

    margin-bottom: 5px;

    color: var(--text-muted);

    font-size: 9px;

    text-transform: uppercase;
    letter-spacing: 0.7px;
}

.incident-detail-field span {
    color: #334155;

    font-size: 13px;
    font-weight: 700;
}

.incident-detail-actions {
    display: flex;
    flex-wrap: wrap;

    gap: 10px;

    margin-top: 25px;
}


/* ============================================================
   26. STATUS FLOW
   ============================================================ */

.status-flow {
    display: flex;
    align-items: center;

    overflow-x: auto;

    padding: 10px 5px 15px;
}

.status-flow-step {
    display: flex;
    align-items: center;

    flex-shrink: 0;
}

.status-flow-number {
    width: 38px;
    height: 38px;

    display: grid;
    place-items: center;

    border-radius: 50%;

    color: #64748b;

    background:
        #f1f5f9;

    border:
        2px solid #e2e8f0;

    font-size: 11px;
    font-weight: 900;
}

.status-flow-line {
    width: 45px;
    height: 2px;

    background:
        #e2e8f0;
}

.status-flow-step.active .status-flow-number {
    color: white;

    background:
        var(--red-600);

    border-color:
        var(--red-600);

    box-shadow:
        0 0 0 6px rgba(239,68,68,0.10);
}

.status-flow-step.active + .status-flow-step .status-flow-line {
    background:
        var(--red-300);
}


/* ============================================================
   27. STATUS OPTIONS
   ============================================================ */

.status-options {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 10px;
}

.status-option {
    position: relative;
}

.status-option input {
    position: absolute;

    opacity: 0;
    pointer-events: none;
}

.status-option-content {
    display: block;

    padding: 15px;

    border:
        1px solid #e2e8f0;

    border-radius: 15px;

    background:
        rgba(255,255,255,0.70);

    cursor: pointer;

    transition:
        border-color var(--transition),
        background var(--transition),
        transform var(--transition);
}

.status-option-content:hover {
    transform: translateY(-2px);

    border-color:
        rgba(239,68,68,0.25);
}

.status-option input:checked + .status-option-content {
    border-color:
        var(--red-500);

    background:
        rgba(254,226,226,0.55);

    box-shadow:
        0 0 0 3px rgba(239,68,68,0.07);
}


/* ============================================================
   28. ALERTS
   ============================================================ */

.alert {
    display: flex;
    align-items: flex-start;

    gap: 12px;

    margin-bottom: 20px;

    padding: 15px 17px;

    border-radius: 15px;

    font-size: 13px;
}

.alert-success {
    color: #166534;

    background:
        rgba(220,252,231,0.80);

    border:
        1px solid rgba(34,197,94,0.20);
}

.alert-error {
    color: #991b1b;

    background:
        rgba(254,226,226,0.82);

    border:
        1px solid rgba(239,68,68,0.20);
}

.alert-icon {
    font-weight: 900;
}


/* ============================================================
   29. EMPTY STATE
   ============================================================ */

.empty-state {
    padding: 45px 20px;

    text-align: center;

    border-radius: 18px;

    background:
        rgba(248,250,252,0.60);

    border:
        1px dashed #dbe3ec;
}

.empty-state-icon {
    width: 60px;
    height: 60px;

    margin:
        0 auto 12px;

    display: grid;
    place-items: center;

    border-radius: 20px;

    color: var(--red-500);

    background:
        rgba(239,68,68,0.08);

    font-size: 25px;
}

.empty-state strong {
    display: block;

    color: #334155;

    font-size: 14px;
}

.empty-state p {
    margin:
        7px
        0
        0;

    color: var(--text-muted);

    font-size: 12px;
}


/* ============================================================
   30. RESPONDER REMINDER
   ============================================================ */

.responder-reminder {
    display: flex;
    align-items: center;

    gap: 13px;

    padding: 15px;

    border-radius: 16px;

    background:
        linear-gradient(
            135deg,
            rgba(254,226,226,0.65),
            rgba(255,255,255,0.75)
        );

    border:
        1px solid rgba(239,68,68,0.12);
}

.responder-reminder-icon {
    width: 40px;
    height: 40px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 12px;

    color: var(--red-600);

    background:
        rgba(239,68,68,0.10);
}

.responder-reminder-content strong {
    display: block;

    font-size: 12px;
}

.responder-reminder-content p {
    margin: 3px 0 0;

    color: var(--text-muted);

    font-size: 10px;
}


/* ============================================================
   31. REAL-TIME NOTIFICATION CENTER
   ============================================================ */

.notification-center{position:relative;margin-right:4px}
.notification-button{position:relative;width:42px;height:42px;display:inline-grid;place-items:center;border:1px solid rgba(226,232,240,.9);border-radius:13px;background:rgba(255,255,255,.72);color:#475569;transition:all var(--transition)}
.notification-button:hover,.notification-button[aria-expanded="true"]{color:var(--red-600);background:#fff;border-color:rgba(239,68,68,.22);transform:translateY(-2px);box-shadow:0 8px 22px rgba(15,23,42,.10)}
.notification-bell-icon{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.notification-badge{position:absolute;top:-5px;right:-5px;min-width:19px;height:19px;padding:0 5px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fff;border-radius:999px;background:var(--red-600);color:#fff;font-size:9px;font-weight:900;line-height:1;box-shadow:0 0 0 3px rgba(239,68,68,.10)}
.notification-badge[hidden]{display:none}
.notification-panel{position:fixed;top:calc(var(--header-height) + 12px);right:max(20px,calc((100vw - 1400px)/2));width:min(420px,calc(100vw - 28px));max-height:min(680px,calc(100vh - var(--header-height) - 28px));overflow:hidden;display:flex;flex-direction:column;background:rgba(255,255,255,.97);border:1px solid rgba(226,232,240,.95);border-radius:22px;box-shadow:0 20px 60px rgba(15,23,42,.15);z-index:1200;opacity:0;visibility:hidden;transform:translateY(-8px) scale(.98);transition:opacity .18s ease,transform .18s ease,visibility .18s ease}
.notification-panel.open{opacity:1;visibility:visible;transform:translateY(0) scale(1)}
.notification-panel-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid #e2e8f0;background:linear-gradient(135deg,#fff,#fff7f7)}
.notification-panel-title{margin:0;color:#0f172a;font-size:15px;font-weight:850}
.notification-panel-subtitle{margin:2px 0 0;color:#94a3b8;font-size:11px}
.notification-mark-read{border:0;background:transparent;color:var(--red-600);font-size:11px;font-weight:800;cursor:pointer}
.notification-mark-read:hover{color:var(--red-800);text-decoration:underline}
.notification-panel-body{overflow-y:auto;flex:1}
.notification-empty,.notification-loading{padding:32px 20px;text-align:center;color:var(--text-muted);font-size:12px}
.notification-feed-item{position:relative;display:flex;gap:11px;padding:13px 16px;border-bottom:1px solid #e2e8f0;transition:background var(--transition)}
.notification-feed-item:hover{background:#f8fafc}
.notification-feed-item.unread{background:#fffafa}
.notification-feed-item.unread:before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--red-600)}
.notification-feed-icon{width:35px;height:35px;flex:0 0 35px;display:grid;place-items:center;border-radius:10px;background:#fee2e2;color:var(--red-600);font-size:14px;font-weight:900}
.notification-feed-icon.assignment{background:#dbeafe;color:#2563eb}
.notification-feed-icon.status{background:#fef3c7;color:#d97706}
.notification-feed-icon.responder{background:#dcfce7;color:#15803d}
.notification-feed-main{min-width:0;flex:1}
.notification-feed-title{margin:0 0 2px;color:#1e293b;font-size:12px;font-weight:800}
.notification-feed-message{margin:0;color:#64748b;font-size:11px;line-height:1.45}
.notification-feed-time{margin-top:4px;color:#94a3b8;font-size:10px}
.notification-overlay{position:fixed;inset:0;z-index:1190;background:rgba(15,23,42,.12);backdrop-filter:blur(1px)}
.notification-overlay[hidden]{display:none}
@media(max-width:640px){.notification-button{width:39px;height:39px}.notification-panel{top:72px;right:10px;width:calc(100vw - 20px);max-height:calc(100vh - 84px)}}

/* ============================================================
   32. PUBLIC HEADER
   ============================================================ */

.public-header .header-container {
    justify-content: space-between;
}

.public-navigation {
    margin-left: auto;
}

.header-login-button {
    margin-left: 7px;
}


/* ============================================================
   33. MOBILE INCIDENT CARDS
   ============================================================ */

.mobile-incident-list {
    display: none;
}

.mobile-incident-card {
    padding: 16px;

    border:
        1px solid #edf2f7;

    border-radius: 17px;

    background:
        rgba(255,255,255,0.72);

    box-shadow:
        var(--shadow-sm);
}

.mobile-incident-card-header {
    display: flex;
    justify-content: space-between;

    gap: 10px;
}

.mobile-incident-info {
    margin-top: 12px;
}

.mobile-incident-actions {
    display: flex;

    gap: 7px;

    margin-top: 13px;
}


/* ============================================================
   34. ACTION CONFIRMATION
   ============================================================ */

.action-confirmation {
    padding: 25px;

    border:
        1px solid rgba(239,68,68,0.16);

    border-radius: 20px;

    background:
        rgba(254,226,226,0.55);
}

.action-confirmation-content {
    display: flex;
    align-items: center;

    gap: 14px;
}

.action-confirmation-icon {
    width: 48px;
    height: 48px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 15px;

    color: var(--red-600);

    background:
        rgba(239,68,68,0.12);

    font-size: 21px;
}


/* ============================================================
   35. HIDDEN
   ============================================================ */

[hidden] {
    display: none !important;
}


/* ============================================================
   36. SCROLLBAR
   ============================================================ */

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background:
        rgba(241,245,249,0.8);
}

::-webkit-scrollbar-thumb {
    background:
        rgba(220,38,38,0.35);

    border-radius: 999px;
}

::-webkit-scrollbar-thumb:hover {
    background:
        rgba(220,38,38,0.55);
}


/* ============================================================
   37. SELECTION
   ============================================================ */

::selection {
    color: white;

    background:
        var(--red-600);
}


/* ============================================================
   38. FOCUS ACCESSIBILITY
   ============================================================ */

button:focus-visible,
a:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible {
    outline:
        3px solid rgba(239,68,68,0.25);

    outline-offset: 3px;
}


/* ============================================================
   39. LARGE TABLET
   ============================================================ */

@media (max-width: 1150px) {

    .header-container {
        width: min(100% - 30px, 1100px);
    }

    .main-navigation {
        gap: 2px;
    }

    .nav-link {
        padding:
            9px 10px;

        font-size: 12px;
    }

    .logo-text small {
        display: none;
    }

    .stats-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .dashboard-content-grid {
        grid-template-columns:
            1fr;
    }

    .quick-actions-grid {
        grid-template-columns:
            repeat(4, minmax(0, 1fr));
    }

    .incident-filter-form {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .filter-action {
        justify-content: flex-start;
    }
}


/* ============================================================
   40. TABLET
   ============================================================ */

@media (max-width: 900px) {

    :root {
        --header-height: 68px;
    }

    .header-container {
        min-height: 68px;
    }

    .mobile-menu-toggle {
        display: flex;

        order: 2;

        margin-left: auto;
    }

    .main-navigation {
        position: absolute;

        top: calc(100% + 1px);
        left: 15px;
        right: 15px;

        display: none;
        flex-direction: column;

        align-items: stretch;

        gap: 5px;

        padding: 10px;

        border:
            1px solid rgba(255,255,255,0.80);

        border-radius: 18px;

        background:
            rgba(255,255,255,0.94);

        backdrop-filter: blur(22px);

        box-shadow:
            0 20px 50px rgba(15,23,42,0.15);
    }

    .main-navigation.mobile-open {
        display: flex;
    }

    .main-navigation .nav-link {
        width: 100%;

        padding: 12px 14px;
    }

    .header-user {
        margin-left: 0;

        order: 3;
    }

    .user-details {
        display: none;
    }

    .user-menu-arrow {
        display: none;
    }

    .page-header-content {
        align-items: flex-start;

        flex-direction: column;
    }

    .dashboard-header-actions {
        width: 100%;
    }

    .dashboard-header-actions .btn {
        width: 100%;
    }

    .quick-actions-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}


/* ============================================================
   41. MOBILE
   ============================================================ */

@media (max-width: 700px) {

    .header-container {
        width: calc(100% - 24px);

        gap: 8px;
    }

    .site-logo {
        gap: 8px;
    }

    .logo-mark {
        width: 40px;
        height: 40px;

        border-radius: 12px;
    }

    .logo-text strong {
        font-size: 16px;
    }

    .logo-text small {
        display: none;
    }

    .header-notification {
        width: 39px;
        height: 39px;

        border-radius: 11px;
    }

    .user-menu-toggle {
        padding: 4px;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
    }

    .mobile-menu-toggle {
        width: 39px;
        height: 39px;
    }

    .user-dropdown {
        position: fixed;

        top: 73px;
        right: 12px;

        width: min(280px, calc(100vw - 24px));
    }

    .responder-dashboard-page,
    .responder-incidents-page,
    .responder-update-status-page {
        width: calc(100% - 24px);

        padding-top: 20px;
        padding-bottom: 45px;
    }

    .page-header {
        padding: 22px 18px;

        border-radius: 21px;
    }

    .page-header h1 {
        font-size: 28px;
    }

    .page-header p {
        font-size: 12px;
    }

    .stats-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        gap: 10px;
    }

    .stat-card {
        min-height: 130px;

        padding: 17px;

        border-radius: 17px;
    }

    .stat-value {
        font-size: 28px;
    }

    .stat-card-icon {
        width: 37px;
        height: 37px;

        top: 14px;
        right: 14px;

        font-size: 16px;
    }

    .stat-card small {
        font-size: 9px;
    }

    .dashboard-panel {
        padding: 17px;

        border-radius: 18px;
    }

    .panel-header h2 {
        font-size: 17px;
    }

    .notification-banner {
        align-items: flex-start;

        padding: 14px;
    }

    .notification-banner-icon {
        width: 38px;
        height: 38px;
    }

    .notification-banner .btn {
        display: none;
    }

    .incident-list-item {
        align-items: flex-start;

        padding: 12px;
    }

    .incident-list-meta {
        flex-direction: column;

        gap: 3px;
    }

    .incident-list-action {
        align-self: center;
    }

    .quick-actions-grid {
        grid-template-columns:
            1fr;
    }

    .incident-filter-form {
        grid-template-columns:
            1fr;
    }

    .incident-filter-panel {
        padding: 14px;
    }

    .filter-action {
        width: 100%;
    }

    .filter-action .btn {
        flex: 1;
    }

    .available-incidents-list {
        grid-template-columns:
            1fr;
    }

    .incident-detail-panel {
        padding: 18px;
    }

    .incident-detail-grid {
        grid-template-columns:
            1fr;
    }

    .status-options {
        grid-template-columns:
            1fr;
    }

    .status-flow {
        padding-bottom: 20px;
    }

    .status-flow-line {
        width: 25px;
    }

    .status-flow-number {
        width: 34px;
        height: 34px;
    }

    .public-navigation .nav-link {
        display: none;
    }

    .public-navigation {
        gap: 0;
    }

    .header-login-button {
        display: inline-flex !important;

        min-height: 38px;

        padding:
            8px 13px;
    }
}


/* ============================================================
   42. SMALL PHONE
   ============================================================ */

@media (max-width: 430px) {

    .stats-grid {
        grid-template-columns:
            1fr;
    }

    .stat-card {
        min-height: 120px;
    }

    .page-header h1 {
        font-size: 25px;
    }

    .page-header {
        padding: 19px 16px;
    }

    .page-header p {
        font-size: 11px;
    }

    .dashboard-panel {
        padding: 14px;
    }

    .panel-header {
        align-items: flex-start;
    }

    .panel-action {
        font-size: 10px;
    }

    .notification-panel {
        width: 100%;
    }

    .incident-list-item {
        flex-wrap: wrap;
    }

    .incident-list-action {
        width: 100%;
    }

    .incident-list-action .btn {
        width: 100%;
    }

    .incident-detail-actions {
        flex-direction: column;
    }

    .incident-detail-actions .btn {
        width: 100%;
    }
}


/* ============================================================
   43. REDUCED MOTION
   ============================================================ */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;

        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;

        transition-duration: 0.01ms !important;
    }
}

/* ============================================================
   SMERT HEADER — BLUE ADMIN-BAR STYLE (matches reference image)
   ============================================================ */
.site-header {
    min-height: 64px;
    background: linear-gradient(105deg, #153b60 0%, #174f7d 55%, #236fa8 100%);
    border-bottom: 1px solid rgba(255,255,255,.12);
    box-shadow: 0 5px 18px rgba(9, 30, 55, .20);
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
}
.header-container {
    width: min(1240px, calc(100% - 32px));
    min-height: 64px;
    gap: 18px;
}
.site-logo { gap: 9px; }
.logo-mark {
    width: 37px;
    height: 37px;
    border-radius: 12px;
    color: #fff;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.22);
    box-shadow: none;
}
.logo-text strong { color: #fff; font-size: 15px; letter-spacing: -.3px; }
.logo-text small {
    color: rgba(255,255,255,.76);
    font-size: 8px;
    letter-spacing: .35px;
    margin-top: 3px;
}
.main-navigation { margin-left: 12px; gap: 4px; }
.nav-link {
    color: rgba(255,255,255,.90);
    padding: 10px 12px;
    border-radius: 7px;
    font-size: 12px;
    white-space: nowrap;
}
.nav-link:hover {
    color: #fff;
    background: rgba(255,255,255,.12);
    transform: none;
}
.nav-link.active {
    color: #fff;
    background: rgba(255,255,255,.15);
    box-shadow: inset 0 -3px 0 rgba(255,255,255,.95);
}
.nav-icon { font-size: 13px; }
.header-user { margin-left: auto; gap: 9px; }
.notification-button {
    width: 42px;
    height: 42px;
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 8px;
    background: rgba(255,255,255,.13);
    color: #fff;
    box-shadow: none;
}
.notification-button:hover,
.notification-button[aria-expanded="true"] {
    background: rgba(255,255,255,.22);
}
.notification-badge,
.notification-count {
    color: #fff;
    background: #ef3340;
    box-shadow: 0 0 0 2px #1b5a8b;
}
.user-menu-toggle {
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 8px;
    padding: 5px 8px 5px 6px;
    color: #fff;
}
.user-menu-toggle:hover,
.user-menu-toggle[aria-expanded="true"] {
    background: rgba(255,255,255,.20);
    box-shadow: none;
}
.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    color: #fff;
    background: #172f70;
    box-shadow: none;
}
.user-details { min-width: 56px; }
.user-details strong { color: #fff; font-size: 11px; }
.user-details small { color: rgba(255,255,255,.65); font-size: 9px; }
.user-menu-arrow { color: rgba(255,255,255,.8); }
.user-dropdown {
    background: rgba(255,255,255,.98);
    border: 1px solid #dbe5ef;
    box-shadow: 0 18px 45px rgba(8,30,55,.22);
}
.dropdown-link:hover { color: #1d4ed8; background: #eff6ff; }
.dropdown-logout:hover { color: #b91c1c; background: #fef2f2; }
.mobile-menu-toggle {
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.15);
}
.mobile-menu-toggle span { background: #fff; }
.public-header .public-navigation .nav-link { color: rgba(255,255,255,.92); }
.public-header .public-navigation .nav-link:hover { background: rgba(255,255,255,.12); color: #fff; }
.public-header .logo-text strong { color: #fff; }
.public-header .logo-text small { color: rgba(255,255,255,.76); }
@media (max-width: 1050px) {
    .header-container { gap: 12px; }
    .main-navigation { gap: 2px; margin-left: auto; }
    .nav-link { padding: 9px 8px; font-size: 11px; }
    .logo-text small { max-width: 155px; }
}
@media (max-width: 820px) {
    .header-container { width: calc(100% - 24px); min-height: 64px; flex-wrap: wrap; }
    .mobile-menu-toggle { display: flex; margin-left: auto; }
    .main-navigation {
        display: none;
        order: 5;
        width: 100%;
        margin: 0;
        padding: 8px 0 12px;
        flex-direction: column;
        align-items: stretch;
        background: transparent;
    }
    .main-navigation.mobile-open { display: flex; }
    .main-navigation .nav-link { width: 100%; padding: 12px; font-size: 13px; }
    .header-user { margin-left: 0; }
    .user-details { display: none; }
    .user-menu-toggle { padding: 5px; }
    .user-menu-arrow { display: none; }
}
@media (max-width: 430px) {
    .logo-text small { max-width: 135px; font-size: 7px; }
    .logo-mark { width: 34px; height: 34px; }
    .header-container { gap: 8px; }
    .notification-button { width: 36px; height: 36px; }
}

   
/* =====================================================
   NEW NOTIFICATION POPUP + SHORT MP3 ALARM
===================================================== */
.smert-new-notification {
    position: fixed;
    top: 94px;
    right: 22px;
    z-index: 3000;
    width: min(390px, calc(100vw - 30px));
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 18px 42px 17px 17px;
    color: #1e293b;
    background: rgba(255,255,255,.96);
    border: 1px solid rgba(37,99,235,.18);
    border-left: 5px solid #2563eb;
    border-radius: 17px;
    box-shadow: 0 18px 55px rgba(15,23,42,.20);
    backdrop-filter: blur(18px);
    animation: smertPopupIn .28s ease-out;
}
.smert-new-notification[hidden] { display: none !important; }
.smert-popup-icon {
    width: 42px; height: 42px; flex: 0 0 42px;
    display: grid; place-items: center;
    border-radius: 13px; background: #dbeafe; font-size: 20px;
}
.smert-popup-content { min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.smert-popup-content strong { font-size: 13px; font-weight: 900; color: #1e40af; }
.smert-popup-content span { font-size: 12px; line-height: 1.5; overflow-wrap: anywhere; }
.smert-popup-content small { margin-top: 3px; color: #64748b; font-size: 10px; }
.smert-popup-close {
    position: absolute; top: 7px; right: 10px;
    width: 27px; height: 27px; border: 0; border-radius: 8px;
    background: transparent; color: #64748b; font-size: 22px; line-height: 1;
}
.smert-popup-close:hover { background: #eff6ff; color: #1d4ed8; }
@keyframes smertPopupIn {
    from { opacity: 0; transform: translateY(-10px) scale(.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@media (max-width: 600px) {
    .smert-new-notification { top: 82px; right: 12px; }
}
\n</style>

</head>

<body class="smert-body">

<div class="smert-app">

<?php if ($isLoggedIn): ?>

    <!-- =====================================================
         AUTHENTICATED HEADER
    ====================================================== -->

    <header class="site-header">

        <div class="header-container">

            <!-- =================================================
                 LOGO
            ================================================== -->

            <a
                href="<?= $rootPath; ?>index.php"
                class="site-logo"
                aria-label="SMERT Home"
            >

                <span class="logo-mark">
                    S
                </span>

                <span class="logo-text">

                    <strong>
                        SMERT
                    </strong>

                    <small>
                        Cantilan Emergency Response Tracker
                    </small>

                </span>

            </a>


            <!-- =================================================
                 MOBILE MENU BUTTON
            ================================================== -->

            <button
                type="button"
                class="mobile-menu-toggle"
                id="mobileMenuToggle"
                aria-label="Open navigation menu"
                aria-expanded="false"
            >

                <span></span>
                <span></span>
                <span></span>

            </button>


            <!-- =================================================
                 MAIN NAVIGATION
            ================================================== -->

            <nav
                class="main-navigation"
                id="mainNavigation"
                aria-label="Main navigation"
            >

                <?php if ($userRole === 'admin'): ?>

                    <!-- ADMIN NAVIGATION -->

                    <a
                        href="<?= $rootPath; ?>admin/dashboard.php"
                        class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Dashboard</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/incidents.php"
                        class="nav-link <?= $currentPage === 'incidents.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>Incidents</span>

                        <span
                            class="notification-badge"
                            id="incidentNotificationBadge"
                            hidden
                        >
                            0
                        </span>

                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/users.php"
                        class="nav-link <?= $currentPage === 'users.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">♙</span>
                        <span>Responders</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/reports.php"
                        class="nav-link <?= $currentPage === 'reports.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">▤</span>
                        <span>Reports</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/settings.php"
                        class="nav-link <?= $currentPage === 'settings.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⚙</span>
                        <span>Settings</span>
                    </a>


                <?php elseif ($userRole === 'responder'): ?>

                    <!-- RESPONDER NAVIGATION -->

                    <a
                        href="<?= $rootPath; ?>responder/dashboard.php"
                        class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Dashboard</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>responder/incidents.php"
                        class="nav-link <?= $currentPage === 'incidents.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>My Incidents</span>

                        <span
                            class="notification-badge"
                            id="incidentNotificationBadge"
                            hidden
                        >
                            0
                        </span>

                    </a>
                    <a
                        href="<?= $rootPath; ?>responder/authorized_personnel.php"
                        class="nav-link <?= $currentPage === 'authorized_personnel.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Authorized Personnel</span>
                    </a>
 <a
                        href="<?= $rootPath; ?>responder/responder_groups.php"
                        class="nav-link <?= $currentPage === 'responder_groups.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Responder Groups</span>
                    </a>
                <?php endif; ?>

            </nav>


            <!-- =================================================
                 USER AREA
            ================================================== -->

            <div class="header-user">

                <!-- NOTIFICATION CENTER -->
                <div class="notification-center" id="notificationCenter">
                    <button
                        type="button"
                        class="notification-button"
                        id="notificationButton"
                        aria-label="Open notifications"
                        aria-expanded="false"
                        aria-controls="notificationPanel"
                    >
                        <svg class="notification-bell-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 0-3.46 0"></path>
                        </svg>
                        <span class="notification-badge" id="notificationBadge" hidden>0</span>
                    </button>
                </div>


                <!-- =================================================
                     USER MENU
                ================================================== -->

                <div
                    class="user-menu"
                    id="userMenu"
                >

                    <!-- USER BUTTON -->

                    <button
                        type="button"
                        class="user-menu-toggle"
                        id="userMenuToggle"
                        aria-expanded="false"
                        aria-haspopup="true"
                    >

                        <span class="user-avatar">
                            <?= htmlspecialchars($avatarLetter, ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                        <span class="user-details">

                            <strong>
                                <?= $safeUsername; ?>
                            </strong>

                            <small>
                                <?= $safeRole; ?>
                            </small>

                        </span>

                        <span
                            class="user-menu-arrow"
                            id="userMenuArrow"
                        >
                            ▾
                        </span>

                    </button>


                    <!-- =================================================
                         DROPDOWN
                    ================================================== -->

                    <div
                        class="user-dropdown"
                        id="userDropdown"
                        hidden
                    >

                        <!-- USER INFO -->

                        <div class="user-dropdown-header">

                            <span class="user-avatar user-avatar-large">
                                <?= htmlspecialchars($avatarLetter, ENT_QUOTES, 'UTF-8'); ?>
                            </span>

                            <div>

                                <strong>
                                    <?= $safeUsername; ?>
                                </strong>

                                <small>
                                    <?= $safeRole; ?>
                                </small>

                            </div>

                        </div>


                        <div class="user-dropdown-divider"></div>


                        <!-- ADMIN SETTINGS -->

                        <?php if ($userRole === 'admin'): ?>

                            <a
                                href="<?= $rootPath; ?>admin/settings.php"
                                class="dropdown-link"
                            >

                                <span>
                                    ⚙
                                </span>

                                <span>
                                    Account / Settings
                                </span>

                            </a>

                        <?php endif; ?>


                        <!-- LOGOUT -->

                        <a
                            href="<?= $rootPath; ?>logout.php"
                            class="dropdown-link dropdown-logout"
                            onclick="return confirm('Are you sure you want to logout?');"
                        >

                            <span>
                                ↪
                            </span>

                            <span>
                                Logout
                            </span>

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </header>


    <!-- =====================================================
         REAL-TIME NOTIFICATION PANEL
    ====================================================== -->
    <div class="notification-overlay" id="notificationOverlay" hidden></div>

    <aside class="notification-panel" id="notificationPanel" aria-hidden="true" aria-label="Notifications">
        <div class="notification-panel-header">
            <div>
                <h2 class="notification-panel-title">Notifications</h2>
                <p class="notification-panel-subtitle" id="notificationPanelSubtitle">Loading activity…</p>
            </div>
            <button type="button" class="notification-mark-read" id="notificationMarkRead">
                Mark all read
            </button>
        </div>
        <div class="notification-panel-body" id="notificationPanelBody">
            <div class="notification-loading">Loading notifications…</div>
        </div>
    </aside>

    <!-- RESPONDER NEW-NOTIFICATION POPUP -->
    <div class="smert-new-notification" id="smertNewNotification" role="status" aria-live="polite" hidden>
        <button type="button" class="smert-popup-close" id="smertPopupClose" aria-label="Close notification">×</button>
        <div class="smert-popup-icon">🔔</div>
        <div class="smert-popup-content">
            <strong id="smertPopupTitle">New notification</strong>
            <span id="smertPopupMessage">You have a new incident update.</span>
            <small>Click the bell to view notifications</small>
        </div>
    </div>
    <audio id="smertNotificationAlarm" preload="auto">
        <source src="<?= htmlspecialchars($rootPath . 'assets/sounds/notification.mp3', ENT_QUOTES, 'UTF-8'); ?>" type="audio/mpeg">
    </audio>

<?php else: ?>

    <!-- =====================================================
         PUBLIC HEADER
    ====================================================== -->

    <header class="site-header public-header">

        <div class="header-container">

            <!-- LOGO -->

            <a
                href="<?= $rootPath; ?>index.php"
                class="site-logo"
                aria-label="SMERT Home"
            >

                <span class="logo-mark">
                    S
                </span>

                <span class="logo-text">

                    <strong>
                        SMERT
                    </strong>

                    <small>
                        Cantilan Emergency Response Tracker
                    </small>

                </span>

            </a>


            <!-- PUBLIC NAVIGATION -->

            <nav
                class="public-navigation"
                aria-label="Public navigation"
            >

                <a
                    href="<?= $rootPath; ?>index.php#features"
                    class="nav-link"
                >
                    Features
                </a>


                <a
                    href="<?= $rootPath; ?>index.php#how-it-works"
                    class="nav-link"
                >
                    How It Works
                </a>


                <a
                    href="<?= $rootPath; ?>login.php"
                    class="btn btn-primary header-login-button"
                >
                    Login
                </a>

            </nav>

        </div>

    </header>

<?php endif; ?>


<!-- =====================================================
     JAVASCRIPT
     USER DROPDOWN
====================================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const userMenuToggle = document.getElementById('userMenuToggle');
    const userDropdown = document.getElementById('userDropdown');
    const userMenu = document.getElementById('userMenu');
    const userMenuArrow = document.getElementById('userMenuArrow');

    /*
    |--------------------------------------------------------------------------
    | USER DROPDOWN
    |--------------------------------------------------------------------------
    */

    if (userMenuToggle && userDropdown) {

        userMenuToggle.addEventListener('click', function (event) {

            event.stopPropagation();

            const isOpen =
                userMenuToggle.getAttribute('aria-expanded') === 'true';

            if (isOpen) {

                /* CLOSE */

                userDropdown.hidden = true;

                userMenuToggle.setAttribute(
                    'aria-expanded',
                    'false'
                );

                if (userMenuArrow) {
                    userMenuArrow.textContent = '▾';
                }

            } else {

                /* OPEN */

                userDropdown.hidden = false;

                userMenuToggle.setAttribute(
                    'aria-expanded',
                    'true'
                );

                if (userMenuArrow) {
                    userMenuArrow.textContent = '▴';
                }

            }

        });


        /*
        |--------------------------------------------------------------------------
        | PREVENT DROPDOWN CLICK FROM CLOSING
        |--------------------------------------------------------------------------
        */

        userDropdown.addEventListener('click', function (event) {
            event.stopPropagation();
        });


        /*
        |--------------------------------------------------------------------------
        | CLICK OUTSIDE
        |--------------------------------------------------------------------------
        */

        document.addEventListener('click', function (event) {

            if (
                userMenu &&
                !userMenu.contains(event.target)
            ) {

                userDropdown.hidden = true;

                userMenuToggle.setAttribute(
                    'aria-expanded',
                    'false'
                );

                if (userMenuArrow) {
                    userMenuArrow.textContent = '▾';
                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | MOBILE MENU
    |--------------------------------------------------------------------------
    */

    const mobileMenuToggle =
        document.getElementById('mobileMenuToggle');

    const mainNavigation =
        document.getElementById('mainNavigation');

    if (mobileMenuToggle && mainNavigation) {

        mobileMenuToggle.addEventListener('click', function () {

            const isOpen =
                mobileMenuToggle.getAttribute('aria-expanded') === 'true';

            mobileMenuToggle.setAttribute(
                'aria-expanded',
                String(!isOpen)
            );

            mainNavigation.classList.toggle(
                'mobile-open'
            );

        });

    }


    /*
    |--------------------------------------------------------------------------
    | REAL-TIME NOTIFICATION CENTER
    |--------------------------------------------------------------------------
    */
    const notificationButton = document.getElementById('notificationButton');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationPanel = document.getElementById('notificationPanel');
    const notificationPanelBody = document.getElementById('notificationPanelBody');
    const notificationPanelSubtitle = document.getElementById('notificationPanelSubtitle');
    const notificationOverlay = document.getElementById('notificationOverlay');
    const notificationMarkRead = document.getElementById('notificationMarkRead');
    let lastNotificationSignature = '';
    let notificationBaselineReady = false;
    let knownUnreadNotificationIds = new Set();
    let alarmStopTimer = null;
    let popupHideTimer = null;
    const notificationAlarm = document.getElementById('smertNotificationAlarm');
    const newNotificationPopup = document.getElementById('smertNewNotification');
    const popupTitle = document.getElementById('smertPopupTitle');
    const popupMessage = document.getElementById('smertPopupMessage');
    const popupClose = document.getElementById('smertPopupClose');

    function stopNotificationAlarm() {
        if (alarmStopTimer) window.clearTimeout(alarmStopTimer);
        alarmStopTimer = null;
        if (notificationAlarm) {
            notificationAlarm.pause();
            try { notificationAlarm.currentTime = 0; } catch (e) {}
        }
    }

    function hideNewNotificationPopup() {
        if (popupHideTimer) window.clearTimeout(popupHideTimer);
        popupHideTimer = null;
        if (newNotificationPopup) newNotificationPopup.hidden = true;
    }

    function showNewNotification(item) {
        if (popupTitle) popupTitle.textContent = item.title || 'New notification';
        if (popupMessage) popupMessage.textContent = item.message || 'You have a new incident update.';
        if (newNotificationPopup) newNotificationPopup.hidden = false;

        stopNotificationAlarm();
        if (notificationAlarm) {
            try {
                notificationAlarm.currentTime = 0;
                const playPromise = notificationAlarm.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(function () {});
                }
                alarmStopTimer = window.setTimeout(stopNotificationAlarm, 5000);
            } catch (e) {}
        }

        if (popupHideTimer) window.clearTimeout(popupHideTimer);
        popupHideTimer = window.setTimeout(hideNewNotificationPopup, 7000);
    }

    if (popupClose) {
        popupClose.addEventListener('click', function () {
            hideNewNotificationPopup();
            stopNotificationAlarm();
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function relativeTime(value) {
        const date = new Date(String(value || '').replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';
        const seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (seconds < 60) return 'just now';
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return minutes + ' min ago';
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return hours + ' hr ago';
        const days = Math.floor(hours / 24);
        if (days < 7) return days + ' day' + (days === 1 ? '' : 's') + ' ago';
        return date.toLocaleDateString();
    }

    function buildResponderFeed(data) {
        const feed = [];

        (data.notifications || []).forEach(function (n) {
            const type = String(n.type || 'incident').toLowerCase();
            let kind = 'incident', icon = '!';
            if (type.includes('assign')) { kind = 'assignment'; icon = '➜'; }
            else if (type.includes('status') || type.includes('update')) { kind = 'status'; icon = '↻'; }
            else if (type.includes('responder') || type.includes('deployment')) { kind = 'responder'; icon = '✓'; }

            feed.push({
                id: 'n-' + n.id,
                timestamp: n.created_at,
                unread: Number(n.is_read) === 0,
                kind: kind,
                icon: icon,
                title: n.title || 'Incident notification',
                message: n.message || ('Incident #' + n.incident_id),
                incidentId: n.incident_id
            });
        });

        (data.updates || []).forEach(function (u) {
            feed.push({
                id: 'u-' + u.id,
                timestamp: u.created_at,
                unread: false,
                kind: 'status',
                icon: '↻',
                title: 'Incident #' + u.incident_id + ' status updated',
                message: (u.old_status ? u.old_status + ' → ' : '') +
                    u.new_status + (u.note ? ' — ' + u.note : ''),
                incidentId: u.incident_id
            });
        });

        (data.deployments || []).forEach(function (d) {
            const status = String(d.status || '').toLowerCase();
            feed.push({
                id: 'd-' + d.id + '-' + (d.updated_at || d.assigned_at),
                timestamp: d.updated_at || d.assigned_at,
                unread: false,
                kind: status === 'assigned' ? 'assignment' : 'responder',
                icon: status === 'assigned' ? '➜' : '✓',
                title: 'Deployment ' + (d.status || 'updated'),
                message: 'Incident #' + d.incident_id + ' is ' +
                    (d.status || 'updated') +
                    (d.incident_title ? ' — ' + d.incident_title : ''),
                incidentId: d.incident_id
            });
        });

        (data.incidents || []).forEach(function (i) {
            feed.push({
                id: 'i-' + i.id,
                timestamp: i.created_at,
                unread: false,
                kind: 'incident',
                icon: '!',
                title: 'New incident assigned',
                message: 'Incident #' + i.id + ' — ' + i.title +
                    (i.location ? ' at ' + i.location : '') +
                    ' (' + i.priority + ')',
                incidentId: i.id
            });
        });

        feed.sort(function (a, b) {
            return new Date(String(b.timestamp).replace(' ', 'T')) -
                   new Date(String(a.timestamp).replace(' ', 'T'));
        });

        const seen = new Set();
        return feed.filter(function (item) {
            const key = item.kind + '|' + item.incidentId + '|' +
                item.title + '|' + item.message + '|' + item.timestamp;
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        }).slice(0, 50);
    }

    function renderNotifications(data) {
        if (!notificationPanelBody) return;

        const feed = buildResponderFeed(data);
        const unread = Number(data.unread || 0);

        if (notificationBadge) {
            notificationBadge.textContent = unread > 99 ? '99+' : String(unread);
            notificationBadge.hidden = unread <= 0;
        }

        const incidentBadge = document.getElementById('incidentNotificationBadge');
        if (incidentBadge) {
            incidentBadge.textContent = unread > 99 ? '99+' : String(unread);
            incidentBadge.hidden = unread <= 0;
        }

        if (notificationPanelSubtitle) {
            notificationPanelSubtitle.textContent = unread
                ? unread + ' unread notification' + (unread === 1 ? '' : 's')
                : 'All your incident activity is up to date';
        }

        if (!feed.length) {
            notificationPanelBody.innerHTML =
                '<div class="notification-empty">No responder notifications yet.</div>';
            return;
        }

        notificationPanelBody.innerHTML = feed.map(function (x) {
            return '<div class="notification-feed-item ' + (x.unread ? 'unread' : '') + '">' +
                '<div class="notification-feed-icon ' + x.kind + '">' + escapeHtml(x.icon) + '</div>' +
                '<div class="notification-feed-main">' +
                    '<p class="notification-feed-title">' + escapeHtml(x.title) + '</p>' +
                    '<p class="notification-feed-message">' + escapeHtml(x.message) + '</p>' +
                    '<div class="notification-feed-time">' + escapeHtml(relativeTime(x.timestamp)) + '</div>' +
                '</div>' +
            '</div>';
        }).join('');

        const signature = feed.map(function (x) {
            return x.id + ':' + x.timestamp;
        }).join('|');

        if (
            lastNotificationSignature &&
            signature !== lastNotificationSignature &&
            unread > 0 &&
            notificationButton &&
            notificationButton.animate
        ) {
            notificationButton.animate(
                [
                    { transform: 'rotate(0deg)' },
                    { transform: 'rotate(-10deg)' },
                    { transform: 'rotate(10deg)' },
                    { transform: 'rotate(0deg)' }
                ],
                { duration: 450 }
            );
        }

        lastNotificationSignature = signature;
    }

    async function loadNotifications() {
        try {
            const url = window.location.href.split('#')[0].split('?')[0] +
                '?smert_notifications=1&_=' + Date.now();
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();
            if (data && data.success) {
                const unreadItems = (data.notifications || []).filter(function (n) {
                    return Number(n.is_read) === 0;
                });
                const currentUnreadIds = new Set(unreadItems.map(function (n) {
                    return String(n.id);
                }));

                // First successful poll establishes a baseline; old notifications do not ring.
                if (notificationBaselineReady) {
                    const newlyUnread = unreadItems.find(function (n) {
                        return !knownUnreadNotificationIds.has(String(n.id));
                    });
                    if (newlyUnread) {
                        showNewNotification({
                            title: newlyUnread.title || 'New incident notification',
                            message: newlyUnread.message || ('Incident #' + (newlyUnread.incident_id || ''))
                        });
                    }
                } else {
                    notificationBaselineReady = true;
                }
                knownUnreadNotificationIds = currentUnreadIds;
                renderNotifications(data);
            }
        } catch (error) {}
    }

    async function markNotificationsRead() {
        try {
            const url = window.location.href.split('#')[0].split('?')[0] +
                '?smert_notifications_read=1&_=' + Date.now();
            await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            await loadNotifications();
        } catch (error) {}
    }

    function closeNotificationPanel() {
        if (!notificationPanel) return;
        notificationPanel.classList.remove('open');
        notificationPanel.setAttribute('aria-hidden', 'true');
        if (notificationButton) notificationButton.setAttribute('aria-expanded', 'false');
        if (notificationOverlay) notificationOverlay.hidden = true;
    }

    function openNotificationPanel() {
        if (!notificationPanel) return;
        notificationPanel.classList.add('open');
        notificationPanel.setAttribute('aria-hidden', 'false');
        if (notificationButton) notificationButton.setAttribute('aria-expanded', 'true');
        if (notificationOverlay) notificationOverlay.hidden = false;
        loadNotifications();
    }

    if (notificationButton && notificationPanel) {
        notificationButton.addEventListener('click', function (event) {
            event.stopPropagation();
            stopNotificationAlarm();
            hideNewNotificationPopup();
            notificationPanel.classList.contains('open')
                ? closeNotificationPanel()
                : openNotificationPanel();
        });

        notificationPanel.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        if (notificationOverlay) {
            notificationOverlay.addEventListener('click', closeNotificationPanel);
        }

        if (notificationMarkRead) {
            notificationMarkRead.addEventListener('click', markNotificationsRead);
        }

        document.addEventListener('click', function (event) {
            if (
                !notificationPanel.contains(event.target) &&
                !notificationButton.contains(event.target)
            ) {
                closeNotificationPanel();
            }
        });

        loadNotifications();
        window.setInterval(loadNotifications, 2000);
    }

});

</script>


<!-- =====================================================
     MAIN CONTENT STARTS AFTER HEADER
====================================================== -->
