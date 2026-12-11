<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$statement = database()->prepare(
    'SELECT ci.id AS item_id, ci.quantity, p.id, p.name, p.price, p.discount_price, p.stock, p.image
     FROM cart_items ci JOIN cart c ON c.id = ci.cart_id JOIN products p ON p.id = ci.product_id
     WHERE c.user_id = ? ORDER BY ci.created_at DESC'
);
$statement->execute([(int) current_user()['id']]);
$items = $statement->fetchAll();
$total = 0.0;
foreach ($items as $item) {
    $total += (float) ($item['discount_price'] ?: $item['price']) * (int) $item['quantity'];
}
$pageTitle = 'Your shopping bag | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">YOUR GOOD FINDS</span><h1>Your shopping bag</h1><p>Take a look at what you’ve picked out.</p></section>
<section class="container cart-layout">
    <?php if (!$items): ?><div class="empty-state"><span>＋</span><h2>Your Cart Is Empty</h2><p>Find something lovely for your everyday.</p><a class="btn btn-primary-custom" href="<?= h(url('pages/products.php')) ?>">Continue shopping <span>→</span></a></div>
    <?php else: ?>
        <div class="cart-items"><?php foreach ($items as $item): ?><article class="cart-item">
            <div class="cart-item-thumb product-art-<?= (int) ($item['id'] % 6) ?>"><img data-product-image data-fallback-src="<?= h(product_image_url(null)) ?>" src="<?= h(product_image_url($item['image'] ?? null)) ?>" alt="<?= h($item['name']) ?>"></div>
            <div class="cart-item-info"><h2><?= h($item['name']) ?></h2><span class="cart-unit-price"><?= money($item['discount_price'] ?: $item['price']) ?> each<?php if ($item['discount_price'] && (float) $item['discount_price'] < (float) $item['price']): ?> <del><?= money($item['price']) ?></del><?php endif; ?></span>
                <div class="cart-item-controls"><form method="post" action="<?= h(url('api/update-cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>"><button class="quantity-step" type="submit" name="adjust" value="decrease" aria-label="Decrease quantity">−</button><label class="visually-hidden" for="qty-<?= (int) $item['item_id'] ?>">Quantity</label><input id="qty-<?= (int) $item['item_id'] ?>" type="number" name="quantity" min="1" max="<?= max(1, (int) $item['stock']) ?>" value="<?= (int) $item['quantity'] ?>"><button class="quantity-step" type="submit" name="adjust" value="increase" aria-label="Increase quantity" <?= (int) $item['quantity'] >= (int) $item['stock'] ? 'disabled' : '' ?>>+</button><button class="text-button" type="submit">Update</button></form>
                    <form method="post" action="<?= h(url('api/remove-cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>"><button class="text-button remove-link" type="submit" data-confirm="Remove this product from your cart?">Remove</button></form></div>
            </div><strong class="cart-line-price"><?= money(($item['discount_price'] ?: $item['price']) * $item['quantity']) ?></strong>
        </article><?php endforeach; ?></div>
        <?php $delivery = delivery_charge($total); ?>
        <aside class="cart-summary"><span class="eyebrow">ORDER SUMMARY</span><div class="summary-row"><span>Subtotal</span><strong><?= money($total) ?></strong></div><div class="summary-row"><span>Delivery charge</span><strong><?= $delivery > 0 ? money($delivery) : 'Free' ?></strong></div><hr><div class="summary-row summary-total"><span>Total</span><strong><?= money($total + $delivery) ?></strong></div><a class="btn btn-primary-custom w-100" href="<?= h(url('pages/checkout.php')) ?>">Proceed to checkout <span>→</span></a><a class="continue-link" href="<?= h(url('pages/products.php')) ?>">← Continue shopping</a></aside>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
