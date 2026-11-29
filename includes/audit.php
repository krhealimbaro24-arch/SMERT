<?php
declare(strict_types=1);

/**
 * SMERT shared audit logger
 * File: /includes/audit.php
 *
 * Include after config/database.php. Supports $pdo (PDO) or $conn (mysqli).
 */

if (!function_exists('smertAuditLog')) {
    function smertAuditLog(
        string $action,
        ?string $tableName = null,
        ?int $recordId = null,
        ?string $description = null,
        ?int $actorUserId = null
    ): bool {
        global $pdo, $conn;

        try {
            if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
                @session_start();
            }

            if ($actorUserId === null && isset($_SESSION['user_id'])) {
                $actorUserId = (int) $_SESSION['user_id'];
            }

            // A null user_id is valid for automated/system events.
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            if ($ip !== null && strlen($ip) > 45) {
                $ip = substr($ip, 0, 45);
            }

            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            if ($userAgent !== null) {
                $userAgent = substr($userAgent, 0, 500);
            }

            $action = substr(trim($action), 0, 100);
            if ($action === '') {
                return false;
            }

            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare(
                    'INSERT INTO audit_logs
                     (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
                     VALUES (:user_id, :action, :table_name, :record_id, :description, :ip, :ua, NOW())'
                );
                return $stmt->execute([
                    ':user_id' => $actorUserId,
                    ':action' => $action,
                    ':table_name' => $tableName,
                    ':record_id' => $recordId,
                    ':description' => $description,
                    ':ip' => $ip,
                    ':ua' => $userAgent
                ]);
            }

            if (isset($conn) && $conn instanceof mysqli) {
                $stmt = $conn->prepare(
                    'INSERT INTO audit_logs
                     (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
                );
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param(
                    'ississs',
                    $actorUserId,
                    $action,
                    $tableName,
                    $recordId,
                    $description,
                    $ip,
                    $userAgent
                );
                $ok = $stmt->execute();
                $stmt->close();
                return $ok;
            }
        } catch (Throwable $e) {
            // Audit failures must not expose SQL details or break the main operation.
            error_log('SMERT audit logger error: ' . $e->getMessage());
        }

        return false;
    }
}
