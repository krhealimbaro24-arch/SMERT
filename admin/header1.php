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

/* ============================================================
   SMERT NOTIFICATION API
   This header serves its own lightweight JSON notification API.
   It uses an existing PDO/MySQLi connection from the application.
   Supported globals: $pdo, $conn, $mysqli, $db
   ============================================================ */

if ($isLoggedIn && isset($_GET['smert_notifications'])) {

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $jsonResponse = static function (array $payload): void {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    };

    $dbConnection = null;
    foreach (['pdo', 'conn', 'mysqli', 'db'] as $connectionName) {
        if (isset($GLOBALS[$connectionName]) && is_object($GLOBALS[$connectionName])) {
            $dbConnection = $GLOBALS[$connectionName];
            break;
        }
    }

    if (!$dbConnection) {
        $jsonResponse([
            'success' => false,
            'message' => 'Database connection not available to header.php.',
            'unread_count' => 0,
            'notifications' => []
        ]);
    }

    try {
        /* --------------------------------------------------------
           MARK ALL NOTIFICATIONS AS READ
           -------------------------------------------------------- */
        if (isset($_GET['smert_notifications_read'])) {

            if ($dbConnection instanceof PDO) {
                $stmt = $dbConnection->prepare(
                    "UPDATE notifications
                     SET is_read = 1, read_at = NOW()
                     WHERE user_id = :user_id AND (is_read = 0 OR is_read IS NULL)"
                );
                $stmt->execute([':user_id' => $userId]);
            } elseif ($dbConnection instanceof mysqli) {
                $stmt = $dbConnection->prepare(
                    "UPDATE notifications
                     SET is_read = 1, read_at = NOW()
                     WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)"
                );
                if (!$stmt) {
                    throw new RuntimeException('Unable to prepare notification update.');
                }
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $stmt->close();
            } else {
                throw new RuntimeException('Unsupported database connection type.');
            }

            $jsonResponse([
                'success' => true,
                'unread_count' => 0,
                'notifications' => []
            ]);
        }

        $limit = 40;
        $items = [];
        $seen = [];

        $addItem = static function (array $item) use (&$items, &$seen): void {
            $key = ($item['source'] ?? '') . ':' . ($item['id'] ?? '') . ':' . ($item['incident_id'] ?? '');
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $items[] = $item;
        };

        /* --------------------------------------------------------
           EXISTING NOTIFICATIONS TABLE
           -------------------------------------------------------- */
        if ($dbConnection instanceof PDO) {
            $stmt = $dbConnection->prepare(
                "SELECT id, title, message, type, incident_id, is_read, created_at
                 FROM notifications
                 WHERE user_id = :user_id
                 ORDER BY created_at DESC
                 LIMIT {$limit}"
            );
            $stmt->execute([':user_id' => $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $addItem([
                    'source'       => 'notification',
                    'id'           => (int)$row['id'],
                    'incident_id'  => $row['incident_id'] !== null ? (int)$row['incident_id'] : null,
                    'title'        => $row['title'] ?? 'Notification',
                    'message'      => $row['message'] ?? '',
                    'type'         => $row['type'] ?? 'info',
                    'is_read'      => (int)($row['is_read'] ?? 0),
                    'created_at'   => $row['created_at'] ?? null
                ]);
            }
        } elseif ($dbConnection instanceof mysqli) {
            $stmt = $dbConnection->prepare(
                "SELECT id, title, message, type, incident_id, is_read, created_at
                 FROM notifications
                 WHERE user_id = ?
                 ORDER BY created_at DESC
                 LIMIT {$limit}"
            );
            if (!$stmt) {
                throw new RuntimeException('Unable to prepare notifications query.');
            }
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                $addItem([
                    'source'       => 'notification',
                    'id'           => (int)$row['id'],
                    'incident_id'  => $row['incident_id'] !== null ? (int)$row['incident_id'] : null,
                    'title'        => $row['title'] ?? 'Notification',
                    'message'      => $row['message'] ?? '',
                    'type'         => $row['type'] ?? 'info',
                    'is_read'      => (int)($row['is_read'] ?? 0),
                    'created_at'   => $row['created_at'] ?? null
                ]);
            }
            $stmt->close();
        }

        /* --------------------------------------------------------
           INCIDENT UPDATES
           Admins see all. Responders see updates for incidents
           assigned to them.
           -------------------------------------------------------- */
        if ($dbConnection instanceof PDO) {
            if ($userRole === 'admin') {
                $sql = "SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status,
                               iu.note, iu.created_at, i.title AS incident_title,
                               u.full_name AS actor_name
                        FROM incident_updates iu
                        LEFT JOIN incidents i ON i.id = iu.incident_id
                        LEFT JOIN users u ON u.id = iu.user_id
                        ORDER BY iu.created_at DESC
                        LIMIT {$limit}";
                $stmt = $dbConnection->query($sql);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status,
                            iu.note, iu.created_at, i.title AS incident_title,
                            u.full_name AS actor_name
                     FROM incident_updates iu
                     INNER JOIN incidents i ON i.id = iu.incident_id
                     LEFT JOIN users u ON u.id = iu.user_id
                     WHERE i.assigned_to = :user_id OR i.responder_id = :user_id
                     ORDER BY iu.created_at DESC
                     LIMIT {$limit}"
                );
                $stmt->execute([':user_id' => $userId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            foreach ($rows as $row) {
                $newStatus = $row['new_status'] ?? 'updated';
                $title = 'Incident status updated';
                $message = ($row['incident_title'] ?: 'Incident') .
                    ' changed from ' . ($row['old_status'] ?: 'unknown') .
                    ' to ' . $newStatus . '.';

                if (!empty($row['note'])) {
                    $message .= ' ' . $row['note'];
                }

                $addItem([
                    'source'      => 'incident_update',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['incident_id'],
                    'title'       => $title,
                    'message'     => $message,
                    'type'        => 'status',
                    'is_read'     => 1,
                    'created_at'  => $row['created_at'] ?? null
                ]);
            }
        } elseif ($dbConnection instanceof mysqli) {
            if ($userRole === 'admin') {
                $sql = "SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status,
                               iu.note, iu.created_at, i.title AS incident_title,
                               u.full_name AS actor_name
                        FROM incident_updates iu
                        LEFT JOIN incidents i ON i.id = iu.incident_id
                        LEFT JOIN users u ON u.id = iu.user_id
                        ORDER BY iu.created_at DESC
                        LIMIT {$limit}";
                $result = $dbConnection->query($sql);
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT iu.id, iu.incident_id, iu.old_status, iu.new_status,
                            iu.note, iu.created_at, i.title AS incident_title,
                            u.full_name AS actor_name
                     FROM incident_updates iu
                     INNER JOIN incidents i ON i.id = iu.incident_id
                     LEFT JOIN users u ON u.id = iu.user_id
                     WHERE i.assigned_to = ? OR i.responder_id = ?
                     ORDER BY iu.created_at DESC
                     LIMIT {$limit}"
                );
                if (!$stmt) {
                    throw new RuntimeException('Unable to prepare incident update query.');
                }
                $stmt->bind_param('ii', $userId, $userId);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            while ($row = $result->fetch_assoc()) {
                $message = ($row['incident_title'] ?: 'Incident') .
                    ' changed from ' . ($row['old_status'] ?: 'unknown') .
                    ' to ' . ($row['new_status'] ?: 'updated') . '.';

                if (!empty($row['note'])) {
                    $message .= ' ' . $row['note'];
                }

                $addItem([
                    'source'      => 'incident_update',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['incident_id'],
                    'title'       => 'Incident status updated',
                    'message'     => $message,
                    'type'        => 'status',
                    'is_read'     => 1,
                    'created_at'  => $row['created_at'] ?? null
                ]);
            }

            if ($userRole !== 'admin' && isset($stmt)) {
                $stmt->close();
            }
        }

        /* --------------------------------------------------------
           DEPLOYMENTS / ASSIGNMENTS
           Admins see all. Responders see their assignments.
           -------------------------------------------------------- */
        if ($dbConnection instanceof PDO) {
            if ($userRole === 'admin') {
                $stmt = $dbConnection->query(
                    "SELECT d.id, d.incident_id, d.responder_id, d.status,
                            d.notes, d.assigned_at, d.updated_at,
                            i.title AS incident_title,
                            u.full_name AS responder_name
                     FROM deployments d
                     LEFT JOIN incidents i ON i.id = d.incident_id
                     LEFT JOIN users u ON u.id = d.responder_id
                     ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC
                     LIMIT {$limit}"
                );
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT d.id, d.incident_id, d.responder_id, d.status,
                            d.notes, d.assigned_at, d.updated_at,
                            i.title AS incident_title,
                            u.full_name AS responder_name
                     FROM deployments d
                     LEFT JOIN incidents i ON i.id = d.incident_id
                     LEFT JOIN users u ON u.id = d.responder_id
                     WHERE d.responder_id = :user_id
                     ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC
                     LIMIT {$limit}"
                );
                $stmt->execute([':user_id' => $userId]);
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $status = $row['status'] ?? 'assigned';
                $responder = $row['responder_name'] ?: 'Responder';
                $incident = $row['incident_title'] ?: 'Incident';

                $addItem([
                    'source'      => 'deployment',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['incident_id'],
                    'title'       => $userRole === 'admin' ? 'Incident assignment update' : 'Incident assignment',
                    'message'     => $userRole === 'admin'
                        ? $incident . ' is assigned to ' . $responder . ' (' . $status . ').'
                        : $incident . ' assignment status: ' . $status . '.',
                    'type'        => 'assignment',
                    'is_read'     => 1,
                    'created_at'  => $row['updated_at'] ?: $row['assigned_at']
                ]);
            }
        } elseif ($dbConnection instanceof mysqli) {
            if ($userRole === 'admin') {
                $result = $dbConnection->query(
                    "SELECT d.id, d.incident_id, d.responder_id, d.status,
                            d.notes, d.assigned_at, d.updated_at,
                            i.title AS incident_title,
                            u.full_name AS responder_name
                     FROM deployments d
                     LEFT JOIN incidents i ON i.id = d.incident_id
                     LEFT JOIN users u ON u.id = d.responder_id
                     ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC
                     LIMIT {$limit}"
                );
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT d.id, d.incident_id, d.responder_id, d.status,
                            d.notes, d.assigned_at, d.updated_at,
                            i.title AS incident_title,
                            u.full_name AS responder_name
                     FROM deployments d
                     LEFT JOIN incidents i ON i.id = d.incident_id
                     LEFT JOIN users u ON u.id = d.responder_id
                     WHERE d.responder_id = ?
                     ORDER BY COALESCE(d.updated_at, d.assigned_at) DESC
                     LIMIT {$limit}"
                );
                if (!$stmt) {
                    throw new RuntimeException('Unable to prepare deployment query.');
                }
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            while ($row = $result->fetch_assoc()) {
                $incident = $row['incident_title'] ?: 'Incident';
                $responder = $row['responder_name'] ?: 'Responder';
                $status = $row['status'] ?? 'assigned';

                $addItem([
                    'source'      => 'deployment',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['incident_id'],
                    'title'       => $userRole === 'admin' ? 'Incident assignment update' : 'Incident assignment',
                    'message'     => $userRole === 'admin'
                        ? $incident . ' is assigned to ' . $responder . ' (' . $status . ').'
                        : $incident . ' assignment status: ' . $status . '.',
                    'type'        => 'assignment',
                    'is_read'     => 1,
                    'created_at'  => $row['updated_at'] ?: $row['assigned_at']
                ]);
            }

            if ($userRole !== 'admin' && isset($stmt)) {
                $stmt->close();
            }
        }

        /* --------------------------------------------------------
           RECENT INCOMING INCIDENTS
           This supplements notifications when an incident was
           inserted without a notification row.
           -------------------------------------------------------- */
        if ($dbConnection instanceof PDO) {
            if ($userRole === 'admin') {
                $stmt = $dbConnection->query(
                    "SELECT i.id, i.title, i.location, i.priority, i.status,
                            i.assigned_to, i.responder_id, i.created_at
                     FROM incidents i
                     WHERE i.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                     ORDER BY i.created_at DESC
                     LIMIT {$limit}"
                );
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT i.id, i.title, i.location, i.priority, i.status,
                            i.assigned_to, i.responder_id, i.created_at
                     FROM incidents i
                     WHERE (i.assigned_to = :user_id OR i.responder_id = :user_id)
                       AND i.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                     ORDER BY i.created_at DESC
                     LIMIT {$limit}"
                );
                $stmt->execute([':user_id' => $userId]);
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $addItem([
                    'source'      => 'incoming_incident',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['id'],
                    'title'       => $userRole === 'admin' ? 'New incoming incident' : 'Incident assigned to you',
                    'message'     => ($row['title'] ?: 'New incident') .
                        (!empty($row['location']) ? ' — ' . $row['location'] : '') .
                        (!empty($row['priority']) ? ' • Priority: ' . $row['priority'] : ''),
                    'type'        => 'incident',
                    'is_read'     => 1,
                    'created_at'  => $row['created_at'] ?? null
                ]);
            }
        } elseif ($dbConnection instanceof mysqli) {
            if ($userRole === 'admin') {
                $result = $dbConnection->query(
                    "SELECT i.id, i.title, i.location, i.priority, i.status,
                            i.assigned_to, i.responder_id, i.created_at
                     FROM incidents i
                     WHERE i.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                     ORDER BY i.created_at DESC
                     LIMIT {$limit}"
                );
            } else {
                $stmt = $dbConnection->prepare(
                    "SELECT i.id, i.title, i.location, i.priority, i.status,
                            i.assigned_to, i.responder_id, i.created_at
                     FROM incidents i
                     WHERE (i.assigned_to = ? OR i.responder_id = ?)
                       AND i.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                     ORDER BY i.created_at DESC
                     LIMIT {$limit}"
                );
                if (!$stmt) {
                    throw new RuntimeException('Unable to prepare incident query.');
                }
                $stmt->bind_param('ii', $userId, $userId);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            while ($row = $result->fetch_assoc()) {
                $addItem([
                    'source'      => 'incoming_incident',
                    'id'          => (int)$row['id'],
                    'incident_id' => (int)$row['id'],
                    'title'       => $userRole === 'admin' ? 'New incoming incident' : 'Incident assigned to you',
                    'message'     => ($row['title'] ?: 'New incident') .
                        (!empty($row['location']) ? ' — ' . $row['location'] : '') .
                        (!empty($row['priority']) ? ' • Priority: ' . $row['priority'] : ''),
                    'type'        => 'incident',
                    'is_read'     => 1,
                    'created_at'  => $row['created_at'] ?? null
                ]);
            }

            if ($userRole !== 'admin' && isset($stmt)) {
                $stmt->close();
            }
        }

        usort($items, static function ($a, $b) {
            $aTime = strtotime((string)($a['created_at'] ?? '')) ?: 0;
            $bTime = strtotime((string)($b['created_at'] ?? '')) ?: 0;
            return $bTime <=> $aTime;
        });

        $items = array_slice($items, 0, 50);

        $unreadCount = 0;
        foreach ($items as $item) {
            if (($item['source'] ?? '') === 'notification' && (int)($item['is_read'] ?? 0) === 0) {
                $unreadCount++;
            }
        }

        $jsonResponse([
            'success' => true,
            'unread_count' => $unreadCount,
            'notifications' => $items,
            'server_time' => date('c')
        ]);

    } catch (Throwable $exception) {
        $jsonResponse([
            'success' => false,
            'message' => $exception->getMessage(),
            'unread_count' => 0,
            'notifications' => []
        ]);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
<style>
 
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
    /* ============================================================
   SMERT - GLOBAL CSS
   Main Color: Dark Blue
   Responsive + Centered Layout
   ============================================================ */

:root {
    --primary: #1d4ed8;
    --primary-dark: #1e3a8a;
    --primary-light: #dbeafe;
    --primary-soft: #eff6ff;

    --danger: #1d4ed8;
    --danger-dark: #1e3a8a;

    --success: #16a34a;
    --success-light: #dcfce7;

    --warning: #f59e0b;
    --warning-light: #fef3c7;

    --dark: #111827;
    --dark-2: #1f2937;
    --text: #374151;
    --muted: #6b7280;

    --white: #ffffff;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;

    --border: #e5e7eb;

    --shadow-sm: 0 1px 3px rgba(0, 0, 0, .08);
    --shadow: 0 8px 25px rgba(0, 0, 0, .08);
    --shadow-lg: 0 20px 50px rgba(0, 0, 0, .16);

    --radius-sm: 6px;
    --radius: 10px;
    --radius-lg: 16px;

    --header-height: 72px;
}


/* ============================================================
   RESET
   ============================================================ */

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body.smert-body {
    margin: 0;
    padding: 0;
    background: #f8fafc;
    color: var(--text);
    font-family:
        Inter,
        -apple-system,
        BlinkMacSystemFont,
        "Segoe UI",
        Roboto,
        Helvetica,
        Arial,
        sans-serif;
    font-size: 15px;
    line-height: 1.6;
}

body.modal-open {
    overflow: hidden;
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
}


/* ============================================================
   MAIN APP
   ============================================================ */

.smert-app {
    min-height: 100vh;
    width: 100%;
}


/* ============================================================
   HEADER
   ============================================================ */

.site-header {
    position: sticky;
    top: 0;
    z-index: 1000;

    width: 100%;
    height: var(--header-height);

    background: var(--white);
    border-bottom: 1px solid var(--border);

    box-shadow: 0 2px 12px rgba(0, 0, 0, .05);
}

.header-container {
    width: min(1400px, calc(100% - 40px));
    height: 100%;
    margin: 0 auto;

    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
}


/* ============================================================
   LOGO
   ============================================================ */

.site-logo {
    display: flex;
    align-items: center;
    gap: 11px;

    flex-shrink: 0;

    color: var(--dark);
}

.logo-mark {
    width: 42px;
    height: 42px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--primary);
    color: var(--white);

    border-radius: 10px;

    font-size: 20px;
    font-weight: 800;

    box-shadow: 0 5px 15px rgba(29, 78, 216, .25);
}

.logo-text {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
}

.logo-text strong {
    color: var(--dark);
    font-size: 17px;
    font-weight: 800;
    letter-spacing: .3px;
}

.logo-text small {
    margin-top: 3px;

    color: var(--muted);

    font-size: 10px;
    font-weight: 500;
}


/* ============================================================
   MAIN NAVIGATION
   ============================================================ */

.main-navigation,
.public-navigation {
    display: flex;
    align-items: center;
    gap: 5px;
}

.main-navigation {
    flex: 1;
    justify-content: center;
}

.nav-link {
    position: relative;

    display: inline-flex;
    align-items: center;
    gap: 7px;

    padding: 9px 13px;

    color: #4b5563;

    border-radius: 8px;

    font-size: 14px;
    font-weight: 600;

    transition:
        background .2s ease,
        color .2s ease,
        transform .2s ease;
}

.nav-link:hover {
    color: var(--primary);
    background: var(--primary-soft);
}

.nav-link.active {
    color: var(--primary);
    background: var(--primary-light);
}

.nav-icon {
    font-size: 16px;
    line-height: 1;
}


/* ============================================================
   MOBILE MENU BUTTON
   ============================================================ */

.mobile-menu-toggle {
    display: none;

    width: 42px;
    height: 42px;

    padding: 8px;

    border: 1px solid var(--gray-200);
    border-radius: 8px;

    background: var(--white);
}

.mobile-menu-toggle span {
    display: block;

    width: 100%;
    height: 2px;

    margin: 5px 0;

    background: var(--dark);

    border-radius: 2px;
}


/* ============================================================
   HEADER USER
   ============================================================ */

.header-user {
    display: flex;
    align-items: center;
    gap: 10px;

    flex-shrink: 0;
}

.user-menu {
    position: relative;
}

.user-menu-toggle {
    display: flex;
    align-items: center;
    gap: 9px;

    padding: 5px 8px;

    border: 1px solid transparent;
    border-radius: 10px;

    background: transparent;

    transition: .2s ease;
}

.user-menu-toggle:hover {
    background: var(--gray-50);
    border-color: var(--gray-200);
}

.user-avatar {
    width: 38px;
    height: 38px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--primary);
    color: var(--white);

    border-radius: 50%;

    font-size: 14px;
    font-weight: 800;
}

.user-avatar-large {
    width: 46px;
    height: 46px;
}

.user-details {
    display: flex;
    flex-direction: column;
    align-items: flex-start;

    line-height: 1.25;
}

.user-details strong {
    color: var(--dark);
    font-size: 13px;
}

.user-details small {
    color: var(--muted);
    font-size: 11px;
}

.user-menu-arrow {
    color: var(--muted);
    font-size: 15px;
}


/* ============================================================
   USER DROPDOWN
   ============================================================ */

.user-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;

    width: 260px;

    background: var(--white);

    border: 1px solid var(--gray-200);
    border-radius: 12px;

    box-shadow: var(--shadow-lg);

    overflow: hidden;

    z-index: 1100;

    animation: dropdownIn .18s ease;
}

.user-dropdown[hidden] {
    display: none !important;
}

@keyframes dropdownIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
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

    padding: 16px;
}

.user-dropdown-header strong {
    display: block;
    color: var(--dark);
    font-size: 14px;
}

.user-dropdown-header small {
    display: block;
    margin-top: 2px;

    color: var(--muted);
    font-size: 12px;
}

.user-dropdown-divider {
    height: 1px;
    background: var(--gray-200);
}

.dropdown-link {
    display: flex;
    align-items: center;
    gap: 10px;

    padding: 12px 16px;

    color: var(--text);

    font-size: 13px;
    font-weight: 600;

    transition: .2s ease;
}

.dropdown-link:hover {
    background: var(--gray-50);
    color: var(--primary);
}

.dropdown-logout {
    color: var(--danger);
}

.dropdown-logout:hover {
    background: var(--primary-soft);
    color: var(--danger-dark);
}


/* ============================================================
   PUBLIC HEADER
   ============================================================ */

.public-header .header-container {
    justify-content: space-between;
}

.public-navigation {
    justify-content: flex-end;
}


/* ============================================================
   BUTTONS
   ============================================================ */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;

    min-height: 42px;

    padding: 9px 16px;

    border: 1px solid transparent;
    border-radius: 8px;

    font-size: 14px;
    font-weight: 700;

    line-height: 1;

    white-space: nowrap;

    transition:
        background .2s ease,
        border-color .2s ease,
        color .2s ease,
        box-shadow .2s ease,
        transform .15s ease;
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
    box-shadow: 0 4px 12px rgba(29, 78, 216, .18);
}

.btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
    color: var(--white);
    box-shadow: 0 6px 16px rgba(29, 78, 216, .25);
}

.btn-secondary {
    background: var(--white);
    border-color: var(--gray-300);
    color: var(--text);
}

.btn-secondary:hover {
    background: var(--gray-100);
    border-color: var(--gray-300);
}

.btn-danger {
    background: var(--danger);
    border-color: var(--danger);
    color: var(--white);
}

.btn-danger:hover {
    background: var(--danger-dark);
    border-color: var(--danger-dark);
}

.btn-small {
    min-height: 34px;
    padding: 7px 11px;

    font-size: 12px;
    border-radius: 7px;
}

.header-login-button {
    min-height: 40px;
}


/* ============================================================
   ADMIN PAGE
   ============================================================ */

.admin-users-page {
    width: min(1400px, calc(100% - 40px));

    margin: 0 auto;

    padding: 35px 0 60px;
}


/* ============================================================
   PAGE HEADER
   ============================================================ */

.page-header {
    margin-bottom: 25px;

    padding: 28px;

    background:
        linear-gradient(
            135deg,
            #ffffff 0%,
            #eff6ff 100%
        );

    border: 1px solid var(--gray-200);
    border-left: 5px solid var(--primary);

    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-sm);
}

.page-header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 25px;
}

.page-header h1 {
    margin: 5px 0 7px;

    color: var(--dark);

    font-size: clamp(25px, 3vw, 34px);
    line-height: 1.2;
    font-weight: 800;
}

.page-header p {
    margin: 0;

    max-width: 650px;

    color: var(--muted);
    font-size: 14px;
}

.page-eyebrow,
.panel-eyebrow {
    display: inline-block;

    color: var(--primary);

    font-size: 10px;
    font-weight: 800;

    letter-spacing: 1.2px;
    text-transform: uppercase;
}


/* ============================================================
   ALERTS
   ============================================================ */

.alert {
    display: flex;
    align-items: flex-start;
    gap: 12px;

    margin-bottom: 20px;
    padding: 14px 16px;

    border-radius: 10px;

    font-size: 14px;
    font-weight: 600;
}

.alert-icon {
    width: 25px;
    height: 25px;

    display: flex;
    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    border-radius: 50%;

    font-weight: 800;
}

.alert-success {
    color: #166534;
    background: var(--success-light);
    border: 1px solid #bbf7d0;
}

.alert-success .alert-icon {
    background: var(--success);
    color: white;
}

.alert-danger {
    color: #1e3a8a;
    background: var(--primary-light);
    border: 1px solid #bfdbfe;
}

.alert-danger .alert-icon {
    background: var(--danger);
    color: white;
}


/* ============================================================
   STATISTICS
   ============================================================ */

.user-statistics {
    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 16px;

    margin-bottom: 22px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 14px;

    min-width: 0;

    padding: 20px;

    background: var(--white);

    border: 1px solid var(--gray-200);
    border-radius: var(--radius);

    box-shadow: var(--shadow-sm);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.stat-card-icon {
    width: 44px;
    height: 44px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--primary-soft);
    color: var(--primary);

    border-radius: 10px;

    font-size: 19px;
    font-weight: 800;
}

.stat-card-content {
    min-width: 0;
}

.stat-label {
    display: block;

    margin-bottom: 2px;

    color: var(--muted);

    font-size: 11px;
    font-weight: 700;

    text-transform: uppercase;
    letter-spacing: .4px;
}

.stat-value {
    display: block;

    color: var(--dark);

    font-size: 25px;
    line-height: 1.1;
    font-weight: 800;
}


/* ============================================================
   DASHBOARD PANELS
   ============================================================ */

.dashboard-panel {
    width: 100%;

    margin-bottom: 22px;

    background: var(--white);

    border: 1px solid var(--gray-200);
    border-radius: var(--radius-lg);

    box-shadow: var(--shadow-sm);

    overflow: hidden;
}


/* ============================================================
   SEARCH / FILTER
   ============================================================ */

.user-filter-panel {
    padding: 20px;
}

.user-filter-form {
    display: grid;

    grid-template-columns: minmax(250px, 1fr) 200px auto;

    align-items: end;

    gap: 16px;
}

.filter-group {
    min-width: 0;
}

.filter-group label,
.form-group label {
    display: block;

    margin-bottom: 7px;

    color: var(--dark);

    font-size: 12px;
    font-weight: 700;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}


/* ============================================================
   FORM CONTROLS
   ============================================================ */

input[type="text"],
input[type="email"],
input[type="password"],
input[type="search"],
select,
textarea {
    width: 100%;

    min-height: 42px;

    padding: 10px 12px;

    background: var(--white);

    color: var(--dark);

    border: 1px solid var(--gray-300);
    border-radius: 8px;

    outline: none;

    font-size: 14px;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

input::placeholder,
textarea::placeholder {
    color: #9ca3af;
}

input:focus,
select:focus,
textarea:focus {
    border-color: var(--primary);

    box-shadow:
        0 0 0 3px rgba(29, 78, 216, .10);
}

select {
    cursor: pointer;
}


/* ============================================================
   TABLE PANEL HEADER
   ============================================================ */

.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 20px;

    padding: 20px 22px;

    border-bottom: 1px solid var(--gray-200);
}

.panel-header h2 {
    margin: 3px 0 0;

    color: var(--dark);

    font-size: 20px;
    font-weight: 800;
}

.panel-count {
    display: inline-flex;
    align-items: center;

    padding: 6px 10px;

    background: var(--primary-soft);
    color: var(--primary);

    border-radius: 20px;

    font-size: 12px;
    font-weight: 700;
}


/* ============================================================
   TABLE
   ============================================================ */

.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.data-table {
    width: 100%;

    border-collapse: collapse;

    min-width: 850px;
}

.data-table th {
    padding: 13px 16px;

    background: var(--gray-50);

    color: #6b7280;

    border-bottom: 1px solid var(--gray-200);

    font-size: 11px;
    font-weight: 800;

    letter-spacing: .5px;
    text-transform: uppercase;

    text-align: left;
}

.data-table td {
    padding: 15px 16px;

    color: var(--text);

    border-bottom: 1px solid var(--gray-100);

    font-size: 13px;

    vertical-align: middle;
}

.data-table tbody tr {
    transition: background .15s ease;
}

.data-table tbody tr:hover {
    background: #f8fbff;
}

.data-table tbody tr:last-child td {
    border-bottom: 0;
}


/* ============================================================
   USER INFORMATION
   ============================================================ */

.user-information {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-name-block {
    display: flex;
    flex-direction: column;

    min-width: 0;
}

.user-name-block strong {
    color: var(--dark);

    font-size: 13px;
    font-weight: 750;
}

.user-name-block span {
    color: var(--muted);

    font-size: 11px;
}


/* ============================================================
   STATUS BADGES
   ============================================================ */

.status-badge,
.incident-count-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 27px;

    padding: 4px 9px;

    border-radius: 20px;

    font-size: 11px;
    font-weight: 800;
}

.status-active {
    background: #dcfce7;
    color: #166534;
}

.status-inactive {
    background: #f3f4f6;
    color: #6b7280;
}

.incident-count-badge {
    min-width: 30px;

    background: var(--primary-light);
    color: var(--primary);
}


/* ============================================================
   CREATED DATE
   ============================================================ */

.data-table time {
    display: flex;
    flex-direction: column;

    color: var(--dark);

    font-size: 12px;
    font-weight: 600;
}

.data-table time small {
    margin-top: 2px;

    color: var(--muted);

    font-size: 10px;
    font-weight: 500;
}


/* ============================================================
   ACTIONS
   ============================================================ */

.user-actions {
    display: flex;
    align-items: center;
    justify-content: flex-start;

    flex-wrap: wrap;

    gap: 6px;
}

.inline-form {
    display: inline-flex;
    margin: 0;
}

.hidden-form {
    display: none !important;
}


/* ============================================================
   EMPTY TABLE
   ============================================================ */

.table-empty {
    padding: 50px 20px !important;
    text-align: center;
}

.empty-state {
    max-width: 400px;
    margin: 0 auto;
}

.empty-state-icon {
    width: 60px;
    height: 60px;

    margin: 0 auto 15px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--primary-soft);
    color: var(--primary);

    border-radius: 50%;

    font-size: 25px;
}

.empty-state h3 {
    margin: 0 0 6px;

    color: var(--dark);

    font-size: 17px;
}

.empty-state p {
    margin: 0;

    color: var(--muted);

    font-size: 13px;
}


/* ============================================================
   MODAL
   ============================================================ */

/*
   IMPORTANT:

   The Add Responder and Edit Responder forms are HIDDEN by default.

   They only appear when JavaScript adds:
       .active

   Your existing JavaScript already does:
       modal.classList.add('active');

   So no HTML change is required.
*/

.user-modal {
    position: fixed;

    inset: 0;

    z-index: 5000;

    display: none;

    align-items: center;
    justify-content: center;

    padding: 20px;

    opacity: 0;

    visibility: hidden;

    transition:
        opacity .2s ease,
        visibility .2s ease;
}

.user-modal.active {
    display: flex;

    opacity: 1;

    visibility: visible;
}


/* ------------------------------------------------------------
   MODAL OVERLAY
   ------------------------------------------------------------ */

.user-modal-overlay {
    position: absolute;

    inset: 0;

    background: rgba(17, 24, 39, .68);

    backdrop-filter: blur(3px);
    -webkit-backdrop-filter: blur(3px);

    cursor: pointer;
}


/* ------------------------------------------------------------
   MODAL CONTENT
   ------------------------------------------------------------ */

.user-modal-content {
    position: relative;

    z-index: 2;

    width: min(700px, 100%);

    max-height: calc(100vh - 40px);

    overflow-y: auto;

    background: var(--white);

    border-radius: 16px;

    border: 1px solid rgba(255, 255, 255, .8);

    box-shadow: var(--shadow-lg);

    transform: translateY(15px) scale(.98);

    transition: transform .2s ease;
}

.user-modal.active .user-modal-content {
    transform: translateY(0) scale(1);
}


/* ------------------------------------------------------------
   MODAL HEADER
   ------------------------------------------------------------ */

.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;

    gap: 20px;

    padding: 22px 24px;

    border-bottom: 1px solid var(--gray-200);

    background:
        linear-gradient(
            135deg,
            #ffffff,
            #eff6ff
        );
}

.modal-header h2 {
    margin: 4px 0 0;

    color: var(--dark);

    font-size: 21px;
    font-weight: 800;
}

.modal-close {
    width: 36px;
    height: 36px;

    display: flex;
    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    border: 0;
    border-radius: 8px;

    background: var(--gray-100);
    color: var(--muted);

    font-size: 23px;
    line-height: 1;

    transition: .2s ease;
}

.modal-close:hover {
    background: var(--primary-light);
    color: var(--primary);
}


/* ------------------------------------------------------------
   MODAL BODY
   ------------------------------------------------------------ */

.modal-body {
    padding: 24px;
}


/* ============================================================
   FORM GRID
   ============================================================ */

.form-grid {
    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 18px;
}

.form-group {
    min-width: 0;
}

.form-group-full {
    grid-column: 1 / -1;
}

.form-group small {
    display: block;

    margin-top: 6px;

    color: var(--muted);

    font-size: 11px;
    line-height: 1.5;
}


/* ============================================================
   MODAL ACTIONS
   ============================================================ */

.modal-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    gap: 9px;

    margin-top: 24px;
    padding-top: 18px;

    border-top: 1px solid var(--gray-200);
}


/* ============================================================
   SCROLLBAR
   ============================================================ */

.user-modal-content::-webkit-scrollbar,
.table-responsive::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.user-modal-content::-webkit-scrollbar-track,
.table-responsive::-webkit-scrollbar-track {
    background: var(--gray-100);
}

.user-modal-content::-webkit-scrollbar-thumb,
.table-responsive::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

.user-modal-content::-webkit-scrollbar-thumb:hover,
.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}


/* ============================================================
   RESPONSIVE - LARGE TABLETS
   ============================================================ */

@media (max-width: 1100px) {

    .header-container {
        width: min(100% - 30px, 1000px);
    }

    .admin-users-page {
        width: min(100% - 30px, 1000px);
    }

    .main-navigation {
        gap: 0;
    }

    .nav-link {
        padding: 8px 9px;
        font-size: 13px;
    }

    .user-details {
        display: none;
    }

    .user-menu-arrow {
        display: none;
    }

    .user-statistics {
        grid-template-columns: repeat(2, 1fr);
    }
}


/* ============================================================
   RESPONSIVE - TABLETS
   ============================================================ */

@media (max-width: 850px) {

    .site-header {
        height: auto;
        min-height: var(--header-height);
    }

    .header-container {
        position: relative;

        min-height: var(--header-height);

        flex-wrap: wrap;
    }

    .mobile-menu-toggle {
        display: block;
        margin-left: auto;
    }

    .main-navigation {
        display: none;

        order: 10;

        width: 100%;

        flex-basis: 100%;

        flex-direction: column;
        align-items: stretch;

        padding: 10px 0 15px;

        border-top: 1px solid var(--gray-200);
    }

    .main-navigation.open {
        display: flex;
    }

    .main-navigation .nav-link {
        width: 100%;
        padding: 12px 14px;
    }

    .header-user {
        margin-left: 0;
    }

    .page-header-content {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-header-actions {
        width: 100%;
    }

    .page-header-actions .btn {
        width: 100%;
    }

    .user-filter-form {
        grid-template-columns: 1fr 1fr;
    }

    .filter-search {
        grid-column: 1 / -1;
    }

    .filter-actions {
        align-self: end;
    }
}


/* ============================================================
   RESPONSIVE - MOBILE
   ============================================================ */

@media (max-width: 600px) {

    :root {
        --header-height: 64px;
    }

    .header-container {
        width: calc(100% - 24px);

        gap: 10px;
    }

    .logo-mark {
        width: 37px;
        height: 37px;

        font-size: 18px;
    }

    .logo-text strong {
        font-size: 15px;
    }

    .logo-text small {
        display: none;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
    }

    .public-navigation .nav-link:not(.header-login-button) {
        display: none;
    }

    .admin-users-page {
        width: calc(100% - 20px);

        padding-top: 20px;
        padding-bottom: 35px;
    }

    .page-header {
        padding: 20px;

        border-left-width: 4px;
    }

    .page-header h1 {
        font-size: 25px;
    }

    .page-header p {
        font-size: 13px;
    }

    .user-statistics {
        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .stat-card {
        padding: 14px;

        gap: 10px;
    }

    .stat-card-icon {
        width: 38px;
        height: 38px;

        font-size: 16px;
    }

    .stat-value {
        font-size: 21px;
    }

    .stat-label {
        font-size: 9px;
    }

    .user-filter-panel {
        padding: 15px;
    }

    .user-filter-form {
        grid-template-columns: 1fr;
        gap: 13px;
    }

    .filter-search {
        grid-column: auto;
    }

    .filter-actions {
        width: 100%;
    }

    .filter-actions .btn {
        flex: 1;
    }

    .panel-header {
        padding: 16px;

        align-items: flex-start;
    }

    .panel-header h2 {
        font-size: 18px;
    }

    .panel-count {
        font-size: 10px;
    }

    /*
       On mobile the table becomes a card-like layout.
    */

    .table-responsive {
        overflow-x: visible;
    }

    .data-table {
        min-width: 0;
        display: block;
    }

    .data-table thead {
        display: none;
    }

    .data-table tbody,
    .data-table tr,
    .data-table td {
        display: block;
        width: 100%;
    }

    .data-table tr {
        padding: 14px;

        border-bottom: 1px solid var(--gray-200);
    }

    .data-table td {
        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;

        padding: 9px 0;

        border: 0;

        text-align: right;
    }

    .data-table td::before {
        content: attr(data-label);

        flex-shrink: 0;

        color: var(--muted);

        font-size: 10px;
        font-weight: 800;

        text-transform: uppercase;
        letter-spacing: .4px;

        text-align: left;
    }

    .data-table td.user-information {
        justify-content: flex-start;

        padding-top: 4px;
        padding-bottom: 13px;

        text-align: left;
    }

    .data-table td.user-information::before {
        display: none;
    }

    .user-actions {
        justify-content: flex-end;

        padding-top: 13px !important;

        border-top: 1px solid var(--gray-100) !important;
    }

    .user-actions::before {
        align-self: center;
    }

    .user-actions .btn {
        flex: 1;

        min-width: 75px;
    }

    .inline-form {
        flex: 1;
    }

    .inline-form .btn {
        width: 100%;
    }

    .user-modal {
        padding: 10px;
    }

    .user-modal-content {
        width: 100%;
        max-height: calc(100vh - 20px);

        border-radius: 13px;
    }

    .modal-header {
        padding: 18px;
    }

    .modal-body {
        padding: 18px;
    }

    .modal-header h2 {
        font-size: 19px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .form-group-full {
        grid-column: auto;
    }

    .modal-actions {
        flex-direction: column-reverse;
    }

    .modal-actions .btn {
        width: 100%;
    }

    .user-dropdown {
        position: fixed;

        top: calc(var(--header-height) + 7px);
        right: 10px;

        width: min(280px, calc(100vw - 20px));
    }
}


/* ============================================================
   VERY SMALL PHONES
   ============================================================ */

@media (max-width: 380px) {

    .user-statistics {
        grid-template-columns: 1fr;
    }

    .page-header h1 {
        font-size: 22px;
    }

    .btn-small {
        padding: 6px 8px;
        font-size: 11px;
    }

    .user-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .user-actions .btn,
    .inline-form {
        width: 100%;
        flex: none;
    }
}


/* ============================================================
   ACCESSIBILITY
   ============================================================ */

button:focus-visible,
a:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible {
    outline: 3px solid rgba(29, 78, 216, .25);
    outline-offset: 2px;
}


/* ============================================================
   REDUCED MOTION
   ============================================================ */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
    }
}

/* ============================================================
   NOTIFICATIONS
   ============================================================ */

.notification-wrapper {
    position: relative;
    flex-shrink: 0;
}

.notification-button {
    position: relative;
    width: 42px;
    height: 42px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--gray-200);
    border-radius: 10px;
    background: var(--white);
    color: var(--dark);
    transition: .2s ease;
}

.notification-button:hover {
    color: var(--primary);
    background: var(--primary-soft);
    border-color: #bfdbfe;
}

.notification-button svg {
    width: 21px;
    height: 21px;
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    display: none;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--white);
    border-radius: 20px;
    background: var(--danger);
    color: var(--white);
    font-size: 10px;
    line-height: 1;
    font-weight: 800;
}

.notification-badge.show {
    display: inline-flex;
}

.notification-overlay {
    position: fixed;
    inset: 0;
    z-index: 1190;
    background: rgba(17, 24, 39, .35);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
}

.notification-overlay[hidden] {
    display: none !important;
}

.notification-panel {
    position: fixed;
    top: calc(var(--header-height) + 12px);
    right: 20px;
    z-index: 1200;
    width: min(430px, calc(100vw - 24px));
    max-height: min(650px, calc(100vh - var(--header-height) - 25px));
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: 16px;
    box-shadow: var(--shadow-lg);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-8px) scale(.98);
    pointer-events: none;
    transition: opacity .18s ease, transform .18s ease, visibility .18s ease;
}

.notification-panel[aria-hidden="false"] {
    opacity: 1;
    visibility: visible;
    transform: translateY(0) scale(1);
    pointer-events: auto;
}

.notification-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 17px 18px;
    border-bottom: 1px solid var(--gray-200);
    background: linear-gradient(135deg, #ffffff, #eff6ff);
}

.notification-panel-title {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
}

.notification-panel-title strong {
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.notification-panel-count {
    min-width: 24px;
    height: 22px;
    padding: 0 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: var(--primary-light);
    color: var(--primary);
    font-size: 10px;
    font-weight: 800;
}

.notification-panel-actions {
    display: flex;
    align-items: center;
    gap: 5px;
}

.notification-mark-read,
.notification-close {
    min-height: 32px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
}

.notification-mark-read {
    padding: 5px 8px;
}

.notification-close {
    width: 32px;
    padding: 0;
    font-size: 20px;
    line-height: 1;
}

.notification-mark-read:hover,
.notification-close:hover {
    background: var(--gray-100);
    color: var(--primary);
}

.notification-list {
    min-height: 120px;
    overflow-y: auto;
}

.notification-list::-webkit-scrollbar {
    width: 7px;
}

.notification-list::-webkit-scrollbar-track {
    background: var(--gray-50);
}

.notification-list::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

.notification-item {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 17px;
    border-bottom: 1px solid var(--gray-100);
    transition: background .15s ease;
}

.notification-item:hover {
    background: #f8fbff;
}

.notification-item.unread {
    background: #f0f7ff;
}

.notification-item.unread::before {
    content: "";
    position: absolute;
    top: 16px;
    left: 0;
    width: 3px;
    height: 28px;
    border-radius: 0 4px 4px 0;
    background: var(--primary);
}

.notification-icon {
    width: 35px;
    height: 35px;
    flex: 0 0 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 15px;
    font-weight: 800;
}

.notification-item.type-assignment .notification-icon {
    background: #eff6ff;
    color: #2563eb;
}

.notification-item.type-status .notification-icon {
    background: #fef3c7;
    color: #b45309;
}

.notification-item.type-info .notification-icon {
    background: #f3f4f6;
    color: #4b5563;
}

.notification-content {
    min-width: 0;
    flex: 1;
}

.notification-title-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.notification-title {
    margin: 0;
    color: var(--dark);
    font-size: 13px;
    line-height: 1.35;
    font-weight: 800;
}

.notification-time {
    flex-shrink: 0;
    color: var(--muted);
    font-size: 9px;
    white-space: nowrap;
}

.notification-message {
    margin: 4px 0 0;
    color: var(--text);
    font-size: 12px;
    line-height: 1.45;
}

.notification-empty {
    padding: 45px 20px;
    text-align: center;
}

.notification-empty-icon {
    width: 48px;
    height: 48px;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--gray-100);
    color: var(--muted);
    font-size: 20px;
}

.notification-empty strong {
    display: block;
    color: var(--dark);
    font-size: 14px;
}

.notification-empty p {
    margin: 4px auto 0;
    max-width: 280px;
    color: var(--muted);
    font-size: 11px;
}

.notification-error {
    padding: 20px;
    color: #1e3a8a;
    background: #eff6ff;
    font-size: 12px;
    text-align: center;
}

/* New-notification popup */
.smert-new-notification {
    position: fixed;
    top: calc(var(--header-height) + 18px);
    right: 22px;
    z-index: 1300;
    width: min(380px, calc(100vw - 28px));
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px 16px;
    color: var(--dark);
    background: #fff;
    border: 1px solid var(--gray-200);
    border-left: 4px solid var(--primary);
    border-radius: 12px;
    box-shadow: var(--shadow-lg);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-8px);
    transition: opacity .2s ease, transform .2s ease, visibility .2s ease;
}
.smert-new-notification.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.smert-new-notification-icon {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: var(--primary);
    border-radius: 10px;
    font-weight: 800;
}
.smert-new-notification-body { min-width: 0; flex: 1; }
.smert-new-notification-body strong {
    display: block; margin: 0 22px 3px 0;
    color: var(--dark); font-size: 13px; font-weight: 800;
}
.smert-new-notification-body p {
    margin: 0; color: var(--text); font-size: 12px; line-height: 1.45;
    overflow-wrap: anywhere;
}
.smert-new-notification-close {
    position: absolute; top: 7px; right: 9px;
    width: 26px; height: 26px; border: 0; border-radius: 6px;
    background: transparent; color: var(--muted); font-size: 19px;
}
.smert-new-notification-close:hover { background: var(--gray-100); }
@media (max-width: 600px) {
    .smert-new-notification { top: calc(var(--header-height) + 10px); right: 10px; }
}

@media (max-width: 600px) {
    .notification-button {
        width: 38px;
        height: 38px;
    }

    .notification-panel {
        top: calc(var(--header-height) + 6px);
        right: 10px;
        width: calc(100vw - 20px);
        max-height: calc(100vh - var(--header-height) - 15px);
        border-radius: 13px;
    }

    .notification-panel-header {
        padding: 14px;
    }

    .notification-item {
        padding: 13px 14px;
    }

    .notification-time {
        display: none;
    }
}

</style>
   


<style id="smert-reference-header-theme">
/* SMERT header refresh: styled to match the supplied dashboard screenshot */
:root {
    --primary: #2563a5;
    --primary-dark: #173f68;
    --primary-light: #dbeafe;
    --primary-soft: #eff6ff;
    --danger: #e33446;
    --danger-dark: #c92338;
    --header-height: 64px;
}
.site-header:not(.public-header) {
    position: sticky;
    top: 0;
    z-index: 1000;
    height: var(--header-height);
    min-height: var(--header-height);
    color: #fff;
    background: linear-gradient(105deg, #173b61 0%, #1b5688 58%, #2674ad 100%);
    border: 0;
    box-shadow: 0 5px 18px rgba(15, 40, 66, .20);
}
.site-header:not(.public-header) .header-container {
    width: min(1240px, calc(100% - 36px));
    min-height: 100%;
    height: 100%;
    gap: 18px;
}
.site-header:not(.public-header) .site-logo { color: #fff; gap: 9px; }
.site-header:not(.public-header) .logo-mark {
    width: 37px;
    height: 37px;
    color: #fff;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.32);
    border-radius: 11px;
    box-shadow: none;
}
.site-header:not(.public-header) .logo-text strong {
    color: #fff;
    font-size: 15px;
    letter-spacing: .1px;
}
.site-header:not(.public-header) .logo-text small {
    color: rgba(255,255,255,.78);
    font-size: 9px;
    white-space: nowrap;
}
.site-header:not(.public-header) .main-navigation {
    flex: 1;
    justify-content: center;
    gap: 4px;
    align-self: stretch;
}
.site-header:not(.public-header) .nav-link {
    position: relative;
    align-self: center;
    padding: 10px 12px;
    color: rgba(255,255,255,.92);
    background: transparent;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.site-header:not(.public-header) .nav-link:hover,
.site-header:not(.public-header) .nav-link.active {
    color: #fff;
    background: rgba(255,255,255,.15);
}
.site-header:not(.public-header) .nav-link.active::after {
    content: "";
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 0;
    height: 3px;
    border-radius: 3px 3px 0 0;
    background: #fff;
}
.site-header:not(.public-header) .nav-icon { font-size: 13px; }
.site-header:not(.public-header) .header-user {
    gap: 9px;
    padding: 0 0 0 4px;
}
.site-header:not(.public-header) .notification-wrapper {
    display: flex;
    align-items: center;
}
.site-header:not(.public-header) .notification-button {
    position: relative;
    width: 43px;
    height: 43px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.20);
    border-radius: 50%;
    cursor: pointer;
    transition: background .2s ease, transform .2s ease;
}
.site-header:not(.public-header) .notification-button:hover {
    background: rgba(255,255,255,.23);
    transform: translateY(-1px);
}
.site-header:not(.public-header) .notification-button svg {
    width: 21px;
    height: 21px;
}
.site-header:not(.public-header) .notification-badge {
    position: absolute;
    top: -4px;
    right: -3px;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    display: none;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: #ef3340;
    border: 2px solid #1d5688;
    border-radius: 999px;
    font-size: 9px;
    font-weight: 800;
    line-height: 1;
}
.site-header:not(.public-header) .notification-badge.show { display: inline-flex; }
.site-header:not(.public-header) .user-menu-toggle {
    padding: 5px 9px;
    gap: 8px;
    border-radius: 7px;
    color: #fff;
    background: rgba(255,255,255,.12);
}
.site-header:not(.public-header) .user-menu-toggle:hover {
    background: rgba(255,255,255,.20);
    border-color: rgba(255,255,255,.12);
}
.site-header:not(.public-header) .user-avatar {
    width: 34px;
    height: 34px;
    color: #fff;
    background: #142f70;
    font-size: 13px;
}
.site-header:not(.public-header) .user-details strong {
    color: #fff;
    font-size: 11px;
    font-weight: 800;
}
.site-header:not(.public-header) .user-details small {
    color: rgba(255,255,255,.70);
    font-size: 10px;
}
.site-header:not(.public-header) .user-menu-arrow { color: rgba(255,255,255,.8); }
.site-header:not(.public-header) .mobile-menu-toggle {
    color: #fff;
    background: rgba(255,255,255,.12);
    border-color: rgba(255,255,255,.25);
}
.site-header:not(.public-header) .mobile-menu-toggle span { background: #fff; }

/* Keep the public-facing header consistent with the same blue branding. */
.site-header.public-header {
    background: linear-gradient(105deg, #173b61 0%, #1b5688 58%, #2674ad 100%);
    border: 0;
    box-shadow: 0 5px 18px rgba(15, 40, 66, .20);
}
.site-header.public-header .site-logo,
.site-header.public-header .logo-text strong { color: #fff; }
.site-header.public-header .logo-text small { color: rgba(255,255,255,.78); }
.site-header.public-header .logo-mark {
    color: #fff;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.32);
    box-shadow: none;
}
.site-header.public-header .nav-link { color: rgba(255,255,255,.92); }
.site-header.public-header .nav-link:hover {
    color: #fff;
    background: rgba(255,255,255,.15);
}
.site-header.public-header .btn-primary {
    color: #fff;
    background: #e33446;
    border-color: #e33446;
}
.site-header.public-header .btn-primary:hover {
    background: #c92338;
    border-color: #c92338;
}

@media (max-width: 1100px) {
    .site-header:not(.public-header) .header-container {
        width: calc(100% - 28px);
        gap: 10px;
    }
    .site-header:not(.public-header) .nav-link {
        padding: 9px 8px;
        font-size: 11px;
    }
}
@media (max-width: 850px) {
    .site-header:not(.public-header) {
        height: auto;
        min-height: var(--header-height);
    }
    .site-header:not(.public-header) .header-container {
        min-height: var(--header-height);
        height: auto;
        flex-wrap: wrap;
        padding: 8px 0;
    }
    .site-header:not(.public-header) .mobile-menu-toggle {
        display: block;
        margin-left: auto;
    }
    .site-header:not(.public-header) .main-navigation {
        display: none;
        order: 10;
        width: 100%;
        flex-basis: 100%;
        align-items: stretch;
        flex-direction: column;
        padding: 10px 0 12px;
        border-top: 1px solid rgba(255,255,255,.2);
    }
    .site-header:not(.public-header) .main-navigation.open { display: flex; }
    .site-header:not(.public-header) .nav-link {
        width: 100%;
        align-self: stretch;
        padding: 12px 14px;
        font-size: 13px;
    }
    .site-header:not(.public-header) .nav-link.active::after { display: none; }
    .site-header:not(.public-header) .header-user { margin-left: 0; }
    .site-header:not(.public-header) .user-details { display: none; }
    .site-header:not(.public-header) .user-menu-arrow { display: none; }
}
@media (max-width: 600px) {
    .site-header:not(.public-header) .header-container {
        width: calc(100% - 22px);
        gap: 8px;
    }
    .site-header:not(.public-header) .logo-mark { width: 36px; height: 36px; }
    .site-header:not(.public-header) .logo-text strong { font-size: 14px; }
    .site-header:not(.public-header) .logo-text small { display: none; }
    .site-header:not(.public-header) .header-user { gap: 6px; }
    .site-header:not(.public-header) .notification-button { width: 38px; height: 38px; }
    .site-header:not(.public-header) .user-avatar { width: 32px; height: 32px; }
}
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
                        Emergency Response Tracker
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
                        href="<?= $rootPath; ?>admin/authorized_personnel.php"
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
                        <span>Audit Logs</span>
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
                    <a
                        href="<?= $rootPath; ?>responder/authorized_personnel.phpphp"
                        class="nav-link <?= $currentPage === 'authorized_personnel.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>Resolution Review</span>

                       

                    </a>

                <?php endif; ?>

            </nav>


            <!-- =================================================
                 USER AREA
            ================================================== -->

            <div class="header-user">

                
                <div class="notification-wrapper" id="notificationWrapper">
                    <button
                        type="button"
                        class="notification-button"
                        id="notificationButton"
                        aria-label="Open notifications"
                        aria-expanded="false"
                        aria-controls="notificationPanel"
                    >
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"
                                  stroke="currentColor"
                                  stroke-width="1.8"
                                  stroke-linecap="round"
                                  stroke-linejoin="round"></path>
                            <path d="M10 21h4"
                                  stroke="currentColor"
                                  stroke-width="1.8"
                                  stroke-linecap="round"></path>
                        </svg>
                        <span class="notification-badge" id="notificationBadge">0</span>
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

    <div class="notification-overlay" id="notificationOverlay" hidden aria-hidden="true"></div>

    <aside class="notification-panel" id="notificationPanel" aria-hidden="true" aria-label="Notifications">
        <div class="notification-panel-header">
            <div class="notification-panel-title">
                <strong>Notifications</strong>
                <span class="notification-panel-count" id="notificationPanelCount">0</span>
            </div>
            <div class="notification-panel-actions">
                <button type="button" class="notification-mark-read" id="notificationMarkRead">Mark all read</button>
                <button type="button" class="notification-close" id="notificationPanelClose" aria-label="Close notifications">×</button>
            </div>
        </div>
        <div class="notification-list" id="notificationList" aria-live="polite">
            <div class="notification-empty">
                <div class="notification-empty-icon">✓</div>
                <strong>No notifications</strong>
                <p>Incoming incidents, assignments, and status updates will appear here.</p>
            </div>
        </div>
    </aside>

    <!-- MP3 alarm and new-notification popup -->
    <video id="smertNotificationAlarm" preload="auto" playsinline
           style="display:none" aria-hidden="true">
        <source src="<?= htmlspecialchars($rootPath . 'assets/sounds/notification.mp3', ENT_QUOTES, 'UTF-8'); ?>" type="audio/mpeg">
    </video>

    <div class="smert-new-notification" id="smertNewNotification"
         role="status" aria-live="assertive" aria-hidden="true">
        <div class="smert-new-notification-icon">!</div>
        <div class="smert-new-notification-body">
            <strong id="smertNewNotificationTitle">New notification</strong>
            <p id="smertNewNotificationMessage">A new update has arrived.</p>
        </div>
        <button type="button" class="smert-new-notification-close"
                id="smertNewNotificationClose" aria-label="Close notification">×</button>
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
    | NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    const notificationButton = document.getElementById('notificationButton');
    const notificationPanel = document.getElementById('notificationPanel');
    const notificationPanelClose = document.getElementById('notificationPanelClose');
    const notificationOverlay = document.getElementById('notificationOverlay');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationPanelCount = document.getElementById('notificationPanelCount');
    const notificationList = document.getElementById('notificationList');
    const notificationMarkRead = document.getElementById('notificationMarkRead');
    const notificationWrapper = document.getElementById('notificationWrapper');

    const notificationEndpoint = <?= json_encode($_SERVER['PHP_SELF'] ?? '', JSON_UNESCAPED_SLASHES); ?>;
    let notificationItems = [];
    let notificationRequestRunning = false;

    const notificationAlarm = document.getElementById('smertNotificationAlarm');
    const newNotificationPopup = document.getElementById('smertNewNotification');
    const newNotificationTitle = document.getElementById('smertNewNotificationTitle');
    const newNotificationMessage = document.getElementById('smertNewNotificationMessage');
    const newNotificationClose = document.getElementById('smertNewNotificationClose');

    let notificationBaselineReady = false;
    let knownNotificationKeys = new Set();
    let notificationAlarmStopTimer = null;
    let notificationPopupTimer = null;
    let notificationAudioUnlocked = false;

    function notificationKey(item) {
        return [
            item.source || '',
            item.id || '',
            item.incident_id || '',
            item.created_at || ''
        ].join(':');
    }

    function stopNotificationAlarm() {
        if (notificationAlarmStopTimer) {
            window.clearTimeout(notificationAlarmStopTimer);
            notificationAlarmStopTimer = null;
        }
        if (notificationAlarm) {
            try {
                notificationAlarm.pause();
                notificationAlarm.currentTime = 0;
            } catch (error) {}
        }
    }

    function hideNewNotificationPopup() {
        if (notificationPopupTimer) {
            window.clearTimeout(notificationPopupTimer);
            notificationPopupTimer = null;
        }
        if (newNotificationPopup) {
            newNotificationPopup.classList.remove('show');
            newNotificationPopup.setAttribute('aria-hidden', 'true');
        }
    }

    function showNewNotificationPopup(item) {
        if (!newNotificationPopup) return;
        if (newNotificationTitle) {
            newNotificationTitle.textContent = item.title || 'New notification';
        }
        if (newNotificationMessage) {
            newNotificationMessage.textContent = item.message || 'A new update has arrived.';
        }
        newNotificationPopup.classList.add('show');
        newNotificationPopup.setAttribute('aria-hidden', 'false');
        if (notificationPopupTimer) window.clearTimeout(notificationPopupTimer);
        notificationPopupTimer = window.setTimeout(hideNewNotificationPopup, 7000);
    }

    function playNotificationAlarm() {
        if (!notificationAlarm) return;
        stopNotificationAlarm();
        try {
            notificationAlarm.currentTime = 0;
            const playPromise = notificationAlarm.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {
                    /* Browser autoplay policy may require one user interaction first. */
                });
            }
            notificationAlarmStopTimer = window.setTimeout(stopNotificationAlarm, 5000);
        } catch (error) {
            stopNotificationAlarm();
        }
    }

    function handleNewNotification(item) {
        showNewNotificationPopup(item);
        playNotificationAlarm();
    }

    /* Unlock media after the user's first interaction; actual alerts remain automatic. */
    function unlockNotificationAudio() {
        if (notificationAudioUnlocked || !notificationAlarm) return;
        notificationAudioUnlocked = true;
        const oldMuted = notificationAlarm.muted;
        notificationAlarm.muted = true;
        const promise = notificationAlarm.play();
        if (promise && typeof promise.then === 'function') {
            promise.then(function () {
                notificationAlarm.pause();
                notificationAlarm.currentTime = 0;
                notificationAlarm.muted = oldMuted;
            }).catch(function () {
                notificationAlarm.muted = oldMuted;
            });
        } else {
            notificationAlarm.pause();
            notificationAlarm.currentTime = 0;
            notificationAlarm.muted = oldMuted;
        }
        document.removeEventListener('pointerdown', unlockNotificationAudio);
        document.removeEventListener('keydown', unlockNotificationAudio);
    }
    document.addEventListener('pointerdown', unlockNotificationAudio, { once: true });
    document.addEventListener('keydown', unlockNotificationAudio, { once: true });

    function escapeNotificationHtml(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function notificationIcon(type) {
        switch (String(type || '').toLowerCase()) {
            case 'assignment': return '↗';
            case 'status': return '↻';
            case 'incident': return '!';
            case 'success': return '✓';
            case 'warning':
            case 'danger': return '!';
            default: return '•';
        }
    }

    function relativeNotificationTime(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';

        const seconds = Math.floor((Date.now() - date.getTime()) / 1000);
        if (seconds < 10) return 'Just now';
        if (seconds < 60) return seconds + 's ago';

        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return minutes + 'm ago';

        const hours = Math.floor(minutes / 60);
        if (hours < 24) return hours + 'h ago';

        const days = Math.floor(hours / 24);
        if (days < 7) return days + 'd ago';

        return date.toLocaleDateString();
    }

    function updateNotificationBadge(unreadCount) {
        const count = Math.max(0, Number(unreadCount || 0));

        if (notificationBadge) {
            notificationBadge.textContent = count > 99 ? '99+' : String(count);
            notificationBadge.classList.toggle('show', count > 0);
        }

        if (notificationPanelCount) {
            notificationPanelCount.textContent = count > 99 ? '99+' : String(count);
        }
    }

    function renderNotificationList() {
        if (!notificationList) return;

        if (!notificationItems.length) {
            notificationList.innerHTML = `
                <div class="notification-empty">
                    <div class="notification-empty-icon">✓</div>
                    <strong>No notifications</strong>
                    <p>Incoming incidents, assignments, and status updates will appear here.</p>
                </div>
            `;
            return;
        }

        notificationList.innerHTML = notificationItems.map(function (item) {
            const type = String(item.type || 'info').toLowerCase().replace(/[^a-z0-9_-]/g, '');
            const unread = item.source === 'notification' && Number(item.is_read || 0) === 0;

            return `
                <article class="notification-item type-${escapeNotificationHtml(type)} ${unread ? 'unread' : ''}">
                    <div class="notification-icon">${escapeNotificationHtml(notificationIcon(type))}</div>
                    <div class="notification-content">
                        <div class="notification-title-row">
                            <h3 class="notification-title">${escapeNotificationHtml(item.title || 'Notification')}</h3>
                            <time class="notification-time">${escapeNotificationHtml(relativeNotificationTime(item.created_at))}</time>
                        </div>
                        <p class="notification-message">${escapeNotificationHtml(item.message || '')}</p>
                    </div>
                </article>
            `;
        }).join('');
    }

    async function loadNotifications() {
        if (!notificationEndpoint || notificationRequestRunning) return;

        notificationRequestRunning = true;

        try {
            const separator = notificationEndpoint.indexOf('?') >= 0 ? '&' : '?';
            const response = await fetch(
                notificationEndpoint + separator + 'smert_notifications=1&_=' + Date.now(),
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Unable to load notifications.');
            }

            const incomingItems = Array.isArray(data.notifications) ? data.notifications : [];

            if (!notificationBaselineReady) {
                knownNotificationKeys = new Set(incomingItems.map(notificationKey));
                notificationBaselineReady = true;
            } else {
                const newestItem = incomingItems.find(function (item) {
                    return !knownNotificationKeys.has(notificationKey(item));
                });
                incomingItems.forEach(function (item) {
                    knownNotificationKeys.add(notificationKey(item));
                });
                if (newestItem) handleNewNotification(newestItem);
            }

            notificationItems = incomingItems;
            updateNotificationBadge(data.unread_count || 0);
            renderNotificationList();
        } catch (error) {
            if (notificationList && !notificationItems.length) {
                notificationList.innerHTML = '<div class="notification-error">Unable to load notifications right now.</div>';
            }
        } finally {
            notificationRequestRunning = false;
        }
    }

    async function markAllNotificationsRead() {
        if (!notificationEndpoint) return;

        try {
            const separator = notificationEndpoint.indexOf('?') >= 0 ? '&' : '?';
            const response = await fetch(
                notificationEndpoint + separator + 'smert_notifications=1&smert_notifications_read=1&_=' + Date.now(),
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'Unable to mark notifications as read.');

            notificationItems = notificationItems.map(function (item) {
                if (item.source === 'notification') item.is_read = 1;
                return item;
            });

            updateNotificationBadge(0);
            renderNotificationList();
        } catch (error) {
            /* Keep current notifications if marking as read fails. */
        }
    }

    function openNotificationPanel() {
        if (!notificationPanel || !notificationButton) return;

        notificationPanel.setAttribute('aria-hidden', 'false');
        notificationButton.setAttribute('aria-expanded', 'true');

        if (notificationOverlay) {
            notificationOverlay.hidden = false;
            notificationOverlay.setAttribute('aria-hidden', 'false');
        }

        loadNotifications();
    }

    function closeNotificationPanel() {
        if (!notificationPanel || !notificationButton) return;

        notificationPanel.setAttribute('aria-hidden', 'true');
        notificationButton.setAttribute('aria-expanded', 'false');

        if (notificationOverlay) {
            notificationOverlay.hidden = true;
            notificationOverlay.setAttribute('aria-hidden', 'true');
        }
    }

    if (notificationButton && notificationPanel) {
        notificationButton.addEventListener('click', function (event) {
            event.stopPropagation();
            stopNotificationAlarm();
            hideNewNotificationPopup();

            if (notificationPanel.getAttribute('aria-hidden') === 'false') {
                closeNotificationPanel();
            } else {
                openNotificationPanel();
            }
        });
    }

    if (notificationPanel) {
        notificationPanel.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    }

    if (notificationPanelClose) {
        notificationPanelClose.addEventListener('click', closeNotificationPanel);
    }

    if (newNotificationClose) {
        newNotificationClose.addEventListener('click', function () {
            stopNotificationAlarm();
            hideNewNotificationPopup();
        });
    }

    if (notificationOverlay) {
        notificationOverlay.addEventListener('click', closeNotificationPanel);
    }

    if (notificationMarkRead) {
        notificationMarkRead.addEventListener('click', markAllNotificationsRead);
    }

    document.addEventListener('click', function (event) {
        if (
            notificationWrapper &&
            !notificationWrapper.contains(event.target) &&
            notificationPanel &&
            !notificationPanel.contains(event.target)
        ) {
            closeNotificationPanel();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeNotificationPanel();
    });

    loadNotifications();
    window.setInterval(loadNotifications, 2000);

});

</script>


<!-- =====================================================
     MAIN CONTENT STARTS AFTER HEADER
====================================================== -->
