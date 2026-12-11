<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (current_user()) {
    redirect('user/dashboard.php');
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $statement = database()->prepare('SELECT id, name, email, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
    $statement->execute([$email]);
    $user = $statement->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        if ((int) $user['is_active'] !== 1) {
            $error = 'This account is inactive. Please contact the store administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']];
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('user/dashboard.php');
        }
    } else {
        $error = 'That email and password combination wasn’t recognised.';
    }
}
$pageTitle = 'Sign in | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container auth-wrap"><div class="auth-panel"><span class="eyebrow">GOOD TO SEE YOU</span><h1>Sign in</h1><p>Pick up right where you left off.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack"><?= csrf_field() ?>
        <label>Email address<input name="email" type="email" autocomplete="email" required value="<?= h($email) ?>"></label>
        <label for="login-password">Password</label>
        <div class="password-input">
            <input id="login-password" name="password" type="password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="login-password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <button class="btn btn-primary-custom w-100" type="submit">Sign in <span>→</span></button>
    </form><p class="auth-switch"><a href="<?= h(url('auth/forgot-password.php')) ?>">Forgot your password?</a></p><p class="auth-switch">New around here? <a href="<?= h(url('auth/register.php')) ?>">Create an account</a></p>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
