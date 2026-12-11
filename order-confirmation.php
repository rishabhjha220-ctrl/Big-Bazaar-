<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = database()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$statement->execute([$orderId ?: 0, (int) current_user()['id']]);
$order = $statement->fetch();
if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order not found | Big Bazaar';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<section class="container empty-state"><h1>We couldn’t find that order.</h1><a class="text-link" href="' . h(url('user/orders.php')) . '">View your orders →</a></section>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
$statement = database()->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id');
$statement->execute([(int) $order['id']]);
$orderItems = $statement->fetchAll();
$pageTitle = 'Order confirmed | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container confirmation-wrap"><div class="confirmation-mark">✓</div><span class="eyebrow">THANK YOU FOR YOUR ORDER</span><h1>Your order is confirmed.</h1><p>Order <strong>#<?= (int) $order['id'] ?></strong> is now <?= h(ucfirst($order['status'])) ?>. We’ve saved your delivery details and order summary.</p>
    <div class="confirmation-card"><?php foreach ($orderItems as $item): ?><div class="summary-row"><span><?= h($item['product_name']) ?> × <?= (int) $item['quantity'] ?></span><strong><?= money($item['unit_price'] * $item['quantity']) ?></strong></div><?php endforeach; ?><hr><div class="summary-row"><span>Subtotal</span><strong><?= money($order['subtotal']) ?></strong></div><div class="summary-row"><span>Delivery</span><strong><?= $order['delivery_charge'] > 0 ? money($order['delivery_charge']) : 'Free' ?></strong></div><?php if ((float) $order['discount_amount'] > 0): ?><div class="summary-row"><span>Discount</span><strong>−<?= money($order['discount_amount']) ?></strong></div><?php endif; ?><div class="summary-row summary-total"><span><?= $order['payment_method'] === 'cod' ? 'Total due on delivery' : 'Paid online' ?></span><strong><?= money($order['total_amount']) ?></strong></div><p class="form-hint">Payment method: <?= $order['payment_method'] === 'cod' ? 'Cash on delivery' : 'Razorpay (paid)' ?></p></div>
    <div class="confirmation-actions"><a class="btn btn-primary-custom" href="<?= h(url('user/orders.php')) ?>">Track your order <span>→</span></a><a class="text-link" href="<?= h(url('pages/products.php')) ?>">Continue shopping</a></div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
