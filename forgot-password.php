<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (current_user()) redirect('user/dashboard.php');
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        $statement = database()->prepare('SELECT id, email FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $statement = database()->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
            $statement->execute([(int) $user['id'], $tokenHash]);
            $link = app_url('auth/reset-password.php?token=' . urlencode($token));
            $sent = mail($user['email'], 'Reset your Big Bazaar password', "Use this one-time link within one hour:\n\n{$link}\n\nIf you did not request this, ignore this email.");
            if (!$sent) {
                error_log('Password reset email could not be sent; configure PHP mail transport.');
                $error = 'Password reset email is not configured on this server. Ask the administrator to configure email delivery.';
            } else {
                $message = 'If that account exists, a password reset link has been emailed.';
            }
        } else {
            $message = 'If that account exists, a password reset link has been emailed.';
        }
    }
}
$pageTitle = 'Forgot password | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container auth-wrap"><div class="auth-panel"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Forgot your password?</h1><p>We’ll email a one-time reset link if the account is registered.</p>
    <?php if ($message): ?><div class="alert alert-info"><?= h($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack"><?= csrf_field() ?><label>Email address<input name="email" type="email" autocomplete="email" required maxlength="190"></label><button class="btn btn-primary-custom w-100" type="submit">Send reset link <span>→</span></button></form>
    <p class="auth-switch"><a href="<?= h(url('auth/login.php')) ?>">Back to sign in</a></p>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
