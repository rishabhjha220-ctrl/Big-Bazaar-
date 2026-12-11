<?php
require_once __DIR__ . '/_auth.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $customerId = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
    $active = filter_input(INPUT_POST, 'is_active', FILTER_VALIDATE_INT);
    if ($customerId && in_array($active, [0, 1], true)) {
        $statement = database()->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $statement->execute([$active, $customerId]);
        set_flash('success', $active ? 'Customer account activated.' : 'Customer account deactivated.');
    } else {
        set_flash('warning', 'Choose a valid customer and account status.');
    }
    redirect('admin/customers.php');
}
$customers = database()->query('SELECT u.id, u.name, u.email, u.mobile, u.is_active, u.created_at, COUNT(o.id) AS order_count FROM users u LEFT JOIN orders o ON o.user_id = u.id GROUP BY u.id ORDER BY u.created_at DESC')->fetchAll();
admin_header('Customers');
?>
<section class="admin-title-row"><div><span class="eyebrow">THE PEOPLE BEHIND THE BAGS</span><h1>Customers</h1><p>View customer accounts and order activity.</p></div></section>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Customer</th><th>Email</th><th>Mobile</th><th>Orders</th><th>Joined</th><th>Account</th></tr></thead><tbody><?php foreach ($customers as $customer): ?><tr><td><strong><?= h($customer['name']) ?></strong></td><td><?= h($customer['email']) ?></td><td><?= h($customer['mobile']) ?></td><td><?= (int) $customer['order_count'] ?></td><td><?= h(date('M j, Y', strtotime($customer['created_at']))) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>"><input type="hidden" name="is_active" value="<?= $customer['is_active'] ? 0 : 1 ?>"><button class="table-action" type="submit"><?= $customer['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr><?php endforeach; ?><?php if (!$customers): ?><tr><td colspan="6" class="table-empty">No customers yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_footer(); ?>
