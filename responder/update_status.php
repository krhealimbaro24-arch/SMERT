<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';


/*
|--------------------------------------------------------------------------
| RESPONDER AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (function_exists('requireResponder')) {

    requireResponder();

} elseif (function_exists('require_responder')) {

    require_responder();

} else {

    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role']) ||
        strtolower($_SESSION['role']) !== 'responder'
    ) {
        header('Location: ../login.php');
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$db = null;
$dbType = null;

if (isset($pdo) && $pdo instanceof PDO) {

    $db = $pdo;
    $dbType = 'pdo';

} elseif (isset($conn) && $conn instanceof mysqli) {

    $db = $conn;
    $dbType = 'mysqli';
}


if (!$db) {
    die('Database connection is not available.');
}


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/



/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


$csrfToken =
    $_SESSION['csrf_token'];


/*
|--------------------------------------------------------------------------
| RESPONDER ID
|--------------------------------------------------------------------------
*/

$responderId =
    (int) (
        $_SESSION['user_id']
        ?? 0
    );


if ($responderId <= 0) {

    header(
        'Location: ../login.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| INCIDENT ID
|--------------------------------------------------------------------------
*/

$incidentId =
    filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );


if (!$incidentId) {

    header(
        'Location: incidents.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| ACTION
|--------------------------------------------------------------------------
*/

$requestedAction =
    strtolower(
        trim(
            $_GET['action']
            ?? ''
        )
    );


/*
|--------------------------------------------------------------------------
| DATABASE HELPERS
|--------------------------------------------------------------------------
*/

function dbBegin()
{
    global $db, $dbType;

    if ($dbType === 'pdo') {

        $db->beginTransaction();

    } else {

        $db->begin_transaction();
    }
}


function dbCommit()
{
    global $db, $dbType;

    if ($dbType === 'pdo') {

        $db->commit();

    } else {

        $db->commit();
    }
}


function dbRollback()
{
    global $db, $dbType;

    if ($dbType === 'pdo') {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

    } else {

        $db->rollback();
    }
}


function executeStatement(
    $sql,
    $params = []
) {
    global $db, $dbType;

    if ($dbType === 'pdo') {

        $stmt =
            $db->prepare($sql);

        $stmt->execute($params);

        return $stmt;
    }


    $stmt =
        $db->prepare($sql);


    if (!$stmt) {
        throw new Exception(
            'Database statement preparation failed.'
        );
    }


    if (!empty($params)) {

        $types = '';

        foreach ($params as $param) {

            if (is_int($param)) {

                $types .= 'i';

            } elseif (is_float($param)) {

                $types .= 'd';

            } else {

                $types .= 's';
            }
        }


        $stmt->bind_param(
            $types,
            ...$params
        );
    }


    $stmt->execute();

    return $stmt;
}



try {
    executeStatement("CREATE TABLE IF NOT EXISTS authorized_personnel (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL DEFAULT NULL,
        full_name VARCHAR(200) NOT NULL,
        designation VARCHAR(150) NOT NULL DEFAULT 'Authorized Personnel',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_authorized_personnel_active (is_active),
        KEY idx_authorized_personnel_owner (created_by)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Upgrade installations that still have the earlier user-linked table.
    try {
        executeStatement("ALTER TABLE authorized_personnel ADD COLUMN full_name VARCHAR(200) NULL AFTER user_id");
    } catch (Throwable $ignored) {
        // Column already exists.
    }
    try {
        executeStatement("ALTER TABLE authorized_personnel MODIFY user_id INT UNSIGNED NULL DEFAULT NULL");
    } catch (Throwable $ignored) {
        // Keep the page usable if the legacy schema has a restrictive foreign key.
    }
    try {
        executeStatement("ALTER TABLE authorized_personnel ADD INDEX idx_authorized_personnel_owner (created_by)");
    } catch (Throwable $ignored) {
        // Index already exists.
    }
} catch (Throwable $e) {
    die('Unable to initialize authorized personnel table: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

function fetchOne(
    $sql,
    $params = []
) {
    global $db, $dbType;

    $stmt =
        executeStatement(
            $sql,
            $params
        );


    if ($dbType === 'pdo') {

        $row =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );

        return $row ?: null;
    }


    $result =
        $stmt->get_result();


    if (!$result) {
        return null;
    }


    $row =
        $result->fetch_assoc();


    return $row ?: null;
}


function fetchAllRows($sql, $params = [])
{
    global $dbType;

    $stmt = executeStatement($sql, $params);

    if ($dbType === 'pdo') {
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}


/*
|--------------------------------------------------------------------------
| LOAD INCIDENT
|--------------------------------------------------------------------------
|
| FOR UPDATE locks the row during the transaction when accepting.
|--------------------------------------------------------------------------
*/

try {

    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {

        /*
        |--------------------------------------------------------------------------
        | CSRF CHECK
        |--------------------------------------------------------------------------
        */

        $postedToken =
            $_POST['csrf_token']
            ?? '';


        if (
            !hash_equals(
                $csrfToken,
                $postedToken
            )
        ) {

            throw new Exception(
                'Invalid security token. Please refresh the page and try again.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | POST INCIDENT ID
        |--------------------------------------------------------------------------
        */

        $postIncidentId =
            filter_input(
                INPUT_POST,
                'incident_id',
                FILTER_VALIDATE_INT
            );


        if (
            !$postIncidentId ||
            $postIncidentId !== $incidentId
        ) {

            throw new Exception(
                'Invalid incident.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | POST ACTION
        |--------------------------------------------------------------------------
        */

        $action =
            strtolower(
                trim(
                    $_POST['action']
                    ?? ''
                )
            );


        /*
        |--------------------------------------------------------------------------
        | ACCEPT INCIDENT
        |--------------------------------------------------------------------------
        */

        if ($action === 'accept') {

            dbBegin();


            /*
            |--------------------------------------------------------------------------
            | Lock the incident row.
            |--------------------------------------------------------------------------
            */

            $incident =
                fetchOne(
                    "SELECT
                        id,
                        title,
                        description,
                        location,
                        status,
                        priority,
                        assigned_to,
                        assigned_group_id,
                        authorized_person,
                        created_at,
                        updated_at
                     FROM incidents
                     WHERE id = ?
                     FOR UPDATE",
                    [
                        $incidentId
                    ]
                );


            if (!$incident) {

                throw new Exception(
                    'Incident not found.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Already assigned to this responder
            |--------------------------------------------------------------------------
            */

            if (
                (int) (
                    $incident['assigned_to']
                    ?? 0
                )
                ===
                $responderId
            ) {

                dbCommit();


                $_SESSION['success_message'] =
                    'This incident is already assigned to you.';


                header(
                    'Location: incidents.php?id='
                    . $incidentId
                );

                exit;
            }


            /*
            |--------------------------------------------------------------------------
            | Already assigned to someone else
            |--------------------------------------------------------------------------
            */

            if (
                !empty(
                    $incident['assigned_to']
                )
            ) {

                dbRollback();


                throw new Exception(
                    'This incident has already been assigned to another responder.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Only certain statuses can be accepted.
            |--------------------------------------------------------------------------
            */

            $currentStatus =
                strtolower(
                    trim(
                        $incident['status']
                        ?? ''
                    )
                );


            $acceptableStatuses = [
                'pending',
                'new',
                'reported'
            ];


            if (
                !in_array(
                    $currentStatus,
                    $acceptableStatuses,
                    true
                )
            ) {

                throw new Exception(
                    'This incident is no longer available for acceptance.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | CLAIM INCIDENT
            |--------------------------------------------------------------------------
            */

            executeStatement(
                "UPDATE incidents
                 SET
                    assigned_to = ?,
                    status = 'assigned',
                    updated_at = NOW()
                 WHERE id = ?
                 AND assigned_to IS NULL",
                [
                    $responderId,
                    $incidentId
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | Verify claim.
            |--------------------------------------------------------------------------
            */

            $claimedIncident =
                fetchOne(
                    "SELECT
                        id,
                        assigned_to,
                        status
                     FROM incidents
                     WHERE id = ?
                     LIMIT 1",
                    [
                        $incidentId
                    ]
                );


            if (
                !$claimedIncident ||
                (int) (
                    $claimedIncident['assigned_to']
                    ?? 0
                )
                !==
                $responderId
            ) {

                throw new Exception(
                    'The incident could not be assigned to you. It may have been claimed by another responder.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | CREATE ADMIN NOTIFICATION
            |--------------------------------------------------------------------------
            |
            | The notification table is optional. If it does not exist,
            | the incident update itself will still be completed.
            |--------------------------------------------------------------------------
            */

            try {

                /*
                | Notify administrators.
                |
                | This query assumes:
                |
                | notifications
                | - user_id
                | - title
                | - message
                | - type
                | - incident_id
                | - is_read
                | - created_at
                */

                $admins =
                    [];


                global $db, $dbType;


                if ($dbType === 'pdo') {

                    $adminStmt =
                        $db->prepare(
                            "SELECT id
                             FROM users
                             WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                        );

                    $adminStmt->execute();

                    $admins =
                        $adminStmt->fetchAll(
                            PDO::FETCH_ASSOC
                        );

                } else {

                    $adminStmt =
                        $db->prepare(
                            "SELECT id
                             FROM users
                             WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                        );

                    $adminStmt->execute();

                    $adminResult =
                        $adminStmt->get_result();

                    $admins =
                        $adminResult
                            ? $adminResult->fetch_all(
                                MYSQLI_ASSOC
                            )
                            : [];
                }


                foreach ($admins as $admin) {

                    try {

                        executeStatement(
                            "INSERT INTO notifications
                            (
                                user_id,
                                title,
                                message,
                                type,
                                incident_id,
                                is_read,
                                created_at
                            )
                            VALUES
                            (
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                0,
                                NOW()
                            )",
                            [
                                (int) $admin['id'],
                                'Incident Accepted',
                                'Responder #' . $responderId
                                    . ' accepted incident #'
                                    . $incidentId
                                    . '.',
                                'incident',
                                $incidentId
                            ]
                        );

                    } catch (Throwable $notificationError) {

                        /*
                        | Notification failure should not undo
                        | the successful incident assignment.
                        */
                    }
                }

            } catch (Throwable $notificationError) {

                /*
                | Notification table may not exist yet.
                */
            }


            dbCommit();


            $_SESSION['success_message'] =
                'Incident #' .
                $incidentId .
                ' has been assigned to you.';


            header(
                'Location: incidents.php?id='
                . $incidentId
            );

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | UPDATE STATUS
        |--------------------------------------------------------------------------
        */

        if ($action === 'update_status') {

            $newStatus =
                strtolower(
                    trim(
                        $_POST['status']
                        ?? ''
                    )
                );


            /*
            |--------------------------------------------------------------------------
            | Allowed responder statuses
            |--------------------------------------------------------------------------
            */

            $allowedStatuses = [

                'assigned',
                'responding',
                'on_scene',
                'in_progress',
                'resolved'

            ];


            if (
                !in_array(
                    $newStatus,
                    $allowedStatuses,
                    true
                )
            ) {

                throw new Exception(
                    'Invalid incident status.'
                );
            }


            $authorizedPerson = trim((string)($_POST['authorized_person'] ?? ''));
            if (mb_strlen($authorizedPerson, 'UTF-8') > 200) {
                throw new Exception('Authorized person name must be 200 characters or less.');
            }
            if ($authorizedPerson !== '') {
                $authorizedMatch = fetchOne(
                    "SELECT id
                     FROM authorized_personnel
                     WHERE full_name = ?
                       AND is_active = 1
                       AND created_by = ?
                     LIMIT 1",
                    [$authorizedPerson, $responderId]
                );

                // Keep a previously saved authorized person valid when the
                // personnel entry was later deactivated or removed. This
                // prevents an unrelated status update from clearing/rejecting it.
                if (!$authorizedMatch) {
                    $previousAuthorizedPerson = fetchOne(
                        "SELECT authorized_person
                         FROM incidents
                         WHERE id = ? AND assigned_to = ?
                         LIMIT 1",
                        [$incidentId, $responderId]
                    );

                    $previousName = trim((string)($previousAuthorizedPerson['authorized_person'] ?? ''));
                    if ($previousName !== '' && $previousName === $authorizedPerson) {
                        $authorizedMatch = ['id' => 0];
                    }
                }

                if (!$authorizedMatch) {
                    throw new Exception('Please select an active person from your Authorized Personnel list.');
                }
            }

            $postedGroupId = trim((string)($_POST['assigned_group_id'] ?? ''));
            $postedGroupId = ($postedGroupId === '') ? null : filter_var($postedGroupId, FILTER_VALIDATE_INT);
            if ($postedGroupId === false || ($postedGroupId !== null && (int)$postedGroupId <= 0)) {
                throw new Exception('Please select a valid response group.');
            }
            if ($postedGroupId !== null) {
                $validGroup = fetchOne(
                    "SELECT id
                     FROM responder_groups
                     WHERE id = ?
                       AND created_by = ?
                       AND is_active = 1
                     LIMIT 1",
                    [(int)$postedGroupId, $responderId]
                );
                if (!$validGroup) {
                    throw new Exception('The selected response group does not exist or is inactive.');
                }
                $postedGroupId = (int)$postedGroupId;
            }

            dbBegin();


            /*
            |--------------------------------------------------------------------------
            | Lock and load incident
            |--------------------------------------------------------------------------
            */

            $incident =
                fetchOne(
                    "SELECT
                        id,
                        title,
                        description,
                        location,
                        status,
                        priority,
                        assigned_to,
                        assigned_group_id,
                        authorized_person,
                        created_at,
                        updated_at
                     FROM incidents
                     WHERE id = ?
                     FOR UPDATE",
                    [
                        $incidentId
                    ]
                );


            if (!$incident) {

                throw new Exception(
                    'Incident not found.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | OWNERSHIP CHECK
            |--------------------------------------------------------------------------
            */

            if (
                (int) (
                    $incident['assigned_to']
                    ?? 0
                )
                !==
                $responderId
            ) {

                throw new Exception(
                    'You are not authorized to update this incident.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Prevent updates to closed/cancelled incidents.
            |--------------------------------------------------------------------------
            */

            $currentStatus =
                strtolower(
                    trim(
                        $incident['status']
                        ?? ''
                    )
                );


            $lockedStatuses = [
                'closed',
                'cancelled'
            ];


            if (
                in_array(
                    $currentStatus,
                    $lockedStatuses,
                    true
                )
            ) {

                throw new Exception(
                    'This incident is already closed or cancelled.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | RESOLUTION VERIFICATION REQUEST
            |--------------------------------------------------------------------------
            | A responder cannot mark an incident as resolved directly.
            | The responder must provide a completion summary and evidence
            | reference. The incident remains in_progress until an admin
            | approves the request in admin/resolution_reviews.php.
            */

            if ($newStatus === 'resolved') {
                if ($currentStatus !== 'in_progress') {
                    throw new Exception(
                        'An incident can only be submitted for resolution review after it reaches In Progress.'
                    );
                }

                $resolutionNotes = trim((string)($_POST['resolution_notes'] ?? ''));
                $evidenceReference = trim((string)($_POST['evidence_reference'] ?? ''));
                $evidenceImagePath = null;
                if (!empty($_FILES['evidence_image']['name'])) {
                    $upload = $_FILES['evidence_image'];
                    if ($upload['error'] !== UPLOAD_ERR_OK) throw new Exception('Evidence image upload failed.');
                    if ($upload['size'] > 8 * 1024 * 1024) throw new Exception('Evidence image must be 8 MB or smaller.');
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($upload['tmp_name']);
                    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                    if (!isset($extensions[$mime])) throw new Exception('Evidence must be JPG, PNG, or WEBP.');
                    $uploadDir = __DIR__ . '/../uploads/resolution_evidence';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) throw new Exception('Cannot create evidence upload folder.');
                    $safeName = 'incident_' . $incidentId . '_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
                    if (!move_uploaded_file($upload['tmp_name'], $uploadDir . '/' . $safeName)) throw new Exception('Could not save evidence image.');
                    $evidenceImagePath = 'uploads/resolution_evidence/' . $safeName;
                }

                if (mb_strlen($resolutionNotes, 'UTF-8') < 20) {
                    throw new Exception(
                        'Please provide a resolution summary of at least 20 characters.'
                    );
                }

                if (mb_strlen($evidenceReference, 'UTF-8') < 5) {
                    throw new Exception(
                        'Please provide evidence details or a link/reference (at least 5 characters).'
                    );
                }

                $existingRequest = fetchOne(
                    "SELECT id
                     FROM incident_resolution_requests
                     WHERE incident_id = ?
                       AND request_status = 'pending'
                     ORDER BY id DESC
                     LIMIT 1
                     FOR UPDATE",
                    [$incidentId]
                );

                $resolutionRequestId = null;
                if ($existingRequest) {
                    $resolutionRequestId = (int)$existingRequest['id'];
                    executeStatement(
                        "UPDATE incident_resolution_requests
                         SET responder_id = ?,
                             resolution_notes = ?,
                             evidence_reference = ?,
                             evidence_image = COALESCE(?, evidence_image),
                             submitted_at = NOW(),
                             reviewed_by = NULL,
                             reviewed_at = NULL,
                             review_notes = NULL
                         WHERE id = ?",
                        [
                            $responderId,
                            $resolutionNotes,
                            $evidenceReference,
                            $evidenceImagePath,
                            (int)$existingRequest['id']
                        ]
                    );
                } else {
                    executeStatement(
                        "INSERT INTO incident_resolution_requests
                         (incident_id, responder_id, resolution_notes, evidence_reference, evidence_image,
                          request_status, submitted_at)
                         VALUES (?, ?, ?, ?, ?, 'pending', NOW())",
                        [
                            $incidentId,
                            $responderId,
                            $resolutionNotes,
                            $evidenceReference,
                            $evidenceImagePath
                        ]
                    );
                    if ($dbType === 'pdo') {
                        $resolutionRequestId = (int)$db->lastInsertId();
                    } else {
                        $resolutionRequestId = (int)$db->insert_id;
                    }
                }

                // Immutable audit entry: responder submitted or resubmitted a resolution request.
                executeStatement(
                    "INSERT INTO incident_resolution_audit
                     (incident_id, request_id, event_type, actor_user_id, actor_role,
                      from_status, to_status, action_notes, ip_address, user_agent, created_at)
                     VALUES (?, ?, 'resolution_requested', ?, ?, ?, 'in_progress', ?, ?, ?, NOW())",
                    [
                        $incidentId,
                        $resolutionRequestId,
                        $responderId,
                        strtolower(str_replace([' ', '-'], '_', (string)($_SESSION['role'] ?? 'responder'))),
                        $currentStatus,
                        $resolutionNotes . "\nEvidence: " . $evidenceReference,
                        substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                        substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500)
                    ]
                );

                // Best-effort notification to administrators and designated approvers.
                try {
                    $adminRows = fetchOne(
                        "SELECT COUNT(*) AS total
                         FROM users
                         WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                    );
                    // Notification delivery is optional; the review queue is authoritative.
                    $adminStmt = executeStatement(
                        "SELECT id FROM users WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                    );
                    if ($dbType === 'pdo') {
                        $adminUsers = $adminStmt->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                        $adminResult = $adminStmt->get_result();
                        $adminUsers = $adminResult ? $adminResult->fetch_all(MYSQLI_ASSOC) : [];
                    }

                    foreach ($adminUsers as $adminUser) {
                        try {
                            executeStatement(
                                "INSERT INTO notifications
                                 (user_id, title, message, type, incident_id, is_read, created_at)
                                 VALUES (?, ?, ?, ?, ?, 0, NOW())",
                                [
                                    (int)$adminUser['id'],
                                    'Incident Resolution Needs Review',
                                    'Responder #' . $responderId . ' submitted incident #' . $incidentId . ' for resolution approval.',
                                    'incident',
                                    $incidentId
                                ]
                            );
                        } catch (Throwable $notificationError) {
                            // Do not block the resolution request if notifications are unavailable.
                        }
                    }
                } catch (Throwable $notificationError) {
                    // The admin review queue remains available even without notifications.
                }

                dbCommit();

                $_SESSION['success_message'] =
                    'Resolution request submitted. Incident #' . $incidentId .
                    ' will remain In Progress until an administrator verifies and approves it.';

                header('Location: incidents.php?id=' . $incidentId);
                exit;
            }

            /*
            |--------------------------------------------------------------------------
            | STATUS TRANSITIONS
            |--------------------------------------------------------------------------
            */

            $validTransitions = [

                'assigned' => [
                    'assigned',
                    'responding'
                ],

                'responding' => [
                    'responding',
                    'on_scene'
                ],

                'on_scene' => [
                    'on_scene',
                    'in_progress'
                ],

                'in_progress' => [
                    'in_progress'
                ],

                /*
                | Allow recovery if an older incident
                | has another active status.
                */

                'pending' => [
                    'assigned',
                    'responding'
                ],

                'new' => [
                    'assigned',
                    'responding'
                ],

                'reported' => [
                    'assigned',
                    'responding'
                ]

            ];


            if (
                isset(
                    $validTransitions[
                        $currentStatus
                    ]
                )
            ) {

                if (
                    !in_array(
                        $newStatus,
                        $validTransitions[
                            $currentStatus
                        ],
                        true
                    )
                ) {

                    throw new Exception(
                        'Invalid status transition from "' .
                        ucwords(
                            str_replace(
                                '_',
                                ' ',
                                $currentStatus
                            )
                        ) .
                        '" to "' .
                        ucwords(
                            str_replace(
                                '_',
                                ' ',
                                $newStatus
                            )
                        ) .
                        '".'
                    );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | UPDATE INCIDENT
            |--------------------------------------------------------------------------
            */

            executeStatement(
                "UPDATE incidents
                 SET
                    status = ?,
                    authorized_person = ?,
                    assigned_group_id = ?,
                    updated_at = NOW()
                 WHERE id = ?
                 AND assigned_to = ?",
                [
                    $newStatus,
                    $authorizedPerson,
                    $postedGroupId,
                    $incidentId,
                    $responderId
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | NOTIFY ADMINS
            |--------------------------------------------------------------------------
            */

            try {

                global $db, $dbType;


                $admins = [];


                if ($dbType === 'pdo') {

                    $adminStmt =
                        $db->prepare(
                            "SELECT id
                             FROM users
                             WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                        );

                    $adminStmt->execute();

                    $admins =
                        $adminStmt->fetchAll(
                            PDO::FETCH_ASSOC
                        );

                } else {

                    $adminStmt =
                        $db->prepare(
                            "SELECT id
                             FROM users
                             WHERE LOWER(REPLACE(REPLACE(role, ' ', '_'), '-', '_')) IN ('admin','mdrrmo','mdrrmo_personnel','incident_commander','authorized_responder','authorised_responder')"
                        );

                    $adminStmt->execute();

                    $adminResult =
                        $adminStmt->get_result();

                    $admins =
                        $adminResult
                            ? $adminResult->fetch_all(
                                MYSQLI_ASSOC
                            )
                            : [];
                }


                foreach ($admins as $admin) {

                    try {

                        executeStatement(
                            "INSERT INTO notifications
                            (
                                user_id,
                                title,
                                message,
                                type,
                                incident_id,
                                is_read,
                                created_at
                            )
                            VALUES
                            (
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                0,
                                NOW()
                            )",
                            [
                                (int) $admin['id'],
                                'Incident Status Updated',
                                'Incident #'
                                    . $incidentId
                                    . ' status changed to '
                                    . ucwords(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $newStatus
                                        )
                                    )
                                    . '.',
                                'incident',
                                $incidentId
                            ]
                        );

                    } catch (Throwable $notificationError) {

                        /*
                        | Ignore notification errors.
                        */
                    }
                }

            } catch (Throwable $notificationError) {

                /*
                | Notification system is optional.
                */
            }


            dbCommit();


            $_SESSION['success_message'] =
                'Incident #' .
                $incidentId .
                ' status updated to ' .
                ucwords(
                    str_replace(
                        '_',
                        ' ',
                        $newStatus
                    )
                ) .
                '.';


            header(
                'Location: incidents.php?id='
                . $incidentId
            );

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | UNKNOWN ACTION
        |--------------------------------------------------------------------------
        */

        throw new Exception(
            'Invalid action.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | LOAD INCIDENT FOR DISPLAY
    |--------------------------------------------------------------------------
    */

    $incident =
        fetchOne(
            "SELECT
                i.id,
                i.title,
                i.description,
                i.location,
                i.status,
                i.priority,
                i.assigned_to,
                i.assigned_group_id,
                i.authorized_person,
                i.created_at,
                i.updated_at,
                u.name AS responder_name
             FROM incidents i
             LEFT JOIN users u
                ON u.id = i.assigned_to
             WHERE i.id = ?
             LIMIT 1",
            [
                $incidentId
            ]
        );


    if (!$incident) {

        throw new Exception(
            'Incident not found.'
        );
    }


} catch (Throwable $e) {

    /*
    |--------------------------------------------------------------------------
    | ROLLBACK ON ERROR
    |--------------------------------------------------------------------------
    */

    try {
        dbRollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors.
    }


    $_SESSION['error_message'] =
        $e->getMessage();


    header(
        'Location: incidents.php?id='
        . $incidentId
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| SUCCESS / ERROR MESSAGE
|--------------------------------------------------------------------------
*/

$successMessage =
    $_SESSION['success_message']
    ?? '';


$errorMessage =
    $_SESSION['error_message']
    ?? '';


unset(
    $_SESSION['success_message'],
    $_SESSION['error_message']
);


/*
|--------------------------------------------------------------------------
| INCIDENT VALUES
|--------------------------------------------------------------------------
*/

$currentStatus =
    strtolower(
        trim(
            $incident['status']
            ?? 'pending'
        )
    );


$currentPriority =
    strtolower(
        trim(
            $incident['priority']
            ?? 'normal'
        )
    );


$isAssignedToMe =
    (
        (int) (
            $incident['assigned_to']
            ?? 0
        )
        ===
        $responderId
    );


$isUnassigned =
    empty(
        $incident['assigned_to']
    );


/*
|--------------------------------------------------------------------------
| AVAILABLE STATUS OPTIONS
|--------------------------------------------------------------------------
*/

$statusOptions = [

    'assigned' => 'Assigned',
    'responding' => 'Responding',
    'on_scene' => 'On Scene',
    'in_progress' => 'In Progress',
    'resolved' => 'Request Resolution Approval'

];


/*
|--------------------------------------------------------------------------
| AVAILABLE RESPONSE GROUPS
|--------------------------------------------------------------------------
*/
$authorizedPersonnel = [];
try {
    // Authorized personnel are maintained separately by each responder.
    $authorizedPersonnel = fetchAllRows(
        "SELECT id, full_name, designation
         FROM authorized_personnel
         WHERE is_active = 1
           AND created_by = ?
         ORDER BY full_name ASC",
        [$responderId]
    );
} catch (Throwable $e) {
    $authorizedPersonnel = [];
}

$responseGroups = [];
try {
    // Only offer active groups created by the logged-in responder.
    $groupsStmt = executeStatement(
        "SELECT id, name, description
         FROM responder_groups
         WHERE is_active = 1
           AND created_by = ?
         ORDER BY name ASC",
        [$responderId]
    );
    if ($dbType === 'pdo') {
        $responseGroups = $groupsStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $groupsResult = $groupsStmt->get_result();
        $responseGroups = $groupsResult ? $groupsResult->fetch_all(MYSQLI_ASSOC) : [];
    }
} catch (Throwable $e) {
    $responseGroups = [];
}
$currentGroupId = isset($incident['assigned_group_id']) ? (string)$incident['assigned_group_id'] : '';

/*
|--------------------------------------------------------------------------
| PAGE TITLE
|--------------------------------------------------------------------------
*/

$pageTitle =
    'Update Incident #' .
    $incidentId;


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/



?>


<main class="responder-update-status-page">

<link rel="stylesheet" href="../assets/css/responder-update-status.css">

<style>
/* SMERT responder update page — dark blue theme overrides */
.responder-update-status-page {
    --smert-navy: #102a43;
    --smert-dark-blue: #123e70;
    --smert-blue: #1d4ed8;
    --smert-bright-blue: #2563eb;
    --smert-pale-blue: #eff6ff;
    --smert-border-blue: #bfdbfe;
}
.responder-update-status-page .page-header {
    background: linear-gradient(135deg, #0b1f3a 0%, #123e70 58%, #1d4ed8 100%) !important;
    color: #fff;
    border-color: #123e70 !important;
}
.responder-update-status-page .page-header h1,
.responder-update-status-page .page-header p,
.responder-update-status-page .page-header .page-eyebrow {
    color: #fff !important;
}
.responder-update-status-page .page-eyebrow,
.responder-update-status-page .panel-eyebrow {
    color: #2563eb;
}
.responder-update-status-page .dashboard-panel {
    border-color: #dbeafe;
}
.responder-update-status-page .panel-header {
    border-color: #dbeafe;
}
.responder-update-status-page .btn-primary,
.responder-update-status-page .btn.btn-primary {
    background: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
    color: #fff !important;
}
.responder-update-status-page .btn-primary:hover,
.responder-update-status-page .btn.btn-primary:hover {
    background: #123e70 !important;
    border-color: #123e70 !important;
}
.responder-update-status-page .btn-secondary {
    background: #334e68;
    border-color: #334e68;
    color: #fff;
}
.responder-update-status-page .btn-secondary:hover {
    background: #243b53;
    border-color: #243b53;
}
.responder-update-status-page .status-option {
    border-color: #cbdcf5;
}
.responder-update-status-page .status-option:has(input:checked) {
    background: #eff6ff;
    border-color: #2563eb;
    box-shadow: 0 0 0 1px #2563eb;
}
.responder-update-status-page .status-option input[type="radio"] {
    accent-color: #1d4ed8;
}
.responder-update-status-page .status-flow-step.completed .status-flow-number,
.responder-update-status-page .status-flow-step.active .status-flow-number {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}
.responder-update-status-page .status-flow-line {
    background: #bfdbfe;
}
.responder-update-status-page .response-group-field select {
    border-color: #bfdbfe !important;
    color: #102a43;
}
.responder-update-status-page .response-group-field select:focus {
    outline: 3px solid #dbeafe;
    border-color: #2563eb !important;
}
.responder-update-status-page a:not(.btn) {
    color: #1d4ed8;
}
.responder-update-status-page a:not(.btn):hover {
    color: #123e70;
}
@media (max-width: 640px) {
    .responder-update-status-page .page-header {
        background: linear-gradient(145deg, #0b1f3a, #123e70) !important;
    }
}
</style>
    <!-- ============================================================
         PAGE HEADER
         ============================================================ -->

    <section class="page-header">

        <div class="page-header-content">

            <div>

                <span class="page-eyebrow">
                    SMERT RESPONDER PORTAL
                </span>

                <h1>
                    Update Incident
                </h1>

                <p>
                    Manage the response status of
                    incident #<?= e($incidentId) ?>.
                </p>

            </div>


            <div class="dashboard-header-actions">

                <a
                    href="incidents.php?id=<?= e(
                        $incidentId
                    ) ?>"
                    class="btn btn-secondary"
                >
                    Back to Incident
                </a>

                <a
                    href="dashboard.php"
                    class="btn btn-secondary"
                >
                    Dashboard
                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         SUCCESS MESSAGE
         ============================================================ -->

    <?php if ($successMessage !== ''): ?>

        <div
            class="alert alert-success"
            role="alert"
        >

            <span class="alert-icon">
                ✓
            </span>

            <span>
                <?= e(
                    $successMessage
                ) ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         ERROR MESSAGE
         ============================================================ -->

    <?php if ($errorMessage !== ''): ?>

        <div
            class="alert alert-error"
            role="alert"
        >

            <span class="alert-icon">
                !
            </span>

            <span>
                <?= e(
                    $errorMessage
                ) ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         INCIDENT SUMMARY
         ============================================================ -->

    <section class="dashboard-panel incident-update-summary">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    INCIDENT #<?= e(
                        $incident['id']
                    ) ?>
                </span>

                <h2>
                    <?= e(
                        $incident['title']
                        ?? 'Emergency Incident'
                    ) ?>
                </h2>

            </div>


            <span
                class="priority-badge priority-<?= e(
                    $currentPriority
                ) ?>"
            >
                <?= e(
                    ucfirst(
                        $currentPriority
                    )
                ) ?>
            </span>

        </div>


        <div class="incident-summary-grid">


            <div class="incident-summary-item">

                <span>
                    Location
                </span>

                <strong>

                    📍

                    <?= e(
                        $incident['location']
                        ?? 'Location unavailable'
                    ) ?>

                </strong>

            </div>


            <div class="incident-summary-item">

                <span>
                    Current Status
                </span>

                <strong>

                    <span
                        class="status-badge status-<?= e(
                            str_replace(
                                ' ',
                                '_',
                                $currentStatus
                            )
                        ) ?>"
                    >

                        <?= e(
                            ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    $currentStatus
                                )
                            )
                        ) ?>

                    </span>

                </strong>

            </div>


            <div class="incident-summary-item">

                <span>
                    Assigned Responder
                </span>

                <strong>

                    <?php if (
                        $isAssignedToMe
                    ): ?>

                        You

                    <?php elseif (
                        $isUnassigned
                    ): ?>

                        Unassigned

                    <?php else: ?>

                        Another responder

                    <?php endif; ?>

                </strong>

            </div>


            <div class="incident-summary-item">
                <span>Assigned Group</span>
                <strong>
                    <?php
                    $assignedGroupDisplay = null;
                    if (!empty($incident['assigned_group_id'])) {
                        try {
                            $assignedGroupDisplay = fetchOne(
                                "SELECT name FROM responder_groups WHERE id = ? LIMIT 1",
                                [(int)$incident['assigned_group_id']]
                            );
                        } catch (Throwable $e) {
                            $assignedGroupDisplay = null;
                        }
                    }
                    ?>
                    <?= e($assignedGroupDisplay['name'] ?? 'No group assigned') ?>
                </strong>
            </div>

            <div class="incident-summary-item">

                <span>
                    Reported
                </span>

                <strong>

                    <?php if (
                        !empty(
                            $incident[
                                'created_at'
                            ]
                        )
                    ): ?>

                        <?= e(
                            date(
                                'M d, Y h:i A',
                                strtotime(
                                    $incident[
                                        'created_at'
                                    ]
                                )
                            )
                        ) ?>

                    <?php else: ?>

                        —

                    <?php endif; ?>

                </strong>

            </div>


        </div>


        <?php if (
            !empty(
                $incident['description']
            )
        ): ?>

            <div class="incident-description">

                <span>
                    Description
                </span>

                <p>
                    <?= nl2br(
                        e(
                            $incident[
                                'description'
                            ]
                        )
                    ) ?>
                </p>

            </div>

        <?php endif; ?>

    </section>


    <!-- ============================================================
         ACCEPT INCIDENT
         ============================================================ -->

    <?php if (
        $isUnassigned &&
        in_array(
            $currentStatus,
            [
                'pending',
                'new',
                'reported'
            ],
            true
        )
    ): ?>

        <section class="dashboard-panel incident-accept-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        AVAILABLE INCIDENT
                    </span>

                    <h2>
                        Accept This Incident
                    </h2>

                </div>

            </div>


            <div class="action-confirmation">

                <div class="action-confirmation-icon">
                    🚨
                </div>


                <div class="action-confirmation-content">

                    <h3>
                        Take responsibility for this incident?
                    </h3>

                    <p>
                        By accepting this incident, it will be
                        assigned to you and its status will change
                        to <strong>Assigned</strong>.
                    </p>

                </div>

            </div>


            <form
                method="POST"
                action="update_status.php?id=<?= e(
                    $incidentId
                ) ?>"
                class="incident-action-form"
                onsubmit="return confirmAcceptIncident();"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(
                        $csrfToken
                    ) ?>"
                >


                <input
                    type="hidden"
                    name="incident_id"
                    value="<?= e(
                        $incidentId
                    ) ?>"
                >


                <input
                    type="hidden"
                    name="action"
                    value="accept"
                >


                <button
                    type="submit"
                    class="btn btn-success btn-large"
                >
                    Accept Incident
                </button>


                <a
                    href="incidents.php?id=<?= e(
                        $incidentId
                    ) ?>"
                    class="btn btn-secondary btn-large"
                >
                    Cancel
                </a>

            </form>

        </section>

    <?php endif; ?>


    <!-- ============================================================
         STATUS UPDATE
         ============================================================ -->

    <?php if ($isAssignedToMe): ?>

        <section class="dashboard-panel status-update-panel">

            <div class="panel-header">

                <div>

                    <span class="panel-eyebrow">
                        RESPONSE STATUS
                    </span>

                    <h2>
                        Update Status
                    </h2>

                    <p>
                        Keep the command center informed about
                        your current response progress.
                    </p>

                </div>

            </div>


            <?php if (
                in_array(
                    $currentStatus,
                    [
                        'closed',
                        'cancelled'
                    ],
                    true
                )
            ): ?>

                <div class="empty-state">

                    <div class="empty-state-icon">
                        ✓
                    </div>

                    <h3>
                        Incident Locked
                    </h3>

                    <p>
                        This incident is
                        <?= e(
                            $currentStatus
                        ) ?>
                        and can no longer be updated.
                    </p>

                </div>

            <?php else: ?>


                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="update_status.php?id=<?= e(
                        $incidentId
                    ) ?>"
                    class="status-update-form"
                    id="statusUpdateForm"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(
                            $csrfToken
                        ) ?>"
                    >


                    <input
                        type="hidden"
                        name="incident_id"
                        value="<?= e(
                            $incidentId
                        ) ?>"
                    >


                    <input
                        type="hidden"
                        name="action"
                        value="update_status"
                    >


                    <div class="response-group-field" style="margin:18px 0;">
                        <label for="assigned_group_id" style="display:block;font-weight:700;margin-bottom:8px;">Assign Response Group</label>
                        <select id="assigned_group_id" name="assigned_group_id" style="width:100%;max-width:520px;padding:12px;border:1px solid #d1d5db;border-radius:10px;background:#fff;">
                            <option value="">No group assigned</option>
                            <?php foreach ($responseGroups as $responseGroup): ?>
                                <option value="<?= e($responseGroup['id']) ?>" <?= $currentGroupId === (string)$responseGroup['id'] ? 'selected' : '' ?>>
                                    <?= e($responseGroup['name']) ?><?= !empty($responseGroup['description']) ? ' — ' . e($responseGroup['description']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="display:block;margin-top:6px;color:#6b7280;">Choose a group such as BFP Group 1 or Group 2. <a href="responder_groups.php" style="color:#1d4ed8;font-weight:700;">Create/manage groups and members</a>.</small>
                    </div>
                    <div style="margin:18px 0;">
                        <label for="authorized_person" style="display:block;font-weight:700;margin-bottom:8px;">Authorized Person / Officer</label>
                        <?php
                        // The incident's saved value must remain visible even if
                        // its personnel record is no longer in the active list.
                        $savedAuthorizedPerson = trim((string)($incident['authorized_person'] ?? ''));
                        $savedPersonIsInList = false;
                        foreach ($authorizedPersonnel as $savedPersonRow) {
                            if (trim((string)($savedPersonRow['full_name'] ?? '')) === $savedAuthorizedPerson && $savedAuthorizedPerson !== '') {
                                $savedPersonIsInList = true;
                                break;
                            }
                        }
                        ?>
                        <select id="authorized_person" name="authorized_person" style="width:100%;max-width:520px;padding:12px;border:1px solid #d1d5db;border-radius:10px;background:#fff;">
                            <option value="">Select authorized personnel</option>
                            <?php if ($savedAuthorizedPerson !== '' && !$savedPersonIsInList): ?>
                                <option value="<?= e($savedAuthorizedPerson) ?>" selected>
                                    <?= e($savedAuthorizedPerson) ?> (Previously selected)
                                </option>
                            <?php endif; ?>
                            <?php foreach ($authorizedPersonnel as $person): ?>
                                <?php $personName = trim((string)($person['full_name'] ?? '')); ?>
                                <?php if ($personName !== ''): ?>
                                    <option value="<?= e($personName) ?>" <?= $savedAuthorizedPerson === $personName ? 'selected' : '' ?>>
                                        <?= e($personName) ?><?= !empty($person['designation']) ? ' — ' . e($person['designation']) : '' ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small style="display:block;margin-top:6px;color:#6b7280;">Manage this list in your Authorized Personnel page.</small>
                    </div>

                    <div class="status-options">

                        <?php foreach (
                            $statusOptions
                            as $statusValue =>
                                $statusLabel
                        ): ?>

                            <?php

                            /*
                            |--------------------------------------------------------------------------
                            | Determine whether this status can be selected.
                            |--------------------------------------------------------------------------
                            */

                            $canSelect = true;


                            $transitionMap = [

                                'assigned' => [
                                    'assigned',
                                    'responding'
                                ],

                                'responding' => [
                                    'responding',
                                    'on_scene'
                                ],

                                'on_scene' => [
                                    'on_scene',
                                    'in_progress'
                                ],

                                'in_progress' => [
                                    'in_progress',
                                    'resolved'
                                ],

                                'resolved' => [
                                    'resolved'
                                ]

                            ];


                            if (
                                isset(
                                    $transitionMap[
                                        $currentStatus
                                    ]
                                )
                            ) {

                                $canSelect =
                                    in_array(
                                        $statusValue,
                                        $transitionMap[
                                            $currentStatus
                                        ],
                                        true
                                    );
                            }

                            ?>


                            <label
                                class="status-option <?= $canSelect
                                    ? ''
                                    : 'status-option-disabled' ?>"
                            >

                                <input
                                    type="radio"
                                    name="status"
                                    value="<?= e(
                                        $statusValue
                                    ) ?>"
                                    <?= $currentStatus === $statusValue
                                        ? 'checked'
                                        : '' ?>
                                    <?= !$canSelect
                                        ? 'disabled'
                                        : '' ?>
                                >


                                <span class="status-option-content">

                                    <strong>
                                        <?= e(
                                            $statusLabel
                                        ) ?>
                                    </strong>

                                    <?php if (
                                        $statusValue ===
                                        'assigned'
                                    ): ?>

                                        <small>
                                            Incident accepted and assigned.
                                        </small>

                                    <?php elseif (
                                        $statusValue ===
                                        'responding'
                                    ): ?>

                                        <small>
                                            You are travelling to the incident.
                                        </small>

                                    <?php elseif (
                                        $statusValue ===
                                        'on_scene'
                                    ): ?>

                                        <small>
                                            You have arrived at the location.
                                        </small>

                                    <?php elseif (
                                        $statusValue ===
                                        'in_progress'
                                    ): ?>

                                        <small>
                                            Response/rescue operation is underway.
                                        </small>

                                    <?php elseif (
                                        $statusValue ===
                                        'resolved'
                                    ): ?>

                                        <small>
                                            Submit completion details and evidence for administrator verification.
                                        </small>

                                    <?php endif; ?>

                                </span>

                            </label>

                        <?php endforeach; ?>

                    </div>

                    <div id="resolutionEvidenceFields" class="dashboard-panel" style="display:none;margin:18px 0;padding:18px;border:1px solid #f59e0b;background:#fffbeb;border-radius:12px;">
                        <h3 style="margin:0 0 8px;color:#92400e;">Resolution Verification Details</h3>
                        <p style="margin:0 0 14px;color:#78350f;">Your incident will not be marked Resolved yet. An administrator must review the summary and evidence first.</p>

                        <div style="margin-bottom:12px;">
                            <label for="resolution_notes" style="display:block;font-weight:700;margin-bottom:6px;">Work completed / resolution summary</label>
                            <textarea id="resolution_notes" name="resolution_notes" rows="4" minlength="20" placeholder="Describe what happened, what response actions were completed, and how the situation was confirmed safe." style="width:100%;padding:12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                        </div>

                        <div>
                            <label for="evidence_reference" style="display:block;font-weight:700;margin-bottom:6px;">Evidence details or reference</label>
                            <textarea id="evidence_reference" name="evidence_reference" rows="3" minlength="5" placeholder="Provide an evidence description, report/reference number, or an accessible photo/document link." style="width:100%;padding:12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                        </div>
                        <div style="margin-top:12px;">
                            <label for="evidence_image" style="display:block;font-weight:700;margin-bottom:6px;">Upload proof image (optional)</label>
                            <input type="file" id="evidence_image" name="evidence_image" accept="image/jpeg,image/png,image/webp" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;background:#fff;">
                            <small style="display:block;color:#6b7280;margin-top:6px;">JPG, PNG, or WEBP; maximum 8 MB.</small>
                        </div>
                    </div>


                    <div class="status-update-actions">

                        <button
                            type="submit"
                            class="btn btn-primary btn-large"
                            id="updateStatusButton"
                        >
                            Update Status
                        </button>


                        <a
                            href="incidents.php?id=<?= e(
                                $incidentId
                            ) ?>"
                            class="btn btn-secondary btn-large"
                        >
                            Cancel
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>


    <!-- ============================================================
         STATUS FLOW
         ============================================================ -->

    <section class="dashboard-panel status-flow-panel">

        <div class="panel-header">

            <div>

                <span class="panel-eyebrow">
                    RESPONSE WORKFLOW
                </span>

                <h2>
                    Incident Status Flow
                </h2>

            </div>

        </div>


        <div class="status-flow">

            <div
                class="status-flow-step <?= in_array(
                    $currentStatus,
                    [
                        'assigned',
                        'responding',
                        'on_scene',
                        'in_progress',
                        'resolved'
                    ],
                    true
                )
                    ? 'completed'
                    : '' ?>"
            >

                <span class="status-flow-number">
                    1
                </span>

                <strong>
                    Assigned
                </strong>

            </div>


            <div class="status-flow-line"></div>


            <div
                class="status-flow-step <?= in_array(
                    $currentStatus,
                    [
                        'responding',
                        'on_scene',
                        'in_progress',
                        'resolved'
                    ],
                    true
                )
                    ? 'completed'
                    : '' ?>"
            >

                <span class="status-flow-number">
                    2
                </span>

                <strong>
                    Responding
                </strong>

            </div>


            <div class="status-flow-line"></div>


            <div
                class="status-flow-step <?= in_array(
                    $currentStatus,
                    [
                        'on_scene',
                        'in_progress',
                        'resolved'
                    ],
                    true
                )
                    ? 'completed'
                    : '' ?>"
            >

                <span class="status-flow-number">
                    3
                </span>

                <strong>
                    On Scene
                </strong>

            </div>


            <div class="status-flow-line"></div>


            <div
                class="status-flow-step <?= in_array(
                    $currentStatus,
                    [
                        'in_progress',
                        'resolved'
                    ],
                    true
                )
                    ? 'completed'
                    : '' ?>"
            >

                <span class="status-flow-number">
                    4
                </span>

                <strong>
                    In Progress
                </strong>

            </div>


            <div class="status-flow-line"></div>


            <div
                class="status-flow-step <?= $currentStatus ===
                    'resolved'
                    ? 'completed'
                    : '' ?>"
            >

                <span class="status-flow-number">
                    5
                </span>

                <strong>
                    Admin Approved
                </strong>

            </div>

        </div>

    </section>


</main>


<script>

/*
|--------------------------------------------------------------------------
| ACCEPT CONFIRMATION
|--------------------------------------------------------------------------
*/

function confirmAcceptIncident()
{
    return confirm(
        'Are you sure you want to accept this incident?\\n\\n' +
        'It will be assigned to you and you will be responsible ' +
        'for updating its response status.'
    );
}


/*
|--------------------------------------------------------------------------
| STATUS UPDATE CONFIRMATION
|--------------------------------------------------------------------------
*/

(function () {

    const form =
        document.getElementById(
            'statusUpdateForm'
        );


    if (!form) {
        return;
    }


    const resolutionFields = document.getElementById('resolutionEvidenceFields');
    const resolutionNotes = document.getElementById('resolution_notes');
    const evidenceReference = document.getElementById('evidence_reference');

    function toggleResolutionFields() {
        const selectedStatus = form.querySelector('input[name="status"]:checked');
        const isResolutionRequest = !!selectedStatus && selectedStatus.value === 'resolved';

        if (resolutionFields) resolutionFields.style.display = isResolutionRequest ? 'block' : 'none';
        if (resolutionNotes) resolutionNotes.required = isResolutionRequest;
        if (evidenceReference) evidenceReference.required = isResolutionRequest;
    }

    form.querySelectorAll('input[name="status"]').forEach(function (radio) {
        radio.addEventListener('change', toggleResolutionFields);
    });
    toggleResolutionFields();

    form.addEventListener(
        'submit',
        function (event) {

            const selected =
                form.querySelector(
                    'input[name="status"]:checked'
                );


            if (!selected) {

                event.preventDefault();

                alert(
                    'Please select a status.'
                );

                return;
            }


            const label =
                selected
                    .closest(
                        '.status-option'
                    )
                    ?.querySelector(
                        'strong'
                    );


            const statusName =
                label
                    ? label.textContent.trim()
                    : selected.value;


            const confirmationMessage = selected.value === 'resolved'
                ? 'Submit this incident for resolution verification? It will remain In Progress until an administrator approves it.'
                : 'Update this incident status to "' + statusName + '"?';

            const confirmed = confirm(confirmationMessage);


            if (!confirmed) {

                event.preventDefault();

                return;
            }


            const button =
                document.getElementById(
                    'updateStatusButton'
                );


            if (button) {

                button.disabled = true;

                button.textContent =
                    'Updating...';
            }

        }
    );

})();

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>