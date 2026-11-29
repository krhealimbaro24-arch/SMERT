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
   NOTIFICATION API - Header 1 style, reliable connection lookup
---------------------------------------------------- */
if (isset($_GET['smert_notifications']) && $_GET['smert_notifications'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (!$isLoggedIn || !$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in.']);
        exit;
    }

    // If the page did not initialize its DB connection before header.php,
    // try loading the project's standard database configuration.
    $db = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
    if (!$db) {
        $databaseConfig = dirname(__DIR__) . '/config/database.php';
        if (is_file($databaseConfig)) {
            require_once $databaseConfig;
            $db = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
        }
    }

    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection unavailable.',
            'unread' => 0, 'notifications' => [], 'updates' => [], 'deployments' => [], 'incidents' => []]);
        exit;
    }

    try {
        $limit = 50;
        $uid = (int)$userId;
        $notifications = $updates = $deployments = $incidents = [];

        if ($db instanceof PDO) {
            // Main notifications: scoped to the logged-in user.
            $stmt = $db->prepare("SELECT n.id, n.title, n.message, n.type, n.incident_id,
                    n.is_read, n.created_at, i.title AS incident_title, i.priority, i.status
                FROM notifications n
                LEFT JOIN incidents i ON i.id = n.incident_id
                WHERE n.user_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT {$limit}");
            $stmt->execute([$uid]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($userRole === 'admin') {
                $stmt = $db->query("SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status, iu.note,
                        iu.created_at, i.title AS incident_title, i.priority, i.status,
                        u.full_name AS responder_name
                    FROM incident_updates iu
                    INNER JOIN incidents i ON i.id = iu.incident_id
                    LEFT JOIN users u ON u.id = iu.user_id
                    ORDER BY iu.created_at DESC, iu.id DESC LIMIT {$limit}");
                $updates = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $db->query("SELECT d.id, d.incident_id, d.status, d.notes, d.assigned_at, d.updated_at,
                        i.title AS incident_title, i.priority, r.full_name AS responder_name,
                        a.full_name AS assigned_by_name
                    FROM deployments d INNER JOIN incidents i ON i.id = d.incident_id
                    LEFT JOIN users r ON r.id = d.responder_id
                    LEFT JOIN users a ON a.id = d.assigned_by
                    ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC, d.id DESC LIMIT {$limit}");
                $deployments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $db->query("SELECT id, title, location, priority, status, assigned_to, responder_id,
                        created_at, updated_at FROM incidents
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                    ORDER BY created_at DESC, id DESC LIMIT {$limit}");
                $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $stmt = $db->prepare("SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status, iu.note,
                        iu.created_at, i.title AS incident_title, i.priority, i.status,
                        u.full_name AS responder_name
                    FROM incident_updates iu INNER JOIN incidents i ON i.id = iu.incident_id
                    LEFT JOIN users u ON u.id = iu.user_id
                    WHERE i.assigned_to = ? OR i.responder_id = ?
                    ORDER BY iu.created_at DESC, iu.id DESC LIMIT {$limit}");
                $stmt->execute([$uid, $uid]);
                $updates = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $db->prepare("SELECT d.id, d.incident_id, d.status, d.notes, d.assigned_at, d.updated_at,
                        i.title AS incident_title, i.priority, r.full_name AS responder_name,
                        a.full_name AS assigned_by_name
                    FROM deployments d INNER JOIN incidents i ON i.id = d.incident_id
                    LEFT JOIN users r ON r.id = d.responder_id
                    LEFT JOIN users a ON a.id = d.assigned_by
                    WHERE d.responder_id = ?
                    ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC, d.id DESC LIMIT {$limit}");
                $stmt->execute([$uid]);
                $deployments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $db->prepare("SELECT id, title, location, priority, status, assigned_to, responder_id,
                        created_at, updated_at FROM incidents
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                    AND (assigned_to = ? OR responder_id = ?)
                    ORDER BY created_at DESC, id DESC LIMIT {$limit}");
                $stmt->execute([$uid, $uid]);
                $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } elseif ($db instanceof mysqli) {
            // MySQLi support, using numeric user ID and escaped role.
            $role = $db->real_escape_string((string)$userRole);
            $q = $db->query("SELECT n.id, n.title, n.message, n.type, n.incident_id, n.is_read,
                    n.created_at, i.title AS incident_title, i.priority, i.status
                FROM notifications n LEFT JOIN incidents i ON i.id = n.incident_id
                WHERE n.user_id={$uid} ORDER BY n.created_at DESC, n.id DESC LIMIT {$limit}");
            if (!$q) throw new RuntimeException('Notification query failed: ' . $db->error);
            while ($r = $q->fetch_assoc()) $notifications[] = $r;

            $updateScope = $role === 'admin' ? '1=1' : "(i.assigned_to={$uid} OR i.responder_id={$uid})";
            $q = $db->query("SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status, iu.note, iu.created_at,
                    i.title AS incident_title, i.priority, i.status, u.full_name AS responder_name
                FROM incident_updates iu INNER JOIN incidents i ON i.id=iu.incident_id
                LEFT JOIN users u ON u.id=iu.user_id WHERE {$updateScope}
                ORDER BY iu.created_at DESC, iu.id DESC LIMIT {$limit}");
            if (!$q) throw new RuntimeException('Incident update query failed: ' . $db->error);
            while ($r = $q->fetch_assoc()) $updates[] = $r;

            $deploymentScope = $role === 'admin' ? '1=1' : "d.responder_id={$uid}";
            $q = $db->query("SELECT d.id, d.incident_id, d.status, d.notes, d.assigned_at, d.updated_at,
                    i.title AS incident_title, i.priority, r.full_name AS responder_name,
                    a.full_name AS assigned_by_name
                FROM deployments d INNER JOIN incidents i ON i.id=d.incident_id
                LEFT JOIN users r ON r.id=d.responder_id LEFT JOIN users a ON a.id=d.assigned_by
                WHERE {$deploymentScope} ORDER BY COALESCE(d.updated_at,d.assigned_at) DESC, d.id DESC LIMIT {$limit}");
            if (!$q) throw new RuntimeException('Deployment query failed: ' . $db->error);
            while ($r = $q->fetch_assoc()) $deployments[] = $r;

            $incidentScope = $role === 'admin' ? '1=1' : "(assigned_to={$uid} OR responder_id={$uid})";
            $q = $db->query("SELECT id, title, location, priority, status, assigned_to, responder_id, created_at, updated_at
                FROM incidents WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) AND {$incidentScope}
                ORDER BY created_at DESC, id DESC LIMIT {$limit}");
            if (!$q) throw new RuntimeException('Incident query failed: ' . $db->error);
            while ($r = $q->fetch_assoc()) $incidents[] = $r;
        } else {
            throw new RuntimeException('Unsupported database connection type.');
        }

        $unread = 0;
        foreach ($notifications as $n) if ((int)($n['is_read'] ?? 0) === 0) $unread++;
        echo json_encode(['success' => true, 'unread' => $unread, 'notifications' => $notifications,
            'updates' => $updates, 'deployments' => $deployments, 'incidents' => $incidents,
            'server_time' => date('c')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        error_log('SMERT header notifications: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to load notifications.',
            'unread' => 0, 'notifications' => [], 'updates' => [], 'deployments' => [], 'incidents' => []]);
        exit;
    }
}


/* ----------------------------------------------------
   MARK NOTIFICATIONS READ API
---------------------------------------------------- */
if (isset($_GET['smert_notifications_read']) && $_GET['smert_notifications_read'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    if (!$isLoggedIn || !$userId) { http_response_code(401); echo json_encode(['success'=>false]); exit; }
    $db = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
    if (!$db) {
        $databaseConfig = dirname(__DIR__) . '/config/database.php';
        if (is_file($databaseConfig)) { require_once $databaseConfig; $db = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null; }
    }
    try {
        if ($db instanceof PDO) {
            $q = $db->prepare("UPDATE notifications SET is_read=1, read_at=NOW() WHERE user_id=? AND (is_read=0 OR is_read IS NULL)");
            $q->execute([(int)$userId]);
        } elseif ($db instanceof mysqli) {
            $q = $db->prepare("UPDATE notifications SET is_read=1, read_at=NOW() WHERE user_id=? AND (is_read=0 OR is_read IS NULL)");
            if (!$q) throw new RuntimeException('Prepare failed: ' . $db->error);
            $uid = (int)$userId; $q->bind_param('i', $uid); $q->execute(); $q->close();
        } else { throw new RuntimeException('Database connection unavailable.'); }
        echo json_encode(['success'=>true]); exit;
    } catch (Throwable $e) {
        error_log('SMERT mark-read API: ' . $e->getMessage());
        http_response_code(500); echo json_encode(['success'=>false]); exit;
    }
}


/* ----------------------------------------------------
   AUTHENTICATED PAGE / NAVIGATION VISIT AUDIT
   Record actual page loads once. Notification AJAX endpoints
   exit below before this block is reached.
---------------------------------------------------- */
date_default_timezone_set('Asia/Manila');

if ($isLoggedIn && $currentPage !== 'audit_logs.php') {
    $visitDb = $GLOBALS['pdo'] ?? $GLOBALS['conn'] ?? $GLOBALS['mysqli'] ?? $GLOBALS['db'] ?? null;
    if ($visitDb instanceof PDO || $visitDb instanceof mysqli) {
        try {
            $visitPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: $currentPage);
            $visitDescription = 'User visited page through the SMERT navigation/page URL. Page: ' .
                $currentPage . '; path: ' . $visitPath . '; visited at: ' .
                date('Y-m-d H:i:s') . ' (Asia/Manila).';
            $visitIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
            $visitAgent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

            if ($visitDb instanceof PDO) {
                $visitStmt = $visitDb->prepare(
                    "INSERT INTO audit_logs (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
                     VALUES (?, 'page_visit', 'page_visits', NULL, ?, ?, ?, NOW())"
                );
                $visitStmt->execute([(int) $userId, $visitDescription, $visitIp, $visitAgent]);
            } else {
                $visitStmt = $visitDb->prepare(
                    "INSERT INTO audit_logs (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
                     VALUES (?, 'page_visit', 'page_visits', NULL, ?, ?, ?, NOW())"
                );
                if ($visitStmt) {
                    $visitUserId = (int) $userId;
                    $visitStmt->bind_param('isss', $visitUserId, $visitDescription, $visitIp, $visitAgent);
                    $visitStmt->execute();
                    $visitStmt->close();
                }
            }
        } catch (Throwable $visitError) {
            error_log('SMERT page visit audit failed: ' . $visitError->getMessage());
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
<style>
    /* =========================================================
   SMERT - CENTRALIZED RESPONSIVE CSS
   Social Media Emergency Response Tracker

   Primary Theme:
   Red / White / Dark Gray

   Recommended:
   Link this file from includes/header.php
   ========================================================= */


/* =========================================================
   1. CSS VARIABLES
   ========================================================= */

:root {
    /* Primary Dark Blue */
    --primary: #1e3a8a;
    --primary-dark: #172554;
    --primary-darker: #1e40af;
    --primary-light: #3b82f6;
    --primary-soft: #dbeafe;
    --primary-pale: #eff6ff;

    /* Status Colors */
    --success: #16a34a;
    --success-dark: #15803d;
    --success-soft: #dcfce7;

    --warning: #f59e0b;
    --warning-dark: #d97706;
    --warning-soft: #fef3c7;

    --danger: #dc2626;
    --danger-dark: #991b1b;
    --danger-soft: #fee2e2;

    --info: #2563eb;
    --info-dark: #1d4ed8;
    --info-soft: #dbeafe;

    /* Neutral */
    --white: #ffffff;
    --black: #000000;

    --gray-25: #fcfcfd;
    --gray-50: #f8fafc;
    --gray-100: #f1f5f9;
    --gray-200: #e2e8f0;
    --gray-300: #cbd5e1;
    --gray-400: #94a3b8;
    --gray-500: #64748b;
    --gray-600: #475569;
    --gray-700: #334155;
    --gray-800: #1e293b;
    --gray-900: #0f172a;

    /* Background */
    --body-bg: #f8fafc;
    --surface: #ffffff;
    --surface-soft: #f1f5f9;

    /* Text */
    --text: #1e293b;
    --text-muted: #64748b;
    --text-light: #94a3b8;

    /* Border */
    --border: #e2e8f0;
    --border-dark: #cbd5e1;

    /* Shadows */
    --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
    --shadow-sm: 0 2px 6px rgba(15, 23, 42, 0.06);
    --shadow-md: 0 8px 24px rgba(15, 23, 42, 0.08);
    --shadow-lg: 0 16px 40px rgba(15, 23, 42, 0.12);
    --shadow-red: 0 10px 30px rgba(30, 58, 138, 0.18);

    /* Radius */
    --radius-xs: 6px;
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 22px;
    --radius-full: 999px;

    /* Layout */
    --container-width: 1440px;
    --header-height: 74px;

    /* Transitions */
    --transition-fast: 0.15s ease;
    --transition: 0.25s ease;
    --transition-slow: 0.4s ease;
}


/* =========================================================
   2. RESET
   ========================================================= */

*,
*::before,
*::after {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    -webkit-text-size-adjust: 100%;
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
        Helvetica,
        Arial,
        sans-serif;

    background: var(--body-bg);
    color: var(--text);
    font-size: 15px;
    line-height: 1.6;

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

img {
    max-width: 100%;
    height: auto;
    display: block;
}

a {
    color: inherit;
    text-decoration: none;
}

table {
    border-collapse: collapse;
    width: 100%;
}

h1,
h2,
h3,
h4,
h5,
h6,
p {
    margin-top: 0;
}

ul,
ol {
    margin-top: 0;
}


/* =========================================================
   3. APP CONTAINER
   ========================================================= */

.smert-body {
    background:
        radial-gradient(
            circle at 10% 10%,
            rgba(30, 58, 138, 0.035),
            transparent 28%
        ),
        radial-gradient(
            circle at 90% 80%,
            rgba(30, 58, 138, 0.025),
            transparent 28%
        ),
        var(--body-bg);

    min-height: 100vh;
}

.smert-app {
    min-height: 100vh;
    position: relative;
    isolation: isolate;
}


/* =========================================================
   4. BUBBLE BACKGROUND
   ========================================================= */

/*
   Add the following markup immediately inside <body>
   or inside .smert-app if you want animated bubbles:

   <div class="bubble-background" aria-hidden="true">
       <span class="bubble bubble-1"></span>
       <span class="bubble bubble-2"></span>
       <span class="bubble bubble-3"></span>
       <span class="bubble bubble-4"></span>
       <span class="bubble bubble-5"></span>
       <span class="bubble bubble-6"></span>
   </div>
*/

.bubble-background {
    position: fixed;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    z-index: -1;
}

.bubble {
    position: absolute;
    display: block;
    border-radius: 50%;

    background:
        radial-gradient(
            circle at 30% 30%,
            rgba(255, 255, 255, 0.7),
            rgba(30, 58, 138, 0.08) 45%,
            rgba(220, 38, 38, 0.02) 75%
        );

    border: 1px solid rgba(30, 58, 138, 0.08);

    box-shadow:
        inset 0 0 20px rgba(255, 255, 255, 0.5),
        0 10px 40px rgba(30, 58, 138, 0.05);

    opacity: 0.8;

    animation:
        bubbleFloat 14s ease-in-out infinite;
}

.bubble-1 {
    width: 180px;
    height: 180px;
    left: -50px;
    top: 18%;
    animation-delay: 0s;
}

.bubble-2 {
    width: 110px;
    height: 110px;
    right: 12%;
    top: 8%;
    animation-delay: -3s;
}

.bubble-3 {
    width: 230px;
    height: 230px;
    right: -80px;
    top: 42%;
    animation-delay: -6s;
}

.bubble-4 {
    width: 80px;
    height: 80px;
    left: 18%;
    bottom: 10%;
    animation-delay: -9s;
}

.bubble-5 {
    width: 140px;
    height: 140px;
    left: 48%;
    bottom: -50px;
    animation-delay: -4s;
}

.bubble-6 {
    width: 65px;
    height: 65px;
    right: 30%;
    top: 58%;
    animation-delay: -7s;
}

@keyframes bubbleFloat {
    0%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
    }

    25% {
        transform: translate3d(15px, -20px, 0) scale(1.03);
    }

    50% {
        transform: translate3d(-10px, -35px, 0) scale(0.98);
    }

    75% {
        transform: translate3d(20px, -15px, 0) scale(1.02);
    }
}


/* =========================================================
   5. HEADER
   ========================================================= */

.site-header {
    position: sticky;
    top: 0;
    z-index: 1000;

    height: var(--header-height);

    background: rgba(255, 255, 255, 0.96);
    border-bottom: 1px solid var(--border);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    box-shadow: var(--shadow-sm);
}

.header-container {
    width: min(
        calc(100% - 40px),
        var(--container-width)
    );

    height: 100%;
    margin: 0 auto;

    display: flex;
    align-items: center;
    gap: 28px;
}


/* =========================================================
   6. LOGO
   ========================================================= */

.site-logo {
    display: inline-flex;
    align-items: center;
    gap: 11px;

    flex-shrink: 0;

    transition:
        transform var(--transition),
        opacity var(--transition);
}

.site-logo:hover {
    transform: translateY(-1px);
    opacity: 0.92;
}

.logo-mark {
    width: 42px;
    height: 42px;

    display: grid;
    place-items: center;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--primary-dark)
        );

    color: var(--white);
    font-size: 20px;
    font-weight: 900;

    box-shadow: var(--shadow-red);
}

.logo-text {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.logo-text strong {
    color: var(--gray-900);
    font-size: 18px;
    font-weight: 850;
    letter-spacing: -0.02em;
}

.logo-text small {
    margin-top: 4px;
    color: var(--text-muted);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.03em;
}


/* =========================================================
   7. MAIN NAVIGATION
   ========================================================= */

.main-navigation {
    display: flex;
    align-items: center;
    gap: 4px;

    flex: 1;
}

.nav-link {
    position: relative;

    display: inline-flex;
    align-items: center;
    gap: 8px;

    min-height: 42px;
    padding: 0 13px;

    border-radius: var(--radius-sm);

    color: var(--gray-600);

    font-size: 14px;
    font-weight: 650;

    transition:
        color var(--transition),
        background var(--transition),
        transform var(--transition);
}

.nav-link:hover {
    color: var(--primary);
    background: var(--primary-pale);
}

.nav-link.active {
    color: var(--primary);
    background: var(--primary-soft);
}

.nav-link.active::after {
    content: "";

    position: absolute;
    left: 12px;
    right: 12px;
    bottom: -1px;

    height: 3px;

    border-radius: var(--radius-full);

    background: var(--primary);
}

.nav-icon {
    width: 21px;
    height: 21px;

    display: inline-grid;
    place-items: center;

    color: currentColor;

    font-size: 15px;
    font-weight: 800;
}


/* =========================================================
   8. HEADER USER
   ========================================================= */

.header-user {
    display: flex;
    align-items: center;
    margin-left: auto;
}

.user-menu {
    position: relative;
}

.user-menu-toggle {
    display: flex;
    align-items: center;
    gap: 10px;

    border: 0;
    background: transparent;

    padding: 6px 8px;
    border-radius: var(--radius-md);

    color: var(--text);

    transition:
        background var(--transition),
        box-shadow var(--transition);
}

.user-menu-toggle:hover {
    background: var(--gray-100);
}

.user-avatar {
    width: 38px;
    height: 38px;

    flex: 0 0 auto;

    display: grid;
    place-items: center;

    border-radius: 50%;

    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--primary-dark)
        );

    color: var(--white);

    font-weight: 800;
    font-size: 14px;

    box-shadow: 0 4px 12px rgba(30, 58, 138, 0.2);
}

.user-avatar-large {
    width: 50px;
    height: 50px;
    font-size: 18px;
}

.user-details {
    display: flex;
    flex-direction: column;
    text-align: left;
    line-height: 1.2;
}

.user-details strong {
    font-size: 13px;
    font-weight: 750;
    color: var(--gray-800);
}

.user-details small {
    margin-top: 3px;
    font-size: 11px;
    color: var(--text-muted);
    text-transform: capitalize;
}

.user-menu-arrow {
    color: var(--gray-500);
    font-size: 15px;
    transition: transform var(--transition);
}

.user-menu.open .user-menu-arrow {
    transform: rotate(180deg);
}


/* =========================================================
   9. USER DROPDOWN
   ========================================================= */

.user-dropdown {
    position: absolute;

    top: calc(100% + 10px);
    right: 0;

    width: 270px;

    padding: 8px;

    background: var(--white);

    border: 1px solid var(--border);
    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-lg);

    animation: dropdownIn 0.18s ease;
    z-index: 1100;
}

.user-dropdown[hidden] {
    display: none;
}

@keyframes dropdownIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-dropdown-header {
    display: flex;
    align-items: center;
    gap: 12px;

    padding: 12px;
}

.user-dropdown-header strong {
    display: block;
    font-size: 14px;
}

.user-dropdown-header small {
    display: block;
    margin-top: 3px;
    color: var(--text-muted);
    font-size: 11px;
    text-transform: capitalize;
}

.user-dropdown-divider {
    height: 1px;
    margin: 5px 4px;
    background: var(--border);
}

.dropdown-link {
    display: flex;
    align-items: center;
    gap: 10px;

    padding: 11px 12px;

    border-radius: var(--radius-sm);

    color: var(--gray-700);

    font-size: 13px;
    font-weight: 600;

    transition:
        background var(--transition),
        color var(--transition);
}

.dropdown-link:hover {
    color: var(--primary);
    background: var(--primary-pale);
}

.dropdown-logout {
    color: var(--danger);
}

.dropdown-logout:hover {
    background: var(--danger-soft);
    color: var(--danger-dark);
}


/* =========================================================
   10. MOBILE MENU
   ========================================================= */

.mobile-menu-toggle {
    display: none;

    width: 42px;
    height: 42px;

    padding: 8px;

    border: 1px solid var(--border);
    border-radius: var(--radius-sm);

    background: var(--white);

    flex-direction: column;
    justify-content: center;
    gap: 5px;
}

.mobile-menu-toggle span {
    display: block;

    width: 100%;
    height: 2px;

    border-radius: var(--radius-full);

    background: var(--gray-700);

    transition:
        transform var(--transition),
        opacity var(--transition);
}


/* =========================================================
   11. PUBLIC HEADER
   ========================================================= */

.public-header {
    background: var(--white);
    border-bottom: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}

.public-navigation {
    display: flex;
    align-items: center;
    gap: 8px;
}

.header-login-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 40px;
    padding: 0 18px;

    border-radius: var(--radius-sm);

    background: var(--primary);
    color: var(--white);

    font-weight: 700;

    transition:
        background var(--transition),
        transform var(--transition),
        box-shadow var(--transition);
}

.header-login-button:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
    box-shadow: var(--shadow-red);
}


/* =========================================================
   12. GLOBAL CONTAINER
   ========================================================= */

.admin-dashboard,
.admin-incidents-page,
.admin-reports-page,
.admin-settings-page,
.admin-users-page,
.facebook-page {
    width: min(
        calc(100% - 40px),
        var(--container-width)
    );

    margin: 0 auto;
    padding: 34px 0 60px;

    position: relative;
}


/* =========================================================
   13. PAGE HEADER
   ========================================================= */

.page-header,
.dashboard-header,
.facebook-header {
    margin-bottom: 26px;

    background:
        linear-gradient(
            135deg,
            #ffffff 0%,
            #eff6ff 100%
        );

    border: 1px solid var(--border);

    border-radius: var(--radius-xl);

    box-shadow: var(--shadow-sm);
}

.page-header-content,
.dashboard-header-content,
.facebook-header {
    padding: 26px 28px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 24px;
}

.page-eyebrow,
.dashboard-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;

    margin-bottom: 7px;

    color: var(--primary);

    font-size: 11px;
    font-weight: 850;
    letter-spacing: 0.12em;
    text-transform: uppercase;
}

.page-eyebrow::before,
.dashboard-eyebrow::before {
    content: "";

    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: var(--primary);
    box-shadow: 0 0 0 4px var(--primary-soft);
}

.page-header h1,
.dashboard-header h1,
.facebook-header h1 {
    margin-bottom: 6px;

    color: var(--gray-900);

    font-size: clamp(26px, 3vw, 36px);
    line-height: 1.15;
    letter-spacing: -0.035em;
}

.page-header p,
.dashboard-header p {
    margin-bottom: 0;

    max-width: 700px;

    color: var(--text-muted);

    font-size: 14px;
}


/* =========================================================
   14. HEADER ACTIONS
   ========================================================= */

.page-header-actions,
.dashboard-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    flex-wrap: wrap;
    gap: 10px;
}


/* =========================================================
   15. BUTTONS
   ========================================================= */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;

    min-height: 42px;

    padding: 0 17px;

    border: 1px solid transparent;
    border-radius: var(--radius-sm);

    font-size: 13px;
    font-weight: 750;

    white-space: nowrap;

    transition:
        background var(--transition),
        border-color var(--transition),
        color var(--transition),
        transform var(--transition),
        box-shadow var(--transition);
}

.btn:hover {
    transform: translateY(-1px);
}

.btn:active {
    transform: translateY(0);
}

.btn-primary {
    background: var(--primary);
    border-color: var(--primary);
    color: var(--white);
    box-shadow: 0 5px 14px rgba(30, 58, 138, 0.18);
}

.btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
    box-shadow: var(--shadow-red);
}

.btn-secondary {
    background: var(--white);
    border-color: var(--border-dark);
    color: var(--gray-700);
}

.btn-secondary:hover {
    border-color: var(--primary);
    color: var(--primary);
    background: var(--primary-pale);
}

.btn-danger {
    background: var(--danger);
    border-color: var(--danger);
    color: var(--white);
}

.btn-danger:hover {
    background: var(--danger-dark);
}

.btn-small {
    min-height: 34px;
    padding: 0 11px;
    font-size: 12px;
}


/* =========================================================
   16. DASHBOARD STATISTICS
   ========================================================= */

.dashboard-stats,
.incident-statistics,
.report-statistics,
.user-statistics,
.settings-stat-grid {
    display: grid;

    grid-template-columns:
        repeat(
            5,
            minmax(0, 1fr)
        );

    gap: 16px;

    margin-bottom: 24px;
}

.stat-card {
    position: relative;
    overflow: hidden;

    display: flex;
    align-items: center;
    gap: 14px;

    min-height: 118px;

    padding: 20px;

    background: var(--white);

    border: 1px solid var(--border);
    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-sm);

    transition:
        transform var(--transition),
        box-shadow var(--transition),
        border-color var(--transition);
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-md);
    border-color: var(--border-dark);
}

.stat-card::after {
    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    right: -35px;
    bottom: -45px;

    border-radius: 50%;

    background: currentColor;
    opacity: 0.035;
}

.stat-card-icon {
    width: 48px;
    height: 48px;

    flex: 0 0 auto;

    display: grid;
    place-items: center;

    border-radius: 13px;

    font-size: 20px;
    font-weight: 900;

    background: var(--primary-soft);
    color: var(--primary);
}

.stat-card-content {
    min-width: 0;
}

.stat-label {
    display: block;

    color: var(--text-muted);

    font-size: 11px;
    font-weight: 700;

    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.stat-value {
    display: block;

    margin-top: 3px;

    color: var(--gray-900);

    font-size: 27px;
    line-height: 1.1;
    font-weight: 850;
}

.stat-total {
    color: var(--primary);
}

.stat-pending {
    color: var(--warning);
}

.stat-pending .stat-card-icon {
    background: var(--warning-soft);
    color: var(--warning-dark);
}

.stat-active {
    color: var(--info);
}

.stat-active .stat-card-icon {
    background: var(--info-soft);
    color: var(--info);
}

.stat-resolved {
    color: var(--success);
}

.stat-resolved .stat-card-icon {
    background: var(--success-soft);
    color: var(--success-dark);
}

.stat-responders {
    color: #7c3aed;
}

.stat-responders .stat-card-icon {
    background: #ede9fe;
    color: #7c3aed;
}


/* =========================================================
   17. DASHBOARD GRID
   ========================================================= */

.dashboard-grid {
    display: grid;

    grid-template-columns:
        minmax(0, 1.7fr)
        minmax(300px, 1fr);

    gap: 20px;

    align-items: start;
}

.dashboard-panel,
.settings-panel,
.settings-information-note,
.report-filter-panel,
.report-summary-panel,
.detailed-report-panel,
.responder-report-panel,
.facebook-card,
.facebook-status-card,
.incidents-table-panel,
.users-table-panel {
    background: var(--white);

    border: 1px solid var(--border);

    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-sm);
}

.dashboard-panel {
    overflow: hidden;
}

.panel-header {
    min-height: 66px;

    padding: 16px 20px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    border-bottom: 1px solid var(--border);
}

.panel-header h2,
.panel-header h3 {
    margin: 0;

    color: var(--gray-900);

    font-size: 16px;
    font-weight: 800;
}

.panel-eyebrow {
    display: block;

    margin-bottom: 3px;

    color: var(--primary);

    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.panel-link {
    color: var(--primary);

    font-size: 12px;
    font-weight: 750;
}

.panel-link:hover {
    color: var(--primary-dark);
}


/* =========================================================
   18. INCIDENT LIST
   ========================================================= */

.incident-list {
    display: flex;
    flex-direction: column;
}

.incident-item {
    display: flex;
    align-items: flex-start;

    gap: 14px;

    padding: 17px 20px;

    border-bottom: 1px solid var(--border);

    transition: background var(--transition);
}

.incident-item:last-child {
    border-bottom: 0;
}

.incident-item:hover {
    background: var(--gray-50);
}

.incident-item-main {
    min-width: 0;
    flex: 1;
}

.incident-item-title {
    margin-bottom: 4px;

    color: var(--gray-800);

    font-size: 14px;
    font-weight: 750;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.incident-item-location {
    color: var(--text-muted);
    font-size: 12px;
}

.incident-item-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;

    margin-top: 8px;

    color: var(--text-light);

    font-size: 11px;
}

.incident-status,
.status-badge,
.priority-badge,
.role-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 25px;

    padding: 0 9px;

    border-radius: var(--radius-full);

    font-size: 10px;
    font-weight: 800;

    text-transform: capitalize;
}

.incident-status {
    background: var(--primary-soft);
    color: var(--primary-dark);
}


/* =========================================================
   19. STATUS BADGES
   ========================================================= */

.status-badge {
    background: var(--gray-100);
    color: var(--gray-600);
}

.status-badge.pending,
.status-badge.reported {
    background: var(--warning-soft);
    color: var(--warning-dark);
}

.status-badge.assigned,
.status-badge.responding,
.status-badge.in_progress,
.status-badge.ongoing {
    background: var(--info-soft);
    color: var(--info-dark);
}

.status-badge.resolved,
.status-badge.completed,
.status-badge.closed,
.status-badge.active {
    background: var(--success-soft);
    color: var(--success-dark);
}

.status-badge.cancelled,
.status-badge.inactive {
    background: var(--danger-soft);
    color: var(--danger-dark);
}


/* =========================================================
   20. PRIORITY BADGES
   ========================================================= */

.priority-badge {
    background: var(--gray-100);
    color: var(--gray-600);
}

.priority-badge.low {
    background: var(--success-soft);
    color: var(--success-dark);
}

.priority-badge.medium {
    background: var(--warning-soft);
    color: var(--warning-dark);
}

.priority-badge.high {
    background: #ffedd5;
    color: #c2410c;
}

.priority-badge.critical {
    background: var(--danger-soft);
    color: var(--danger-dark);
}


/* =========================================================
   21. NOTIFICATIONS
   ========================================================= */

.notification-list {
    display: flex;
    flex-direction: column;
}

.notification-item {
    display: flex;
    align-items: flex-start;

    gap: 11px;

    padding: 15px 18px;

    border-bottom: 1px solid var(--border);
}

.notification-item:last-child {
    border-bottom: 0;
}

.notification-icon {
    width: 34px;
    height: 34px;

    flex: 0 0 auto;

    display: grid;
    place-items: center;

    border-radius: 10px;

    background: var(--primary-soft);
    color: var(--primary);

    font-size: 14px;
    font-weight: 800;
}

.notification-content {
    min-width: 0;
    flex: 1;
}

.notification-content strong {
    display: block;

    margin-bottom: 3px;

    color: var(--gray-800);

    font-size: 12px;
}

.notification-content p {
    margin: 0;

    color: var(--text-muted);

    font-size: 11px;
}


/* =========================================================
   22. QUICK ACTIONS
   ========================================================= */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;

    padding: 16px;
}

.quick-action {
    display: flex;
    align-items: center;
    gap: 10px;

    min-width: 0;

    padding: 13px;

    border: 1px solid var(--border);
    border-radius: var(--radius-md);

    background: var(--gray-50);

    transition:
        border-color var(--transition),
        background var(--transition),
        transform var(--transition);
}

.quick-action:hover {
    border-color: var(--primary);
    background: var(--primary-pale);
    transform: translateY(-2px);
}

.quick-action-icon {
    width: 36px;
    height: 36px;

    flex: 0 0 auto;

    display: grid;
    place-items: center;

    border-radius: 10px;

    background: var(--primary-soft);
    color: var(--primary);
}

.quick-action-content {
    min-width: 0;
}

.quick-action-content strong {
    display: block;
    color: var(--gray-800);
    font-size: 12px;
}

.quick-action-content small {
    display: block;
    margin-top: 2px;
    color: var(--text-muted);
    font-size: 10px;
}


/* =========================================================
   23. EMPTY STATES
   ========================================================= */

.empty-state,
.facebook-post-empty,
.table-empty {
    padding: 45px 20px;

    text-align: center;

    color: var(--text-muted);
}

.empty-state-icon {
    width: 52px;
    height: 52px;

    margin: 0 auto 12px;

    display: grid;
    place-items: center;

    border-radius: 50%;

    background: var(--gray-100);

    color: var(--gray-400);

    font-size: 22px;
}

.empty-state strong {
    display: block;

    margin-bottom: 4px;

    color: var(--gray-700);

    font-size: 14px;
}


/* =========================================================
   24. FILTER PANELS
   ========================================================= */

.incident-filters,
.report-filter-panel,
.user-filter-panel {
    margin-bottom: 20px;

    padding: 20px;

    background: var(--white);

    border: 1px solid var(--border);
    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-sm);
}

.incident-filter-form,
.report-filter-form,
.user-filter-form {
    display: grid;

    grid-template-columns:
        minmax(200px, 2fr)
        repeat(4, minmax(140px, 1fr))
        auto;

    align-items: end;

    gap: 12px;
}

.filter-group,
.form-group {
    min-width: 0;
}

.filter-group label,
.form-group label {
    display: block;

    margin-bottom: 6px;

    color: var(--gray-700);

    font-size: 12px;
    font-weight: 700;
}

.filter-search {
    position: relative;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}


/* =========================================================
   25. FORM CONTROLS
   ========================================================= */

input,
select,
textarea {
    width: 100%;

    min-height: 42px;

    padding: 9px 12px;

    border: 1px solid var(--border-dark);

    border-radius: var(--radius-sm);

    background: var(--white);

    color: var(--gray-800);

    outline: none;

    font-size: 13px;

    transition:
        border-color var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

textarea {
    min-height: 110px;
    resize: vertical;
}

input::placeholder,
textarea::placeholder {
    color: var(--gray-400);
}

input:hover,
select:hover,
textarea:hover {
    border-color: var(--gray-400);
}

input:focus,
select:focus,
textarea:focus {
    border-color: var(--primary);

    box-shadow:
        0 0 0 3px rgba(30, 58, 138, 0.10);

    background: var(--white);
}

input[readonly],
.readonly-field {
    background: var(--gray-100);
    color: var(--gray-500);
}

.form-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 17px;
}

.form-group-full {
    grid-column: 1 / -1;
}

.inline-form {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.settings-form,
.incident-edit-form {
    padding: 22px;
}

.settings-form-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;

    margin-top: 22px;
}


/* =========================================================
   26. DATA TABLES
   ========================================================= */

.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.data-table,
.incidents-table,
.users-table,
.detailed-report-table,
.responder-report-table {
    width: 100%;
    min-width: 760px;

    border-collapse: separate;
    border-spacing: 0;
}

.data-table th,
.incidents-table th,
.users-table th,
.detailed-report-table th,
.responder-report-table th {
    padding: 12px 15px;

    background: var(--gray-50);

    border-bottom: 1px solid var(--border);

    color: var(--gray-600);

    font-size: 10px;
    font-weight: 850;

    text-align: left;

    text-transform: uppercase;
    letter-spacing: 0.06em;

    white-space: nowrap;
}

.data-table td,
.incidents-table td,
.users-table td,
.detailed-report-table td,
.responder-report-table td {
    padding: 14px 15px;

    border-bottom: 1px solid var(--border);

    color: var(--gray-700);

    font-size: 12px;

    vertical-align: middle;
}

.data-table tbody tr,
.incidents-table tbody tr,
.users-table tbody tr {
    transition: background var(--transition);
}

.data-table tbody tr:hover,
.incidents-table tbody tr:hover,
.users-table tbody tr:hover {
    background: var(--gray-50);
}

.incidents-table-panel,
.users-table-panel {
    overflow: hidden;
}


/* =========================================================
   27. INCIDENT DETAILS
   ========================================================= */

.incident-information {
    padding: 20px;
}

.incident-detail-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 14px;
}

.incident-detail-item {
    padding: 13px;

    border: 1px solid var(--border);
    border-radius: var(--radius-md);

    background: var(--gray-50);
}

.incident-detail-item strong {
    display: block;

    margin-bottom: 3px;

    color: var(--gray-500);

    font-size: 10px;

    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.incident-detail-item span {
    color: var(--gray-800);
    font-size: 13px;
}

.incident-description {
    margin-top: 15px;

    padding: 15px;

    border-radius: var(--radius-md);

    background: var(--gray-50);

    color: var(--gray-700);

    font-size: 13px;

    white-space: pre-wrap;
}

.incident-location {
    font-weight: 650;
}

.incident-location-coordinates {
    display: block;

    margin-top: 3px;

    color: var(--text-muted);

    font-size: 10px;
}

.incident-id {
    color: var(--text-muted);
    font-family: monospace;
    font-size: 11px;
}

.assigned-responder,
.unassigned-responder {
    font-size: 12px;
}

.unassigned-responder {
    color: var(--text-light);
}


/* =========================================================
   28. INCIDENT ACTIONS
   ========================================================= */

.incident-actions,
.status-update-form {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}

.incident-notification-bar {
    margin-bottom: 18px;

    padding: 13px 16px;

    border-radius: var(--radius-md);

    background: var(--primary-pale);

    border: 1px solid var(--primary-soft);
}

.notification-bar-content {
    display: flex;
    align-items: center;
    gap: 10px;
}

.notification-bar-icon {
    color: var(--primary);
}

.notification-refresh {
    margin-left: auto;
}


/* =========================================================
   29. ALERTS
   ========================================================= */

.alert {
    display: flex;
    align-items: flex-start;
    gap: 11px;

    margin-bottom: 18px;

    padding: 13px 15px;

    border-radius: var(--radius-md);

    border: 1px solid transparent;

    font-size: 13px;
}

.alert-icon {
    flex: 0 0 auto;

    font-weight: 900;
}

.alert-success {
    background: var(--success-soft);
    border-color: #bbf7d0;
    color: var(--success-dark);
}

.alert-danger,
.alert-error {
    background: var(--danger-soft);
    border-color: #fecaca;
    color: var(--danger-dark);
}


/* =========================================================
   30. PAGINATION
   ========================================================= */

.pagination {
    display: flex;
    align-items: center;
    justify-content: center;

    flex-wrap: wrap;
    gap: 6px;

    margin-top: 22px;
}

.pagination-link {
    min-width: 36px;
    height: 36px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 0 9px;

    border: 1px solid var(--border);

    border-radius: var(--radius-sm);

    background: var(--white);

    color: var(--gray-600);

    font-size: 12px;
    font-weight: 700;

    transition:
        background var(--transition),
        color var(--transition),
        border-color var(--transition);
}

.pagination-link:hover,
.pagination-link.active {
    background: var(--primary);
    border-color: var(--primary);
    color: var(--white);
}


/* =========================================================
   31. MODALS
   ========================================================= */

.incident-modal-overlay,
.user-modal-overlay {
    position: fixed;
    inset: 0;

    display: none;
    align-items: center;
    justify-content: center;

    padding: 20px;

    background: rgba(15, 23, 42, 0.58);

    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);

    z-index: 2000;
}

.incident-modal-overlay.active,
.user-modal-overlay.active {
    display: flex;
}

.incident-modal,
.user-modal {
    width: min(100%, 700px);
    max-height: calc(100vh - 40px);

    overflow-y: auto;

    background: var(--white);

    border-radius: var(--radius-xl);

    box-shadow: 0 30px 80px rgba(15, 23, 42, 0.25);

    animation: modalIn 0.2s ease;
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(15px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.incident-modal-content,
.user-modal-content {
    width: 100%;
}

.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 18px 20px;

    border-bottom: 1px solid var(--border);
}

.modal-header h2,
.modal-header h3 {
    margin: 0;

    color: var(--gray-900);

    font-size: 17px;
}

.modal-close {
    width: 34px;
    height: 34px;

    display: grid;
    place-items: center;

    border: 0;
    border-radius: 50%;

    background: var(--gray-100);

    color: var(--gray-600);

    font-size: 18px;

    transition:
        background var(--transition),
        color var(--transition);
}

.modal-close:hover {
    background: var(--danger-soft);
    color: var(--danger);
}

.modal-body {
    padding: 20px;
}

.modal-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    gap: 8px;

    padding: 16px 20px;

    border-top: 1px solid var(--border);
}

.hidden-form {
    display: none;
}


/* =========================================================
   32. REPORTS
   ========================================================= */

.report-summary-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 16px;

    margin-bottom: 20px;
}

.report-summary-panel {
    padding: 18px;
}

.report-summary-list {
    display: flex;
    flex-direction: column;
}

.report-summary-row {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 10px 0;

    border-bottom: 1px solid var(--border);
}

.report-summary-row:last-child {
    border-bottom: 0;
}

.report-summary-row span {
    color: var(--text-muted);
    font-size: 12px;
}

.report-summary-row strong {
    color: var(--gray-800);
    font-size: 13px;
}

.report-period {
    color: var(--text-muted);
    font-size: 12px;
}

.report-footer {
    padding: 20px 0;

    color: var(--text-muted);

    text-align: center;

    font-size: 11px;
}

.assignment-summary {
    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 12px;
}

.assignment-summary-item {
    padding: 14px;

    border: 1px solid var(--border);
    border-radius: var(--radius-md);

    background: var(--gray-50);
}

.assignment-summary-item strong {
    display: block;

    color: var(--gray-900);

    font-size: 20px;
}

.assignment-summary-item span {
    color: var(--text-muted);
    font-size: 11px;
}


/* =========================================================
   33. SETTINGS
   ========================================================= */

.settings-grid {
    display: grid;

    grid-template-columns:
        minmax(0, 1.4fr)
        minmax(300px, 0.8fr);

    gap: 20px;

    align-items: start;
}

.settings-panel {
    overflow: hidden;
}

.settings-profile-header {
    display: flex;
    align-items: center;

    gap: 15px;

    padding: 20px;

    background:
        linear-gradient(
            135deg,
            #eff6ff,
            #ffffff
        );

    border-bottom: 1px solid var(--border);
}

.settings-avatar {
    width: 62px;
    height: 62px;

    display: grid;
    place-items: center;

    flex: 0 0 auto;

    border-radius: 50%;

    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--primary-dark)
        );

    color: var(--white);

    font-size: 22px;
    font-weight: 850;

    box-shadow: var(--shadow-red);
}

.settings-option {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 15px 20px;

    border-bottom: 1px solid var(--border);
}

.settings-option-content {
    min-width: 0;
}

.settings-option-content strong {
    display: block;

    color: var(--gray-800);

    font-size: 13px;
}

.settings-option-content small {
    display: block;

    margin-top: 2px;

    color: var(--text-muted);

    font-size: 11px;
}

.settings-information-note {
    padding: 18px;

    color: var(--text-muted);

    font-size: 12px;
}

.settings-page-footer {
    margin-top: 20px;

    color: var(--text-muted);

    text-align: center;

    font-size: 11px;
}

.system-information {
    padding: 18px;
}

.system-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 10px 0;

    border-bottom: 1px solid var(--border);
}

.system-info-row:last-child {
    border-bottom: 0;
}

.system-info-row span {
    color: var(--text-muted);
    font-size: 12px;
}

.system-info-row strong {
    color: var(--gray-800);
    font-size: 12px;
}

.system-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    color: var(--success-dark);
}

.system-status::before {
    content: "";

    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: var(--success);
    box-shadow: 0 0 0 4px var(--success-soft);
}

.online {
    color: var(--success-dark);
}


/* =========================================================
   34. SECURITY
   ========================================================= */

.security-check {
    display: flex;
    align-items: flex-start;
    gap: 12px;

    padding: 14px;

    border: 1px solid var(--border);

    border-radius: var(--radius-md);

    background: var(--gray-50);
}

.security-check-icon,
.security-icon {
    width: 38px;
    height: 38px;

    flex: 0 0 auto;

    display: grid;
    place-items: center;

    border-radius: 10px;

    background: var(--success-soft);
    color: var(--success-dark);
}

.security-check-list {
    margin: 12px 0 0;
    padding-left: 18px;

    color: var(--text-muted);

    font-size: 12px;
}

.security-check-list li {
    margin-bottom: 5px;
}

.settings-security-message {
    margin-top: 12px;

    color: var(--text-muted);

    font-size: 11px;
}

.password-input {
    position: relative;
}

.password-input input {
    padding-right: 45px;
}

.password-toggle {
    position: absolute;

    right: 7px;
    top: 50%;

    transform: translateY(-50%);

    width: 34px;
    height: 34px;

    display: grid;
    place-items: center;

    border: 0;
    border-radius: 7px;

    background: transparent;

    color: var(--gray-500);
}

.password-toggle:hover {
    background: var(--gray-100);
    color: var(--primary);
}

.password-match-message {
    margin-top: 5px;

    font-size: 11px;
}

.role-admin {
    background: var(--primary-soft);
    color: var(--primary-dark);
}


/* =========================================================
   35. SWITCH
   ========================================================= */

.switch {
    position: relative;

    width: 46px;
    height: 25px;

    flex: 0 0 auto;
}

.switch input {
    position: absolute;

    width: 1px;
    height: 1px;

    opacity: 0;
}

.switch-slider {
    position: absolute;
    inset: 0;

    cursor: pointer;

    border-radius: var(--radius-full);

    background: var(--gray-300);

    transition: background var(--transition);
}

.switch-slider::before {
    content: "";

    position: absolute;

    width: 19px;
    height: 19px;

    left: 3px;
    top: 3px;

    border-radius: 50%;

    background: var(--white);

    box-shadow: var(--shadow-sm);

    transition: transform var(--transition);
}

.switch input:checked + .switch-slider {
    background: var(--primary);
}

.switch input:checked + .switch-slider::before {
    transform: translateX(21px);
}


/* =========================================================
   36. USER / RESPONDER PAGES
   ========================================================= */

.user-information {
    display: flex;
    align-items: center;
    gap: 11px;
}

.user-name-block {
    min-width: 0;
}

.user-name-block strong {
    display: block;

    color: var(--gray-800);

    font-size: 12px;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-name-block small {
    display: block;

    margin-top: 2px;

    color: var(--text-muted);

    font-size: 10px;
}

.user-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    gap: 6px;

    flex-wrap: wrap;
}

.incident-count-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-width: 25px;
    height: 25px;

    padding: 0 7px;

    border-radius: var(--radius-full);

    background: var(--primary-soft);

    color: var(--primary-dark);

    font-size: 10px;
    font-weight: 800;
}


/* =========================================================
   37. FACEBOOK PAGE
   ========================================================= */

.facebook-page {
    position: relative;
}

.facebook-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 20px;
}

.facebook-grid {
    display: grid;

    grid-template-columns:
        minmax(280px, 0.8fr)
        minmax(0, 1.7fr);

    gap: 20px;

    align-items: start;
}

.facebook-card,
.facebook-status-card {
    padding: 20px;
}

.facebook-icon {
    width: 48px;
    height: 48px;

    display: grid;
    place-items: center;

    margin-bottom: 12px;

    border-radius: 13px;

    background: #eff6ff;
    color: #1877f2;

    font-weight: 900;
    font-size: 20px;
}

.facebook-status-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.facebook-status-text {
    min-width: 0;
}

.facebook-status-title {
    margin-bottom: 3px;

    color: var(--gray-800);

    font-size: 14px;
    font-weight: 800;
}

.facebook-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;

    margin-top: 16px;
}

.facebook-posts {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.facebook-post {
    padding: 17px;

    background: var(--white);

    border: 1px solid var(--border);
    border-radius: var(--radius-md);

    transition:
        border-color var(--transition),
        box-shadow var(--transition);
}

.facebook-post:hover {
    border-color: var(--border-dark);
    box-shadow: var(--shadow-sm);
}

.facebook-post-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 12px;

    margin-bottom: 9px;
}

.facebook-post-id {
    color: var(--text-light);

    font-family: monospace;

    font-size: 10px;
}

.facebook-post-date {
    color: var(--text-muted);
    font-size: 10px;
}

.facebook-post-message {
    color: var(--gray-700);

    font-size: 13px;

    white-space: pre-wrap;
}

.facebook-source {
    display: inline-flex;

    margin-top: 10px;

    padding: 4px 8px;

    border-radius: var(--radius-full);

    background: #eff6ff;

    color: #1d4ed8;

    font-size: 9px;
    font-weight: 800;

    text-transform: uppercase;
}

.info-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;

    gap: 15px;

    padding: 10px 0;

    border-bottom: 1px solid var(--border);
}

.info-row:last-child {
    border-bottom: 0;
}

.info-label {
    color: var(--text-muted);
    font-size: 11px;
}

.info-value {
    color: var(--gray-800);
    font-size: 12px;
    font-weight: 650;
    text-align: right;
}

.status-connected {
    color: var(--success-dark);
}

.status-disconnected {
    color: var(--danger-dark);
}

.fb-alert {
    display: flex;
    align-items: flex-start;

    gap: 10px;

    margin-bottom: 18px;

    padding: 13px 15px;

    border-radius: var(--radius-md);

    font-size: 12px;
}

.fb-alert-success {
    background: var(--success-soft);
    border: 1px solid #bbf7d0;
    color: var(--success-dark);
}

.fb-alert-error {
    background: var(--danger-soft);
    border: 1px solid #fecaca;
    color: var(--danger-dark);
}

.fb-button-primary,
.fb-button-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;

    min-height: 40px;

    padding: 0 14px;

    border-radius: var(--radius-sm);

    font-size: 12px;
    font-weight: 750;

    transition:
        background var(--transition),
        transform var(--transition);
}

.fb-button-primary {
    background: #1877f2;
    color: var(--white);
}

.fb-button-primary:hover {
    background: #166fe5;
    transform: translateY(-1px);
}

.fb-button-secondary {
    background: var(--gray-100);
    color: var(--gray-700);
}

.fb-button-secondary:hover {
    background: var(--gray-200);
}


/* =========================================================
   38. FACEBOOK FETCH BOX
   ========================================================= */

.facebook-fetch-box {
    padding: 16px;

    border-radius: var(--radius-md);

    background: var(--gray-50);

    border: 1px dashed var(--border-dark);
}

.facebook-fetch-status {
    display: flex;
    align-items: center;
    gap: 8px;

    margin-top: 10px;

    color: var(--text-muted);

    font-size: 11px;
}


/* =========================================================
   39. RESPONSIVE - LARGE TABLETS
   ========================================================= */

@media (max-width: 1200px) {

    .dashboard-stats,
    .incident-statistics,
    .report-statistics,
    .user-statistics,
    .settings-stat-grid {
        grid-template-columns:
            repeat(3, minmax(0, 1fr));
    }

    .incident-filter-form,
    .report-filter-form,
    .user-filter-form {
        grid-template-columns:
            repeat(3, minmax(0, 1fr));
    }

    .filter-search {
        grid-column: span 2;
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }

    .facebook-grid {
        grid-template-columns: 1fr;
    }

    .settings-grid {
        grid-template-columns: 1fr;
    }

    .report-summary-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}


/* =========================================================
   40. RESPONSIVE - TABLETS
   ========================================================= */

@media (max-width: 900px) {

    :root {
        --header-height: 68px;
    }

    .header-container {
        width: min(
            calc(100% - 28px),
            var(--container-width)
        );

        gap: 14px;
    }

    .mobile-menu-toggle {
        display: flex;
        order: 2;
    }

    .main-navigation {
        position: fixed;

        top: var(--header-height);
        left: 0;
        right: 0;

        display: none;

        flex-direction: column;
        align-items: stretch;

        gap: 5px;

        padding: 12px;

        background: rgba(255, 255, 255, 0.98);

        border-bottom: 1px solid var(--border);

        box-shadow: var(--shadow-md);

        z-index: 999;
    }

    .main-navigation.open {
        display: flex;
    }

    .nav-link {
        width: 100%;
        min-height: 46px;
    }

    .nav-link.active::after {
        left: auto;
        right: 12px;

        width: 4px;
        height: 22px;

        top: 50%;
        bottom: auto;

        transform: translateY(-50%);
    }

    .header-user {
        margin-left: auto;
    }

    .user-details {
        display: none;
    }

    .user-menu-arrow {
        display: none;
    }

    .dashboard-stats,
    .incident-statistics,
    .report-statistics,
    .user-statistics,
    .settings-stat-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .incident-filter-form,
    .report-filter-form,
    .user-filter-form {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .filter-search {
        grid-column: 1 / -1;
    }

    .filter-actions {
        grid-column: 1 / -1;
    }

    .page-header-content,
    .dashboard-header-content,
    .facebook-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header-actions,
    .dashboard-header-actions {
        width: 100%;
        justify-content: flex-start;
    }
}


/* =========================================================
   41. RESPONSIVE - MOBILE
   ========================================================= */

@media (max-width: 640px) {

    body {
        font-size: 14px;
    }

    .site-header {
        height: 64px;
    }

    .header-container {
        width: calc(100% - 20px);
        gap: 8px;
    }

    .logo-mark {
        width: 38px;
        height: 38px;

        border-radius: 10px;

        font-size: 17px;
    }

    .logo-text strong {
        font-size: 16px;
    }

    .logo-text small {
        display: none;
    }

    .mobile-menu-toggle {
        width: 38px;
        height: 38px;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
    }

    .user-dropdown {
        position: fixed;

        top: 70px;
        left: 10px;
        right: 10px;

        width: auto;
    }

    .admin-dashboard,
    .admin-incidents-page,
    .admin-reports-page,
    .admin-settings-page,
    .admin-users-page,
    .facebook-page {
        width: calc(100% - 20px);

        padding-top: 20px;
        padding-bottom: 40px;
    }

    .page-header,
    .dashboard-header,
    .facebook-header {
        border-radius: var(--radius-lg);
    }

    .page-header-content,
    .dashboard-header-content,
    .facebook-header {
        padding: 20px;
    }

    .page-header h1,
    .dashboard-header h1,
    .facebook-header h1 {
        font-size: 25px;
    }

    .page-header-actions,
    .dashboard-header-actions {
        display: grid;
        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        width: 100%;
    }

    .page-header-actions .btn,
    .dashboard-header-actions .btn {
        width: 100%;
    }

    .dashboard-stats,
    .incident-statistics,
    .report-statistics,
    .user-statistics,
    .settings-stat-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .stat-card {
        min-height: 95px;
        padding: 16px;
    }

    .stat-card-icon {
        width: 43px;
        height: 43px;
    }

    .stat-value {
        font-size: 24px;
    }

    .dashboard-grid {
        gap: 14px;
    }

    .panel-header {
        padding: 14px 15px;
    }

    .incident-item {
        padding: 14px 15px;
    }

    .incident-item-title {
        white-space: normal;
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }

    .incident-filters,
    .report-filter-panel,
    .user-filter-panel {
        padding: 14px;
    }

    .incident-filter-form,
    .report-filter-form,
    .user-filter-form {
        grid-template-columns: 1fr;
    }

    .filter-search,
    .filter-actions {
        grid-column: auto;
    }

    .filter-actions {
        width: 100%;
    }

    .filter-actions .btn {
        flex: 1;
    }

    .form-grid,
    .incident-detail-grid {
        grid-template-columns: 1fr;
    }

    .form-group-full {
        grid-column: auto;
    }

    .settings-form,
    .incident-edit-form {
        padding: 16px;
    }

    .settings-form-actions {
        flex-direction: column-reverse;
    }

    .settings-form-actions .btn {
        width: 100%;
    }

    .report-summary-grid {
        grid-template-columns: 1fr;
    }

    .assignment-summary {
        grid-template-columns: 1fr;
    }

    .facebook-grid {
        grid-template-columns: 1fr;
    }

    .facebook-card,
    .facebook-status-card {
        padding: 16px;
    }

    .facebook-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .facebook-actions .btn,
    .facebook-actions a,
    .facebook-actions button {
        width: 100%;
    }

    .modal-body {
        padding: 16px;
    }

    .modal-actions {
        flex-direction: column-reverse;
    }

    .modal-actions .btn {
        width: 100%;
    }

    .incident-modal-overlay,
    .user-modal-overlay {
        padding: 10px;
    }

    .incident-modal,
    .user-modal {
        max-height: calc(100vh - 20px);
        border-radius: var(--radius-lg);
    }

    .bubble-1 {
        width: 120px;
        height: 120px;
    }

    .bubble-2 {
        width: 70px;
        height: 70px;
    }

    .bubble-3 {
        width: 150px;
        height: 150px;
    }

    .bubble-4 {
        width: 55px;
        height: 55px;
    }

    .bubble-5 {
        width: 100px;
        height: 100px;
    }

    .bubble-6 {
        width: 45px;
        height: 45px;
    }
}


/* =========================================================
   42. VERY SMALL PHONES
   ========================================================= */

@media (max-width: 400px) {

    .page-header-actions,
    .dashboard-header-actions {
        grid-template-columns: 1fr;
    }

    .stat-card {
        padding: 14px;
    }

    .stat-card-icon {
        width: 40px;
        height: 40px;
    }

    .stat-value {
        font-size: 22px;
    }

    .btn {
        padding: 0 13px;
    }

    .user-dropdown {
        left: 6px;
        right: 6px;
    }
}


/* =========================================================
   43. ACCESSIBILITY
   ========================================================= */

:focus-visible {
    outline: 3px solid rgba(30, 58, 138, 0.25);
    outline-offset: 2px;
}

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


/* =========================================================
   44. PRINT
   ========================================================= */

@media print {

    .site-header,
    .mobile-menu-toggle,
    .header-user,
    .page-header-actions,
    .dashboard-header-actions,
    .filter-actions,
    .incident-actions,
    .user-actions,
    .facebook-actions,
    .pagination,
    .bubble-background {
        display: none !important;
    }

    body {
        background: #ffffff;
        color: #000000;
    }

    .admin-dashboard,
    .admin-incidents-page,
    .admin-reports-page,
    .admin-settings-page,
    .admin-users-page,
    .facebook-page {
        width: 100%;
        max-width: none;
        padding: 0;
    }

    .dashboard-panel,
    .settings-panel,
    .dashboard-header,
    .page-header,
    .facebook-card {
        box-shadow: none;
        border: 1px solid #cccccc;
    }
}
</style>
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
<style>
.notification-center{position:relative;margin-right:4px}.notification-button{position:relative;width:42px;height:42px;display:inline-grid;place-items:center;border:1px solid var(--border);border-radius:50%;background:var(--white);color:var(--gray-600);transition:all var(--transition)}.notification-button:hover,.notification-button[aria-expanded="true"]{color:var(--primary);background:var(--primary-pale);border-color:var(--primary-soft);transform:translateY(-1px)}.notification-bell-icon{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.notification-badge{position:absolute;top:-4px;right:-4px;min-width:19px;height:19px;padding:0 5px;display:inline-flex;align-items:center;justify-content:center;border:2px solid var(--white);border-radius:var(--radius-full);background:var(--danger);color:var(--white);font-size:9px;font-weight:900;line-height:1}.notification-badge[hidden]{display:none}.notification-panel{position:fixed;top:calc(var(--header-height) + 12px);right:max(20px,calc((100vw - var(--container-width))/2));width:min(420px,calc(100vw - 28px));max-height:min(680px,calc(100vh - var(--header-height) - 28px));overflow:hidden;display:flex;flex-direction:column;background:var(--white);border:1px solid var(--border);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);z-index:1200;opacity:0;visibility:hidden;transform:translateY(-8px) scale(.98);transition:opacity .18s ease,transform .18s ease,visibility .18s ease}.notification-panel.open{opacity:1;visibility:visible;transform:translateY(0) scale(1)}.notification-panel-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--border);background:linear-gradient(135deg,#fff,#fff7f7)}.notification-panel-title{margin:0;font-size:15px;font-weight:850;color:var(--gray-900)}.notification-panel-subtitle{margin:2px 0 0;color:var(--text-muted);font-size:11px}.notification-mark-read{border:0;background:transparent;color:var(--primary);font-size:11px;font-weight:800;cursor:pointer}.notification-mark-read:hover{color:var(--primary-dark);text-decoration:underline}.notification-panel-body{overflow-y:auto;flex:1}.notification-empty,.notification-loading{padding:32px 20px;text-align:center;color:var(--text-muted);font-size:12px}.notification-feed-item{position:relative;display:flex;gap:11px;padding:13px 16px;border-bottom:1px solid var(--border);transition:background var(--transition)}.notification-feed-item:hover{background:var(--gray-50)}.notification-feed-item.unread{background:#fffafa}.notification-feed-item.unread:before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--primary)}.notification-feed-icon{width:35px;height:35px;flex:0 0 35px;display:grid;place-items:center;border-radius:10px;background:var(--primary-soft);color:var(--primary);font-size:14px;font-weight:900}.notification-feed-icon.assignment{background:var(--info-soft);color:var(--info)}.notification-feed-icon.status{background:var(--warning-soft);color:var(--warning-dark)}.notification-feed-icon.responder{background:var(--success-soft);color:var(--success-dark)}.notification-feed-main{min-width:0;flex:1}.notification-feed-title{margin:0 0 2px;color:var(--gray-800);font-size:12px;font-weight:800}.notification-feed-message{margin:0;color:var(--text-muted);font-size:11px;line-height:1.45}.notification-feed-time{margin-top:4px;color:var(--text-light);font-size:10px}.notification-overlay{position:fixed;inset:0;z-index:1190;background:rgba(15,23,42,.12);backdrop-filter:blur(1px)}.notification-overlay[hidden]{display:none}@media(max-width:640px){.notification-button{width:38px;height:38px}.notification-panel{top:72px;right:10px;width:calc(100vw - 20px);max-height:calc(100vh - 84px)}}
</style>
   


<style id="smert-header-blue-theme">
/* SMERT header theme — aligned with the navy-blue dashboard and login screen */
.site-header,.public-header{background:linear-gradient(110deg,#12375f 0%,#17558e 72%,#216ba5 100%)!important;border-bottom:1px solid rgba(255,255,255,.16)!important;box-shadow:0 8px 24px rgba(13,45,80,.18)!important;color:#fff!important}
.site-header .logo-text strong,.public-header .logo-text strong{color:#fff!important}
.site-header .logo-text small,.public-header .logo-text small{color:rgba(255,255,255,.78)!important}
.site-header .logo-mark,.public-header .logo-mark{background:rgba(255,255,255,.14)!important;border:1px solid rgba(255,255,255,.25)!important;color:#fff!important;box-shadow:0 4px 12px rgba(0,0,0,.12)!important}
.site-header .nav-link,.public-header .nav-link{color:rgba(255,255,255,.84)!important}
.site-header .nav-link:hover,.site-header .nav-link.active,.public-header .nav-link:hover,.public-header .nav-link.active{color:#fff!important;background:rgba(255,255,255,.13)!important}
.site-header .nav-link.active:after{background:#fff!important}
.site-header .mobile-menu-toggle{background:rgba(255,255,255,.12)!important;border-color:rgba(255,255,255,.3)!important}
.site-header .mobile-menu-toggle span{background:#fff!important}
.site-header .header-user,.site-header .notification-button{color:#fff!important;background:rgba(255,255,255,.12)!important;border-color:rgba(255,255,255,.25)!important}
.site-header .header-user:hover,.site-header .notification-button:hover,.site-header .notification-button[aria-expanded="true"]{color:#fff!important;background:rgba(255,255,255,.2)!important}
.site-header .user-name,.site-header .user-role,.site-header .user-menu-arrow{color:rgba(255,255,255,.88)!important}
.site-header .user-dropdown{color:#1d3555!important;background:#fff!important;border:1px solid #e0e8f1!important;box-shadow:0 14px 35px rgba(13,45,80,.2)!important}
.site-header .user-dropdown a,.site-header .user-dropdown button{color:#1d3555!important}
.site-header .user-dropdown a:hover,.site-header .user-dropdown button:hover{color:#123b66!important;background:#eaf2fa!important}
.site-header .notification-panel{color:#1d3555!important;background:#fff!important;border-color:#e0e8f1!important}
.public-header .header-login-button{color:#fff!important;background:#dc3545!important;border-color:#dc3545!important;box-shadow:0 4px 12px rgba(220,53,69,.2)!important}
.public-header .header-login-button:hover{background:#c92e3d!important}
@media(max-width:900px){.site-header .main-navigation{background:#123b66!important;border-color:rgba(255,255,255,.16)!important;box-shadow:0 14px 30px rgba(13,45,80,.22)!important}.site-header .main-navigation .nav-link{color:rgba(255,255,255,.9)!important}}
</style>


<style id="smert-notification-alarm-style">
/* New-notification popup */
.smert-new-notification{position:fixed;top:calc(var(--header-height) + 18px);right:22px;z-index:2300;width:min(390px,calc(100vw - 28px));display:flex;gap:12px;align-items:flex-start;padding:15px 16px;background:#fff;border:1px solid #dbe5f0;border-left:4px solid #dc2626;border-radius:14px;box-shadow:0 18px 48px rgba(15,23,42,.22);opacity:0;visibility:hidden;transform:translateY(-10px);transition:opacity .2s ease,transform .2s ease,visibility .2s ease}
.smert-new-notification.show{opacity:1;visibility:visible;transform:translateY(0)}
.smert-new-notification-icon{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:11px;background:#fee2e2;color:#b91c1c;font-size:19px;font-weight:900}
.smert-new-notification-content{min-width:0;flex:1}.smert-new-notification-kicker{margin:0 0 3px;color:#b91c1c;font-size:10px;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.smert-new-notification-title{margin:0 0 3px;color:#0f172a;font-size:13px;font-weight:850}.smert-new-notification-message{margin:0;color:#475569;font-size:11px;line-height:1.45;overflow-wrap:anywhere}.smert-new-notification-close{border:0;background:transparent;color:#64748b;font-size:20px;line-height:1;padding:0 2px;cursor:pointer}.smert-new-notification-close:hover{color:#0f172a}
@media(max-width:640px){.smert-new-notification{top:82px;right:10px}}
</style>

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
                       CANTILAN Emergency Response Tracker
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

                        

                    </a>
                     <a
                        href="<?= $rootPath; ?>admin/resolution_reviews.php"
                        class="nav-link <?= $currentPage === 'resolution_reviews.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>Resolution Review</span>

                        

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
                        href="<?= $rootPath; ?>admin/audit_logs.php"
                        class="nav-link <?= $currentPage === 'audit_logs.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⚙</span>
                        <span>Audit Logs &amp; Visits</span>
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

                       

                    </a>

                <?php endif; ?>

            </nav>


            <!-- =================================================
                 USER AREA
            ================================================== -->

            <div class="header-user">

                <!-- NOTIFICATION CENTER -->
                <div class="notification-center" id="notificationCenter">
                    <button type="button" class="notification-button" id="notificationButton" aria-label="Open notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <svg class="notification-bell-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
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
         NOTIFICATION PANEL
    ====================================================== -->
    <div class="notification-overlay" id="notificationOverlay" hidden></div>
    <aside class="notification-panel" id="notificationPanel" aria-hidden="true" aria-label="Notifications">
        <div class="notification-panel-header">
            <div><h2 class="notification-panel-title">Notifications</h2><p class="notification-panel-subtitle" id="notificationPanelSubtitle">Loading activity…</p></div>
            <button type="button" class="notification-mark-read" id="notificationMarkRead">Mark all read</button>
        </div>
        <div class="notification-panel-body" id="notificationPanelBody"><div class="notification-loading">Loading notifications…</div></div>
    </aside>

    <!-- Put your MP3 alarm file at: /assets/sounds/notification.mp3 -->
    <audio id="smertNotificationAlarm" preload="auto" style="display:none" aria-hidden="true">
        <source src="<?= htmlspecialchars($rootPath . 'assets/sounds/notification.mp3', ENT_QUOTES, 'UTF-8'); ?>" type="audio/mpeg">
    </audio>

    <!-- Temporary popup shown whenever a new notification arrives -->
    <div class="smert-new-notification" id="smertNewNotification" role="alert" aria-live="assertive" aria-hidden="true">
        <div class="smert-new-notification-icon">!</div>
        <div class="smert-new-notification-content">
            <p class="smert-new-notification-kicker">New notification</p>
            <p class="smert-new-notification-title" id="smertNewNotificationTitle">New incident activity</p>
            <p class="smert-new-notification-message" id="smertNewNotificationMessage">A new notification has arrived.</p>
        </div>
        <button type="button" class="smert-new-notification-close" id="smertNewNotificationClose" aria-label="Dismiss notification">&times;</button>
    </div>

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
                        Emergency Response Tracker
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
                'open'
            );

        });

    }


    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION CENTER
    |--------------------------------------------------------------------------
    */
    const notificationButton = document.getElementById('notificationButton');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationPanel = document.getElementById('notificationPanel');
    const notificationPanelBody = document.getElementById('notificationPanelBody');
    const notificationPanelSubtitle = document.getElementById('notificationPanelSubtitle');
    const notificationOverlay = document.getElementById('notificationOverlay');
    const notificationMarkRead = document.getElementById('notificationMarkRead');
    const notificationAlarm = document.getElementById('smertNotificationAlarm');
    const newNotificationPopup = document.getElementById('smertNewNotification');
    const newNotificationTitle = document.getElementById('smertNewNotificationTitle');
    const newNotificationMessage = document.getElementById('smertNewNotificationMessage');
    const newNotificationClose = document.getElementById('smertNewNotificationClose');

    let lastNotificationSignature = '';
    let notificationBaselineReady = false;
    let alarmStopTimer = null;
    let popupStopTimer = null;
    let audioUnlocked = false;

    function escapeHtml(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function relativeTime(v) {
        const d = new Date(String(v || '').replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return '';
        const seconds = Math.max(0, Math.floor((Date.now() - d.getTime()) / 1000));
        if (seconds < 60) return 'just now';
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return minutes + ' min ago';
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return hours + ' hr ago';
        const days = Math.floor(hours / 24);
        if (days < 7) return days + ' day' + (days === 1 ? '' : 's') + ' ago';
        return d.toLocaleDateString();
    }

    function buildFeed(data) {
        const items = [];
        (data.notifications || []).forEach(n => {
            const type = String(n.type || 'incident').toLowerCase();
            let kind = 'incident', icon = '!';
            if (type.includes('assign')) { kind = 'assignment'; icon = '➜'; }
            else if (type.includes('status') || type.includes('update')) { kind = 'status'; icon = '↻'; }
            else if (type.includes('responder') || type.includes('deployment')) { kind = 'responder'; icon = '✓'; }
            items.push({id:'n-' + n.id, timestamp:n.created_at, unread:Number(n.is_read) === 0,
                kind, icon, title:n.title || 'Incident notification',
                message:n.message || ('Incident #' + n.incident_id), incidentId:n.incident_id});
        });
        (data.incidents || []).forEach(i => items.push({id:'i-' + i.id, timestamp:i.created_at,
            unread:false, kind:'incident', icon:'!', title:'New incident received',
            message:'Incident #' + i.id + ' — ' + (i.title || 'Untitled incident') +
                (i.location ? ' at ' + i.location : '') + (i.priority ? ' (' + i.priority + ')' : ''), incidentId:i.id}));
        (data.updates || []).forEach(u => items.push({id:'u-' + u.id, timestamp:u.created_at,
            unread:false, kind:'status', icon:'↻', title:'Incident #' + u.incident_id + ' status updated',
            message:(u.old_status ? u.old_status + ' → ' : '') + (u.new_status || 'Updated') +
                (u.responder_name ? ' — ' + u.responder_name : ''), incidentId:u.incident_id}));
        (data.deployments || []).forEach(d => items.push({id:'d-' + d.id + '-' + (d.updated_at || d.assigned_at),
            timestamp:d.updated_at || d.assigned_at, unread:false, kind:'assignment', icon:'➜',
            title:'Responder assignment updated', message:'Incident #' + d.incident_id + ' is ' +
                (d.status || 'updated') + (d.responder_name ? ' to ' + d.responder_name : ''), incidentId:d.incident_id}));

        items.sort((a, b) => new Date(String(b.timestamp).replace(' ', 'T')) - new Date(String(a.timestamp).replace(' ', 'T')));
        const seen = new Set();
        return items.filter(item => {
            const key = item.id + '|' + item.timestamp;
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        }).slice(0, 50);
    }

    function stopNotificationAlarm() {
        if (alarmStopTimer) { clearTimeout(alarmStopTimer); alarmStopTimer = null; }
        if (notificationAlarm) {
            notificationAlarm.pause();
            try { notificationAlarm.currentTime = 0; } catch (e) {}
        }
    }

    function playNotificationAlarm() {
        if (!notificationAlarm) return;
        stopNotificationAlarm();
        try { notificationAlarm.currentTime = 0; } catch (e) {}
        notificationAlarm.volume = 1;
        const playPromise = notificationAlarm.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => {
                // Most browsers require one prior user interaction before background audio can autoplay.
            });
        }
        // Hard stop: the MP4 alarm can never play longer than five seconds per alert.
        alarmStopTimer = window.setTimeout(stopNotificationAlarm, 5000);
    }

    function showNewNotificationPopup(item) {
        if (!newNotificationPopup) return;
        if (newNotificationTitle) newNotificationTitle.textContent = item.title || 'New notification';
        if (newNotificationMessage) newNotificationMessage.textContent = item.message || 'A new notification has arrived.';
        newNotificationPopup.classList.add('show');
        newNotificationPopup.setAttribute('aria-hidden', 'false');
        if (popupStopTimer) clearTimeout(popupStopTimer);
        popupStopTimer = window.setTimeout(hideNewNotificationPopup, 7000);
    }

    function hideNewNotificationPopup() {
        if (!newNotificationPopup) return;
        newNotificationPopup.classList.remove('show');
        newNotificationPopup.setAttribute('aria-hidden', 'true');
        if (popupStopTimer) { clearTimeout(popupStopTimer); popupStopTimer = null; }
    }

    function renderNotifications(data) {
        if (!notificationPanelBody) return;
        const feed = buildFeed(data);
        const unread = Number(data.unread || 0);

        if (notificationBadge) {
            notificationBadge.textContent = unread > 99 ? '99+' : String(unread);
            notificationBadge.hidden = unread <= 0;
        }
        if (notificationPanelSubtitle) {
            notificationPanelSubtitle.textContent = unread
                ? unread + ' unread notification' + (unread === 1 ? '' : 's')
                : 'All incident activity is up to date';
        }

        if (!feed.length) {
            notificationPanelBody.innerHTML = '<div class="notification-empty">No incident activity yet.</div>';
        } else {
            notificationPanelBody.innerHTML = feed.map(item =>
                '<div class="notification-feed-item ' + (item.unread ? 'unread' : '') + '">' +
                    '<div class="notification-feed-icon ' + escapeHtml(item.kind) + '">' + escapeHtml(item.icon) + '</div>' +
                    '<div class="notification-feed-main"><p class="notification-feed-title">' + escapeHtml(item.title) + '</p>' +
                    '<p class="notification-feed-message">' + escapeHtml(item.message) + '</p>' +
                    '<div class="notification-feed-time">' + escapeHtml(relativeTime(item.timestamp)) + '</div></div></div>'
            ).join('');
        }

        const signature = feed.map(item => item.id + ':' + item.timestamp).join('|');
        if (!notificationBaselineReady) {
            // First response establishes the baseline; old notifications must not trigger an alarm.
            lastNotificationSignature = signature;
            notificationBaselineReady = true;
            return;
        }

        if (signature !== lastNotificationSignature) {
            const previousIds = new Set(lastNotificationSignature ? lastNotificationSignature.split('|').map(x => x.split(':')[0]) : []);
            const newest = feed.find(item => !previousIds.has(item.id));
            if (newest) {
                playNotificationAlarm();
                showNewNotificationPopup(newest);
                if (notificationButton && notificationButton.animate) {
                    notificationButton.animate([
                        {transform:'rotate(0deg)'}, {transform:'rotate(-12deg)'},
                        {transform:'rotate(12deg)'}, {transform:'rotate(0deg)'}
                    ], {duration:500});
                }
            }
        }
        lastNotificationSignature = signature;
    }

    async function loadNotifications() {
        try {
            const url = window.location.href.split('#')[0].split('?')[0] + '?smert_notifications=1&_=' + Date.now();
            const response = await fetch(url, {credentials:'same-origin', cache:'no-store',
                headers:{'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'}});
            if (!response.ok) return;
            const data = await response.json();
            if (data && data.success) renderNotifications(data);
        } catch (error) {
            // Keep the rest of the header usable if the notification endpoint is temporarily unavailable.
        }
    }

    async function markNotificationsRead() {
        try {
            const url = window.location.href.split('#')[0].split('?')[0] + '?smert_notifications_read=1&_=' + Date.now();
            const response = await fetch(url, {credentials:'same-origin', cache:'no-store',
                headers:{'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'}});
            if (response.ok) await loadNotifications();
        } catch (error) {}
    }

    function closeNotificationPanel() {
        if (!notificationPanel) return;
        notificationPanel.classList.remove('open');
        notificationPanel.setAttribute('aria-hidden', 'true');
        notificationButton?.setAttribute('aria-expanded', 'false');
        if (notificationOverlay) notificationOverlay.hidden = true;
    }

    function openNotificationPanel() {
        if (!notificationPanel) return;
        // Clicking the bell silences the alarm but does NOT mark anything as read.
        stopNotificationAlarm();
        hideNewNotificationPopup();
        notificationPanel.classList.add('open');
        notificationPanel.setAttribute('aria-hidden', 'false');
        notificationButton?.setAttribute('aria-expanded', 'true');
        if (notificationOverlay) notificationOverlay.hidden = false;
        loadNotifications();
    }

    if (notificationButton && notificationPanel) {
        notificationButton.addEventListener('click', event => {
            event.stopPropagation();
            notificationPanel.classList.contains('open') ? closeNotificationPanel() : openNotificationPanel();
        });
        notificationPanel.addEventListener('click', event => event.stopPropagation());
        notificationOverlay?.addEventListener('click', closeNotificationPanel);
        notificationMarkRead?.addEventListener('click', markNotificationsRead);
        newNotificationClose?.addEventListener('click', hideNewNotificationPopup);
        document.addEventListener('click', event => {
            if (!notificationPanel.contains(event.target) && !notificationButton.contains(event.target)) closeNotificationPanel();
        });

        // Browsers may block automatic audio until the visitor interacts once with the page.
        const unlockAudio = () => {
            if (audioUnlocked || !notificationAlarm) return;
            audioUnlocked = true;
            notificationAlarm.muted = true;
            const promise = notificationAlarm.play();
            if (promise && typeof promise.then === 'function') {
                promise.then(() => {
                    notificationAlarm.pause();
                    notificationAlarm.currentTime = 0;
                    notificationAlarm.muted = false;
                }).catch(() => { notificationAlarm.muted = false; });
            } else {
                notificationAlarm.muted = false;
            }
            document.removeEventListener('pointerdown', unlockAudio);
            document.removeEventListener('keydown', unlockAudio);
        };
        document.addEventListener('pointerdown', unlockAudio, {once:true});
        document.addEventListener('keydown', unlockAudio, {once:true});

        loadNotifications();
        // Check for new notifications every 2 seconds; the alarm itself is capped at 5 seconds.
        window.setInterval(loadNotifications, 2000);
    }


});

</script>


<!-- =====================================================
     MAIN CONTENT STARTS AFTER HEADER
====================================================== -->
