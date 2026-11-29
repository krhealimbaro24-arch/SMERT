<?php
/**
 * SMERT - Facebook Realtime Background Worker
 *
 * FILE:
 *   /facebook_worker.php
 *
 * PURPOSE:
 *   Continuously run the Facebook importer without:
 *     - admin login
 *     - dashboard open
 *     - Fetch button
 *     - page refresh
 *
 * START ON XAMPP / LOCAL PC:
 *   php facebook_worker.php
 *
 * Keep this process running. For a production server, run it through
 * Supervisor/systemd or another process manager.
 *
 * The worker calls /api/facebook_fetch.php locally with the private key.
 */

declare(strict_types=1);

const WORKER_INTERVAL_SECONDS = 15;
const IMPORT_KEY = 'CHANGE_THIS_SMERT_FACEBOOK_IMPORT_KEY_2026';

/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
|
| Change this to your actual SMERT URL.
| Example:
|   http://localhost/smert
|
|--------------------------------------------------------------------------
*/
$baseUrl = getenv('SMERT_BASE_URL') ?: 'http://localhost/smert';

$importUrl = rtrim($baseUrl, '/') . '/api/facebook_fetch.php';

set_time_limit(0);
ignore_user_abort(true);

echo PHP_EOL;
echo "============================================================" . PHP_EOL;
echo " SMERT FACEBOOK REALTIME WORKER" . PHP_EOL;
echo "============================================================" . PHP_EOL;
echo " Import URL : {$importUrl}" . PHP_EOL;
echo " Interval   : " . WORKER_INTERVAL_SECONDS . " seconds" . PHP_EOL;
echo " Login      : NOT REQUIRED" . PHP_EOL;
echo " Dashboard  : NOT REQUIRED" . PHP_EOL;
echo "============================================================" . PHP_EOL;
echo "Worker started. Press Ctrl+C to stop." . PHP_EOL . PHP_EOL;

function runImporter(string $url): void
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 60,
            'ignore_errors' => true,
            'header' =>
                "Accept: application/json\r\n" .
                "X-SMERT-IMPORT-KEY: " . IMPORT_KEY . "\r\n" .
                "User-Agent: SMERT-Realtime-Worker/1.0\r\n"
        ]
    ]);

    $started = microtime(true);

    $response = @file_get_contents($url . '?worker=' . rawurlencode((string)time()), false, $context);

    $elapsed = round(microtime(true) - $started, 2);

    if ($response === false) {
        echo '[' . date('Y-m-d H:i:s') . '] ERROR: Unable to contact importer (' .
            $elapsed . "s)" . PHP_EOL;
        return;
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        echo '[' . date('Y-m-d H:i:s') . '] ERROR: Importer did not return JSON.' . PHP_EOL;
        return;
    }

    if (($data['success'] ?? false) !== true) {
        echo '[' . date('Y-m-d H:i:s') . '] ERROR: ' .
            ($data['message'] ?? 'Facebook importer failed.') . PHP_EOL;
        return;
    }

    echo '[' . date('Y-m-d H:i:s') . '] OK: Facebook=' .
        (int)($data['total_facebook_posts'] ?? 0) .
        ' | imported=' .
        (int)($data['imported'] ?? 0) .
        ' | duplicate=' .
        (int)($data['skipped_duplicates'] ?? 0) .
        ' | non-incident=' .
        (int)($data['skipped_non_incident_posts'] ?? 0) .
        ' | no-barangay=' .
        (int)($data['skipped_no_cantilan_barangay'] ?? 0) .
        ' | failed=' .
        (int)($data['failed'] ?? 0) .
        ' | ' . $elapsed . 's' . PHP_EOL;
}

while (true) {
    runImporter($importUrl);
    sleep(WORKER_INTERVAL_SECONDS);
}
