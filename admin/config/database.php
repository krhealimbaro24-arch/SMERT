<?php

/**
 * SMERT
 * Social Media Emergency Response Tracker
 * config/database.php
 */

/*
|--------------------------------------------------------------------------
| Database Configuration
|--------------------------------------------------------------------------
*/

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'u141013718_smerts');
define('DB_USER', 'u141013718_smerts');
define('DB_PASS', 'RfcVtEm*?9');
define('DB_CHARSET', 'utf8mb4');

/*
|--------------------------------------------------------------------------
| PDO Connection Holder
|--------------------------------------------------------------------------
*/

$pdo = null;

/*
|--------------------------------------------------------------------------
| Create PDO Connection
|--------------------------------------------------------------------------
*/

try {

    $dsn = 'mysql:host=' . DB_HOST .
           ';port=' . DB_PORT .
           ';dbname=' . DB_NAME .
           ';charset=' . DB_CHARSET;

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false
        ]
    );

} catch (PDOException $e) {

    error_log('SMERT Database Error: ' . $e->getMessage());

    $requestUri = $_SERVER['REQUEST_URI'] ?? '';

    // API response
    if (strpos($requestUri, '/api/') !== false) {

        http_response_code(500);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Web response
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>SMERT - Database Error</title>
    </head>
    <body>
        <h1>SMERT Database Error</h1>
        <p>Unable to connect to the database.</p>
        <p>Please check MySQL and your configuration.</p>
    </body>
    </html>
    <?php
    exit;
}

/*
|--------------------------------------------------------------------------
| GET DATABASE CONNECTION FUNCTION (FIX)
|--------------------------------------------------------------------------
*/

function get_db(): PDO
{
    global $pdo;

    if (!$pdo) {
        throw new Exception("Database connection not initialized.");
    }

    return $pdo;
}