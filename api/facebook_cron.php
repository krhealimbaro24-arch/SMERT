<?php
declare(strict_types=1);

/**
 * SMERT Facebook importer cron runner
 * Location: /api/cron.php
 *
 * Hostinger CLI example:
 * /usr/bin/php /home/USERNAME/domains/YOUR-DOMAIN/public_html/api/cron.php
 *
 * Optional HTTP execution requires X-SMERT-CRON-KEY or ?key=... .
 * Prefer CLI cron. Never hard-code secrets in this file.
 */

if (defined('SMERT_FACEBOOK_CRON_RUNNER')) {
    http_response_code(409);
    exit;
}
define('SMERT_FACEBOOK_CRON_RUNNER', true);

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../config/facebook.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load config/facebook.php.'], JSON_UNESCAPED_SLASHES);
    exit;
}

$isCli = PHP_SAPI === 'cli';
$configuredKey = defined('SMERT_FACEBOOK_CRON_KEY') ? trim((string) SMERT_FACEBOOK_CRON_KEY) : '';
$providedKey = trim((string)($_SERVER['HTTP_X_SMERT_CRON_KEY'] ?? $_GET['key'] ?? ''));
$isAuthorizedHttp = !$isCli && $configuredKey !== '' && $providedKey !== '' && hash_equals($configuredKey, $providedKey);

if (!$isCli && !$isAuthorizedHttp) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Forbidden. Run with PHP CLI cron or provide the configured cron key.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$lockPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'smert_facebook_import.lock';
$lockHandle = @fopen($lockPath, 'c');
if ($lockHandle === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not open cron lock file.'], JSON_UNESCAPED_SLASHES);
    exit;
}
if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
    http_response_code(200);
    echo json_encode(['success' => true, 'skipped' => true, 'message' => 'Another Facebook import is already running.'], JSON_UNESCAPED_SLASHES);
    fclose($lockHandle);
    exit;
}

// Release lock even if the importer exits or throws.
register_shutdown_function(static function () use ($lockHandle): void {
    if (is_resource($lockHandle)) {
        @flock($lockHandle, LOCK_UN);
        @fclose($lockHandle);
    }
});

try {
    // facebook_fetch.php intentionally emits the detailed JSON importer report.
    require __DIR__ . '/facebook_fetch.php';
} catch (Throwable $e) {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'SMERT Facebook importer threw an exception.',
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}
