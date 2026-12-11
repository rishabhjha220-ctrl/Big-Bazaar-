<article class="product-card">
    <a class="product-image product-art-<?= (int) ($product['id'] % 6) ?>" href="<?= h(url('pages/product-details.php?id=' . (int) $product['id'])) ?>">
        <img data-product-image data-fallback-src="<?= h(product_image_url(null)) ?>" src="<?= h(product_image_url($product['image'] ?? null)) ?>" alt="<?= h($product['name']) ?>" loading="lazy">
        <?php if (!empty($product['discount_price']) && (float) $product['discount_price'] < (float) $product['price']): ?>
            <span class="product-badge">GOOD DEAL</span>
        <?php endif; ?>
    </a>
    <form class="wishlist-form" action="<?= h(url('api/wishlist-toggle.php')) ?>" method="post" data-wishlist-form>
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <button class="wishlist-button <?= in_array((int) $product['id'], $wishlistIds ?? [], true) ? 'is-wishlisted' : '' ?>" type="submit" aria-label="<?= in_array((int) $product['id'], $wishlistIds ?? [], true) ? 'Remove from wishlist' : 'Add to wishlist' ?>" title="Wishlist"><?= in_array((int) $product['id'], $wishlistIds ?? [], true) ? '♥' : '♡' ?></button>
    </form>
    <div class="product-meta"><span><?= h($product['category_name'] ?? '') ?></span><span><?php if ((int) ($product['review_count'] ?? 0) > 0): ?>★ <?= number_format((float) $product['review_rating'], 1) ?> (<?= (int) $product['review_count'] ?>)<?php else: ?>New item<?php endif; ?></span></div>
    <h3><a href="<?= h(url('pages/product-details.php?id=' . (int) $product['id'])) ?>"><?= h($product['name']) ?></a></h3>
    <div class="product-buy"><div><strong><?= money($product['discount_price'] ?: $product['price']) ?></strong><?php if ($product['discount_price'] && (float) $product['discount_price'] < (float) $product['price']): ?><del><?= money($product['price']) ?></del><?php endif; ?></div>
        <form action="<?= h(url('api/add-to-cart.php')) ?>" method="post">
            <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button class="add-button" type="submit" aria-label="Add <?= h($product['name']) ?> to bag" <?= (int) $product['stock'] < 1 ? 'disabled title="Out of stock"' : '' ?>>+</button>
        </form>
    </div>
    <?php if ((int) $product['stock'] < 1): ?><span class="out-stock-label">Out of stock</span><?php endif; ?>
</article>
