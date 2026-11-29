<?php
/**
 * Temporary/admin-only email configuration status and test endpoint.
 * Delete this file after testing, or protect it with your existing admin auth.
 */
if (PHP_SAPI !== 'cli') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (strtolower((string)($_SESSION['role'] ?? '')) !== 'admin') {
        http_response_code(403);
        exit('Forbidden. Sign in as a SMERT administrator.');
    }
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/email_notifications.php';

header('Content-Type: text/plain; charset=utf-8');

echo "SMERT EMAIL ALERT STATUS\n";
echo "========================\n";
echo 'PHP version: ' . PHP_VERSION . "\n";
echo 'PHP SAPI: ' . PHP_SAPI . "\n";
echo 'Email enabled: ' . ((defined('SMERT_EMAIL_ENABLED') && SMERT_EMAIL_ENABLED) ? 'TRUE' : 'FALSE') . "\n";
echo 'SMTP host configured: ' . ((defined('SMERT_SMTP_HOST') && strpos(SMERT_SMTP_HOST, 'your-domain.com') === false && SMERT_SMTP_HOST !== '') ? 'TRUE' : 'FALSE - replace placeholder') . "\n";
echo 'SMTP username configured: ' . ((defined('SMERT_SMTP_USERNAME') && strpos(SMERT_SMTP_USERNAME, 'your-domain.com') === false && SMERT_SMTP_USERNAME !== '') ? 'TRUE' : 'FALSE - replace placeholder') . "\n";
echo 'SMTP password configured: ' . ((defined('SMERT_SMTP_PASSWORD') && SMERT_SMTP_PASSWORD !== '' && SMERT_SMTP_PASSWORD !== 'PUT_YOUR_MAILBOX_PASSWORD_HERE') ? 'TRUE' : 'FALSE - replace placeholder') . "\n";
$src = rtrim(SMERT_PHPMAILER_SRC, '/\\');
echo 'PHPMailer files: ' . ((is_file($src . '/PHPMailer.php') && is_file($src . '/SMTP.php') && is_file($src . '/Exception.php')) ? 'FOUND' : 'MISSING') . "\n";
echo 'Log file: ' . __DIR__ . '/../logs/email_alerts.log' . "\n";
echo "\nThis is a configuration check only. It does NOT prove an email can be delivered.\n";
echo "To perform a real test, run this file with ?send_test=RESPONDER_USER_ID while logged in as admin.\n";

if (isset($_GET['send_test']) && ctype_digit((string)$_GET['send_test'])) {
    $responderId = (int)$_GET['send_test'];
    try {
        $q = $pdo->prepare("SELECT id FROM incidents ORDER BY id DESC LIMIT 1");
        $q->execute();
        $incidentId = (int)$q->fetchColumn();
        if (!$incidentId) {
            echo "\nTEST RESULT: FALSE - no incident exists in the database.\n";
            exit;
        }
        $result = smertSendAssignmentEmail($pdo, $incidentId, $responderId);
        echo "\nTEST RESULT: " . (!empty($result['sent']) ? 'TRUE - SMTP accepted message' : 'FALSE - not sent') . "\n";
        echo 'Status: ' . $result['status'] . "\n";
        echo 'Message: ' . $result['message'] . "\n";
    } catch (Exception $e) {
        echo "\nTEST RESULT: FALSE\nError: " . $e->getMessage() . "\n";
    }
}
