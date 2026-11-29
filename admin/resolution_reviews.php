<?php
/**
 * SMERT - Incident Resolution Verification Queue
 * File: admin/resolution_reviews.php
 *
 * Resolution approval is restricted to designated personnel:
 * admin, MDRRMO personnel, incident commander, or a specifically
 * designated authorized_responder account. Ordinary responders may
 * submit requests but cannot approve their own or other requests.
 * Every request/review decision is recorded in the audit table.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (empty($_SESSION['user_id'])) {  
    header('Location: ../login.php');
    exit;
}

$adminId = (int)$_SESSION['user_id'];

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

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function rrExecute($sql, $params = []) {
    global $db, $dbType;
    if ($dbType === 'pdo') {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new Exception('Database query preparation failed: ' . $db->error);
    }
    if ($params) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) $types .= 'i';
            elseif (is_float($param)) $types .= 'd';
            else $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function rrFetchAll($sql, $params = []) {
    global $dbType;
    $stmt = rrExecute($sql, $params);
    if ($dbType === 'pdo') return $stmt->fetchAll(PDO::FETCH_ASSOC);
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function rrFetchOne($sql, $params = []) {
    $rows = rrFetchAll($sql, $params);
    return $rows[0] ?? null;
}

// The responder update page stores uploaded proof photos in this column.
// Ignore the duplicate-column error on installations already upgraded.
try {
    rrExecute("ALTER TABLE incident_resolution_requests ADD COLUMN evidence_image VARCHAR(255) NULL AFTER evidence_reference");
} catch (Throwable $ignored) {
    // Column already exists, or the database user cannot alter the table.
}

function rrUploadProofEvidence($fieldName) {
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$fieldName];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new Exception('Proof evidence upload failed. Please try again.');
    if ((int)$file['size'] > 10 * 1024 * 1024) throw new Exception('Proof evidence must not exceed 10 MB.');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'application/pdf'=>'pdf'];
    if (!isset($allowed[$mime])) throw new Exception('Invalid proof evidence file. Allowed formats: JPG, PNG, WEBP, and PDF.');

    $relativeDir = 'uploads/resolution_evidence';
    $absoluteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . $relativeDir;
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
        throw new Exception('Unable to create the proof evidence upload folder.');
    }
    $fileName = 'resolution_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $absoluteDir . DIRECTORY_SEPARATOR . $fileName)) {
        throw new Exception('Unable to save the uploaded proof evidence.');
    }
    return $relativeDir . '/' . $fileName;
}

function rrDeleteStoredProof($storedPath) {
    $storedPath = str_replace('\\\\', '/', (string)$storedPath);
    if (strpos($storedPath, 'uploads/resolution_evidence/') !== 0) return;
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedPath);
    if (is_file($fullPath)) @unlink($fullPath);
}

function rrEvidenceIsFile($value) {
    return strpos(str_replace('\\\\', '/', (string)$value), 'uploads/resolution_evidence/') === 0;
}

$actorRow = rrFetchOne(
    "SELECT role FROM users WHERE id = ? LIMIT 1",
    [$adminId]
);
$approvalRole = strtolower(trim((string)($actorRow['role'] ?? '')));
$approvalRole = str_replace([' ', '-'], '_', $approvalRole);
$authorizedResolutionRoles = [
    'admin',
    'mdrrmo',
    'mdrrmo_personnel',
    'incident_commander',
    'authorized_responder',
    'authorised_responder'
];
if (!in_array($approvalRole, $authorizedResolutionRoles, true)) {
    http_response_code(403);
    exit('Access denied. Only designated resolution approvers (Administrator, MDRRMO personnel, Incident Commander, or an explicitly designated Authorized Responder) may review resolution requests.');
}

if ($approvalRole === 'admin' && is_file(__DIR__ . '/header.php')) {
    require_once __DIR__ . '/header.php';
}

function rrBegin() {
    global $db, $dbType;
    if ($dbType === 'pdo') $db->beginTransaction();
    else $db->begin_transaction();
}

function rrCommit() {
    global $db, $dbType;
    if ($dbType === 'pdo') $db->commit();
    else $db->commit();
}

function rrRollback() {
    global $db, $dbType;
    if ($dbType === 'pdo') {
        if ($db->inTransaction()) $db->rollBack();
    } else {
        $db->rollback();
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
            throw new Exception('Invalid security token. Refresh the page and try again.');
        }

        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        $reviewNotes = trim((string)($_POST['review_notes'] ?? ''));

        if ($requestId <= 0) throw new Exception('Invalid resolution request.');

        if ($action === 'update_request') {
            $resolutionNotes = trim((string)($_POST['resolution_notes'] ?? ''));
            $evidenceReference = trim((string)($_POST['evidence_reference'] ?? ''));
            $editReason = trim((string)($_POST['edit_reason'] ?? ''));

            if ($resolutionNotes === '') throw new Exception('The resolution summary cannot be empty.');
            if (mb_strlen($editReason, 'UTF-8') < 5) throw new Exception('Please provide an update reason of at least 5 characters.');

            $uploadedProof = rrUploadProofEvidence('proof_evidence');
            rrBegin();
            $request = rrFetchOne(
                "SELECT id, incident_id, responder_id, request_status, evidence_reference, evidence_image
                 FROM incident_resolution_requests WHERE id = ? FOR UPDATE",
                [$requestId]
            );
            if (!$request) throw new Exception('Resolution request not found.');

            $oldEvidence = (string)($request['evidence_reference'] ?? '');
            $oldEvidenceImage = (string)($request['evidence_image'] ?? '');
            $newEvidenceImage = $oldEvidenceImage;

            if ($uploadedProof !== null) {
                $uploadedExtension = strtolower(pathinfo($uploadedProof, PATHINFO_EXTENSION));
                if (in_array($uploadedExtension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    // Store image uploads in the same column used by the responder page.
                    $newEvidenceImage = $uploadedProof;
                } else {
                    // PDF evidence remains in the reference field.
                    $evidenceReference = $uploadedProof;
                }
            } elseif (rrEvidenceIsFile($oldEvidence)) {
                $evidenceReference = $oldEvidence;
            }

            $incident = rrFetchOne(
                "SELECT id, status FROM incidents WHERE id = ? FOR UPDATE",
                [(int)$request['incident_id']]
            );
            if (!$incident) throw new Exception('The linked incident no longer exists.');

            rrExecute(
                "UPDATE incident_resolution_requests
                 SET resolution_notes = ?, evidence_reference = ?, evidence_image = ?
                 WHERE id = ?",
                [$resolutionNotes, $evidenceReference, $newEvidenceImage, $requestId]
            );

            $currentStatus = strtolower((string)($incident['status'] ?? ''));
            $auditNotes = 'Resolution request content updated. Reason: ' . $editReason;
            if ($uploadedProof !== null) $auditNotes .= ' Proof evidence file uploaded/replaced.';
            rrExecute(
                "INSERT INTO incident_resolution_audit
                 (incident_id, request_id, event_type, actor_user_id, actor_role,
                  from_status, to_status, action_notes, ip_address, user_agent, created_at)
                 VALUES (?, ?, 'resolution_request_updated', ?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    (int)$request['incident_id'], $requestId, $adminId, $approvalRole,
                    $currentStatus, $currentStatus, $auditNotes,
                    substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500)
                ]
            );
            rrCommit();

            if ($uploadedProof !== null) {
                if (rrEvidenceIsFile($oldEvidence) && $oldEvidence !== $evidenceReference) {
                    rrDeleteStoredProof($oldEvidence);
                }
                if (rrEvidenceIsFile($oldEvidenceImage) && $oldEvidenceImage !== $newEvidenceImage) {
                    rrDeleteStoredProof($oldEvidenceImage);
                }
            }
            $successMessage = 'Resolution request #' . $requestId . ' updated successfully. Proof evidence was saved when a file was uploaded.';
        } elseif ($action === 'delete_audit') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            if ($auditId <= 0) throw new Exception('Invalid audit entry.');
            rrBegin();
            $auditRow = rrFetchOne("SELECT id FROM incident_resolution_audit WHERE id = ? FOR UPDATE", [$auditId]);
            if (!$auditRow) throw new Exception('Audit entry not found.');
            rrExecute("DELETE FROM incident_resolution_audit WHERE id = ?", [$auditId]);
            rrCommit();
            $successMessage = 'Selected audit-table row deleted. The incident, resolution request, and proof evidence were kept.';
        } else {
            if (!in_array($action, ['approve', 'reject'], true)) throw new Exception('Invalid review action.');
            if (mb_strlen($reviewNotes, 'UTF-8') < 5) {
                throw new Exception('Please enter review notes of at least 5 characters for accountability.');
            }

            rrBegin();
            $request = rrFetchOne(
                "SELECT id, incident_id, responder_id, request_status
                 FROM incident_resolution_requests WHERE id = ? FOR UPDATE",
                [$requestId]
            );
            if (!$request) throw new Exception('Resolution request not found.');
        if ((int)$request['responder_id'] === $adminId) {
            throw new Exception('You cannot approve or reject your own resolution request. Another designated approver must review it.');
        }
        if ($request['request_status'] !== 'pending') {
            throw new Exception('This request has already been reviewed.');
        }

        $incident = rrFetchOne(
            "SELECT id, status, assigned_to
             FROM incidents
             WHERE id = ?
             FOR UPDATE",
            [(int)$request['incident_id']]
        );

        if (!$incident) throw new Exception('The linked incident no longer exists.');
        if ((int)($incident['assigned_to'] ?? 0) !== (int)$request['responder_id']) {
            throw new Exception('The incident assignment changed. Verify the incident before reviewing this request.');
        }
        if (strtolower((string)$incident['status']) !== 'in_progress') {
            throw new Exception('The incident is not In Progress. It cannot be approved through this request.');
        }

        if ($action === 'approve') {
            rrExecute(
                "UPDATE incidents
                 SET status = 'resolved', updated_at = NOW()
                 WHERE id = ?",
                [(int)$request['incident_id']]
            );
            rrExecute(
                "UPDATE incident_resolution_requests
                 SET request_status = 'approved',
                     reviewed_by = ?,
                     reviewed_at = NOW(),
                     review_notes = ?
                 WHERE id = ? AND request_status = 'pending'",
                [$adminId, $reviewNotes, $requestId]
            );
            $successMessage = 'Resolution approved. Incident #' . (int)$request['incident_id'] . ' is now Resolved.';
        } else {
            rrExecute(
                "UPDATE incident_resolution_requests
                 SET request_status = 'rejected',
                     reviewed_by = ?,
                     reviewed_at = NOW(),
                     review_notes = ?
                 WHERE id = ? AND request_status = 'pending'",
                [$adminId, $reviewNotes, $requestId]
            );
            $successMessage = 'Resolution request rejected. The incident remains In Progress.';
        }

        $auditEvent = ($action === 'approve') ? 'resolution_approved' : 'resolution_rejected';
        $auditToStatus = ($action === 'approve') ? 'resolved' : 'in_progress';
        rrExecute(
            "INSERT INTO incident_resolution_audit
             (incident_id, request_id, event_type, actor_user_id, actor_role,
              from_status, to_status, action_notes, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, 'in_progress', ?, ?, ?, ?, NOW())",
            [
                (int)$request['incident_id'],
                $requestId,
                $auditEvent,
                $adminId,
                $approvalRole,
                $auditToStatus,
                $reviewNotes,
                substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500)
            ]
        );

            rrCommit();
        }
    } catch (Throwable $e) {
        try { rrRollback(); } catch (Throwable $ignored) {}
        $errorMessage = $e->getMessage();
    }
}

$pendingCountRow = rrFetchOne(
    "SELECT COUNT(*) AS total
     FROM incident_resolution_requests
     WHERE request_status = 'pending'"
);
$pendingCount = (int)($pendingCountRow['total'] ?? 0);

$requests = rrFetchAll(
    "SELECT
        r.id AS request_id,
        r.incident_id,
        r.responder_id,
        r.resolution_notes,
        r.evidence_reference,
        r.evidence_image,
        r.submitted_at,
        i.title AS incident_title,
        i.location AS incident_location,
        i.status AS incident_status,
        i.priority AS incident_priority,
        u.name AS responder_name,
        u.username AS responder_username
     FROM incident_resolution_requests r
     INNER JOIN incidents i ON i.id = r.incident_id
     LEFT JOIN users u ON u.id = r.responder_id
     WHERE r.request_status = 'pending'
     ORDER BY r.submitted_at ASC"
);

$recentAudit = rrFetchAll(
    "SELECT a.id, a.request_id, a.incident_id, a.event_type, a.actor_user_id,
            a.actor_role, a.from_status, a.to_status, a.action_notes,
            a.ip_address, a.created_at, u.name AS actor_name,
            r.resolution_notes, r.evidence_reference, r.evidence_image
     FROM incident_resolution_audit a
     LEFT JOIN users u ON u.id = a.actor_user_id
     LEFT JOIN incident_resolution_requests r ON r.id = a.request_id
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT 50"
);
?>
<style>
.resolution-review-page{max-width:1250px;margin:28px auto;padding:0 18px;color:#102a43}
.rr-hero{background:linear-gradient(135deg,#0b1f3a,#123e70,#1d4ed8);color:#fff;padding:26px;border-radius:16px;margin-bottom:20px}
.rr-hero h1{margin:0 0 8px}.rr-hero p{margin:0;opacity:.9}
.rr-alert{padding:13px 16px;border-radius:10px;margin:12px 0}.rr-success{background:#ecfdf5;color:#065f46}.rr-error{background:#fef2f2;color:#991b1b}
.rr-card{background:#fff;border:1px solid #dbe4ef;border-radius:14px;padding:20px;margin:16px 0;box-shadow:0 4px 16px rgba(15,23,42,.05)}
.rr-meta{display:flex;flex-wrap:wrap;gap:10px;color:#64748b;font-size:13px;margin:8px 0 14px}
.rr-label{font-weight:700;display:block;margin:12px 0 6px}.rr-text{white-space:pre-wrap;background:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;padding:12px;overflow-wrap:anywhere}
.rr-input{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:9px;box-sizing:border-box}
.rr-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}.rr-btn{border:0;border-radius:9px;padding:11px 16px;font-weight:700;cursor:pointer}.rr-approve{background:#15803d;color:#fff}.rr-reject{background:#b91c1c;color:#fff}.rr-back{display:inline-block;color:#fff;text-decoration:none;border:1px solid #ffffff80;border-radius:8px;padding:9px 13px;margin-top:16px}
.rr-empty{padding:35px;text-align:center;background:#f8fafc;border-radius:12px}
.rr-proof-image{display:block;max-width:360px;max-height:280px;width:auto;height:auto;object-fit:contain;border:1px solid #dbe4ef;border-radius:10px;margin-top:10px;background:#fff}
.rr-audit-proof{display:block;max-width:110px;max-height:85px;width:auto;height:auto;object-fit:cover;border-radius:7px;margin-top:6px}
.rr-update{background:#1d4ed8;color:#fff}
.rr-edit-panel{min-width:300px;padding:12px;background:#f8fafc;border:1px solid #dbe4ef;border-radius:10px}
.rr-edit-panel textarea{min-height:90px}
.rr-edit-panel .rr-label{margin-top:8px}
.rr-table-btn{display:inline-block;border:0;border-radius:7px;padding:8px 12px;font-weight:700;cursor:pointer}
.rr-edit-details{margin-top:6px}
.rr-edit-details summary{list-style:none}
.rr-edit-details summary::-webkit-details-marker{display:none}
</style>

<main class="resolution-review-page">
    <section class="rr-hero">
        <h1>Incident Resolution Verification</h1>
        <p>Only designated approvers can review evidence and authorize Resolved status. Your role is: <?= e($approvalRole) ?>.</p>
        <p><strong><?= e($pendingCount) ?></strong> request(s) awaiting approval</p>
        <?php if ($approvalRole === 'admin'): ?><a class="rr-back" href="incidents.php">Back to Incident Management</a><?php endif; ?>
    </section>

    <?php if ($successMessage !== ''): ?><div class="rr-alert rr-success"><?= e($successMessage) ?></div><?php endif; ?>
    <?php if ($errorMessage !== ''): ?><div class="rr-alert rr-error"><?= e($errorMessage) ?></div><?php endif; ?>

    <?php if (!$requests): ?>
        <div class="rr-empty">
            <h2>No pending resolution requests</h2>
            <p>New responder requests will appear here for verification.</p>
        </div>
    <?php else: ?>
        <?php foreach ($requests as $request): ?>
            <article class="rr-card">
                <h2>Incident #<?= e($request['incident_id']) ?> — <?= e($request['incident_title'] ?: 'Emergency Incident') ?></h2>
                <div class="rr-meta">
                    <span>Responder: <?= e($request['responder_name'] ?: $request['responder_username'] ?: ('User #' . $request['responder_id'])) ?></span>
                    <span>Location: <?= e($request['incident_location'] ?: 'Not specified') ?></span>
                    <span>Priority: <?= e($request['incident_priority'] ?: 'Not specified') ?></span>
                    <span>Submitted: <?= e($request['submitted_at']) ?></span>
                    <span>Current status: <?= e($request['incident_status']) ?></span>
                </div>

                <span class="rr-label">Responder completion summary</span>
                <div class="rr-text"><?= e($request['resolution_notes']) ?></div>

                <span class="rr-label">Proof image / evidence</span>
                <div class="rr-text">
                    <?php
                    // Prefer the dedicated image uploaded by the responder.
                    $proofImagePath = (string)($request['evidence_image'] ?? '');
                    $proofReference = (string)($request['evidence_reference'] ?? '');
                    $proofPath = rrEvidenceIsFile($proofImagePath) ? $proofImagePath : (rrEvidenceIsFile($proofReference) ? $proofReference : '');
                    $proofUrl = $proofPath !== '' ? '../' . ltrim($proofPath, '/') : '';
                    $proofExt = $proofPath !== '' ? strtolower(pathinfo($proofPath, PATHINFO_EXTENSION)) : '';
                    ?>
                    <?php if ($proofPath !== '' && in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                        <a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener">Open full-size proof image</a>
                        <img class="rr-proof-image" src="<?= e($proofUrl) ?>" alt="Responder uploaded resolution proof image" loading="lazy">
                    <?php elseif ($proofPath !== ''): ?>
                        <a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener">Open proof document</a>
                    <?php else: ?>
                        <?= e($proofReference !== '' ? $proofReference : 'No proof image or evidence attached.') ?>
                    <?php endif; ?>
                </div>

                <form method="POST" action="resolution_reviews.php" style="margin-top:16px">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="request_id" value="<?= e($request['request_id']) ?>">
                    <label class="rr-label" for="review_notes_<?= e($request['request_id']) ?>">Verification notes (required)</label>
                    <textarea class="rr-input" id="review_notes_<?= e($request['request_id']) ?>" name="review_notes" rows="3" minlength="5" required placeholder="Record what you checked and why this request is approved or rejected."></textarea>
                    <div class="rr-actions">
                        <button class="rr-btn rr-approve" type="submit" name="action" value="approve" onclick="return confirm('Approve this resolution? The incident will be marked Resolved.');">Approve Resolution</button>
                        <button class="rr-btn rr-reject" type="submit" name="action" value="reject" onclick="return confirm('Reject this resolution request? The incident will remain In Progress.');">Reject Request</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <section class="rr-card">
        <h2>Resolution Audit Trail</h2>
        <p>Latest 50 recorded submissions, approvals, rejections, and request updates. Use Update to edit the linked request and proof evidence. Delete removes only that selected audit-table row; it does not delete the incident or resolution request.</p>
        <?php if (!$recentAudit): ?>
            <p>No audit entries have been recorded yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;min-width:850px">
                    <thead><tr>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Date / Time</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Incident</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Action</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Actor</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Role</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Status</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Notes</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Proof Evidence</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe4ef">Action</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($recentAudit as $entry): ?>
                        <tr>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0;white-space:nowrap"><?= e($entry['created_at']) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0">#<?= e($entry['incident_id']) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0"><?= e(str_replace('_', ' ', $entry['event_type'])) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0"><?= e($entry['actor_name'] ?: ('User #' . $entry['actor_user_id'])) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0"><?= e($entry['actor_role']) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0"><?= e(($entry['from_status'] ?: '—') . ' → ' . ($entry['to_status'] ?: '—')) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0;max-width:320px;white-space:pre-wrap;overflow-wrap:anywhere"><?= e($entry['action_notes']) ?></td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0;vertical-align:top">
                                <?php
                                $auditProofImage = (string)($entry['evidence_image'] ?? '');
                                $auditProofReference = (string)($entry['evidence_reference'] ?? '');
                                $auditProofPath = rrEvidenceIsFile($auditProofImage) ? $auditProofImage : (rrEvidenceIsFile($auditProofReference) ? $auditProofReference : '');
                                $auditProofUrl = $auditProofPath !== '' ? '../' . ltrim($auditProofPath, '/') : '';
                                $auditProofExt = $auditProofPath !== '' ? strtolower(pathinfo($auditProofPath, PATHINFO_EXTENSION)) : '';
                                ?>
                                <?php if ($auditProofPath !== '' && in_array($auditProofExt, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                                    <a href="<?= e($auditProofUrl) ?>" target="_blank" rel="noopener">View proof image</a>
                                    <a href="<?= e($auditProofUrl) ?>" target="_blank" rel="noopener"><img class="rr-audit-proof" src="<?= e($auditProofUrl) ?>" alt="Resolution proof thumbnail" loading="lazy"></a>
                                <?php elseif ($auditProofPath !== ''): ?>
                                    <a href="<?= e($auditProofUrl) ?>" target="_blank" rel="noopener">Open proof file</a>
                                <?php elseif ($auditProofReference !== ''): ?>
                                    <?= e($auditProofReference) ?>
                                <?php else: ?>
                                    <span style="color:#94a3b8">No evidence</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px;border-bottom:1px solid #e2e8f0;vertical-align:top">
                                <?php if (!empty($entry['request_id'])): ?>
                                    <details class="rr-edit-details">
                                        <summary class="rr-table-btn rr-update">Update</summary>
                                        <form class="rr-edit-panel" method="POST" enctype="multipart/form-data" action="resolution_reviews.php">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="request_id" value="<?= e($entry['request_id']) ?>">
                                            <input type="hidden" name="action" value="update_request">
                                            <label class="rr-label" for="resolution_notes_<?= e($entry['id']) ?>">Resolution summary</label>
                                            <textarea class="rr-input" id="resolution_notes_<?= e($entry['id']) ?>" name="resolution_notes" required><?= e($entry['resolution_notes'] ?? '') ?></textarea>
                                            <label class="rr-label" for="evidence_reference_<?= e($entry['id']) ?>">Evidence / reference URL or text</label>
                                            <textarea class="rr-input" id="evidence_reference_<?= e($entry['id']) ?>" name="evidence_reference" rows="2"><?= e(rrEvidenceIsFile($entry['evidence_reference'] ?? '') ? '' : ($entry['evidence_reference'] ?? '')) ?></textarea>
                                            <?php
                                            $editProofPath = rrEvidenceIsFile($entry['evidence_image'] ?? '')
                                                ? (string)$entry['evidence_image']
                                                : (rrEvidenceIsFile($entry['evidence_reference'] ?? '') ? (string)$entry['evidence_reference'] : '');
                                            ?>
                                            <?php if ($editProofPath !== ''): ?>
                                                <p style="margin:6px 0">Current proof: <a href="<?= e('../' . ltrim($editProofPath, '/')) ?>" target="_blank" rel="noopener">View current evidence</a></p>
                                            <?php endif; ?>
                                            <label class="rr-label" for="proof_evidence_<?= e($entry['id']) ?>">Upload / replace proof evidence (JPG, PNG, WEBP, PDF; max 10 MB)</label>
                                            <input class="rr-input" type="file" id="proof_evidence_<?= e($entry['id']) ?>" name="proof_evidence" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                                            <small>If no file is selected, the existing proof evidence is preserved.</small>
                                            <label class="rr-label" for="edit_reason_<?= e($entry['id']) ?>">Reason for update</label>
                                            <textarea class="rr-input" id="edit_reason_<?= e($entry['id']) ?>" name="edit_reason" rows="2" minlength="5" required placeholder="Explain why this request is being changed."></textarea>
                                            <div class="rr-actions">
                                                <button class="rr-btn rr-approve" type="submit" onclick="return confirm('Save changes to this resolution request?');">Save Changes</button>
                                            </div>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <span style="color:#94a3b8">No linked request</span>
                                <?php endif; ?>
                                <form method="POST" action="resolution_reviews.php" style="margin-top:8px" onsubmit="return confirm('Delete this audit-table row? The incident, resolution request, and proof image will remain.');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="audit_id" value="<?= e($entry['id']) ?>">
                                    <input type="hidden" name="action" value="delete_audit">
                                    <button class="rr-table-btn" type="submit" style="background:#b91c1c;color:#fff">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
