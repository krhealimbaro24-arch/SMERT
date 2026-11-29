<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mail.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection is not available. Check config/database.php.');
}

if (empty($_SESSION['csrf_forgot'])) {
    $_SESSION['csrf_forgot'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $csrf = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals((string)$_SESSION['csrf_forgot'], $csrf)) {
        $error = 'Your session expired. Refresh this page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Enter a valid email address.';
    } else {
        // Keep the response generic so the page does not reveal registered accounts.
        $message = 'If that email belongs to an active SMERT administrator or responder, a password-reset link will be sent shortly. Check your inbox and spam folder. You may request another link anytime.';

        try {
            $stmt = $pdo->prepare(
                "SELECT id, full_name, username, email
                 FROM users
                 WHERE email = :email
                   AND LOWER(role) IN ('admin', 'responder')
                   AND LOWER(status) = 'active'
                 LIMIT 1"
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                /*
                 * Important: Do NOT invalidate earlier links here.
                 * Every request can send a fresh link. All unused links are
                 * invalidated after one link successfully changes the password.
                 */
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);

                // Use the database clock for both creation and expiration checks.
                $insert = $pdo->prepare(
                    "INSERT INTO password_resets
                        (user_id, token_hash, expires_at, created_at, used_at)
                     VALUES
                        (:uid, :token_hash, DATE_ADD(NOW(), INTERVAL 60 MINUTE), NOW(), NULL)"
                );
                $insert->execute([
                    ':uid' => $user['id'],
                    ':token_hash' => $tokenHash,
                ]);

                if (!defined('SMERT_BASE_URL') || trim((string)SMERT_BASE_URL) === '') {
                    throw new RuntimeException('SMERT_BASE_URL is not configured in config/mail.php.');
                }

                $baseUrl = rtrim((string)SMERT_BASE_URL, '/');
                $link = $baseUrl . '/reset_password.php?token=' . rawurlencode($rawToken);
                $name = trim((string)($user['full_name'] ?? ''));
                if ($name === '') {
                    $name = (string)($user['username'] ?? 'SMERT user');
                }

                $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $subject = 'SMERT password reset request';

                $html = '
                    <div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#172b4d">
                      <h2 style="color:#082b55">SMERT Password Reset</h2>
                      <p>Hello ' . $safeName . ',</p>
                      <p>We received a request to reset your SMERT account password.</p>
                      <p><a style="display:inline-block;padding:12px 18px;background:#d9363e;color:#fff;text-decoration:none;border-radius:6px"
                            href="' . $safeLink . '">Reset my password</a></p>
                      <p>This link expires in 60 minutes and can only be used once. If you did not request this, ignore this email.</p>
                      <p style="color:#718096;font-size:12px">SMERT - Social Media Emergency Response Tracker</p>
                    </div>';

                $textBody = "Hello {$name},\n\n"
                    . "Use this link to reset your SMERT password. It expires in 60 minutes:\n"
                    . $link . "\n\n"
                    . "If you did not request this, ignore this email.";

                try {
                    smert_send_email((string)$user['email'], $name, $subject, $html, $textBody);
                } catch (Throwable $mailError) {
                    // Do not expose SMTP credentials or technical details to the visitor.
                    error_log('SMERT password reset email error: ' . $mailError->getMessage());

                    // Invalidate only the token for this email attempt.
                    $invalidate = $pdo->prepare(
                        "UPDATE password_resets
                         SET used_at = NOW()
                         WHERE token_hash = :token_hash AND used_at IS NULL"
                    );
                    $invalidate->execute([':token_hash' => $tokenHash]);

                    $error = 'We could not send the email right now. Check the mail configuration and try again.';
                    $message = '';
                }
            }
        } catch (Throwable $e) {
            error_log('SMERT forgot password error: ' . $e->getMessage());
            $error = 'Unable to process your request right now. Please try again later.';
            $message = '';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password | SMERT</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(135deg,#061a35,#0d477b);font-family:Segoe UI,Arial,sans-serif;color:#172b4d}
.card{width:100%;max-width:460px;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 25px 75px #0005}
.head{background:#082b55;color:white;padding:27px;text-align:center}
.logo{font-size:28px}.head h1{font-size:22px;margin:8px 0 0}.head p{font-size:13px;color:#dceaff;margin:6px 0 0}
.body{padding:30px}.body h2{margin:0 0 8px;font-size:23px}
.hint{font-size:14px;color:#6b7890;line-height:1.6;margin:0 0 22px}
.alert{padding:12px;border-radius:9px;font-size:13px;line-height:1.5;margin-bottom:16px}
.error{background:#fff0f0;color:#a32029;border:1px solid #ffcaca}
.success{background:#edfff5;color:#166534;border:1px solid #b9f1cd}
label{display:block;font-size:13px;font-weight:700;margin-bottom:8px}
input{width:100%;padding:13px;border:1px solid #d5deea;border-radius:9px;font-size:14px;margin-bottom:18px}
input:focus{outline:2px solid #145da055;border-color:#145da0}
.btn{width:100%;padding:14px;background:#d9363e;color:#fff;border:0;border-radius:9px;font-weight:700;font-size:15px;cursor:pointer}
.btn:hover{background:#b92730}.back{text-align:center;margin-top:20px;font-size:13px}
.back a{color:#145da0;text-decoration:none;font-weight:700}.back a:hover{text-decoration:underline}
</style>
</head>
<body>
<main class="card">
  <header class="head"><div class="logo">🚨</div><h1>SMERT</h1><p>Social Media Emergency Response Tracker</p></header>
  <section class="body">
    <h2>Forgot your password?</h2>
    <p class="hint">Enter the email address registered to your administrator or responder account. You can request a new reset link anytime.</p>
    <?php if ($error !== ''): ?><div class="alert error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($message !== ''): ?><div class="alert success" role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" action="forgot_password.php">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_forgot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <label for="email">Registered email address</label>
      <input id="email" name="email" type="email" maxlength="190" autocomplete="email" placeholder="you@example.com" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
      <button class="btn" type="submit">Send reset link</button>
    </form>
    <div class="back"><a href="login.php">← Back to login</a></div>
  </section>
</main>
</body>
</html>
