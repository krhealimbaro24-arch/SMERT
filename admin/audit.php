<?php
declare(strict_types=1);

/**
 * SMERT shared audit logger.
 *
 * Usage:
 *   smertAuditLog('incident_updated', 'incidents', $incidentId,
 *       'Updated incident status from pending to responding.');
 *
 * Include this file after database.php and after session_start().
 */
if (!function_exists('smertAuditLog')) {
    function smertAuditLog(
        string $action,
        ?string $tableName = null,
        ?int $recordId = null,
        ?string $description = null,
        ?int $userId = null
    ): bool {
        global $pdo, $conn;

        $userId = $userId ?? (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
        $ipAddress = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);

        try {
            $sql = "INSERT INTO audit_logs
                (user_id, action, table_name, record_id, description, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";

            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare($sql);
                return $stmt->execute([
                    $userId,
                    substr($action, 0, 100),
                    $tableName,
                    $recordId,
                    $description,
                    $ipAddress,
                    $userAgent
                ]);
            }

            if (isset($conn) && $conn instanceof mysqli) {
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    return false;
                }

                $uid = $userId;
                $act = substr($action, 0, 100);
                $tbl = $tableName;
                $rid = $recordId;
                $desc = $description;
                $ip = $ipAddress;
                $ua = $userAgent;

                $stmt->bind_param('ississs', $uid, $act, $tbl, $rid, $desc, $ip, $ua);
                $ok = $stmt->execute();
                $stmt->close();
                return $ok;
            }
        } catch (Throwable $e) {
            // Logging must not break the user's main operation.
            error_log('SMERT audit log error: ' . $e->getMessage());
        }

        return false;
    }
}
