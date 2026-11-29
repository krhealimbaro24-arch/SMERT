<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (function_exists('requireAdmin')) {
    requireAdmin();
} elseif (function_exists('require_admin')) {
    require_admin();
} elseif (empty($_SESSION['user_id']) || strtolower((string)($_SESSION['role'] ?? '')) !== 'admin') {
    header('Location: ../login.php'); exit;
}

$db = ($pdo ?? null) instanceof PDO ? $pdo : ((($conn ?? null) instanceof mysqli) ? $conn : null);
$dbType = $db instanceof PDO ? 'pdo' : ($db instanceof mysqli ? 'mysqli' : null);
if (!$db) die('Database connection is not available.');

function apExec(string $sql, array $params = []) {
    global $db, $dbType;
    if ($dbType === 'pdo') { $s=$db->prepare($sql); $s->execute($params); return $s; }
    $s=$db->prepare($sql); if (!$s) throw new Exception($db->error);
    if ($params) {
        $types=''; foreach ($params as $v) $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        $s->bind_param($types, ...$params);
    }
    $s->execute(); return $s;
}
function apAll(string $sql, array $params = []): array {
    global $dbType; $s=apExec($sql,$params);
    if ($dbType==='pdo') return $s->fetchAll(PDO::FETCH_ASSOC);
    $r=$s->get_result(); return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
function apE($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

try {
    apExec("CREATE TABLE IF NOT EXISTS authorized_personnel (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL UNIQUE,
        designation VARCHAR(150) NOT NULL DEFAULT 'Authorized Personnel',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_authorized_personnel_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) { die('Unable to initialize authorized personnel table: '.apE($e->getMessage())); }

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf_token']; $message=''; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) throw new Exception('Invalid security token.');
        $action=(string)($_POST['action'] ?? '');
        if ($action==='save') {
            $userId=(int)($_POST['user_id'] ?? 0);
            $designation=trim((string)($_POST['designation'] ?? ''));
            if ($userId<=0 || $designation==='') throw new Exception('Select a user and enter a designation.');
            $user=apAll("SELECT id FROM users WHERE id=? AND status='active' LIMIT 1",[$userId]);
            if (!$user) throw new Exception('The selected user is not active or does not exist.');
            apExec("INSERT INTO authorized_personnel (user_id, designation, is_active, created_by)
                    VALUES (?, ?, 1, ?)
                    ON DUPLICATE KEY UPDATE designation=VALUES(designation), is_active=1",
                   [$userId,$designation,(int)$_SESSION['user_id']]);
            $message='Authorized personnel saved.';
        } elseif ($action==='toggle') {
            $id=(int)($_POST['id'] ?? 0);
            if ($id<=0) throw new Exception('Invalid personnel record.');
            apExec("UPDATE authorized_personnel SET is_active=IF(is_active=1,0,1) WHERE id=?",[$id]);
            $message='Authorized personnel status updated.';
        } elseif ($action==='delete') {
            $id=(int)($_POST['id'] ?? 0);
            if ($id<=0) throw new Exception('Invalid personnel record.');
            apExec("DELETE FROM authorized_personnel WHERE id=?",[$id]);
            $message='Authorized personnel removed from the designated list.';
        }
    } catch (Throwable $e) { $error=$e->getMessage(); }
}
$users=apAll("SELECT u.id,u.name,u.full_name,u.username,u.agency,u.position
              FROM users u
              WHERE u.status='active'
                AND NOT EXISTS (SELECT 1 FROM authorized_personnel ap WHERE ap.user_id=u.id AND ap.is_active=1)
              ORDER BY COALESCE(NULLIF(u.full_name,''),u.name),u.username");
$people=apAll("SELECT ap.id,ap.user_id,ap.designation,ap.is_active,ap.created_at,
                      u.name,u.full_name,u.username,u.agency,u.position
               FROM authorized_personnel ap JOIN users u ON u.id=ap.user_id
               ORDER BY ap.is_active DESC, COALESCE(NULLIF(u.full_name,''),u.name)");
require_once __DIR__ . '/header.php';
?>
<style>
.ap-wrap{max-width:1100px;margin:28px auto;padding:0 18px;color:#102a43}.ap-card{background:#fff;border:1px solid #dbe4ef;border-radius:14px;padding:22px;margin:16px 0;box-shadow:0 4px 14px #0f172a0a}.ap-grid{display:grid;grid-template-columns:2fr 2fr auto;gap:12px;align-items:end}.ap-wrap label{display:block;font-weight:700;margin-bottom:6px}.ap-wrap input,.ap-wrap select{width:100%;box-sizing:border-box;padding:11px;border:1px solid #cbd5e1;border-radius:8px}.ap-btn{padding:10px 14px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:700;cursor:pointer}.ap-btn.danger{background:#b91c1c}.ap-btn.muted{background:#475569}.ap-msg{padding:12px;border-radius:8px;margin:12px 0;background:#ecfdf5;color:#065f46}.ap-error{background:#fef2f2;color:#991b1b}.ap-table{width:100%;border-collapse:collapse;min-width:700px}.ap-table th,.ap-table td{padding:11px;text-align:left;border-bottom:1px solid #e2e8f0}.ap-table th{background:#f8fafc}.ap-active{color:#15803d;font-weight:700}.ap-inactive{color:#b91c1c;font-weight:700}@media(max-width:700px){.ap-grid{grid-template-columns:1fr}}
</style>
<main class="ap-wrap">
    <h1>Authorized Personnel</h1>
    <p>Designate active user accounts that may review and approve responder resolution requests. Administrators remain authorized automatically.</p>
    <?php if($message): ?><div class="ap-msg"><?=apE($message)?></div><?php endif; ?>
    <?php if($error): ?><div class="ap-msg ap-error"><?=apE($error)?></div><?php endif; ?>
    <section class="ap-card">
        <h2>Add / designate personnel</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?=apE($csrf)?>">
            <input type="hidden" name="action" value="save">
            <div class="ap-grid">
                <div><label for="user_id">Personnel account</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">Choose active user</option>
                        <?php foreach($users as $u): $nm=trim((string)($u['full_name'] ?: $u['name'])); ?>
                        <option value="<?=apE($u['id'])?>"><?=apE($nm)?> — <?=apE($u['username'])?><?=!empty($u['agency'])?' · '.apE($u['agency']):''?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label for="designation">Designation / position</label><input id="designation" name="designation" maxlength="150" required placeholder="e.g. Incident Commander, MDRRMO Officer"></div>
                <button class="ap-btn" type="submit">Save Personnel</button>
            </div>
        </form>
    </section>
    <section class="ap-card">
        <h2>Designated personnel list</h2>
        <div style="overflow-x:auto">
            <table class="ap-table">
                <thead><tr><th>Name / Account</th><th>Agency / Position</th><th>Designation</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if(!$people): ?><tr><td colspan="5">No personnel designated yet.</td></tr><?php endif; ?>
                <?php foreach($people as $p): ?>
                <tr>
                    <td><strong><?=apE($p['full_name'] ?: $p['name'])?></strong><br><small><?=apE($p['username'])?></small></td>
                    <td><?=apE($p['agency'] ?: '—')?> / <?=apE($p['position'] ?: '—')?></td>
                    <td><?=apE($p['designation'])?></td>
                    <td class="<?=$p['is_active']?'ap-active':'ap-inactive'?>"><?=$p['is_active']?'Active':'Inactive'?></td>
                    <td style="white-space:nowrap">
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?=apE($csrf)?>">
                            <input type="hidden" name="id" value="<?=apE($p['id'])?>">
                            <button class="ap-btn muted" name="action" value="toggle" type="submit"><?=$p['is_active']?'Deactivate':'Activate'?></button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('Remove this person from the authorized list?')">
                            <input type="hidden" name="csrf_token" value="<?=apE($csrf)?>">
                            <input type="hidden" name="id" value="<?=apE($p['id'])?>">
                            <button class="ap-btn danger" name="action" value="delete" type="submit">Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
