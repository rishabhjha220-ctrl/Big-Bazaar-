<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$validToken = preg_match('/^[a-f0-9]{64}$/i', $token) === 1;
$errors = [];
$reset = null;
if ($validToken) {
    $statement = database()->prepare(
        'SELECT id, user_id FROM password_reset_tokens
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $statement->execute([hash('sha256', $token)]);
    $reset = $statement->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['confirm_password'] ?? '');
    if (!$reset) $errors[] = 'This reset link is invalid or has expired. Request a new one.';
    if (strlen($password) < 8) $errors[] = 'Your password must be at least 8 characters.';
    if ($password !== $confirmation) $errors[] = 'The passwords do not match.';
    if (!$errors && $reset) {
        $pdo = database();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'SELECT id FROM password_reset_tokens WHERE id = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE'
            );
            $statement->execute([(int) $reset['id']]);
            if (!$statement->fetch()) throw new RuntimeException('This reset link was already used or expired.');
            $statement = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $statement->execute([password_hash($password, PASSWORD_DEFAULT), (int) $reset['user_id']]);
            $statement = $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $statement->execute([(int) $reset['user_id']]);
            $pdo->commit();
            set_flash('success', 'Your password has been reset. Please sign in.');
            redirect('auth/login.php');
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Password reset failed: ' . $exception->getMessage());
            $errors[] = 'Could not reset your password. Please try again.';
        }
    }
}
$pageTitle = 'Reset password | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container auth-wrap"><div class="auth-panel"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Choose a new password</h1>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($reset): ?><form method="post" class="form-stack"><?= csrf_field() ?><input type="hidden" name="token" value="<?= h($token) ?>"><label>New password<input name="password" type="password" autocomplete="new-password" minlength="8" required></label><label>Confirm password<input name="confirm_password" type="password" autocomplete="new-password" minlength="8" required></label><button class="btn btn-primary-custom w-100" type="submit">Reset password <span>→</span></button></form><?php else: ?><p class="form-hint">This reset link is invalid or expired.</p><a class="btn btn-primary-custom" href="<?= h(url('auth/forgot-password.php')) ?>">Request another link</a><?php endif; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
