<?php
require_once __DIR__ . '/_auth.php';
require_admin();
$dateInput = (string) ($_GET['date'] ?? date('Y-m-d'));
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
if (!$date || $date->format('Y-m-d') !== $dateInput) $date = new DateTimeImmutable('today');
$start = $date->format('Y-m-d 00:00:00');
$end = $date->modify('+1 day')->format('Y-m-d 00:00:00');
$pdo = database();
$statement = $pdo->prepare(
    'SELECT COUNT(*) AS order_count,
        COALESCE(SUM(CASE WHEN o.status != "cancelled" THEN o.total_amount ELSE 0 END), 0) AS order_value,
        COALESCE(SUM(CASE WHEN p.status = "paid" AND o.status != "cancelled" THEN o.total_amount ELSE 0 END), 0) AS collected_revenue,
        COALESCE(SUM(CASE WHEN o.status = "cancelled" THEN 1 ELSE 0 END), 0) AS cancellations
     FROM orders o LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.created_at >= ? AND o.created_at < ?'
);
$statement->execute([$start, $end]);
$metrics = $statement->fetch();
$statement = $pdo->prepare(
    'SELECT oi.product_name, SUM(oi.quantity) AS quantity_sold, SUM(oi.unit_price * oi.quantity) AS sales
     FROM order_items oi JOIN orders o ON o.id = oi.order_id
     WHERE o.created_at >= ? AND o.created_at < ? AND o.status != "cancelled"
     GROUP BY oi.product_name ORDER BY quantity_sold DESC LIMIT 10'
);
$statement->execute([$start, $end]);
$topProducts = $statement->fetchAll();
admin_header('Sales reports');
?>
<section class="admin-title-row"><div><span class="eyebrow">THE BIG PICTURE</span><h1>Sales reports</h1><p>Order and sales summary for a selected day.</p></div></section>
<form method="get" class="inline-add-form report-filter"><label for="report-date">Report date</label><input id="report-date" type="date" name="date" value="<?= h($date->format('Y-m-d')) ?>"><button class="btn btn-primary-custom" type="submit">View report <span>→</span></button></form>
<section class="metrics-grid report-metrics"><article class="metric-card"><span>ORDERS</span><strong><?= (int) $metrics['order_count'] ?></strong><small>Placed on <?= h($date->format('M j, Y')) ?></small></article><article class="metric-card"><span>ORDER VALUE</span><strong><?= money($metrics['order_value']) ?></strong><small>Excluding cancellations</small></article><article class="metric-card"><span>COLLECTED REVENUE</span><strong><?= money($metrics['collected_revenue']) ?></strong><small>Payments confirmed</small></article><article class="metric-card"><span>CANCELLED</span><strong><?= (int) $metrics['cancellations'] ?></strong><small>Orders cancelled</small></article></section>
<section class="admin-section"><h2>Top products</h2><div class="table-wrap"><table class="admin-table"><thead><tr><th>Product</th><th>Units sold</th><th>Order value</th></tr></thead><tbody><?php foreach ($topProducts as $product): ?><tr><td><?= h($product['product_name']) ?></td><td><?= (int) $product['quantity_sold'] ?></td><td><?= money($product['sales']) ?></td></tr><?php endforeach; ?><?php if (!$topProducts): ?><tr><td colspan="3" class="table-empty">No orders on this day.</td></tr><?php endif; ?></tbody></table></div></section>
<?php admin_footer(); ?>
