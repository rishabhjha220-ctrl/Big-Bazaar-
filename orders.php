<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$pdo = database();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    if ($orderId) {
        if (cancel_order($orderId, (int) current_user()['id'])) {
            set_flash('success', 'Your order has been cancelled.');
        } else {
            set_flash('warning', 'This order can no longer be cancelled.');
        }
    }
    redirect('user/orders.php');
}
$statement = $pdo->prepare('SELECT o.* FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC');
$statement->execute([(int) current_user()['id']]);
$orders = $statement->fetchAll();
$itemsStatement = $pdo->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id');
$pageTitle = 'Your orders | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">THE GOOD THINGS YOU ORDERED</span><h1>Your orders</h1><p>All your Big Bazaar orders, in one place.</p></section>
<section class="container order-list"><?php if (!$orders): ?><div class="empty-state"><span>⌂</span><h2>No orders just yet</h2><p>When you place an order, we’ll keep the details right here.</p><a class="btn btn-primary-custom" href="<?= h(url('pages/products.php')) ?>">Find your first good thing <span>→</span></a></div><?php else: foreach ($orders as $order): ?>
    <article class="order-card"><div class="order-card-head"><div><span class="eyebrow">ORDER #<?= (int) $order['id'] ?></span><p><?= h(date('M j, Y', strtotime($order['created_at']))) ?></p></div><span class="status-pill status-<?= h($order['status']) ?>"><?= h(ucfirst(str_replace('_', ' ', $order['status']))) ?></span></div>
        <?php $itemsStatement->execute([(int) $order['id']]); foreach ($itemsStatement->fetchAll() as $item): ?><div class="order-line"><span><?= h($item['product_name']) ?> × <?= (int) $item['quantity'] ?></span><strong><?= money($item['unit_price'] * $item['quantity']) ?></strong></div><?php endforeach; ?>
        <div class="order-card-foot"><span><?= h($order['city']) ?> · <?= h($order['state']) ?> <?= h($order['pin_code']) ?></span><strong>Total <?= money($order['total_amount']) ?></strong></div>
        <div class="order-card-actions"><a class="table-action" href="<?= h(url('user/order-confirmation.php?id=' . (int) $order['id'])) ?>">View order details</a><?php if (in_array($order['status'], ['pending', 'processing'], true)): ?><form method="post" class="order-cancel"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><button class="text-button remove-link" type="submit" data-confirm="Cancel this order?">Cancel order</button></form><?php endif; ?></div>
    </article><?php endforeach; endif; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
