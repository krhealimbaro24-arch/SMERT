```php
<?php
/**
 * ============================================================
 * SMERT
 * Social Media Emergency Response Tracker
 * ============================================================
 *
 * File:
 * ajax/live_stats.php
 *
 * Purpose:
 * - Provide live dashboard statistics
 * - Used by index.php
 * - Refreshes every 5 seconds
 * ============================================================
 */



header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../config/database.php';

try {

    $db = get_db();

    /*
    |--------------------------------------------------------------------------
    | ACTIVE INCIDENTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT COUNT(*)
        FROM incidents
        WHERE status NOT IN (
            'resolved',
            'completed',
            'closed',
            'cancelled'
        )
    ");

    $activeIncidents = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | ACTIVE RESPONDERS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT COUNT(*)
        FROM users
        WHERE role = 'responder'
          AND status = 'active'
    ");

    $totalResponders = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | TOTAL FACEBOOK REPORTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT COUNT(*)
        FROM facebook_posts
    ");

    $totalReports = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | DETECTED FACEBOOK REPORTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT COUNT(*)
        FROM facebook_posts
        WHERE detected = 1
    ");

    $detectedReports = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | PRIORITY COUNTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT
            priority,
            COUNT(*) AS total
        FROM incidents
        WHERE status NOT IN (
            'resolved',
            'completed',
            'closed',
            'cancelled'
        )
        GROUP BY priority
    ");

    $priority = [
        'critical' => 0,
        'high'     => 0,
        'medium'   => 0,
        'low'      => 0
    ];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        $key = strtolower(
            (string) $row['priority']
        );

        if (isset($priority[$key])) {

            $priority[$key] =
                (int) $row['total'];

        }

    }


    /*
    |--------------------------------------------------------------------------
    | LATEST INCIDENTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT
            id,
            title,
            location,
            category,
            priority,
            status,
            source,
            created_at
        FROM incidents
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $latest = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


    /*
    |--------------------------------------------------------------------------
    | TODAY'S COUNTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT COUNT(*)
        FROM incidents
        WHERE DATE(created_at) = CURDATE()
    ");

    $todayIncidents = (int) $stmt->fetchColumn();


    $stmt = $db->query("
        SELECT COUNT(*)
        FROM facebook_posts
        WHERE DATE(created_at) = CURDATE()
    ");

    $todayReports = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    echo json_encode(
        [
            'success' => true,

            'timestamp' => date(
                'Y-m-d H:i:s'
            ),

            'activeIncidents' =>
                $activeIncidents,

            'totalResponders' =>
                $totalResponders,

            'totalReports' =>
                $totalReports,

            'detectedReports' =>
                $detectedReports,

            'todayIncidents' =>
                $todayIncidents,

            'todayReports' =>
                $todayReports,

            'priority' =>
                $priority,

            'latest' =>
                $latest
        ],
        JSON_UNESCAPED_SLASHES
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'success' => false,

            'message' =>
                'Unable to retrieve live SMERT statistics.',

            /*
             * Keep the actual database error out of production
             * responses for security.
             */
            'activeIncidents' => 0,
            'totalResponders' => 0,
            'totalReports' => 0,
            'detectedReports' => 0,

            'priority' => [
                'critical' => 0,
                'high' => 0,
                'medium' => 0,
                'low' => 0
            ],

            'latest' => []
        ],
        JSON_UNESCAPED_SLASHES
    );

}
```
