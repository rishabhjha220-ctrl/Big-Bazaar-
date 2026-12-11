<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$statement = database()->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$statement->execute([(int) current_user()['id']]);
$orderCount = (int) $statement->fetchColumn();
$pageTitle = 'My account | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">YOUR LITTLE CORNER</span><h1>Hello, <?= h(current_user()['name']) ?>.</h1><p>Good to have you here. Your next good find is just around the corner.</p></section>
<section class="container account-grid"><a class="account-card" href="<?= h(url('user/orders.php')) ?>"><span>01</span><h2>Your orders</h2><p><?= $orderCount ?> order<?= $orderCount === 1 ? '' : 's' ?> placed so far.</p><b>View order history →</b></a><a class="account-card" href="<?= h(url('user/profile.php')) ?>"><span>02</span><h2>Your profile</h2><p>Keep your contact details up to date.</p><b>Manage profile →</b></a><div class="account-card account-logout"><span>03</span><h2>That’s all for now?</h2><p>You can sign out securely whenever you’re done.</p><form method="post" action="<?= h(url('auth/logout.php')) ?>"><?= csrf_field() ?><button class="text-button" type="submit">Sign out →</button></form></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
