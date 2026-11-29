<?php
require_once __DIR__ . '/config/database.php';
$db = get_db();

// Counts
$incidents = $db->query("
    SELECT COUNT(*) FROM incidents 
    WHERE status NOT IN ('resolved','completed','closed','cancelled')
")->fetchColumn();

$responders = $db->query("
    SELECT COUNT(*) FROM users 
    WHERE role='responder' AND status='active'
")->fetchColumn();

$reports = $db->query("
    SELECT COUNT(*) FROM facebook_posts 
    WHERE detected = 1
")->fetchColumn();

// Latest incidents
$stmt = $db->query("
    SELECT id, title, priority, status, created_at 
    FROM incidents 
    ORDER BY created_at DESC 
    LIMIT 5
");

$latest = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'incidents' => $incidents,
    'responders' => $responders,
    'reports' => $reports,
    'latest' => $latest
]);