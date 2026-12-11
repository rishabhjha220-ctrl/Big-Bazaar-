<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$userId = (int) current_user()['id'];
$statement = database()->prepare('SELECT name, email, mobile FROM users WHERE id = ?');
$statement->execute([$userId]);
$profile = $statement->fetch();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $mobile = trim((string) ($_POST['mobile'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter a valid name.';
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $mobile)) $errors[] = 'Enter a valid mobile number.';
    if (!$errors) {
        $statement = database()->prepare('UPDATE users SET name = ?, mobile = ? WHERE id = ?');
        $statement->execute([$name, $mobile, $userId]);
        $_SESSION['user']['name'] = $name;
        set_flash('success', 'Your profile has been updated.');
        redirect('user/profile.php');
    }
    $profile['name'] = $name;
    $profile['mobile'] = $mobile;
}
$pageTitle = 'Your profile | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">THE DETAILS</span><h1>Your profile</h1><p>Keep your details fresh so we know where to find you.</p></section>
<section class="container auth-wrap"><div class="auth-panel"><?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?><form method="post" class="form-stack"><?= csrf_field() ?><label>Full name<input name="name" required maxlength="100" value="<?= h($profile['name']) ?>"></label><label>Email address<input value="<?= h($profile['email']) ?>" disabled><span class="form-hint">Email address cannot be changed here.</span></label><label>Mobile number<input name="mobile" type="tel" required maxlength="20" value="<?= h($profile['mobile']) ?>"></label><button class="btn btn-primary-custom w-100" type="submit">Save changes <span>→</span></button></form></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
