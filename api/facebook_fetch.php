<?php

/*
|--------------------------------------------------------------------------
| JSON-SAFE ERROR PROTECTION
|--------------------------------------------------------------------------
| This endpoint is called through fetch(). Any PHP warning/fatal error
| must become JSON instead of HTML beginning with "<br />".
|--------------------------------------------------------------------------
*/

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function smertJsonErrorResponse(string $message, int $status = 500, array $extra = []): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode(array_merge([
        'success' => false,
        'message' => $message
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

set_exception_handler(function (Throwable $e): void {
    error_log('SMERT Facebook fetch uncaught exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    smertJsonErrorResponse('SMERT Facebook fetch encountered an uncaught server error.', 500, [
        'hint' => 'Check the PHP error log for the exact server-side details.'
    ]);
});

register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        error_log('SMERT Facebook fetch fatal error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
        smertJsonErrorResponse('SMERT Facebook fetch failed because of a PHP fatal error.', 500, [
            'hint' => 'Check the PHP error log for the exact server-side details.'
        ]);
    }
});

/**
 * SMERT
 * Social Media Emergency Response Tracker
 *
 * File:
 * /api/facebook_fetch.php
 *
 * PURPOSE:
 * - Fetch Facebook posts
 * - ONLY import posts containing incident/emergency keywords
 * - Automatically classify incident
 * - Automatically assign responder
 *
 * ASSIGNMENT:
 *
 * FIRE / SMOKE / EXPLOSION
 *      -> BFP
 *
 * CRIME / THEFT / ROBBERY / ASSAULT
 *      -> PNP
 *
 * FLOOD / TYPHOON / LANDSLIDE / EARTHQUAKE /
 * DISASTER / MEDICAL / EVACUATION
 *      -> MDRRMO
 */

date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| LOAD DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';

/* Optional responder email alerts for automatic assignments. */
if (is_file(__DIR__ . '/email_notifications.php')) {
    require_once __DIR__ . '/email_notifications.php';
}

/*
|--------------------------------------------------------------------------
| LOAD FACEBOOK API
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/facebook.php';

if (!function_exists('facebookGetPosts')) {
    smertJsonErrorResponse('facebook.php was loaded, but facebookGetPosts() is not defined. Check the Facebook API helper file.', 500);
    exit;
}

/*
|--------------------------------------------------------------------------
| JSON HEADER
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| SERVER-SIDE EXECUTION ACCESS
|--------------------------------------------------------------------------
|
| This importer must also work when no administrator is logged in.
| CLI execution is always allowed (Hostinger cron / PHP CLI).
| HTTP execution is allowed only for an admin session OR a private
| X-SMERT-CRON-KEY header matching SMERT_FACEBOOK_CRON_KEY.
|
| Define SMERT_FACEBOOK_CRON_KEY in config/facebook.php.
| Never put the key in public JavaScript.
|--------------------------------------------------------------------------
*/

$isCli = (PHP_SAPI === 'cli');
$isAdmin = (isset($_SESSION['user_id']) && strtolower((string)($_SESSION['role'] ?? '')) === 'admin');
$cronKey = defined('SMERT_FACEBOOK_CRON_KEY') ? trim((string) SMERT_FACEBOOK_CRON_KEY) : '';
$providedCronKey = trim((string)($_SERVER['HTTP_X_SMERT_CRON_KEY'] ?? ''));
$isCronRequest = ($cronKey !== '' && $providedCronKey !== '' && hash_equals($cronKey, $providedCronKey));

$isInternalCronRunner = defined('SMERT_FACEBOOK_CRON_RUNNER')
    && SMERT_FACEBOOK_CRON_RUNNER === true;

if (!$isCli && !$isAdmin && !$isCronRequest && !$isInternalCronRunner) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Automatic Facebook fetch is protected. Use Hostinger Cron, an admin session, or the configured SMERT cron key.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/*
|--------------------------------------------------------------------------
| CHECK PDO CONNECTION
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
        JSON_PRETTY_PRINT |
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

$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

$pdo->setAttribute(
    PDO::ATTR_DEFAULT_FETCH_MODE,
    PDO::FETCH_ASSOC
);

// Keep PHP timestamps and MySQL NOW() aligned with Philippine local time.
try {
    $pdo->exec("SET time_zone = '+08:00'");
} catch (Throwable $timezoneError) {
    error_log('SMERT could not set MySQL session timezone: ' . $timezoneError->getMessage());
}

/**
 * Write a system-generated Facebook importer event to the existing audit_logs table.
 * This is safe for both browser/admin runs and Hostinger CLI cron runs.
 */
function smertWriteFetchAuditLog(PDO $pdo, string $action, string $description, ?int $recordId = null): void
{
    try {
        $sessionUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        $userId = $sessionUserId > 0 ? $sessionUserId : null;
        $ipAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ipAddress === '') {
            $ipAddress = 'CLI / CRON';
        }
        $userAgent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($userAgent === '') {
            $userAgent = 'SMERT Facebook Importer';
        }

        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs
                (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $userId,
            $action,
            'incidents',
            $recordId,
            $description,
            $ipAddress,
            $userAgent
        ]);
    } catch (Throwable $auditError) {
        // Audit failure must never prevent an emergency from being imported.
        error_log('SMERT Facebook importer audit write failed: ' . $auditError->getMessage());
    }
}

/** Return a readable responder name for audit descriptions. */
function smertFetchResponderName(PDO $pdo, ?int $responderId): string
{
    if (!$responderId) {
        return 'Unassigned';
    }
    try {
        $stmt = $pdo->prepare('SELECT full_name, name, username FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$responderId]);
        $person = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$person) {
            return 'Responder ID: ' . $responderId;
        }
        return trim((string) ($person['full_name'] ?: ($person['name'] ?: ($person['username'] ?: 'Responder ID: ' . $responderId))));
    } catch (Throwable $e) {
        return 'Responder ID: ' . $responderId;
    }
}

// Validate the core table before contacting Facebook. This prevents opaque
// failures later in the importer when the wrong database is configured.
try {
    $pdo->query('SELECT id FROM incidents LIMIT 0');
    $pdo->query('SELECT id FROM users LIMIT 0');
} catch (Throwable $e) {
    error_log('SMERT Facebook fetch database schema error: ' . $e->getMessage());
    smertJsonErrorResponse('Database connection succeeded, but the required incidents/users tables are missing or inaccessible.', 500, [
        'error' => $e->getMessage()
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| INCIDENT MERGE SUPPORT
|--------------------------------------------------------------------------
| Multiple Facebook posts describing the same emergency are linked to one
| incident when category, Cantilan barangay, and at least one exact detected
| emergency keyword match within this time window.
*/
if (!defined('SMERT_INCIDENT_MERGE_WINDOW_MINUTES')) {
    define('SMERT_INCIDENT_MERGE_WINDOW_MINUTES', 60);
}

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS incident_sources (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            incident_id INT NOT NULL,
            facebook_post_id VARCHAR(191) NOT NULL,
            facebook_post_url TEXT NULL,
            source VARCHAR(50) NULL,
            post_created_at DATETIME NULL,
            message LONGTEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_incident_sources_facebook_post (facebook_post_id),
            KEY idx_incident_sources_incident (incident_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $mergeTableError) {
    error_log('SMERT incident_sources table setup failed: ' . $mergeTableError->getMessage());
    smertJsonErrorResponse('Could not prepare the incident merge source table. Check database permissions.', 500);
    exit;
}

/** Convert stored hashtag keywords into comparable normalized keyword tokens. */
function smertKeywordTokens(string $value): array
{
    $value = normalizeIncidentText($value);
    preg_match_all('/#([\\p{L}\\p{N}]+)/u', $value, $matches);
    $tokens = array_values(array_unique(array_filter(array_map('trim', $matches[1] ?? []))));
    sort($tokens);
    return $tokens;
}

/**
 * Convert English, Filipino/Tagalog, and Bisaya/Cebuano emergency words
 * into shared event concepts. This lets #fire and #sunog match even though
 * the original Facebook posts use different languages.
 *
 * Keep the groups event-specific: generic words such as "help", "danger",
 * "emergency", or "please" are deliberately NOT merge keys.
 */
function smertCanonicalEmergencyToken(string $token): string
{
    $token = function_exists('mb_strtolower')
        ? trim(mb_strtolower($token, 'UTF-8'))
        : trim(strtolower($token));
    $token = preg_replace('/[^\p{L}\p{N}]/u', '', $token) ?? $token;
    if ($token === '') {
        return '';
    }

    $groups = [
        'fire' => ['fire', 'fires', 'sunog', 'nasunog', 'kasunog', 'kalayo', 'siga', 'sunogkaron', 'sunogkaroon'],
        'smoke' => ['smoke', 'smokes', 'usok', 'aso'],
        'explosion' => ['explosion', 'exploded', 'blast', 'pagsabog', 'buto', 'mobuto'],
        'flood' => ['flood', 'flooding', 'flooded', 'baha', 'pagbaha', 'nabaha', 'bahakaron', 'lunop', 'nalunop'],
        'typhoon' => ['typhoon', 'storm', 'bagyo', 'unos', 'habagat', 'amihan'],
        'heavy_rain' => ['heavyrain', 'rainstorm', 'ulan', 'kusogulan', 'kusogngaulan', 'pagulan'],
        'landslide' => ['landslide', 'mudslide', 'pagguho', 'guho', 'nahugno', 'pagkahugno'],
        'earthquake' => ['earthquake', 'quake', 'linog', 'paglinog', 'nilanog'],
        'accident' => ['accident', 'crash', 'collision', 'aksidente', 'disgrasya', 'bangga', 'nabangg'],
        'drowning' => ['drowning', 'drowned', 'nalumos', 'pagkalumos', 'lunod'],
        'medical' => ['medical', 'injured', 'injury', 'sick', 'emergencycase', 'nasamdan', 'samad', 'masakit', 'nasakit', 'ospital'],
        'evacuation' => ['evacuation', 'evacuate', 'evacuated', 'likas', 'paglikas', 'balhin', 'pagbalhin'],
        'rescue' => ['rescue', 'rescued', 'rescuing', 'sagip', 'pagsagip', 'luwas', 'pagluwas'],
        'crime' => ['crime', 'criminal', 'krimen', 'kriminal'],
        'theft' => ['theft', 'steal', 'stolen', 'robbery', 'robbed', 'nakaw', 'pagnanakaw', 'kawat', 'gikawat', 'kawatan'],
        'assault' => ['assault', 'attacked', 'attack', 'sinaktan', 'gibunal', 'gikulata', 'panakit'],
    ];

    foreach ($groups as $canonical => $variants) {
        foreach ($variants as $variant) {
            // Match exact words and common social-media compounds such as
            // "sunogkaron" or "bahasa..." without matching unrelated words.
            if ($token === $variant || (strlen($variant) >= 4 && str_starts_with($token, $variant))) {
                return $canonical;
            }
        }
    }

    return $token;
}

/**
 * Return true when two posts describe the same emergency concept, even if
 * their detected keywords are written in different supported languages.
 */
function smertHasSharedEmergencyKeyword(string $a, string $b): bool
{
    $aTokens = array_values(array_unique(array_filter(array_map('smertCanonicalEmergencyToken', smertKeywordTokens($a)))));
    $bTokens = array_values(array_unique(array_filter(array_map('smertCanonicalEmergencyToken', smertKeywordTokens($b)))));
    return !empty(array_intersect($aTokens, $bTokens));
}

/** Merge keyword tags without losing previously detected keywords. */
function smertMergeEmergencyKeywords(string $old, string $new): string
{
    $tokens = array_values(array_unique(array_merge(
        smertKeywordTokens($old),
        smertKeywordTokens($new)
    )));
    sort($tokens);
    return implode(' ', array_map(static function ($word) {
        return '#' . $word;
    }, $tokens));
}

/*
|--------------------------------------------------------------------------
| CLASSIFY INCIDENT
|--------------------------------------------------------------------------
|
| Returns:
|
| is_incident
| agency
| category
| priority
| matched_keywords
|
|--------------------------------------------------------------------------
*/

function normalizeIncidentText(string $message): string
{
    $text = trim($message);

    if ($text === '') {
        return '';
    }

    // Normalize common Facebook punctuation/spacing without removing Bisaya/Tagalog letters.
    $text = str_replace(
        [
            "\xC2\xA0",
            "–",
            "—",
            "−",
            "_",
            "\r",
            "\n",
            "\t"
        ],
        [
            " ",
            "-",
            "-",
            "-",
            " ",
            " ",
            " ",
            " "
        ],
        $text
    );

    // Collapse repeated whitespace.
    $text = preg_replace('/\\s+/u', ' ', $text) ?? $text;

    // Lowercase using UTF-8 so Filipino words remain matchable.
    return function_exists('mb_strtolower')
        ? mb_strtolower(trim($text), 'UTF-8')
        : strtolower(trim($text));
}

/*
|--------------------------------------------------------------------------
| EXPANDED FILIPINO LANGUAGE KEYWORD SUPPORT
|--------------------------------------------------------------------------
|
| The keyword arrays above include English, Bisaya/Cebuano, and Tagalog
| expressions commonly seen in Facebook emergency reports. Matching remains
| case-insensitive and uses word boundaries, while multi-word phrases are
| matched as complete phrases.
|
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| SOCIAL-MEDIA SPELLING ALIASES
|--------------------------------------------------------------------------
|
| Facebook posts frequently omit punctuation or use shortened Filipino
| spellings. These aliases are appended to the message before classification.
|
*/
function expandSocialMediaAliases(string $message): string
{
    $text = normalizeIncidentText($message);

    if ($text === '') {
        return '';
    }

    $aliases = [
        'brgy' => 'barangay',
        'bgry' => 'barangay',
        'brgy.' => 'barangay',
        'blk' => 'block',
        'st.' => 'street',
        'emerg' => 'emergency',
        'respo' => 'response',
        'med' => 'medical',
        'acc' => 'accident',
        'veh' => 'vehicle',
        'w/ ' => 'with ',
        'w/o ' => 'without ',
        'pls ' => 'please ',
        'plz ' => 'please ',
        'pahelp' => 'please help',
        'tabangpls' => 'tabang please',
        'tabangplz' => 'tabang please',
        'helppls' => 'help please',
        'helpplz' => 'help please'
    ];

    foreach ($aliases as $from => $to) {
        $text = preg_replace(
            '/(?<![\p{L}\p{N}])' . preg_quote($from, '/') . '(?![\p{L}\p{N}])/iu',
            $to,
            $text
        ) ?? $text;
    }

    return trim($text);
}

function formatEmergencyKeywords(array $keywords): string
{
    $formatted = [];

    foreach ($keywords as $keyword) {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            continue;
        }

        // Convert detected phrases into readable, valid-style hashtags.
        // Example: "house fire" -> "#housefire"
        $tag = preg_replace('/[^\p{L}\p{N}]+/u', '', $keyword) ?? '';
        $tag = trim($tag);

        if ($tag === '') {
            continue;
        }

        $formatted[] = '#' . $tag;
    }

    return implode(' ', array_values(array_unique($formatted)));
}

function classifyIncident(string $message): array
{
    $text = expandSocialMediaAliases($message);

    /*
    |--------------------------------------------------------------------------
    | BFP KEYWORDS
    |--------------------------------------------------------------------------
    */

        // English + Bisaya/Cebuano + Tagalog fire, smoke, explosion, and burning terms.
    $bfpKeywords = [
        'fire',
        'house fire',
        'building fire',
        'residential fire',
        'commercial fire',
        'burning',
        'burning house',
        'smoke',
        'thick smoke',
        'flames',
        'flame',
        'blaze',
        'burned',
        'burnt',
        'explosion',
        'exploded',
        'gas explosion',
        'gas leak',
        'electrical fire',
        'kitchen fire',
        'forest fire',
        'wildfire',
        'nasunog',
        'nasunogan',
        'sunog',
        'nagsunog',
        'nagsunog og balay',
        'nasunog ang balay',
        'nasunog ang panimalay',
        'nasunog ang tindahan',
        'nasunog ang eskwelahan',
        'nasunog ang sakyanan',
        'nasunog ang motor',
        'nasunog ang kusina',
        'nasunog ang building',
        'nasunog ang establisemento',
        'nasunog ang bodega',
        'nasunog ang merkado',
        'nasunog ang opisina',
        'nasunog ang simbahan',
        'nasunog ang kapilya',
        'nasunog ang garahe',
        'nasunog ang uma',
        'nasunog ang tanom',
        'kalayo',
        'dako nga kalayo',
        'kusog nga kalayo',
        'kalayo sa balay',
        'kalayo sa panimalay',
        'kalayo sa tindahan',
        'kalayo sa merkado',
        'kalayo sa bodega',
        'kalayo sa kusina',
        'kalayo sa sakyanan',
        'kalayo sa motor',
        'kalayo sa building',
        'nagkalayo',
        'nagdilaab',
        'nagdilaab ang balay',
        'nag siga',
        'nagsiga',
        'siga sa balay',
        'aso',
        'daghang aso',
        'baga nga aso',
        'itom nga aso',
        'puti nga aso',
        'aso gikan sa balay',
        'aso gikan sa building',
        'aso gikan sa sakyanan',
        'naghugaw og aso',
        'nangasunog',
        'nasunog nga balay',
        'nasunog nga sakyanan',
        'sunog sa balay',
        'sunog sa panimalay',
        'sunog sa tindahan',
        'sunog sa eskwelahan',
        'sunog sa merkado',
        'sunog sa bodega',
        'sunog sa opisina',
        'sunog sa simbahan',
        'sunog sa kapilya',
        'sunog sa garahe',
        'sunog sa kusina',
        'sunog sa building',
        'sunog sa establisemento',
        'sunog sa sakyanan',
        'sunog sa motor',
        'nasunog tungod sa kuryente',
        'short circuit',
        'nag short circuit',
        'nag spark',
        'nag spark ang kuryente',
        'spark sa poste',
        'spark sa linya',
        'naputol nga wire',
        'nabuak nga wire',
        'nagtuyok ang wire',
        'nagdilaab ang wire',
        'sunog sa poste',
        'sunog sa transformer',
        'nag explode ang tangke',
        'nabuak ang tangke',
        'nabuak ang gasul',
        'gasul leak',
        'tagas gas',
        'tagas sa gasul',
        'bahong gas',
        'bahò ug gas',
        'singaw sa gas',
        'gasul explosion',
        'pumutok ang gasul',
        'gipabuto ang gasul',
        'nakaamoy og gas',
        'amoy gas',
        'nagsiga ang gasul',
        'kalayo sa gasul',
        'exploding',
        'blast',
        'kusog nga pagbuto',
        'dako nga pagbuto',
        'pagbuto',
        'pabuto nga aksidente',
        'nagdilaab nga sakyanan',
        'nasunog nga jeep',
        'nasunog nga bus',
        'nasunog nga tricycle',
        'nasunog nga multicab',
        'nasunog nga truck',
        'nasunog nga van',
        'sunog sa terminal',
        'sunog sa pantalan',
        'sunog sa pier',
        'sunog sa bukid',
        'grass fire',
        'brush fire',
        'bush fire',
        'burning grass',
        'nasunog ang sagbot',
        'nasunog ang lasang',
        'nasunog ang umahan',
        'nasunog ang bukid',
        'nagdilaab ang bukid',
        'kalayo sa bukid',
        'kalayo sa lasang',
        'nagsunog og basura',
        'nasunog ang basura',
        'nasunog ang basurahan',
        'burning garbage',
        'burning trash',
        'nasunog nga basura',
        'nagsiga ang basura',
        'sunog sa basura',
        'sunog sa dump site',
        'nagsunog og dahon',
        'nasunog ang dahon',
        'nagsunog og plastik',
        'nasunog ang plastik',
        'nasunog ang electrical line',
        'electrical spark',
        'electrical accident',
        'naglupad ang spark',
        'nangapoy',
        'nasunog tanan',
        'nangasunog tanan',
        'gisunog',
        'gisunog ang balay',
        'gisunog ang tindahan',
        'ginasunog',
        'ginasunog ang balay',
        'nagsunog sa balay',
        'nagsunog sa tindahan',
        'nagsunog og sakyanan',
        'sinunog',
        'sinunog nga balay',
        'sunog karon',
        'naay sunog',
        'naa\'y sunog',
        'may sunog',
        'may apoy',
        'apoy',
        'malaking apoy',
        'matinding apoy',
        'nasusunog',
        'nasunugan',
        'nasunugan ng bahay',
        'nasunugan ng tindahan',
        'nasunugan ng sasakyan',
        'nasunugan ang bahay',
        'nasunugan ang paaralan',
        'nasunugan ang gusali',
        'nasunugan ang tindahan',
        'nasunugan ang bodega',
        'nasunugan ang palengke',
        'nasunugan ang opisina',
        'nasunugan ang simbahan',
        'nasunugan ang kusina',
        'nasunog ang bahay',
        'nasunog ang gusali',
        'nasunog ang sasakyan',
        'nasunog ang paaralan',
        'nasunog ang palengke',
        'nasusunog ang bahay',
        'nasusunog ang gusali',
        'nasusunog ang tindahan',
        'nasusunog ang sasakyan',
        'nasusunog ang paaralan',
        'nasusunog ang bodega',
        'nasusunog ang palengke',
        'nasusunog ang kusina',
        'nag-aapoy',
        'umaapoy',
        'umaapoy ang bahay',
        'umaapoy ang gusali',
        'umaapoy ang sasakyan',
        'umaapoy ang tindahan',
        'makapal na usok',
        'makapal ang usok',
        'maraming usok',
        'may usok',
        'may apoy sa bahay',
        'may apoy sa gusali',
        'may apoy sa sasakyan',
        'amoy sunog',
        'amoy nasusunog',
        'naamoy ang usok',
        'sumusunog',
        'sinusunog',
        'sinunog ang bahay',
        'sinunog ang tindahan',
        'sinunog ang sasakyan',
        'sunog sa bahay',
        'sunog sa gusali',
        'sunog sa paaralan',
        'sunog sa ospital',
        'sunog sa barangay hall',
        'sunog sa munisipyo',
        'sunog sa palengke',
        'sunog sa jeep',
        'sunog sa tricycle',
        'sunog sa truck',
        'sunog sa van',
        'sunog sa bus',
        'sunog sa kable',
        'sunog sa linya ng kuryente',
        'pumutok ang transformer',
        'sumabog ang transformer',
        'sumabog ang gasul',
        'sumabog ang tangke',
        'pagsabog',
        'sumabog',
        'sumasabog',
        'nagkaroon ng pagsabog',
        'may pagsabog',
        'may explosion',
        'may blast',
        'nasusunog ngayon',
        'sunog ngayon',
        'naay nagdilaab',
        'naay nagasiga',
        'naay kalayo',
        'naay aso',
        'naay baga nga aso'
    ];

    /*
    |--------------------------------------------------------------------------
    | PNP KEYWORDS
    |--------------------------------------------------------------------------
    */

        // English + Bisaya/Cebuano + Tagalog crime, theft, violence, weapon, and police terms.
    $pnpKeywords = [
        'crime',
        'criminal',
        'theft',
        'stolen',
        'stealing',
        'robbery',
        'robbed',
        'robber',
        'hold up',
        'hold-up',
        'holdup',
        'burglary',
        'break in',
        'break-in',
        'breaking in',
        'assault',
        'attacked',
        'attack',
        'violence',
        'violent',
        'fight',
        'fighting',
        'shooting',
        'shot',
        'gun',
        'guns',
        'weapon',
        'weapons',
        'murder',
        'murdered',
        'killed',
        'kill',
        'kidnap',
        'kidnapping',
        'kidnapped',
        'threat',
        'threatening',
        'suspect',
        'police',
        'snatching',
        'snatched',
        'homicide',
        'nakawat',
        'nakaw',
        'nangawat',
        'nangawat og',
        'gikawat',
        'gikawatan',
        'gikawat ang',
        'gitulis',
        'gitulis ang',
        'tulis',
        'tulisan',
        'nagtulis',
        'nangholdap',
        'holdap',
        'holdaper',
        'na holdap',
        'gi-holdap',
        'gi holdap',
        'pangawat',
        'pangawat og',
        'panglaba',
        'kawat',
        'kawatan',
        'kawatanan',
        'nanakaw',
        'nanakawan',
        'nanakaw ang',
        'na snatch',
        'snatcher',
        'gi-snatch',
        'gisnatch',
        'ginasnatch',
        'gikuhaan og cellphone',
        'gikuhaan og kwarta',
        'gikuhaan og bag',
        'gikuhaan og pitaka',
        'gikuhaan og motor',
        'gikuhaan og sakyanan',
        'nawala ang cellphone',
        'nawala ang pitaka',
        'nawala ang kwarta',
        'nawala ang motor',
        'nawala ang sakyanan',
        'gikawatan ang balay',
        'gikawatan ang tindahan',
        'gikawatan ang opisina',
        'gikawatan ang kwarto',
        'gikawatan sa gabii',
        'nisulod og balay',
        'nisulod sa balay',
        'nisulod ang kawatan',
        'kawatan sa balay',
        'kawatan sa tindahan',
        'gi-break in',
        'gibreak in',
        'gi break-in',
        'gibuak ang pultahan',
        'gibuak ang bintana',
        'gibungkag ang kandado',
        'gipangbuak ang pultahan',
        'pwersahang pagsulod',
        'pinugos nga pagsulod',
        'pangawat sa motor',
        'pangawat sa sakyanan',
        'carnap',
        'carnapping',
        'motorcycle theft',
        'motor nga gikawat',
        'motor gikawat',
        'sakyanan gikawat',
        'kotse gikawat',
        'jeep gikawat',
        'tricycle gikawat',
        'pagpangawat',
        'krimen',
        'krimen sa barangay',
        'krimen karon',
        'naay krimen',
        'may krimen',
        'may nangyari na krimen',
        'gubot',
        'kasamok',
        'nag-away',
        'away',
        'nagbunal',
        'gibunalan',
        'gikulata',
        'kulata',
        'pangulata',
        'gikulata ang',
        'gibunalan ang',
        'gipusil',
        'pusil',
        'pamusil',
        'pamamaril',
        'namamaril',
        'may pamamaril',
        'naay pamusil',
        'gipusil ang',
        'gipusil nga tawo',
        'naigo sa bala',
        'naigo og bala',
        'bala',
        'mga bala',
        'pistol',
        'revolver',
        'rifle',
        'shotgun',
        'baril',
        'armas',
        'hinagiban',
        'sundang',
        'kutsilyo',
        'itak',
        'espada',
        'hulga',
        'gihulga',
        'gihulga sa',
        'naghulga',
        'nagpanghulga',
        'hulga sa kinabuhi',
        'hulga sa pamilya',
        'death threat',
        'intimidation',
        'gihadlok',
        'gihadlok ang',
        'nahadlok tungod sa hulga',
        'giatake',
        'giatake ang',
        'physical assault',
        'sexual assault',
        'rape',
        'gi-rape',
        'gireyp',
        'panggahasa',
        'ginalaw',
        'panglugos',
        'giabuso',
        'abuso',
        'domestic violence',
        'kabudhian',
        'panagbangi',
        'panagbunal',
        'panag-away',
        'gubot sa dalan',
        'gubot sa tindahan',
        'gubot sa bar',
        'gubot sa balay',
        'gubot sa pamilya',
        'gubot sa barangay',
        'riot',
        'rally violence',
        'gang',
        'gang fight',
        'gang war',
        'suntukan',
        'sinumbagay',
        'nagpinusilay',
        'pinusilay',
        'barilan',
        'namusil',
        'nagsuntukan',
        'nagsinumbagay',
        'nagkagubot',
        'gikidnap',
        'pagkidnap',
        'pangidnap',
        'gi-hostage',
        'hostage',
        'hostage situation',
        'gihostage',
        'gihikawan og kagawasan',
        'missing person',
        'nawawala',
        'nawala nga tawo',
        'nawala ang tawo',
        'missing',
        'wala pa mouli',
        'wala pa umuli',
        'dili makita',
        'di makita',
        'di na makita',
        'wala na makita',
        'nawala nga bata',
        'nawalang bata',
        'nawalang tao',
        'nawawalang tao',
        'pulis',
        'kapulisan',
        'presinto',
        'police station',
        'pulisya',
        'barangay tanod',
        'tanod',
        'barangay patrol',
        'patrol',
        'responde ang pulis',
        'tawag sa pulis',
        'ipaabot sa pulis',
        'sumbong',
        'reklamo',
        'pagsumbong',
        'insidente sa krimen',
        'crime incident',
        'suspek',
        'gitugotan nga suspek',
        'nagduda',
        'gidudahang',
        'gidakop',
        'dakop',
        'gidakop sa pulis',
        'naaresto',
        'arestado',
        'arrested',
        'warrant',
        'wanted',
        'wanted person',
        'wanted nga tawo',
        'hunted',
        'pursuit',
        'gipangita sa pulis',
        'gipangita nga suspek',
        'habol sa pulis',
        'paghulagway sa suspek',
        'suspect spotted',
        'armed person',
        'armed man',
        'armed woman',
        'lalaking armado',
        'babaeng armado',
        'armadong tawo',
        'may armas',
        'may baril',
        'may kutsilyo',
        'may sundang',
        'may itak',
        'may patalim',
        'pagpatay',
        'patay',
        'napatay',
        'gipatay',
        'gipatay nga tawo',
        'patay nga tawo',
        'namatay tungod sa krimen',
        'pagpamatay',
        'pagpanghulga',
        'attempted murder',
        'attempted killing',
        'stabbing',
        'gisaksak',
        'saksak',
        'sinaksak',
        'gidunggab',
        'dinunggab',
        'dugo',
        'nagdugo tungod sa away',
        'nasamdan sa away',
        'injured by assault'
    ];

    /*
    |--------------------------------------------------------------------------
    | MDRRMO KEYWORDS
    |--------------------------------------------------------------------------
    */

        // English + Bisaya/Cebuano + Tagalog disaster, weather, rescue, and medical terms.
    $mdrrmoKeywords = [
        'flood',
        'flooding',
        'flash flood',
        'water rising',
        'rising water',
        'overflow',
        'typhoon',
        'storm',
        'tropical storm',
        'heavy rain',
        'rainfall',
        'landslide',
        'mudslide',
        'earthquake',
        'earth quake',
        'quake',
        'aftershock',
        'tsunami',
        'disaster',
        'calamity',
        'evacuation',
        'evacuate',
        'evacuated',
        'rescue',
        'rescued',
        'trapped',
        'missing person',
        'missing',
        'medical',
        'medical emergency',
        'injured',
        'injury',
        'injuries',
        'unconscious',
        'collapsed',
        'collapse',
        'drowning',
        'drowned',
        'emergency',
        'disaster response',
        'relief operation',
        'baha',
        'nabaha',
        'gibahaan',
        'gibahaan ang',
        'nagbaha',
        'nagbaha na',
        'grabe ang baha',
        'kusog ang baha',
        'taas ang baha',
        'taas na ang tubig',
        'nisaka ang tubig',
        'misaka ang tubig',
        'mosaka ang tubig',
        'nagasaka ang tubig',
        'nagsaka ang tubig',
        'tubig sa dalan',
        'tubig sa balay',
        'tubig sulod sa balay',
        'nabahaan ang balay',
        'nabahaan ang kalsada',
        'nabahaan ang barangay',
        'nabahaan ang eskwelahan',
        'nabahaan ang tindahan',
        'nabahaan ang merkado',
        'flashflood',
        'kusog nga baha',
        'kalit nga baha',
        'kalit nga pagbaha',
        'pagbaha',
        'pag-apaw',
        'niapaw ang suba',
        'niapaw ang kanal',
        'niapaw ang sapa',
        'niapaw ang dagat',
        'nag-overflow',
        'overflowing',
        'overflow sa kanal',
        'overflow sa suba',
        'baradong kanal',
        'barado ang kanal',
        'dili na moagas ang kanal',
        'pundo ang tubig',
        'tubig baha',
        'bahang tubig',
        'rain flood',
        'flood water',
        'flooded',
        'flooding now',
        'flood warning',
        'baha alert',
        'flood alert',
        'kusog nga ulan',
        'kusog kaayo nga ulan',
        'grabe nga ulan',
        'walay hunong nga ulan',
        'padayon ang ulan',
        'nag-ulan',
        'nag ulan',
        'kusog ang pag-ulan',
        'torrential rain',
        'heavy rainfall',
        'downpour',
        'malakas na ulan',
        'matinding ulan',
        'tuloy-tuloy na ulan',
        'walang tigil na ulan',
        'umuulan nang malakas',
        'bagyo',
        'buhawi',
        'unos',
        'unos sa dagat',
        'habagat',
        'amihan',
        'tropical depression',
        'super typhoon',
        'storm surge',
        'storm warning',
        'signal number',
        'wind signal',
        'kusog nga hangin',
        'kusog nga hangin ug ulan',
        'grabe nga hangin',
        'kusog kaayo nga hangin',
        'hangin nga kusog',
        'guba tungod sa hangin',
        'natumba ang kahoy',
        'natumba ang poste',
        'natumba ang balay',
        'nangatagak ang atop',
        'nilupad ang atop',
        'gipalupad sa hangin ang atop',
        'guba ang atop',
        'land slide',
        'pagguho',
        'nahugno ang yuta',
        'nagguho ang yuta',
        'nagguho ang bukid',
        'guhong yuta',
        'guhong bato',
        'nahugno ang dalan',
        'nahugno ang kalsada',
        'nahugno ang bungtod',
        'nahugno ang bakilid',
        'mud flow',
        'putik nga nidagayday',
        'daghang lapok',
        'lapok sa dalan',
        'natabunan sa yuta',
        'natabunan sa lapok',
        'natabunan ang balay',
        'natabunan ang dalan',
        'linog',
        'linog karon',
        'kusog nga linog',
        'kusog ang linog',
        'nangurog ang yuta',
        'nangurog ang balay',
        'nangurog ang building',
        'nangurog ang mga balay',
        'aftershock karon',
        'sunod-sunod nga linog',
        'earthquake alert',
        'tsunami warning',
        'tsunami alert',
        'balod',
        'dako nga balod',
        'kusog nga balod',
        'nisaka ang dagat',
        'misaka ang dagat',
        'dagat misaka',
        'paglikas',
        'likas',
        'manglikas',
        'gipanglikas',
        'gipa-evacuate',
        'gi-evacuate',
        'evacuation center',
        'evacuation area',
        'evacuation site',
        'evacuation center sa barangay',
        'relief',
        'relief goods',
        'tabang',
        'nanginahanglan og tabang',
        'kinahanglan og tabang',
        'tabang karon',
        'emergency situation',
        'emergency response',
        'kalit nga kalamidad',
        'kalamidad',
        'sakuna',
        'sakuna sa barangay',
        'disaster area',
        'disaster zone',
        'hazard',
        'danger zone',
        'danger area',
        'rescue operation',
        'rescuers',
        'rescue team',
        'pagluwas',
        'giluwas',
        'giluwas nga tawo',
        'nangayo og rescue',
        'kinahanglan rescue',
        'na-trap',
        'na trap',
        'natanggong',
        'natanggong sa balay',
        'natanggong sa sakyanan',
        'natanggong sa building',
        'natanggong sa baha',
        'natanggong sa yuta',
        'nawala',
        'nawawala',
        'nawala nga tawo',
        'nawalang tao',
        'nawalang bata',
        'nawala ang bata',
        'dili makita ang tawo',
        'di makita ang tawo',
        'medikal nga emerhensiya',
        'emergency medical',
        'ambulance',
        'ambulansya',
        'hospital emergency',
        'ospital',
        'naospital',
        'nasakit',
        'nagkasakit',
        'kalit nga sakit',
        'gikapoy ug grabe',
        'gikapoy kaayo',
        'nahilo',
        'naluya',
        'nahimatay',
        'nahimong unconscious',
        'walay panimuot',
        'walay panimuot nga tawo',
        'nahimatay nga tawo',
        'nahugno',
        'nahugno ang tawo',
        'nahugno ang building',
        'nahugno ang balay',
        'nahulog',
        'nahulog gikan sa taas',
        'natumba',
        'natumba nga tawo',
        'nasamad',
        'nasamdan',
        'samad',
        'daghang samad',
        'grabe nga samad',
        'nasugatan',
        'malubhang nasugatan',
        'maraming nasugatan',
        'maraming sugatan',
        'may sugatan',
        'may nasugatan',
        'nasugatan sa aksidente',
        'aksidente',
        'aksidente sa dalan',
        'aksidente sa sakyanan',
        'vehicular accident',
        'road accident',
        'bangga',
        'nabanggà',
        'nagbanggaan',
        'nagbangga ang mga sakyanan',
        'collision',
        'motor accident',
        'motorcycle accident',
        'banggaan ng sasakyan',
        'car accident',
        'truck accident',
        'bus accident',
        'tricycle accident',
        'nalunod',
        'pagkalunod',
        'nalunod nga tawo',
        'nalunod na tawo',
        'nalunod nga bata',
        'nalunod nga lalaki',
        'nalunod nga babaye',
        'nahulog sa suba',
        'nahulog sa dagat',
        'nahulog sa kanal',
        'nahulog sa atabay',
        'gipangita sa dagat',
        'search and rescue',
        'search rescue',
        'retrieval operation',
        'retrieval',
        'rescue boat',
        'emergency team',
        'response team',
        'first responders',
        'barangay emergency',
        'barangay disaster',
        'mdrrmo',
        'cdrromo',
        'disaster office',
        'pagpangandam',
        'preparedness',
        'warning',
        'alert',
        'emergency alert',
        'disaster alert',
        'calamity alert',
        'hazard alert',
        'red alert',
        'evacuation alert',
        'peligro',
        'delikado',
        'dako nga peligro',
        'matinding peligro',
        'malaking panganib',
        'panganib',
        'nasira ang dalan',
        'sira ang dalan',
        'putol ang dalan',
        'putol ang kalsada',
        'blocked road',
        'blocked highway',
        'barado ang kalsada',
        'barado ang dalan',
        'dili agianan',
        'di madaanan',
        'hindi madaanan',
        'cut off road',
        'isolated area',
        'isolated barangay',
        'walay agi',
        'walang daan',
        'walang kuryente',
        'brownout',
        'power outage',
        'naputol ang kuryente',
        'naputol ang tubig',
        'water interruption',
        'nasira ang tulay',
        'guba ang tulay',
        'gumuho ang tulay',
        'collapsed bridge',
        'nasira ang linya ng tubig',
        'nasira ang poste',
        'naputol ang kable',
        'naputol ang linya',
        'fallen tree',
        'natumbang puno',
        'nahulog nga kahoy',
        'nakaharang nga kahoy',
        'obstruction',
        'road obstruction',
        'debris',
        'mga debris',
        'guba nga building',
        'damaged house',
        'nasirang bahay',
        'nasirang gusali',
        'nasirang kalsada',
        'nasirang tulay',
        'damaged bridge',
        'damage assessment',
        'rapid assessment'
    ];

    /*
    |--------------------------------------------------------------------------
    | CRITICAL KEYWORDS
    |--------------------------------------------------------------------------
    */

        $criticalKeywords = [
        'trapped',
        'multiple injured',
        'many injured',
        'critically injured',
        'critical',
        'dying',
        'unconscious',
        'explosion',
        'exploded',
        'shooting',
        'house fire',
        'building fire',
        'missing',
        'drowning',
        'drowned',
        'collapsed',
        'collapse',
        'grabe kaayo',
        'grabe nga kahimtang',
        'kritikal kaayo',
        'kritikal nga kahimtang',
        'naa sa kritikal nga kahimtang',
        'critical condition',
        'life threatening',
        'naglisod pagginhawa',
        'lisod pagginhawa',
        'lisod kaayo og ginhawa',
        'hirap huminga',
        'nahihirapang huminga',
        'walay ginhawa',
        'walang paghinga',
        'not breathing',
        'dili moginhawa',
        'walay pulso',
        'walang pulso',
        'no pulse',
        'cardiac arrest',
        'heart attack',
        'atake sa kasingkasing',
        'atake sa puso',
        'stroke',
        'na-stroke',
        'na stroke',
        'severe bleeding',
        'kusog nga pagdugo',
        'grabe nga pagdugo',
        'nagdugo pag-ayo',
        'dugo kaayo',
        'hemorrhage',
        'daghang namatay',
        'maraming namatay',
        'multiple deaths',
        'daghang nasamdan',
        'maraming nasugatan',
        'critically wounded',
        'severely injured',
        'severe injury',
        'grabe nga samad',
        'malubhang sugat',
        'malubhang pinsala',
        'trapped inside',
        'natanggong sulod',
        'natanggong sa sulod',
        'naipit',
        'naipit sa sakyanan',
        'naipit sa debris',
        'naipit sa balay',
        'naipit sa building',
        'naipit sa yuta',
        'buried alive',
        'natabunan nga buhi',
        'natabunan ug yuta',
        'natabunan sa debris',
        'missing child',
        'nawalang bata',
        'nawala nga bata',
        'kidnapped child',
        'gikidnap nga bata',
        'hostage',
        'gihostage',
        'armed suspect',
        'armadong suspek',
        'active shooter',
        'ongoing shooting',
        'padayon ang pamusil',
        'nagpamusil karon',
        'nagsugod og pamusil',
        'ongoing fire',
        'nagpadayon ang sunog',
        'padayon ang sunog',
        'large fire',
        'dako nga sunog',
        'malaking sunog',
        'major fire',
        'mass casualty',
        'mass casualty incident',
        'building collapse',
        'pagguho sa building',
        'nahugno ang building',
        'nahugno ang tulay',
        'major flood',
        'dako nga baha',
        'major landslide',
        'dako nga landslide',
        'major earthquake',
        'kusog kaayo nga linog',
        'tsunami warning',
        'storm surge warning',
        'evacuate now',
        'likas karon',
        'manglikas dayon',
        'lumikas agad',
        'evacuate immediately',
        'immediate evacuation'
    ];

    /*
    |--------------------------------------------------------------------------
    | HIGH PRIORITY KEYWORDS
    |--------------------------------------------------------------------------
    */

        $highKeywords = [
        'fire',
        'flood',
        'flooding',
        'landslide',
        'earthquake',
        'robbery',
        'assault',
        'shooting',
        'typhoon',
        'evacuation',
        'injured',
        'rescue',
        'explosion',
        'seryoso',
        'serious',
        'serious incident',
        'major incident',
        'dako nga insidente',
        'malaking insidente',
        'urgent',
        'dinalian',
        'dali nga tabang',
        'kinahanglan dayon',
        'kinahanglan tabang dayon',
        'tabang dayon',
        'responde dayon',
        'respond now',
        'emergency response needed',
        'needs rescue',
        'kinahanglan og rescue',
        'kinahanglan og ambulansya',
        'kailangan ng ambulansya',
        'kailangan ng tulong',
        'tulong agad',
        'tulong ngayon',
        'rescue now',
        'rescue immediately',
        'police now',
        'pulis karon',
        'pulis ngayon',
        'fire truck',
        'bumbero',
        'bumbero karon',
        'fire response',
        'sunog',
        'baha',
        'linog',
        'bagyo',
        'pamusil',
        'trapped',
        'missing',
        'drowning',
        'collapsed',
        'collapse',
        'gas leak',
        'gas explosion',
        'burning house',
        'nasusunog na bahay',
        'malaking apoy',
        'matinding baha',
        'matinding ulan',
        'malakas na hangin',
        'malakas na lindol',
        'malubhang aksidente',
        'malubhang pinsala',
        'maraming sugatan',
        'nawawalang bata',
        'pagdukot'
    ];

    /*
    |--------------------------------------------------------------------------
    | FIND MATCHES
    |--------------------------------------------------------------------------
    |
    | Word-boundary matching is used so that:
    |
    | "fire" matches:
    |   fire
    |   FIRE
    |   fire!
    |
    | but avoids accidental matches inside unrelated words.
    |
    |--------------------------------------------------------------------------
    */

    $findMatches = function (array $keywords) use ($text): array {

        $matches = [];

        foreach ($keywords as $keyword) {

            $keyword = strtolower(trim($keyword));

            if ($keyword === '') {
                continue;
            }

            /*
            | Escape keyword for regular expression.
            */

            $pattern = '/(?<![a-z0-9])' .
                preg_quote($keyword, '/') .
                '(?![a-z0-9])/i';

            if (preg_match($pattern, $text)) {
                $matches[] = $keyword;
            }
        }

        return array_values(array_unique($matches));
    };

    /*
    |--------------------------------------------------------------------------
    | SAVE KEYWORD COUNTS
    |--------------------------------------------------------------------------
    | Keep these counts available to the final JSON response without
    | referencing local function variables outside classifyIncident().
    |--------------------------------------------------------------------------
    */

    $GLOBALS['smertKeywordCounts'] = [
        'bfp' => count($bfpKeywords),
        'pnp' => count($pnpKeywords),
        'mdrrmo' => count($mdrrmoKeywords),
        'critical' => count($criticalKeywords),
        'high' => count($highKeywords)
    ];

    /*
    |--------------------------------------------------------------------------
    | FIND MATCHES
    |--------------------------------------------------------------------------
    */

    $bfpMatches = $findMatches($bfpKeywords);

    $pnpMatches = $findMatches($pnpKeywords);

    $mdrrmoMatches = $findMatches($mdrrmoKeywords);

    $criticalMatches = $findMatches($criticalKeywords);

    $highMatches = $findMatches($highKeywords);

    /*
    |--------------------------------------------------------------------------
    | DETERMINE IF THIS IS AN INCIDENT
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    |
    | If there is NO incident keyword:
    |
    | is_incident = false
    |
    | The Facebook post will NOT be inserted.
    |
    |--------------------------------------------------------------------------
    */

    $hasIncidentKeyword =
        !empty($bfpMatches) ||
        !empty($pnpMatches) ||
        !empty($mdrrmoMatches);

    /*
    |--------------------------------------------------------------------------
    | NON-INCIDENT POST
    |--------------------------------------------------------------------------
    */

    if (!$hasIncidentKeyword) {

        return [
            'is_incident' => false,
            'agency' => null,
            'category' => null,
            'priority' => null,
            'matched_keywords' => [],
            'emergency_keyword' => ''
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DETERMINE RESPONDER
    |--------------------------------------------------------------------------
    |
    | Priority:
    |
    | 1. BFP
    | 2. PNP
    | 3. MDRRMO
    |
    |--------------------------------------------------------------------------
    */

    if (!empty($bfpMatches)) {

        $agency = 'bfp';

        $category = 'Fire';

        $matchedKeywords = $bfpMatches;

    } elseif (!empty($pnpMatches)) {

        $agency = 'pnp';

        $category = 'Crime';

        $matchedKeywords = $pnpMatches;

    } else {

        $agency = 'mdrrmo';

        /*
        |--------------------------------------------------------------------------
        | MDRRMO CATEGORY
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/flood|flooding|flash flood|flashflood|water rising|rising water|overflow|baha|nabaha|gibahaan|nagbaha|pagbaha|pag-apaw|niapaw|nisaka ang tubig|misaka ang tubig|tubig sa dalan|bahang tubig/i',
                $text
            )
        ) {

            $category = 'Flood';

        } elseif (
            preg_match(
                '/landslide|land slide|mudslide|mud flow|pagguho|nagguho|nahugno ang yuta|guhong yuta|natabunan sa yuta|natabunan sa lapok/i',
                $text
            )
        ) {

            $category = 'Landslide';

        } elseif (
            preg_match(
                '/earthquake|earth quake|quake|aftershock|linog|nangurog ang yuta|nangurog ang balay|sunod-sunod nga linog/i',
                $text
            )
        ) {

            $category = 'Earthquake';

        } elseif (
            preg_match(
                '/typhoon|storm|tropical storm|bagyo|buhawi|unos|habagat|amihan|super typhoon|storm surge/i',
                $text
            )
        ) {

            $category = 'Typhoon';

        } elseif (
            preg_match(
                '/medical|injured|injury|injuries|unconscious|drowning|drowned|ambulance|ambulansya|nasakit|nagkasakit|nahilo|naluya|nahimatay|walay panimuot|nasamdan|nasugatan|aksidente/i',
                $text
            )
        ) {

            $category = 'Medical';

        } elseif (
            preg_match(
                '/evacuation|evacuate|evacuated|paglikas|likas|manglikas|gipanglikas|gipa-evacuate|gi-evacuate|lumikas|evacuate now/i',
                $text
            )
        ) {

            $category = 'Evacuation';

        } elseif (
            preg_match(
                '/rescue|rescued|trapped|missing|pagluwas|giluwas|natanggong|na-trap|na trap|nawawala|nawala|kinahanglan og rescue|nangayo og rescue/i',
                $text
            )
        ) {

            $category = 'Rescue';

        } else {

            $category = 'Disaster';
        }

        $matchedKeywords = $mdrrmoMatches;
    }

    /*
    |--------------------------------------------------------------------------
    | PRIORITY
    |--------------------------------------------------------------------------
    */

    if (!empty($criticalMatches)) {

        $priority = 'critical';

    } elseif (!empty($highMatches)) {

        $priority = 'high';

    } else {

        $priority = 'medium';
    }

    /*
    |--------------------------------------------------------------------------
    | ALL MATCHED KEYWORDS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ALL DETECTED EMERGENCY KEYWORDS
    |--------------------------------------------------------------------------
    | Keep every matched keyword from BFP, PNP, MDRRMO, critical, and high
    | priority groups. This is what will be saved in incidents.emergency_keyword.
    */
    $allMatchedKeywords = array_values(
        array_unique(
            array_merge(
                $bfpMatches,
                $pnpMatches,
                $mdrrmoMatches,
                $criticalMatches,
                $highMatches
            )
        )
    );

    /*
    |--------------------------------------------------------------------------
    | RETURN
    |--------------------------------------------------------------------------
    */

    return [
        'is_incident' => true,

        'agency' => $agency,

        'category' => $category,

        'priority' => $priority,

        'matched_keywords' => $allMatchedKeywords,

        'emergency_keyword' =>
            formatEmergencyKeywords($allMatchedKeywords)
    ];
}


/*
|--------------------------------------------------------------------------
| DETECT CANTILAN BARANGAY
|--------------------------------------------------------------------------
|
| Only these 17 official Cantilan barangays are accepted as locations.
| The function checks the Facebook post text and returns the canonical
| barangay name when one is found.
|
*/
function detectCantilanBarangay(string $message): ?string
{
    $barangays = [
        'Bugsukan',
        'Buntalid',
        'Cabangahan',
        'Cabas-an',
        'Calagdaan',
        'Consuelo',
        'General Island',
        'Lininti-an (Poblacion)',
        'Lobo',
        'Magasang',
        'Magosilom (Poblacion)',
        'Pag-Antayan',
        'Palasao',
        'Parang',
        'San Pedro',
        'Tapi',
        'Tigabong'
    ];

    $text = trim($message);

    if ($text === '') {
        return null;
    }

    /*
    | Normalize common Facebook text variations while preserving
    | the words needed for matching.
    */
    $normalized = normalizeIncidentText($text);
    $normalized = str_replace(
        ["\xC2\xA0", '–', '—', '_'],
        [' ', '-', '-', ' '],
        $normalized
    );

    foreach ($barangays as $barangay) {
        $canonical = $barangay;

        /*
        | Special handling for Poblacion barangays:
        | Match either the complete official name or the main
        | barangay name, but avoid matching unrelated words.
        */
        if ($barangay === 'Lininti-an (Poblacion)') {
            $patterns = [
                'lininti-an',
                'linintian',
                'lininti an'
            ];
        } elseif ($barangay === 'Magosilom (Poblacion)') {
            $patterns = [
                'magosilom'
            ];
        } else {
            $patterns = [$barangay];
        }

        foreach ($patterns as $pattern) {
            $pattern = function_exists('mb_strtolower')
                ? mb_strtolower($pattern, 'UTF-8')
                : strtolower($pattern);

            /*
            | Allow common prefixes such as:
            | Brgy. Bugsukan
            | Brgy Bugsukan
            | Barangay Bugsukan
            |
            | Word boundaries prevent partial matches.
            */
            $regex = '/(?<![\p{L}\p{N}])' .
                preg_quote($pattern, '/') .
                '(?![\p{L}\p{N}])/iu';

            if (preg_match($regex, $normalized)) {
                return $canonical;
            }
        }
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| GET RESPONDER USER ID
|--------------------------------------------------------------------------
|
| BFP     -> ID 2
| PNP     -> ID 3
| MDRRMO  -> ID 4
|
|--------------------------------------------------------------------------
*/

function getResponderId(PDO $pdo, string $agency): ?int
{
    $agency = strtolower(trim($agency));
    if ($agency === '') {
        return null;
    }

    // Read the actual users schema instead of assuming every installation has
    // username/status/agency columns or relying on hard-coded user IDs.
    $columns = [];
    try {
        $stmt = $pdo->query('SHOW COLUMNS FROM users');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $columns[strtolower((string) $column['Field'])] = true;
        }
    } catch (Throwable $e) {
        error_log('SMERT responder schema inspection failed: ' . $e->getMessage());
        return null;
    }

    if (!isset($columns['id']) || !isset($columns['role'])) {
        error_log('SMERT users table must contain id and role columns.');
        return null;
    }

    $identityColumns = [];
    foreach (['agency', 'username', 'department', 'position'] as $candidate) {
        if (isset($columns[$candidate])) {
            $identityColumns[] = $candidate;
        }
    }
    if (!$identityColumns) {
        error_log('SMERT users table has no agency/username/department/position column for automatic routing.');
        return null;
    }

    $tokens = [
        'bfp' => ['bfp', 'bureau of fire', 'fire protection'],
        'pnp' => ['pnp', 'philippine national police', 'police'],
        'mdrrmo' => ['mdrrmo', 'mdrrm', 'disaster risk reduction', 'municipal disaster']
    ];
    $needles = $tokens[$agency] ?? [$agency];

    $where = ["LOWER(role) = 'responder'"];
    $params = [];
    if (isset($columns['status'])) {
        $where[] = "LOWER(status) IN ('active', 'approved', 'enabled')";
    }

    $identityParts = [];
    foreach ($identityColumns as $column) {
        foreach ($needles as $needle) {
            $identityParts[] = "LOWER(COALESCE(`$column`, '')) LIKE ?";
            $params[] = '%' . strtolower($needle) . '%';
        }
    }
    $where[] = '(' . implode(' OR ', $identityParts) . ')';

    try {
        $sql = 'SELECT id FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY id ASC LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['id'] : null;
    } catch (Throwable $e) {
        error_log('SMERT responder lookup failed: ' . $e->getMessage());
        return null;
    }
}

/*
|--------------------------------------------------------------------------
| FACEBOOK MESSAGE TYPE
|--------------------------------------------------------------------------
|
| Detect Facebook Live when the Graph API provides live/type/status data.
| Otherwise the imported item is treated as a normal Facebook post.
|
*/
function detectFacebookMessageType(array $post): string
{
    $type = strtolower(trim((string) ($post['type'] ?? '')));
    $statusType = strtolower(trim((string) ($post['status_type'] ?? '')));
    $isLive = $post['is_live'] ?? false;

    if (
        $isLive === true
        || $isLive === 1
        || $isLive === '1'
        || strpos($type, 'live') !== false
        || strpos($statusType, 'live') !== false
    ) {
        return 'facebook_live';
    }

    return 'facebook';
}

/*
|--------------------------------------------------------------------------
| FACEBOOK PAGE MENTION / TAGGED POST SUPPORT
|--------------------------------------------------------------------------
|
| Normal facebookGetPosts() only retrieves the sources already supported by
| your existing facebook.php helper.
|
| This addition also requests:
|
|     /PAGE_ID/tagged
|
| so posts made by other Facebook users that tag/mention your Page can be
| processed by the SAME emergency detector below.
|
| IMPORTANT:
| - This requires a Page Access Token.
| - The token and Page ID are read from common constant names so this file
|   can work with your existing config/facebook.php.
| - Comment mentions are handled by api/facebook_mentions_webhook.php.
|
|--------------------------------------------------------------------------
*/

function smertFacebookConstant(array $names, $default = null)
{
    foreach ($names as $name) {
        if (defined($name)) {
            $value = constant($name);

            if ($value !== null && trim((string) $value) !== '') {
                return $value;
            }
        }
    }

    return $default;
}

function smertFacebookPageCredentials(): array
{
    $pageId = smertFacebookConstant([
        'FB_PAGE_ID',
        'FACEBOOK_PAGE_ID',
        'PAGE_ID'
    ]);

    $pageAccessToken = smertFacebookConstant([
        'FB_PAGE_ACCESS_TOKEN',
        'FACEBOOK_PAGE_ACCESS_TOKEN',
        'PAGE_ACCESS_TOKEN'
    ]);

    return [
        'page_id' => trim((string) $pageId),
        'page_access_token' => trim((string) $pageAccessToken)
    ];
}

function smertFacebookGraphGet(string $path, string $accessToken, array $params = []): array
{
    $version = defined('FB_GRAPH_VERSION')
        ? FB_GRAPH_VERSION
        : 'v25.0';

    $base = 'https://graph.facebook.com/' . $version . '/' . ltrim($path, '/');

    $params['access_token'] = $accessToken;

    $url = $base . '?' . http_build_query(
        $params,
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    $response = false;
    $httpCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            return [
                'success' => false,
                'error' => $curlError !== ''
                    ? $curlError
                    : 'Facebook Graph API request failed.'
            ];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 30,
                'header' => "Accept: application/json\r\n"
            ]
        ]);

        $response = @file_get_contents($url, false, $context);

        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (preg_match('/^HTTP\/\S+\s+(\d+)/i', $header, $m)) {
                    $httpCode = (int) $m[1];
                }
            }
        }
    }

    $decoded = json_decode(
        (string) $response,
        true
    );

    if (!is_array($decoded)) {
        return [
            'success' => false,
            'error' => 'Facebook returned an invalid JSON response.',
            'http_code' => $httpCode
        ];
    }

    if (isset($decoded['error'])) {
        return [
            'success' => false,
            'error' => $decoded['error']['message']
                ?? 'Facebook Graph API error.',
            'facebook_error' => $decoded['error'],
            'http_code' => $httpCode
        ];
    }

    return [
        'success' => true,
        'data' => $decoded,
        'http_code' => $httpCode
    ];
}

function smertGetPageTaggedPosts(int $limit = 25): array
{
    $credentials = smertFacebookPageCredentials();

    if (
        $credentials['page_id'] === ''
        || $credentials['page_access_token'] === ''
    ) {
        return [
            'success' => false,
            'error' =>
                'FB_PAGE_ID and FB_PAGE_ACCESS_TOKEN are required for Page tagged/mentioned post fetching.'
        ];
    }

    // Keep the tagged-post query to basic Post fields only. Do not request
    // legacy aggregated attachment fields or the deprecated `type` field.
    $fields = 'id,message,created_time,permalink_url,from{id,name,category,picture}';

    $result = smertFacebookGraphGet(
        $credentials['page_id'] . '/tagged',
        $credentials['page_access_token'],
        [
            'fields' => $fields,
            'limit' => max(1, min($limit, 100))
        ]
    );

    /*
    | Compatibility fallback: if Meta rejects the first field selection with
    | the deprecated attachment-aggregation error, retry with the smallest
    | useful set of post fields. Never request attachments or aggregated
    | attachment fields here.
    */
    $firstError = strtolower((string) ($result['error'] ?? ''));
    if (
        !$result['success']
        && strpos($firstError, 'deprecate_post_aggregated_fields_for_attachment') !== false
    ) {
        $result = smertFacebookGraphGet(
            $credentials['page_id'] . '/tagged',
            $credentials['page_access_token'],
            [
                'fields' => 'id,message,created_time',
                'limit' => max(1, min($limit, 100))
            ]
        );
    }

    if (!$result['success']) {
        return $result;
    }

    $data = $result['data'];

    if (!isset($data['data']) || !is_array($data['data'])) {
        $data['data'] = [];
    }

    return [
        'success' => true,
        'data' => $data
    ];
}

function smertLoadMentionQueue(PDO $pdo, int $limit = 50): array
{
    try {
        $stmt = $pdo->prepare(
            "
            SELECT
                id,
                facebook_object_id,
                payload,
                created_at
            FROM facebook_mention_queue
            WHERE processed_at IS NULL
            ORDER BY id ASC
            LIMIT ?
            "
        );

        $stmt->bindValue(
            1,
            max(1, min($limit, 200)),
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        /*
        | Queue table is optional. Normal Page fetching must continue to work
        | even before the queue SQL is imported.
        */
        return [];
    }
}

function smertFetchQueuedMention(PDO $pdo, array $queueRow): ?array
{
    $payload = json_decode(
        (string) ($queueRow['payload'] ?? ''),
        true
    );

    if (!is_array($payload)) {
        $payload = [];
    }

    $objectId = trim(
        (string) ($queueRow['facebook_object_id'] ?? '')
    );

    /*
    | The webhook stores Meta's event in payload['value']; support both the
    | nested shape used by the current webhook and older flat queue records.
    */
    $value = $payload['value'] ?? [];
    if (!is_array($value)) {
        $value = [];
    }

    $candidateIds = array_values(array_unique(array_filter(array_map(
        static function ($id): string {
            return trim((string) ($id ?? ''));
        },
        [
            $objectId,
            $payload['comment_id'] ?? null,
            $payload['post_id'] ?? null,
            $payload['id'] ?? null,
            $payload['object_id'] ?? null,
            $value['comment_id'] ?? null,
            $value['post_id'] ?? null,
            $value['id'] ?? null,
            $value['object_id'] ?? null
        ]
    ), static function (string $id): bool {
        return $id !== '';
    })));

    if (!$candidateIds) {
        return null;
    }

    $credentials = smertFacebookPageCredentials();

    if (
        $credentials['page_id'] === ''
        || $credentials['page_access_token'] === ''
    ) {
        return null;
    }

    foreach ($candidateIds as $candidateId) {
        $result = smertFacebookGraphGet(
            (string) $candidateId,
            $credentials['page_access_token'],
            [
                'fields' =>
                    'id,message,created_time,permalink_url,from,type,status_type,is_live,parent'
            ]
        );

        if (!$result['success']) {
            continue;
        }

        $object = $result['data'];

        if (!is_array($object)) {
            continue;
        }

        /*
        | If this is a comment, fetch the parent post too when Facebook
        | provides a parent ID. The detector receives BOTH messages.
        */
        $parent = $object['parent'] ?? null;

        if (is_array($parent) && !empty($parent['id'])) {
            $parentResult = smertFacebookGraphGet(
                (string) $parent['id'],
                $credentials['page_access_token'],
                [
                    'fields' =>
                        'id,message,created_time,permalink_url,from,type,status_type,is_live'
                ]
            );

            if (
                $parentResult['success']
                && is_array($parentResult['data'])
            ) {
                $object['_parent_object'] = $parentResult['data'];
            }
        }

        return $object;
    }

    return null;
}

function smertMergeFacebookMentionObject(array $object): array
{
    $messageParts = [];

    if (!empty($object['message'])) {
        $messageParts[] = trim((string) $object['message']);
    }

    $parent = $object['_parent_object'] ?? null;

    if (
        is_array($parent)
        && !empty($parent['message'])
    ) {
        $messageParts[] =
            trim((string) $parent['message']);
    }

    /*
    |--------------------------------------------------------------------------
    | COMBINE COMMENT + PARENT POST
    |--------------------------------------------------------------------------
    |
    | A Page mention can arrive as a comment object. The emergency details
    | are often in the parent post, not in the comment itself.
    |
    */
    $messageParts = array_values(
        array_filter(
            array_unique($messageParts),
            static function ($value) {
                return trim((string) $value) !== '';
            }
        )
    );

    /*
    |--------------------------------------------------------------------------
    | USE THE PARENT POST AS THE CANONICAL FACEBOOK INCIDENT OBJECT
    |--------------------------------------------------------------------------
    |
    | If a user comments "@SMERT please help" on an emergency post, the
    | incident must point to the emergency POST, not the comment.
    |
    */
    $canonicalId = trim(
        (string) (
            is_array($parent)
                ? ($parent['id'] ?? '')
                : ''
        )
    );

    if ($canonicalId === '') {
        $canonicalId = trim(
            (string) ($object['id'] ?? '')
        );
    }

    $canonicalUrl = trim(
        (string) (
            is_array($parent)
                ? ($parent['permalink_url'] ?? '')
                : ''
        )
    );

    if ($canonicalUrl === '') {
        $canonicalUrl = trim(
            (string) ($object['permalink_url'] ?? '')
        );
    }

    $canonicalCreatedAt = trim(
        (string) (
            is_array($parent)
                ? ($parent['created_time'] ?? '')
                : ''
        )
    );

    if ($canonicalCreatedAt === '') {
        $canonicalCreatedAt = trim(
            (string) ($object['created_time'] ?? '')
        );
    }

    return [
        'message' => implode("\n\n", $messageParts),
        'source_object' => $object,
        'canonical_id' => $canonicalId,
        'canonical_url' => $canonicalUrl,
        'canonical_created_at' => $canonicalCreatedAt,
        'mention_object_id' => trim(
            (string) ($object['id'] ?? '')
        )
    ];
}

function smertMarkMentionQueueProcessed(
    PDO $pdo,
    int $queueId,
    ?int $incidentId = null
): void {
    if ($queueId <= 0) {
        return;
    }

    try {
        $stmt = $pdo->prepare(
            "
            UPDATE facebook_mention_queue
            SET
                processed_at = NOW(),
                processed_incident_id = ?
            WHERE id = ?
            "
        );

        $stmt->execute([
            $incidentId,
            $queueId
        ]);
    } catch (PDOException $e) {
        error_log(
            'SMERT Facebook Mention Queue Update Error: ' .
            $e->getMessage()
        );
    }
}

/*
|--------------------------------------------------------------------------
| GET FACEBOOK POSTS
|--------------------------------------------------------------------------
*/

$fetchStartedAt = date('Y-m-d H:i:s');
smertWriteFetchAuditLog(
    $pdo,
    'facebook_fetch_started',
    'Facebook fetch started at ' . $fetchStartedAt . ' (Asia/Manila). Sources: Page posts and Page-tagged posts.'
);

$normalResult = facebookGetPosts(25);

$taggedResult = smertGetPageTaggedPosts(25);

$facebookFetchedAt = date('Y-m-d H:i:s');
smertWriteFetchAuditLog(
    $pdo,
    'facebook_fetch_completed',
    'Facebook fetch completed at ' . $facebookFetchedAt . ' (Asia/Manila). Started at ' . $fetchStartedAt . '. Normal Page fetch: ' . (($normalResult['success'] ?? false) ? 'SUCCESS' : 'FAILED') . '; tagged Page fetch: ' . (($taggedResult['success'] ?? false) ? 'SUCCESS' : 'FAILED') . '; posts returned: ' . count($normalResult['data']['data'] ?? []) . '; tagged posts returned: ' . count($taggedResult['data']['data'] ?? []) . '.'
);

/*
|--------------------------------------------------------------------------
| COMBINE NORMAL PAGE POSTS + PAGE-TAGGED POSTS
|--------------------------------------------------------------------------
|
| A post may appear in both endpoints. Deduplication below uses the
| Facebook object ID, so the same emergency is not inserted twice.
|--------------------------------------------------------------------------
*/

$posts = [];

if (
    isset($normalResult['success'])
    && $normalResult['success'] === true
    && isset($normalResult['data']['data'])
    && is_array($normalResult['data']['data'])
) {
    $posts = array_merge(
        $posts,
        $normalResult['data']['data']
    );
}

if (
    isset($taggedResult['success'])
    && $taggedResult['success'] === true
    && isset($taggedResult['data']['data'])
    && is_array($taggedResult['data']['data'])
) {
    $posts = array_merge(
        $posts,
        $taggedResult['data']['data']
    );
}

/*
|--------------------------------------------------------------------------
| ADD QUEUED COMMENT/MENTION OBJECTS
|--------------------------------------------------------------------------
*/

$mentionQueueRows = smertLoadMentionQueue(
    $pdo,
    50
);

foreach ($mentionQueueRows as $queueRow) {
    $mentionObject = smertFetchQueuedMention(
        $pdo,
        $queueRow
    );

    if ($mentionObject === null) {
        continue;
    }

    $mergedMention = smertMergeFacebookMentionObject(
        $mentionObject
    );

    if ($mergedMention['message'] === '') {
        continue;
    }

    $mentionObject['message'] =
        $mergedMention['message'];

    /*
    |--------------------------------------------------------------------------
    | CANONICALIZE MENTION TO THE ORIGINAL EMERGENCY POST
    |--------------------------------------------------------------------------
    |
    | If the webhook delivered a comment mentioning our Page, use the
    | parent emergency post ID/URL as the incident's Facebook source.
    | The comment itself remains available in source metadata.
    |
    */
    $canonicalId = trim(
        (string) ($mergedMention['canonical_id'] ?? '')
    );

    if ($canonicalId !== '') {
        $mentionObject['_mention_object_id'] =
            trim((string) ($mentionObject['id'] ?? ''));

        $mentionObject['id'] = $canonicalId;
    }

    if (!empty($mergedMention['canonical_url'])) {
        $mentionObject['permalink_url'] =
            (string) $mergedMention['canonical_url'];
    }

    if (!empty($mergedMention['canonical_created_at'])) {
        $mentionObject['created_time'] =
            (string) $mergedMention['canonical_created_at'];
    }

    /*
    | Mark this as a mention/comment source for the incident.
    */
    $mentionObject['_smert_source'] =
        'facebook_mention';

    $mentionObject['_queue_id'] =
        (int) $queueRow['id'];

    $posts[] = $mentionObject;
}

/*
|--------------------------------------------------------------------------
| DEDUPLICATE FACEBOOK OBJECTS
|--------------------------------------------------------------------------
*/

$uniquePosts = [];
$seenFacebookObjects = [];

foreach ($posts as $post) {
    $objectId = trim(
        (string) ($post['id'] ?? '')
    );

    if ($objectId === '') {
        continue;
    }

    if (isset($seenFacebookObjects[$objectId])) {
        continue;
    }

    $seenFacebookObjects[$objectId] = true;
    $uniquePosts[] = $post;
}

$posts = $uniquePosts;

/*
|--------------------------------------------------------------------------
| FACEBOOK ERROR
|--------------------------------------------------------------------------
|
| Keep the old behavior when the normal endpoint fails and there are no
| tagged/queued results available.
|--------------------------------------------------------------------------
*/

if (
    !$normalResult['success']
    && !$taggedResult['success']
    && empty($posts)
) {
    smertWriteFetchAuditLog(
        $pdo,
        'facebook_fetch_failed',
        'Facebook fetch failed at ' . date('Y-m-d H:i:s') . ' (Asia/Manila). Normal endpoint error: ' . (string) ($normalResult['error'] ?? 'Unknown') . '; tagged endpoint error: ' . (string) ($taggedResult['error'] ?? 'Unknown') . '.'
    );
    /*
    |--------------------------------------------------------------------------
    | FACEBOOK FETCH FAILED
    |--------------------------------------------------------------------------
    | Return the real Facebook/API error so the frontend can display it.
    |--------------------------------------------------------------------------
    */

    http_response_code(200);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        [
            'success' => false,

            'message' =>
                'Facebook posts could not be retrieved.',

            'normal_page_fetch' => [
                'success' =>
                    $normalResult['success'] ?? false,

                'error' =>
                    $normalResult['error'] ?? null,

                'http_code' =>
                    $normalResult['http_code'] ?? null,

                'facebook_error' =>
                    $normalResult['facebook_error'] ?? null
            ],

            'tagged_page_fetch' => [
                'success' =>
                    $taggedResult['success'] ?? false,

                'error' =>
                    $taggedResult['error'] ?? null,

                'http_code' =>
                    $taggedResult['http_code'] ?? null,

                'facebook_error' =>
                    $taggedResult['facebook_error'] ?? null
            ],

            'hint' =>
                'Check FB_PAGE_ID, FB_PAGE_ACCESS_TOKEN, Facebook permissions, token validity, and Graph API version.'
        ],
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| COUNTERS
|--------------------------------------------------------------------------
*/

$imported = 0;

$skipped = 0;

$merged = 0;

$failed = 0;

$nonIncidentSkipped = 0;

$noBarangaySkipped = 0;

$assignments = [];

/*
|--------------------------------------------------------------------------
| PROCESS FACEBOOK POSTS
|--------------------------------------------------------------------------
*/

foreach ($posts as $post) {

    /*
    |--------------------------------------------------------------------------
    | FACEBOOK POST ID
    |--------------------------------------------------------------------------
    */

    $facebookPostId =
        trim(
            $post['id']
            ?? ''
        );

    /*
    |--------------------------------------------------------------------------
    | INVALID POST
    |--------------------------------------------------------------------------
    */

    if ($facebookPostId === '') {

        $skipped++;

        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | FACEBOOK MESSAGE
    |--------------------------------------------------------------------------
    */

    $message =
        trim(
            $post['message']
            ?? ''
        );

    /*
    |--------------------------------------------------------------------------
    | COMMENT / PAGE-MENTION SOURCE
    |--------------------------------------------------------------------------
    */
    $isMentionSource =
        (($post['_smert_source'] ?? '') === 'facebook_mention');

    $mentionQueueId =
        (int) ($post['_queue_id'] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | CLASSIFY FIRST
    |--------------------------------------------------------------------------
    |
    | THIS IS THE IMPORTANT PART.
    |
    | Non-incident Facebook posts are skipped BEFORE inserting
    | anything into the incidents table.
    |
    |--------------------------------------------------------------------------
    */

    $classification =
        classifyIncident(
            $message
        );

    /*
    |--------------------------------------------------------------------------
    | DETECT CANTILAN BARANGAY
    |--------------------------------------------------------------------------
    |
    | Location is taken ONLY from the 17 Cantilan barangays listed in
    | detectCantilanBarangay(). Posts without a recognized Cantilan
    | barangay are not imported.
    |
    */
    $barangay = detectCantilanBarangay($message);

    if ($barangay === null) {
        $noBarangaySkipped++;

        /*
        | A successfully fetched queue item that is not a Cantilan incident
        | must not remain in the queue forever.
        */
        if ($isMentionSource && $mentionQueueId > 0) {
            smertMarkMentionQueueProcessed(
                $pdo,
                $mentionQueueId,
                null
            );
        }

        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | ONLY INCIDENT POSTS ARE IMPORTED
    |--------------------------------------------------------------------------
    */

    if (
        empty(
            $classification['is_incident']
        )
    ) {

        $nonIncidentSkipped++;

        if ($isMentionSource && $mentionQueueId > 0) {
            smertMarkMentionQueueProcessed(
                $pdo,
                $mentionQueueId,
                null
            );
        }

        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK DUPLICATE
    |--------------------------------------------------------------------------
    */

    try {

        $check = $pdo->prepare(
            "
            SELECT i.id, i.responder_id, i.assigned_to
            FROM incidents i
            WHERE i.facebook_post_id = ?

            UNION

            SELECT i.id, i.responder_id, i.assigned_to
            FROM incident_sources src
            INNER JOIN incidents i ON i.id = src.incident_id
            WHERE src.facebook_post_id = ?

            LIMIT 1
            "
        );

        $check->execute([$facebookPostId, $facebookPostId]);
        $existing = $check->fetch();

        /*
        |--------------------------------------------------------------------------
        | EXISTING INCIDENT
        |--------------------------------------------------------------------------
        */

        if ($existing) {

            /*
            |--------------------------------------------------------------------------
            | UPDATE DETECTED BARANGAY
            |--------------------------------------------------------------------------
            |
            | Even if the Facebook post was already imported, refresh its
            | location from the current post text.
            |
            */
            try {
                $locationUpdate = $pdo->prepare(
                    "
                    UPDATE incidents
                    SET
                        location = ?,
                        emergency_keyword = ?
                    WHERE id = ?
                    "
                );

                $locationUpdate->execute([
                    $barangay,
                    $classification['emergency_keyword'] ?? '',
                    (int) $existing['id']
                ]);
            } catch (PDOException $e) {
                error_log(
                    'SMERT Facebook Barangay Location Update Error: ' .
                    $e->getMessage()
                );
            }

            /*
            |--------------------------------------------------------------------------
            | REPAIR OLD INCIDENTS WITHOUT RESPONDER
            |--------------------------------------------------------------------------
            */

            if (
                empty($existing['responder_id']) &&
                empty($existing['assigned_to'])
            ) {

                $responderId =
                    getResponderId(
                        $pdo,
                        $classification['agency']
                    );

                if ($responderId !== null) {

                    $update = $pdo->prepare(
                        "
                        UPDATE incidents
                        SET
                            location = ?,
                            emergency_keyword = ?,
                            category = ?,
                            priority = ?,
                            status = 'assigned',
                            assigned_to = ?,
                            responder_id = ?,
                            assigned_at = NOW()
                        WHERE id = ?
                        "
                    );

                    $update->execute(
                        [
                            $barangay,
                            $classification['emergency_keyword'] ?? '',
                            $classification['category'],
                            $classification['priority'],
                            $responderId,
                            $responderId,
                            (int) $existing['id']
                        ]
                    );

                    $assignmentAt = (string) $pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetchColumn();
                    $repairedResponderName = smertFetchResponderName($pdo, $responderId);
                    smertWriteFetchAuditLog(
                        $pdo,
                        'facebook_assignment_repaired',
                        'Missing responder assignment repaired for existing emergency. Incident ID: ' . (int) $existing['id'] .
                        '; Facebook post ID: ' . $facebookPostId .
                        '; assigned to: ' . $repairedResponderName .
                        ' (responder ID: ' . $responderId . ')' .
                        '; agency: ' . strtoupper((string) $classification['agency']) .
                        '; Facebook fetch time: ' . $facebookFetchedAt .
                        '; assignment time: ' . $assignmentAt . '.',
                        (int) $existing['id']
                    );

                    // Send an email only when this run repairs a missing assignment.
                    $emailResult = function_exists('smertSendAssignmentEmail')
                        ? smertSendAssignmentEmail($pdo, (int) $existing['id'], $responderId)
                        : ['success' => false, 'message' => 'Email helper is not installed.'];

                    $assignments[] = [

                        'incident_id' =>
                            (int) $existing['id'],

                        'facebook_post_id' =>
                            $facebookPostId,

                        'action' =>
                            'repaired_assignment',

                        'agency' =>
                            strtoupper(
                                $classification['agency']
                            ),

                        'category' =>
                            $classification['category'],

                        'priority' =>
                            $classification['priority'],

                        'responder_id' =>
                            $responderId,

                        'assigned_to' =>
                            $repairedResponderName,

                        'assignment_time' =>
                            $assignmentAt,

                        'facebook_fetched_at' =>
                            $facebookFetchedAt,

                        'email_alert' => $emailResult,

                        'matched_keywords' =>
                            $classification['matched_keywords'],

                        'emergency_keyword' =>
                            $classification['emergency_keyword'] ?? ''
                    ];
                }
            }

            $skipped++;

            if ($isMentionSource && $mentionQueueId > 0) {
                smertMarkMentionQueueProcessed(
                    $pdo,
                    $mentionQueueId,
                    (int) $existing['id']
                );
            }

            continue;
        }

    } catch (PDOException $e) {

        error_log(
            'SMERT Facebook Duplicate Check Error: ' .
            $e->getMessage()
        );

        $failed++;

        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | GET RESPONDER
    |--------------------------------------------------------------------------
    */

    $responderId =
        getResponderId(
            $pdo,
            $classification['agency']
        );

    /*
    |--------------------------------------------------------------------------
    | RESPONDER NOT FOUND
    |--------------------------------------------------------------------------
    */

    if ($responderId === null) {

        error_log(
            'SMERT responder not found for agency: ' .
            $classification['agency']
        );

        $failed++;

        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | TITLE
    |--------------------------------------------------------------------------
    */

    if ($message !== '') {

        /*
        | FIXED REGEX:
        | Original code had an invalid whitespace regex.
        */

        $cleanTitle =
            preg_replace(
                '/\s+/',
                ' ',
                $message
            );

        $title = function_exists('mb_substr')
            ? mb_substr(trim($cleanTitle), 0, 100, 'UTF-8')
            : substr(trim($cleanTitle), 0, 100);

    } else {

        $title =
            'Facebook Emergency Report';
    }

    /*
    |--------------------------------------------------------------------------
    | DESCRIPTION
    |--------------------------------------------------------------------------
    */

    $description =
        $message !== ''
            ? $message
            : 'Facebook emergency report imported into SMERT.';

    /*
    |--------------------------------------------------------------------------
    | LOCATION
    |--------------------------------------------------------------------------
    |
    | Only the detected Cantilan barangay is stored as the incident
    | location. No Facebook/page name or free-form location is used.
    |
    */

    $location = $barangay;

    /*
    |--------------------------------------------------------------------------
    | PRIORITY
    |--------------------------------------------------------------------------
    */

    $priority =
        $classification['priority'];

    /*
    |--------------------------------------------------------------------------
    | STATUS
    |--------------------------------------------------------------------------
    */

    $status = 'assigned';

    /*
    |--------------------------------------------------------------------------
    | FACEBOOK URL
    |--------------------------------------------------------------------------
    */

    $facebookUrl =
        $post['permalink_url']
        ?? '';

    $facebookSource =
        $isMentionSource
            ? 'facebook_mention'
            : detectFacebookMessageType($post);

    /*
    |--------------------------------------------------------------------------
    | CREATED DATE
    |--------------------------------------------------------------------------
    */

    $createdAt =
        date('Y-m-d H:i:s');

    if (
        !empty(
            $post['created_time']
            ?? ''
        )
    ) {

        $timestamp =
            strtotime(
                $post['created_time']
            );

        if (
            $timestamp !== false
        ) {

            $createdAt =
                date(
                    'Y-m-d H:i:s',
                    $timestamp
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MERGE SAME EMERGENCY EVENT
    |--------------------------------------------------------------------------
    | Same category + same Cantilan barangay + at least one shared canonical
    | emergency concept (English/Filipino/Bisaya synonyms are supported) +
    | post timestamps within the configured time window.
    | The incoming Facebook post is recorded in incident_sources so future
    | fetches will not append it again.
    |--------------------------------------------------------------------------
    */

    try {
        $windowMinutes = max(1, (int) SMERT_INCIDENT_MERGE_WINDOW_MINUTES);
        $candidateStmt = $pdo->prepare(
            "
            SELECT
                id,
                title,
                description,
                emergency_keyword,
                priority,
                responder_id,
                assigned_to,
                status,
                created_at
            FROM incidents
            WHERE location = ?
              AND category = ?
              AND created_at BETWEEN DATE_SUB(?, INTERVAL {$windowMinutes} MINUTE)
                                 AND DATE_ADD(?, INTERVAL {$windowMinutes} MINUTE)
            ORDER BY ABS(TIMESTAMPDIFF(SECOND, created_at, ?)) ASC
            LIMIT 30
            "
        );
        $candidateStmt->execute([
            $location,
            $classification['category'],
            $createdAt,
            $createdAt,
            $createdAt
        ]);

        $mergeTarget = null;
        foreach ($candidateStmt->fetchAll(PDO::FETCH_ASSOC) as $candidate) {
            if (smertHasSharedEmergencyKeyword(
                (string) ($candidate['emergency_keyword'] ?? ''),
                (string) ($classification['emergency_keyword'] ?? '')
            )) {
                $mergeTarget = $candidate;
                break;
            }
        }

        if ($mergeTarget) {
            $mergeIncidentId = (int) $mergeTarget['id'];
            $newDescription = trim((string) ($mergeTarget['description'] ?? ''));
            $incomingDescription = trim($description);

            if ($incomingDescription !== '' && $incomingDescription !== $newDescription) {
                $newDescription = $newDescription === ''
                    ? $incomingDescription
                    : $newDescription . "\\n\\n--- Additional Facebook report ---\\n" . $incomingDescription;
            }

            $mergedKeywords = smertMergeEmergencyKeywords(
                (string) ($mergeTarget['emergency_keyword'] ?? ''),
                (string) ($classification['emergency_keyword'] ?? '')
            );

            $priorityRank = ['low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];
            $oldPriority = strtolower((string) ($mergeTarget['priority'] ?? 'medium'));
            $newPriority = strtolower((string) $priority);
            $finalPriority = ($priorityRank[$newPriority] ?? 2) > ($priorityRank[$oldPriority] ?? 2)
                ? $newPriority
                : $oldPriority;

            $pdo->beginTransaction();

            $sourceInsert = $pdo->prepare(
                "
                INSERT IGNORE INTO incident_sources
                    (incident_id, facebook_post_id, facebook_post_url, source, post_created_at, message)
                VALUES (?, ?, ?, ?, ?, ?)
                "
            );
            $sourceInsert->execute([
                $mergeIncidentId,
                $facebookPostId,
                $facebookUrl,
                $facebookSource,
                $createdAt,
                $message
            ]);

            // Only update the incident if this Facebook post was newly linked.
            if ($sourceInsert->rowCount() > 0) {
                $mergeUpdate = $pdo->prepare(
                    "UPDATE incidents SET description = ?, emergency_keyword = ?, priority = ? WHERE id = ?"
                );
                $mergeUpdate->execute([
                    $newDescription,
                    $mergedKeywords,
                    $finalPriority,
                    $mergeIncidentId
                ]);
            }

            $pdo->commit();

            smertWriteFetchAuditLog(
                $pdo,
                'facebook_incident_merged',
                'Facebook report merged into existing emergency. Incident ID: ' . $mergeIncidentId .
                '; Facebook post ID: ' . $facebookPostId .
                '; location: ' . $location .
                '; category: ' . $classification['category'] .
                '; shared keywords: ' . $mergedKeywords .
                '; incoming post time: ' . $createdAt .
                '; merge window: ' . $windowMinutes . ' minutes.',
                $mergeIncidentId
            );

            if ($isMentionSource && $mentionQueueId > 0) {
                smertMarkMentionQueueProcessed($pdo, $mentionQueueId, $mergeIncidentId);
            }

            $skipped++;
            $merged++;
            $assignments[] = [
                'incident_id' => $mergeIncidentId,
                'facebook_post_id' => $facebookPostId,
                'action' => 'merged_into_existing_incident',
                'category' => $classification['category'],
                'location' => $location,
                'priority' => $finalPriority,
                'emergency_keyword' => $mergedKeywords,
                'merge_window_minutes' => $windowMinutes
            ];
            continue;
        }
    } catch (Throwable $mergeError) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SMERT incident merge error: ' . $mergeError->getMessage());
        $failed++;
        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT INCIDENT
    |--------------------------------------------------------------------------
    */

    try {

        /*
        |--------------------------------------------------------------------------
        | TRANSACTION
        |--------------------------------------------------------------------------
        */

        $pdo->beginTransaction();

        /*
        |--------------------------------------------------------------------------
        | INSERT INCIDENT
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare(
            "
            INSERT INTO incidents
            (
                title,
                description,
                emergency_keyword,
                location,
                category,
                priority,
                status,
                facebook_post_id,
                facebook_post_url,
                source,
                responder_id,
                assigned_to,
                assigned_at,
                created_at
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                NOW(),
                ?
            )
            "
        );

        $stmt->execute(
            [
                $title,
                $description,
                $classification['emergency_keyword'] ?? '',
                $location,
                $classification['category'],
                $priority,
                $status,
                $facebookPostId,
                $facebookUrl,
                $facebookSource,
                $responderId,
                $responderId,
                $createdAt
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | GET INCIDENT ID AND ACTUAL DATABASE INSERT TIME
        |--------------------------------------------------------------------------
        */

        $incidentId = (int) $pdo->lastInsertId();

        $sourceInsert = $pdo->prepare(
            "
            INSERT IGNORE INTO incident_sources
                (incident_id, facebook_post_id, facebook_post_url, source, post_created_at, message)
            VALUES (?, ?, ?, ?, ?, ?)
            "
        );
        $sourceInsert->execute([
            $incidentId,
            $facebookPostId,
            $facebookUrl,
            $facebookSource,
            $createdAt,
            $message
        ]);

        $databaseInsertedAt = (string) $pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetchColumn();
        if ($databaseInsertedAt === '') {
            $databaseInsertedAt = date('Y-m-d H:i:s');
        }
        $assignedResponderName = smertFetchResponderName($pdo, $responderId);

        /*
        |--------------------------------------------------------------------------
        | COMMIT
        |--------------------------------------------------------------------------
        */

        $pdo->commit();

        smertWriteFetchAuditLog(
            $pdo,
            'facebook_incident_inserted',
            'Emergency imported from Facebook. Incident ID: ' . $incidentId .
            '; title: ' . $title .
            '; barangay/location: ' . $location .
            '; category: ' . $classification['category'] .
            '; priority: ' . $priority .
            '; Facebook post ID: ' . $facebookPostId .
            '; Facebook post created time: ' . $createdAt .
            '; Facebook fetch time: ' . $facebookFetchedAt .
            '; database insert time: ' . $databaseInsertedAt .
            '; assigned to: ' . $assignedResponderName .
            ' (responder ID: ' . (int) $responderId . ')' .
            '; assignment time: ' . $databaseInsertedAt . '.',
            $incidentId
        );

        // Send the assignment email after the incident is safely committed.
        $emailResult = null;
        if ($responderId !== null) {
            $emailResult = function_exists('smertSendAssignmentEmail')
                ? smertSendAssignmentEmail($pdo, $incidentId, (int) $responderId)
                : ['success' => false, 'message' => 'Email helper is not installed.'];
        }

        /*
        |--------------------------------------------------------------------------
        | MARK COMMENT/PAGE-MENTION QUEUE ITEM PROCESSED
        |--------------------------------------------------------------------------
        */
        if ($isMentionSource && $mentionQueueId > 0) {
            smertMarkMentionQueueProcessed(
                $pdo,
                $mentionQueueId,
                $incidentId
            );
        }

        /*
        |--------------------------------------------------------------------------
        | IMPORT COUNT
        |--------------------------------------------------------------------------
        */

        $imported++;

        /*
        |--------------------------------------------------------------------------
        | SAVE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        $assignments[] = [

            'incident_id' =>
                $incidentId,

            'facebook_post_id' =>
                $facebookPostId,

            'action' =>
                'created',

            'agency' =>
                strtoupper(
                    $classification['agency']
                ),

            'category' =>
                $classification['category'],

            'priority' =>
                $classification['priority'],

            'responder_id' =>
                $responderId,

            'assigned_to' => $assignedResponderName,

            'facebook_post_created_at' => $createdAt,

            'facebook_fetched_at' => $facebookFetchedAt,

            'database_inserted_at' => $databaseInsertedAt,

            'assigned_at' => $databaseInsertedAt,

            'email_alert' => $emailResult,

            'matched_keywords' =>
                $classification['matched_keywords'],

            'emergency_keyword' =>
                $classification['emergency_keyword'] ?? ''
        ];

    } catch (PDOException $e) {

        /*
        |--------------------------------------------------------------------------
        | ROLLBACK
        |--------------------------------------------------------------------------
        */

        if (
            $pdo->inTransaction()
        ) {

            $pdo->rollBack();
        }

        error_log(
            'SMERT Facebook Import Error: ' .
            $e->getMessage()
        );

        $failed++;

        continue;
    }
}

$fetchFinishedAt = date('Y-m-d H:i:s');
smertWriteFetchAuditLog(
    $pdo,
    'facebook_import_summary',
    'Facebook import run finished at ' . $fetchFinishedAt . ' (Asia/Manila). Fetch started: ' . $fetchStartedAt . '; Facebook fetch completed: ' . $facebookFetchedAt . '; total posts: ' . count($posts) . '; imported emergencies: ' . $imported . '; duplicates: ' . $skipped . '; merged into existing incidents: ' . $merged . '; non-emergency skipped: ' . $nonIncidentSkipped . '; missing Cantilan barangay: ' . $noBarangaySkipped . '; failed: ' . $failed . '.'
);

/*
|--------------------------------------------------------------------------
| JSON RESPONSE
|--------------------------------------------------------------------------
*/

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

echo json_encode(
    [
        'success' => true,

        'message' =>
            'Facebook posts, Page-tagged posts, and queued Page mentions were processed. Only incident/emergency content was imported.',

        'mention_support' => [
            'page_tagged_posts' => true,
            'comment_mentions' => true,
            'comment_mentions_require_webhook' => true,
            'webhook_file' => 'api/facebook_mentions_webhook.php'
        ],

        'fetch_started_at' => $fetchStartedAt,

        'facebook_fetched_at' => $facebookFetchedAt,

        'fetch_completed_at' => $facebookFetchedAt,

        'server_timezone' => 'Asia/Manila',

        'total_facebook_posts' =>
            count($posts),

        'normal_page_fetch_success' =>
            $normalResult['success'] === true,

        'tagged_page_fetch_success' =>
            ($taggedResult['success'] ?? false) === true,

        // Diagnostic details: safe to show; never include access tokens.
        'tagged_page_http_code' =>
            $taggedResult['http_code'] ?? null,

        'tagged_page_error' =>
            $taggedResult['error'] ?? null,

        'tagged_page_facebook_error' =>
            isset($taggedResult['facebook_error']) && is_array($taggedResult['facebook_error'])
                ? [
                    'type' => $taggedResult['facebook_error']['type'] ?? null,
                    'code' => $taggedResult['facebook_error']['code'] ?? null,
                    'error_subcode' => $taggedResult['facebook_error']['error_subcode'] ?? null,
                    'message' => $taggedResult['facebook_error']['message'] ?? null,
                    'fbtrace_id' => $taggedResult['facebook_error']['fbtrace_id'] ?? null,
                ]
                : null,

        'tagged_page_posts' =>
            isset($taggedResult['data']['data'])
                && is_array($taggedResult['data']['data'])
                    ? count($taggedResult['data']['data'])
                    : 0,

        'queued_page_mentions' =>
            count($mentionQueueRows),

        'imported' =>
            $imported,

        'skipped_duplicates' =>
            $skipped,

        'merged_into_existing_incidents' =>
            $merged,

        'merge_window_minutes' =>
            (int) SMERT_INCIDENT_MERGE_WINDOW_MINUTES,

        'skipped_non_incident_posts' =>
            $nonIncidentSkipped,

        'skipped_no_cantilan_barangay' =>
            $noBarangaySkipped,

        'failed' =>
            $failed,

        'queue_note' =>
            'Queued Facebook mentions are marked processed after successful fetch/classification so the same item is not retried forever.',

        'automatic_assignments' =>
            $assignments,

        'timeline_note' => 'Facebook fetch timestamps and database insert timestamps are recorded in the audit_logs descriptions and returned for each newly imported incident. All displayed times use Asia/Manila.',

        'emergency_keyword_column' =>
            'incidents.emergency_keyword',

        'keyword_language_support' => [
            'english' => true,
            'bisaya_cebuano' => true,
            'tagalog_filipino' => true,
            'expanded_keyword_groups' =>
                $GLOBALS['smertKeywordCounts'] ?? [
                    'bfp' => 0,
                    'pnp' => 0,
                    'mdrrmo' => 0,
                    'critical' => 0,
                    'high' => 0
                ]
        ]
    ],
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);
?>
