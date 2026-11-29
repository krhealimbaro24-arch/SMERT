<?php
/**
 * SMERT Login
 * File: login.php
 * PHP 7.4+ compatible (also works on PHP 8.x).
 */

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit.php';

// Login throttling: 3 failed attempts trigger a 20-second cooldown.
$maxAttempts = 3;
$cooldownSeconds = 20;

if (!isset($_SESSION['login_failed_attempts']) || !is_int($_SESSION['login_failed_attempts'])) {
    $_SESSION['login_failed_attempts'] = 0;
}
if (!isset($_SESSION['login_lock_until']) || !is_int($_SESSION['login_lock_until'])) {
    $_SESSION['login_lock_until'] = 0;
}

if ($_SESSION['login_lock_until'] > 0 && time() >= $_SESSION['login_lock_until']) {
    $_SESSION['login_lock_until'] = 0;
    $_SESSION['login_failed_attempts'] = 0;
}

// If already authenticated, send the user to the correct dashboard.
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $currentRole = strtolower((string) $_SESSION['role']);
    if ($currentRole === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    }
    if ($currentRole === 'responder') {
        header('Location: responder/dashboard.php');
        exit;
    }

    // Clear incomplete or unsupported login sessions.
    unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['full_name'], $_SESSION['role'], $_SESSION['login_time']);
}

if (empty($_SESSION['csrf_login'])) {
    $_SESSION['csrf_login'] = bin2hex(random_bytes(32));
}

$error = '';
$username = '';
$lockRemaining = max(0, (int) $_SESSION['login_lock_until'] - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrf = (string) ($_POST['csrf_token'] ?? '');

    $lockRemaining = max(0, (int) $_SESSION['login_lock_until'] - time());

    if ($lockRemaining > 0) {
        $error = 'Too many failed sign-in attempts. Please wait ' . $lockRemaining . ' seconds before trying again.';
    } elseif (!hash_equals((string) $_SESSION['csrf_login'], $csrf)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($username === '' || $password === '' || strlen($username) > 100) {
        $error = 'Please enter your username and password.';
    } else {
        try {
            if (!isset($pdo) || !($pdo instanceof PDO)) {
                throw new RuntimeException('The database connection ($pdo) is not available.');
            }

            $stmt = $pdo->prepare(
                "SELECT id, username, full_name, password, role, status
                 FROM users
                 WHERE username = :username
                   AND LOWER(role) IN ('admin', 'responder')
                 LIMIT 1"
            );
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $loginFailed = false;

            if (!$user || !password_verify($password, (string) ($user['password'] ?? ''))) {
                $loginFailed = true;
                $error = 'Invalid username or password.';
            } elseif (strtolower((string) ($user['status'] ?? '')) !== 'active') {
                $loginFailed = true;
                $error = 'Your account is inactive. Please contact the system administrator.';
            }

            if ($loginFailed) {
                $_SESSION['login_failed_attempts']++;

                if ($_SESSION['login_failed_attempts'] >= $maxAttempts) {
                    $_SESSION['login_lock_until'] = time() + $cooldownSeconds;
                    $lockRemaining = $cooldownSeconds;
                    $error = 'You have reached 3 failed sign-in attempts. Please wait 20 seconds before trying again.';
                }
            } else {
                $role = strtolower((string) ($user['role'] ?? ''));
                if (!in_array($role, ['admin', 'responder'], true)) {
                    throw new RuntimeException('Unsupported user role returned by the database.');
                }

                // Prevent session fixation and create the authenticated session.
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = (string) $user['username'];
                $_SESSION['full_name'] = (string) ($user['full_name'] ?? '');
                $_SESSION['role'] = $role;
                $_SESSION['login_time'] = time();

                // IMPORTANT: Audit logging happens only AFTER successful login,
                // when user_id and role have already been placed in the session.
                // An audit logging problem should not prevent a valid login.
                if (function_exists('smertAuditLog')) {
                    try {
                        smertAuditLog(
                            'login',
                            'users',
                            (int) $_SESSION['user_id'],
                            'User successfully logged in as ' . $_SESSION['role'] . '.'
                        );
                    } catch (Throwable $auditError) {
                        error_log('SMERT login audit error: ' . $auditError->getMessage());
                    }
                }

                // Clear failed attempts after successful authentication.
                unset($_SESSION['login_failed_attempts'], $_SESSION['login_lock_until'], $_SESSION['csrf_login']);

                $destination = ($role === 'admin')
                    ? 'admin/dashboard.php'
                    : 'responder/dashboard.php';

                header('Location: ' . $destination);
                exit;
            }
        } catch (Throwable $e) {
            error_log('SMERT login error: ' . $e->getMessage());
            $error = 'Unable to process your login right now. Please try again later.';
        }
    }
}

// Recalculate because the third failed attempt may have started a cooldown.
$lockRemaining = max(0, (int) ($_SESSION['login_lock_until'] ?? 0) - time());
$isLocked = $lockRemaining > 0;

function smertLoginEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | SMERT</title>
    <style>
        :root{--navy:#082b55;--blue:#145da0;--red:#d9363e;--ink:#172b4d;--muted:#6b7890;--line:#e3e9f1}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;font-family:Inter,Segoe UI,Arial,sans-serif;color:var(--ink);background:linear-gradient(135deg,#061a35,#0d477b 58%,#142b4c);display:grid;place-items:center;padding:22px}
        body:before{content:"";position:fixed;inset:0;background:radial-gradient(circle at 15% 20%,#ffffff18,transparent 30%),radial-gradient(circle at 90% 80%,#e13a4428,transparent 28%);pointer-events:none}
        .modal-backdrop{position:relative;width:100%;max-width:450px;background:#fff;border-radius:22px;box-shadow:0 28px 90px #0006;overflow:hidden;animation:pop .25s ease-out}
        @keyframes pop{from{opacity:.5;transform:translateY(10px) scale(.985)}to{opacity:1;transform:none}}
        .top{padding:30px 32px 24px;background:linear-gradient(130deg,#082b55,#145da0);color:white;text-align:center}
        .brand-icon{width:60px;height:60px;margin:0 auto 12px;border-radius:18px;background:#ffffff1c;border:1px solid #ffffff4a;display:grid;place-items:center;font-size:29px}
        .top h1{margin:0;font-size:25px;letter-spacing:1.5px}.top p{margin:7px 0 0;color:#dceaff;font-size:13px}
        .content{padding:27px 32px 30px}.content h2{margin:0;font-size:22px}.sub{margin:7px 0 22px;color:var(--muted);font-size:14px}
        .alert{padding:12px 14px;border-radius:10px;margin-bottom:17px;font-size:13px;line-height:1.5}.alert-error{background:#fff0f0;border:1px solid #ffcaca;color:#a32029}
        label{display:block;font-size:13px;font-weight:700;margin:0 0 8px}.field{margin-bottom:17px}.input-wrap{position:relative}
        .input-wrap input{width:100%;padding:13px 44px 13px 14px;border:1px solid #d5deea;border-radius:10px;font-size:14px;outline:none;transition:.2s}
        .input-wrap input:focus{border-color:var(--blue);box-shadow:0 0 0 3px #145da018}
        .input-wrap input:disabled{background:#f1f4f8;color:#78869a;cursor:not-allowed}
        .toggle{position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;cursor:pointer;font-size:17px;padding:6px}
        .forgot-row{text-align:right;margin:-5px 0 20px}.forgot-row a,.back a{color:var(--blue);font-weight:700;text-decoration:none;font-size:13px}.forgot-row a:hover,.back a:hover{text-decoration:underline}
        .submit{width:100%;border:0;border-radius:10px;background:var(--red);color:#fff;padding:14px;font-size:15px;font-weight:750;cursor:pointer;box-shadow:0 7px 15px #d9363e30}
        .submit:hover{background:#bd252e}.submit:disabled{opacity:.7;cursor:not-allowed}
        .cooldown{display:none;margin:-7px 0 16px;padding:11px 12px;background:#fff7e8;border:1px solid #f3d49a;color:#825b12;border-radius:9px;font-size:13px;line-height:1.5}
        .security{display:flex;gap:9px;align-items:center;margin-top:19px;padding:12px;background:#f4f8fc;border-radius:10px;color:#60718a;font-size:12px;line-height:1.45}
        .roles{display:flex;justify-content:center;gap:22px;margin-top:20px;color:#718096;font-size:12px}.roles span:before{content:"●";color:#1f9d65;margin-right:6px}
        .footer{text-align:center;padding:0 20px 22px;color:#9aa5b5;font-size:11px}
        .back-home-wrap{text-align:center;margin-top:16px}.back-home{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 18px;border:1px solid #d5deea;border-radius:10px;background:#fff;color:#145da0;text-decoration:none;font-size:13px;font-weight:700;transition:background .2s,border-color .2s,transform .2s}.back-home:hover{background:#f0f6ff;border-color:#145da0;transform:translateY(-1px)}
        @media(max-width:480px){body{padding:12px}.top{padding:25px 20px 20px}.content{padding:24px 22px}.modal-backdrop{border-radius:17px}}
    </style>
</head>
<body>
<main class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
    <header class="top">
        <div class="brand-icon" aria-hidden="true">🚨</div>
        <h1>SMERT</h1>
        <p>Social Media Emergency Response Tracker</p>
    </header>

    <section class="content">
        <h2 id="loginTitle">Welcome back</h2>
        <p class="sub">Sign in to securely access the monitoring system.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= smertLoginEscape($error) ?></div>
        <?php endif; ?>

        <div class="cooldown" id="cooldownMessage" role="status" aria-live="polite">
            Too many failed attempts. You can try again in <strong><span id="countdown"><?= (int) $lockRemaining ?></span> seconds</strong>.
        </div>

        <form action="login.php" method="post" id="loginForm" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= smertLoginEscape((string) ($_SESSION['csrf_login'] ?? '')) ?>">

            <div class="field">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <input id="username" name="username" type="text" maxlength="100" autocomplete="username" placeholder="Enter your username" value="<?= smertLoginEscape($username) ?>" required autofocus <?= $isLocked ? 'disabled' : '' ?>>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required <?= $isLocked ? 'disabled' : '' ?>>
                    <button class="toggle" type="button" id="togglePassword" aria-label="Show password" title="Show password" <?= $isLocked ? 'disabled' : '' ?>>👁</button>
                </div>
            </div>

            <div class="forgot-row"><a href="forgot_password.php">Forgot password?</a></div>
            <button class="submit" id="loginButton" type="submit" <?= $isLocked ? 'disabled' : '' ?>><?= $isLocked ? 'Please wait...' : 'Sign in securely　→' ?></button>
        </form>

        <div class="security"><span aria-hidden="true">🛡️</span><span>Your account is protected. Only active administrator and responder accounts can sign in.</span></div>
        <div class="roles"><span>Administrator</span><span>Responder</span></div>
        <div class="back-home-wrap"><a class="back-home" href="index.php">← Back to Home</a></div>
    </section>

    <div class="footer">© <?= date('Y') ?> SMERT · Emergency response platform</div>
</main>

<script>
(function () {
    var passwordInput = document.getElementById('password');
    var toggleButton = document.getElementById('togglePassword');
    var form = document.getElementById('loginForm');
    var submitButton = document.getElementById('loginButton');
    var usernameInput = document.getElementById('username');
    var cooldownMessage = document.getElementById('cooldownMessage');
    var countdown = document.getElementById('countdown');
    var seconds = <?= (int) $lockRemaining ?>;

    if (toggleButton && passwordInput) {
        toggleButton.addEventListener('click', function () {
            var showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            toggleButton.textContent = showPassword ? '🙈' : '👁';
            toggleButton.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            toggleButton.setAttribute('title', showPassword ? 'Hide password' : 'Show password');
        });
    }

    function runCooldown() {
        if (seconds <= 0) {
            cooldownMessage.style.display = 'none';
            submitButton.disabled = false;
            submitButton.textContent = 'Sign in securely　→';
            usernameInput.disabled = false;
            passwordInput.disabled = false;
            toggleButton.disabled = false;
            return;
        }

        cooldownMessage.style.display = 'block';
        countdown.textContent = String(seconds);
        submitButton.disabled = true;
        submitButton.textContent = 'Please wait (' + seconds + 's)';
        usernameInput.disabled = true;
        passwordInput.disabled = true;
        toggleButton.disabled = true;
        seconds--;
        window.setTimeout(runCooldown, 1000);
    }

    if (seconds > 0) {
        runCooldown();
    }

    form.addEventListener('submit', function () {
        if (this.checkValidity() && !submitButton.disabled) {
            submitButton.disabled = true;
            submitButton.textContent = 'Signing in...';
        }
    });
})();
</script>
</body>
</html>
