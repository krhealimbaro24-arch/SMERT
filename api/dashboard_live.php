<?php
/**
 * SMERT
 * /api/dashboard_live.php
 *
 * Returns only the information needed by the already-authenticated
 * administrator dashboard. It does NOT fetch Facebook.
 *
 * No page reload is performed.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (
    !isset($_SESSION['user_id']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Admin access required.'
    ]);
    exit;
}

require_once __DIR__ . '/../config/database.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'PDO database connection is not available.'
    ]);
    exit;
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function liveCount(PDO $pdo, string $sql): int
{
    try {
        $stmt = $pdo->query($sql);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    } catch (Throwable $e) {
        error_log('SMERT live count error: ' . $e->getMessage());
        return 0;
    }
}

function liveRows(PDO $pdo, string $sql): array
{
    try {
        return $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {
        error_log('SMERT live rows error: ' . $e->getMessage());
        return [];
    }
}

$stats = [
    'totalIncidents' => liveCount($pdo,
        "SELECT COUNT(*) AS total FROM incidents"),

    'pendingIncidents' => liveCount($pdo,
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE LOWER(status) IN ('pending','reported','new')"),

    'activeIncidents' => liveCount($pdo,
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE LOWER(status) IN ('assigned','responding','in_progress','ongoing')"),

    'resolvedIncidents' => liveCount($pdo,
        "SELECT COUNT(*) AS total
         FROM incidents
         WHERE LOWER(status) IN ('resolved','completed','closed')"),

    'totalResponders' => liveCount($pdo,
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(role) = 'responder'")
];

$recentIncidents = liveRows(
    $pdo,
    "SELECT
        id,
        title,
        location,
        status,
        created_at,
        source
     FROM incidents
     ORDER BY created_at DESC
     LIMIT 8"
);

try {
    $notifications = liveRows(
        $pdo,
        "SELECT *
         FROM notifications
         ORDER BY created_at DESC
         LIMIT 5"
    );
} catch (Throwable $e) {
    $notifications = [];
}

echo json_encode([
    'success' => true,
    'server_time' => date('Y-m-d H:i:s'),
    'stats' => $stats,
    'recent_incidents' => $recentIncidents,
    'notifications' => $notifications
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
