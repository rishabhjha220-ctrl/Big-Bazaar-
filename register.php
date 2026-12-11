<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (current_user()) {
    redirect('user/dashboard.php');
}
$errors = [];
$name = $email = $mobile = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $mobile = trim((string) ($_POST['mobile'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Enter your name (2–100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $mobile)) {
        $errors[] = 'Enter a valid mobile number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Your password must be at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        $statement = database()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        if ($statement->fetch()) {
            $errors[] = 'An account with that email already exists.';
        } else {
            try {
                $statement = database()->prepare('INSERT INTO users (name, email, mobile, password_hash) VALUES (?, ?, ?, ?)');
                $statement->execute([$name, $email, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => (int) database()->lastInsertId(), 'name' => $name, 'email' => $email];
                set_flash('success', 'Your account is ready. Happy shopping!');
                redirect('user/dashboard.php');
            } catch (PDOException $exception) {
                $errors[] = 'Could not create the account because that email may already be registered.';
            }
        }
    }
}
$pageTitle = 'Create your account | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container auth-wrap"><div class="auth-panel"><span class="eyebrow">WELCOME TO THE GOOD STUFF</span><h1>Create your account</h1><p>Join us for thoughtful finds and an easier everyday shop.</p>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-stack"><?= csrf_field() ?>
        <label>Full name<input name="name" autocomplete="name" required maxlength="100" value="<?= h($name) ?>"></label>
        <label>Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= h($email) ?>"></label>
        <label>Mobile number<input name="mobile" type="tel" autocomplete="tel" required maxlength="20" value="<?= h($mobile) ?>"></label>
        <label for="register-password">Password</label>
        <div class="password-input">
            <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required data-password>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="register-password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <label for="register-confirm-password">Confirm password</label>
        <div class="password-input">
            <input id="register-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required data-password-confirm>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="register-confirm-password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <button class="btn btn-primary-custom w-100" type="submit">Create account <span>→</span></button>
    </form><p class="auth-switch">Already have an account? <a href="<?= h(url('auth/login.php')) ?>">Sign in</a></p>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
