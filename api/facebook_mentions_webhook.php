<?php
/**
 * ============================================================
 * SMERT
 * Social Media Emergency Response Tracker
 *
 * FILE:
 * /api/facebook_mentions_webhook.php
 *
 * PURPOSE:
 * - Facebook/Meta Webhook endpoint
 * - Handles GET verification from Meta
 * - Handles POST webhook events
 * - Queues Facebook mention/feed objects
 *
 * IMPORTANT:
 * - NO admin login required
 * - NO session required
 * - Verification happens BEFORE database loading
 * ============================================================
 */

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| BASIC RESPONSE HEADERS
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| LOAD FACEBOOK CONFIG ONLY
|--------------------------------------------------------------------------
|
| We do NOT load the database or authentication system during the
| verification request.
|
*/

require_once __DIR__ . '/../config/facebook.php';

/*
|--------------------------------------------------------------------------
| VERIFY TOKEN
|--------------------------------------------------------------------------
*/

$verifyToken = '';

if (defined('FB_WEBHOOK_VERIFY_TOKEN')) {
    $verifyToken = trim((string) FB_WEBHOOK_VERIFY_TOKEN);
}

/*
|--------------------------------------------------------------------------
| FACEBOOK WEBHOOK VERIFICATION
|--------------------------------------------------------------------------
|
| Meta sends:
|
| hub.mode
| hub.verify_token
| hub.challenge
|
| PHP normally converts dots in query-string variable names to
| underscores, so:
|
| hub.mode          -> $_GET['hub_mode']
| hub.verify_token  -> $_GET['hub_verify_token']
| hub.challenge     -> $_GET['hub_challenge']
|
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $mode = '';

    $token = '';

    $challenge = '';


    /*
    |--------------------------------------------------------------------------
    | GET PARAMETERS
    |--------------------------------------------------------------------------
    */

    if (isset($_GET['hub_mode'])) {
        $mode = trim((string) $_GET['hub_mode']);
    } elseif (isset($_GET['hub.mode'])) {
        $mode = trim((string) $_GET['hub.mode']);
    }


    if (isset($_GET['hub_verify_token'])) {
        $token = trim((string) $_GET['hub_verify_token']);
    } elseif (isset($_GET['hub.verify_token'])) {
        $token = trim((string) $_GET['hub.verify_token']);
    }


    if (isset($_GET['hub_challenge'])) {
        $challenge = (string) $_GET['hub_challenge'];
    } elseif (isset($_GET['hub.challenge'])) {
        $challenge = (string) $_GET['hub.challenge'];
    }


    /*
    |--------------------------------------------------------------------------
    | OPTIONAL DEBUG LOG
    |--------------------------------------------------------------------------
    |
    | Do NOT log the actual verification token.
    |
    */

    error_log(
        'SMERT Facebook Webhook Verification: ' .
        'method=' . ($_SERVER['REQUEST_METHOD'] ?? '') .
        ' mode=' . $mode .
        ' token_received=' . ($token !== '' ? 'YES' : 'NO') .
        ' token_configured=' . ($verifyToken !== '' ? 'YES' : 'NO')
    );


    /*
    |--------------------------------------------------------------------------
    | VALIDATE
    |--------------------------------------------------------------------------
    */

    if (
        $mode === 'subscribe' &&
        $verifyToken !== '' &&
        $token !== '' &&
        hash_equals(
            $verifyToken,
            $token
        )
    ) {

        /*
        |--------------------------------------------------------------------------
        | IMPORTANT:
        | Meta expects the challenge as PLAIN TEXT.
        |--------------------------------------------------------------------------
        */

        http_response_code(200);

        header('Content-Type: text/plain; charset=utf-8');

        echo $challenge;

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | VERIFICATION FAILED
    |--------------------------------------------------------------------------
    */

    http_response_code(403);

    echo json_encode(
        [
            'success' => false,
            'message' => 'Webhook verification failed.',
            'details' => [
                'mode_received' => $mode,
                'token_received' => $token !== '',
                'token_configured' => $verifyToken !== '',
                'hint' => 'Make sure the Meta Verify Token exactly matches FB_WEBHOOK_VERIFY_TOKEN.'
            ]
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_PRETTY_PRINT
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| ONLY POST IS ALLOWED AFTER VERIFICATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    header(
        'Allow: GET, POST'
    );

    echo json_encode(
        [
            'success' => false,
            'message' => 'Method not allowed.'
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| LOAD DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';


/*
|--------------------------------------------------------------------------
| CHECK PDO
|--------------------------------------------------------------------------
*/

if (
    !isset($pdo) ||
    !($pdo instanceof PDO)
) {

    http_response_code(500);

    echo json_encode(
        [
            'success' => false,
            'message' => 'PDO database connection is not available.'
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| PDO SETTINGS
|--------------------------------------------------------------------------
*/

try {

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'success' => false,
            'message' => 'Database initialization failed.'
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| READ RAW FACEBOOK PAYLOAD
|--------------------------------------------------------------------------
*/

$raw = file_get_contents('php://input');

if ($raw === false) {
    $raw = '';
}

/*
|--------------------------------------------------------------------------
| VERIFY META POST SIGNATURE
|--------------------------------------------------------------------------
| The verify token is only for the initial GET handshake. Every POST must
| also carry X-Hub-Signature-256 computed with the Meta App Secret.
| Configure FB_APP_SECRET in config/facebook.php. Fail closed if absent.
*/
$appSecret = defined('FB_APP_SECRET') ? trim((string) FB_APP_SECRET) : '';
$signatureHeader = trim((string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''));

if ($appSecret === '') {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Webhook signature validation is not configured. Add FB_APP_SECRET to config/facebook.php.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!preg_match('/^sha256=[a-f0-9]{64}$/i', $signatureHeader)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid Meta webhook signature header.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$expectedSignature = 'sha256=' . hash_hmac('sha256', $raw, $appSecret);
if (!hash_equals($expectedSignature, strtolower($signatureHeader))) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Meta webhook signature verification failed.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/*
|--------------------------------------------------------------------------
| EMPTY POST PROTECTION
|--------------------------------------------------------------------------
*/

if (trim($raw) === '') {

    http_response_code(400);

    echo json_encode(
        [
            'success' => false,
            'message' => 'Empty webhook payload.'
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| DECODE JSON
|--------------------------------------------------------------------------
*/

$payload = json_decode(
    $raw,
    true
);


/*
|--------------------------------------------------------------------------
| JSON ERROR
|--------------------------------------------------------------------------
*/

if (
    !is_array($payload) ||
    json_last_error() !== JSON_ERROR_NONE
) {

    http_response_code(400);

    echo json_encode(
        [
            'success' => false,
            'message' => 'Invalid JSON webhook payload.',
            'json_error' => json_last_error_msg()
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| QUEUE COUNTER
|--------------------------------------------------------------------------
*/

$queued = 0;

$duplicates = 0;

$ignored = 0;


/*
|--------------------------------------------------------------------------
| PROCESS FACEBOOK ENTRIES
|--------------------------------------------------------------------------
*/

$entries = $payload['entry'] ?? [];

if (!is_array($entries)) {
    $entries = [];
}


/*
|--------------------------------------------------------------------------
| LOOP ENTRIES
|--------------------------------------------------------------------------
*/

foreach ($entries as $entry) {

    if (!is_array($entry)) {
        continue;
    }


    /*
    |--------------------------------------------------------------------------
    | PAGE ID
    |--------------------------------------------------------------------------
    */

    $entryPageId = trim(
        (string) (
            $entry['id']
            ?? ''
        )
    );


    /*
    |--------------------------------------------------------------------------
    | PROCESS CHANGES
    |--------------------------------------------------------------------------
    */

    $changes = $entry['changes'] ?? [];

    if (!is_array($changes)) {
        continue;
    }


    foreach ($changes as $change) {

        if (!is_array($change)) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | FIELD
        |--------------------------------------------------------------------------
        */

        $field = strtolower(
            trim(
                (string) (
                    $change['field']
                    ?? ''
                )
            )
        );


        /*
        |--------------------------------------------------------------------------
        | ACCEPT MENTION / FEED
        |--------------------------------------------------------------------------
        */

        if (
            $field !== 'mention' &&
            $field !== 'feed'
        ) {

            $ignored++;

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | CHANGE VALUE
        |--------------------------------------------------------------------------
        */

        $value = $change['value'] ?? [];

        if (!is_array($value)) {

            $ignored++;

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | FIND FACEBOOK OBJECT ID
        |--------------------------------------------------------------------------
        */

        $facebookObjectId = '';


        $possibleIds = [
            $value['comment_id'] ?? '',
            $value['post_id'] ?? '',
            $value['object_id'] ?? '',
            $value['id'] ?? ''
        ];


        foreach ($possibleIds as $possibleId) {

            $possibleId = trim(
                (string) $possibleId
            );

            if ($possibleId !== '') {

                $facebookObjectId = $possibleId;

                break;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FALLBACK ID
        |--------------------------------------------------------------------------
        */

        if ($facebookObjectId === '') {

            $encodedValue = json_encode(
                $value,
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES
            );

            $facebookObjectId =
                'webhook-' .
                hash(
                    'sha256',
                    (string) $encodedValue
                );
        }


        /*
        |--------------------------------------------------------------------------
        | STORE COMPLETE PAYLOAD
        |--------------------------------------------------------------------------
        */

        $storedPayload = json_encode(
            [
                'page_id' => $entryPageId,
                'field' => $field,
                'value' => $value,
                'received_at' => date('c')
            ],
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );


        /*
        |--------------------------------------------------------------------------
        | INSERT QUEUE
        |--------------------------------------------------------------------------
        */

        try {

            /*
            |--------------------------------------------------------------------------
            | CHECK DUPLICATE
            |--------------------------------------------------------------------------
            */

            $check = $pdo->prepare(
                "
                SELECT id
                FROM facebook_mention_queue
                WHERE facebook_object_id = ?
                LIMIT 1
                "
            );

            $check->execute(
                [
                    $facebookObjectId
                ]
            );


            if ($check->fetch()) {

                $duplicates++;

                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | INSERT
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                "
                INSERT INTO facebook_mention_queue
                (
                    facebook_object_id,
                    webhook_field,
                    payload,
                    created_at
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    NOW()
                )
                "
            );


            $stmt->execute(
                [
                    $facebookObjectId,
                    $field,
                    $storedPayload
                ]
            );


            $queued++;

        } catch (PDOException $e) {

            /*
            |--------------------------------------------------------------------------
            | LOG DATABASE ERROR
            |--------------------------------------------------------------------------
            */

            error_log(
                'SMERT Facebook Webhook Queue Error: ' .
                $e->getMessage()
            );
        }
    }
}


/*
|--------------------------------------------------------------------------
| FACEBOOK EXPECTS QUICK 200 RESPONSE
|--------------------------------------------------------------------------
*/

http_response_code(200);

echo json_encode(
    [
        'success' => true,
        'message' => 'Facebook webhook received successfully.',
        'queued' => $queued,
        'duplicates' => $duplicates,
        'ignored' => $ignored
    ],
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_PRETTY_PRINT
);

exit;