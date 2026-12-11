<?php
require_once __DIR__ . '/_auth.php';
require_admin();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pdo = database();
$statement = $pdo->prepare(
    'SELECT o.*, c.code AS coupon_code, p.status AS payment_status, p.transaction_reference
     FROM orders o
     LEFT JOIN coupons c ON c.id = o.coupon_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ? LIMIT 1'
);
$statement->execute([$orderId ?: 0]);
$order = $statement->fetch();
if (!$order) {
    http_response_code(404);
    admin_header('Order not found');
    echo '<div class="empty-state"><h1>Order not found</h1><a class="text-link" href="' . h(url('admin/orders.php')) . '">Back to orders →</a></div>';
    admin_footer();
    exit;
}
$statement = $pdo->prepare(
    'SELECT product_id, product_name, unit_price, quantity
     FROM order_items WHERE order_id = ? ORDER BY id'
);
$statement->execute([(int) $order['id']]);
$items = $statement->fetchAll();
admin_header('Order #' . (int) $order['id']);
?>
<section class="admin-title-row">
    <div><span class="eyebrow">ORDER #<?= (int) $order['id'] ?></span><h1>Order details</h1><p>Placed <?= h(date('M j, Y \a\t g:i A', strtotime($order['created_at']))) ?></p></div>
    <a class="btn btn-outline-custom" href="<?= h(url('admin/orders.php')) ?>">← All orders</a>
</section>
<div class="admin-order-grid">
    <section class="admin-order-panel">
        <h2>Products purchased</h2>
        <div class="table-wrap"><table class="admin-table admin-order-items">
            <thead><tr><th>Product</th><th>Price each</th><th>Quantity</th><th>Line total</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= h($item['product_name']) ?></strong><?php if ($item['product_id']): ?><small class="table-subtext">Product #<?= (int) $item['product_id'] ?></small><?php endif; ?></td>
                        <td><?= money($item['unit_price']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><strong><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?><tr><td colspan="4" class="table-empty">No items were saved for this order.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
    <aside class="admin-order-panel admin-order-summary">
        <div class="admin-order-summary-head"><h2>Order summary</h2><span class="status-pill status-<?= h($order['status']) ?>"><?= h(ucfirst($order['status'])) ?></span></div>
        <div class="summary-row"><span>Subtotal</span><strong><?= money($order['subtotal']) ?></strong></div>
        <div class="summary-row"><span>Delivery</span><strong><?= (float) $order['delivery_charge'] > 0 ? money($order['delivery_charge']) : 'Free' ?></strong></div>
        <?php if ((float) $order['discount_amount'] > 0): ?><div class="summary-row"><span>Coupon<?= $order['coupon_code'] ? ' (' . h($order['coupon_code']) . ')' : '' ?></span><strong>−<?= money($order['discount_amount']) ?></strong></div><?php endif; ?>
        <hr><div class="summary-row summary-total"><span>Total</span><strong><?= money($order['total_amount']) ?></strong></div>
        <div class="admin-order-payment"><strong>Payment</strong><span><?= h(strtoupper($order['payment_method'])) ?> · <?= h(ucfirst($order['payment_status'] ?? 'Unknown')) ?></span>
            <?php if ($order['transaction_reference']): ?><small>Reference: <?= h($order['transaction_reference']) ?></small><?php endif; ?>
        </div>
    </aside>
    <section class="admin-order-panel admin-order-customer">
        <h2>Customer &amp; delivery</h2>
        <dl>
            <dt>Customer</dt><dd><?= h($order['customer_name']) ?></dd>
            <dt>Email</dt><dd><?= h($order['customer_email']) ?></dd>
            <dt>Mobile</dt><dd><?= h($order['customer_mobile']) ?></dd>
            <dt>Delivery address</dt><dd><?= h($order['delivery_address']) ?><br><?= h($order['city']) ?>, <?= h($order['state']) ?> <?= h($order['pin_code']) ?></dd>
        </dl>
    </section>
</div>
<?php admin_footer(); ?>
