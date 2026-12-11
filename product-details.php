<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$pdo = database();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = database()->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
        (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.status = "active" LIMIT 1'
);
$statement->execute([$id ?: 0]);
$product = $statement->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found | Big Bazaar';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<section class="container empty-state"><h1>We couldn’t find that product.</h1><a class="text-link" href="' . h(url('pages/products.php')) . '">Back to shopping →</a></section>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$errors = [];
$reviewSuccess = false;
$canReview = false;
if (current_user()) {
    $statement = database()->prepare(
        'SELECT COUNT(*) FROM orders o JOIN order_items oi ON oi.order_id = o.id
         WHERE o.user_id = ? AND oi.product_id = ? AND o.status = "delivered"'
    );
    $statement->execute([(int) current_user()['id'], (int) $product['id']]);
    $canReview = (int) $statement->fetchColumn() > 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_login();
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $reviewText = trim((string) ($_POST['review_text'] ?? ''));
    if (!$canReview) {
        $errors[] = 'A review is available after this product is delivered to you.';
    } elseif (!$rating || $rating < 1 || $rating > 5) {
        $errors[] = 'Choose a rating from 1 to 5.';
    } elseif (mb_strlen($reviewText) < 5 || mb_strlen($reviewText) > 2000) {
        $errors[] = 'Write a review between 5 and 2,000 characters.';
    } else {
        $statement = database()->prepare(
            'INSERT INTO reviews (user_id, product_id, rating, review_text, is_approved)
             VALUES (?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), review_text = VALUES(review_text), is_approved = 1, created_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([(int) current_user()['id'], (int) $product['id'], $rating, $reviewText]);
        set_flash('success', 'Thanks for sharing your verified review.');
        redirect('pages/product-details.php?id=' . (int) $product['id'] . '#reviews');
    }
}

$statement = database()->prepare(
    'SELECT r.rating, r.review_text, r.created_at, u.name
     FROM reviews r JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC LIMIT 20'
);
$statement->execute([(int) $product['id']]);
$reviews = $statement->fetchAll();
$statement = database()->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
$statement->execute([(int) $product['id']]);
$galleryImages = $statement->fetchAll(PDO::FETCH_COLUMN);
$galleryImages = array_values(array_filter(array_merge([$product['image']], $galleryImages)));
$mainImage = $galleryImages[0] ?? null;
$statement = database()->prepare(
    'SELECT p.*, c.name AS category_name,
        (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id != ? AND p.category_id = ? AND p.status = "active"
     ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 4'
);
$statement->execute([(int) $product['id'], (int) $product['category_id']]);
$otherProducts = $statement->fetchAll();
if (!$otherProducts) {
    $statement = $pdo->prepare(
        'SELECT p.*, c.name AS category_name,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.id != ? AND p.status = "active"
         ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 4'
    );
    $statement->execute([(int) $product['id']]);
    $otherProducts = $statement->fetchAll();
}
$wishlistIds = wishlist_product_ids();
$pageTitle = $product['name'] . ' | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container product-detail">
    <div class="detail-gallery">
        <div class="detail-art product-art-<?= (int) ($product['id'] % 6) ?>"><img data-product-main-image data-product-image data-fallback-src="<?= h(product_image_url(null)) ?>" src="<?= h(product_image_url($mainImage)) ?>" alt="<?= h($product['name']) ?>"></div>
        <?php if (count($galleryImages) > 1): ?><div class="gallery-thumbnails" aria-label="Product image gallery"><?php foreach ($galleryImages as $index => $galleryImage): ?><button type="button" class="gallery-thumbnail" data-gallery-image="<?= h(product_image_url($galleryImage)) ?>" data-gallery-alt="<?= h($product['name'] . ' image ' . ($index + 1)) ?>" aria-label="Show product image <?= $index + 1 ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"><img data-product-image data-fallback-src="<?= h(product_image_url(null)) ?>" src="<?= h(product_image_url($galleryImage)) ?>" alt=""></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="detail-copy">
        <span class="eyebrow"><?= h($product['category_name']) ?></span>
        <h1><?= h($product['name']) ?></h1>
        <div class="detail-rating"><?php if ((int) $product['review_count'] > 0): ?>★ <?= number_format((float) $product['review_rating'], 1) ?> <a href="#reviews">(<?= (int) $product['review_count'] ?> verified reviews)</a><?php else: ?>No reviews yet<?php endif; ?></div>
        <div class="detail-price">
            <?php if ($product['discount_price'] && (float) $product['discount_price'] < (float) $product['price']): ?>
                <del><?= money($product['price']) ?></del><strong><?= money($product['discount_price']) ?></strong>
            <?php else: ?><strong><?= money($product['price']) ?></strong><?php endif; ?>
        </div>
        <p><?= nl2br(h($product['description'] ?: 'A lovely everyday find, selected with care for your home.')) ?></p>
        <?php if ((int) $product['stock'] > 0): ?>
            <p class="stock-note">✓ In stock — <?= (int) $product['stock'] ?> available</p>
            <form action="<?= h(url('api/add-to-cart.php')) ?>" method="post" class="detail-add">
                <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <label for="quantity">Quantity</label><input id="quantity" type="number" name="quantity" min="1" max="<?= min(20, (int) $product['stock']) ?>" value="1">
                <button class="btn btn-primary-custom" type="submit">Add to your bag <span>→</span></button>
                <button class="btn btn-outline-custom" type="submit" name="next" value="checkout">Buy now</button>
            </form>
        <?php else: ?><p class="stock-note out-of-stock">Currently out of stock</p><?php endif; ?>
        <form class="detail-wishlist wishlist-form" action="<?= h(url('api/wishlist-toggle.php')) ?>" method="post" data-wishlist-form>
            <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit" class="wishlist-button <?= in_array((int) $product['id'], $wishlistIds, true) ? 'is-wishlisted' : '' ?>" aria-label="Toggle wishlist"><?= in_array((int) $product['id'], $wishlistIds, true) ? '♥ Saved to wishlist' : '♡ Save to wishlist' ?></button>
        </form>
        <div class="detail-perks"><span>✦ Everyday value</span><span>✦ Secure checkout</span></div>
    </div>
</section>

<section class="container section-block products-section">
    <div class="section-heading"><div><span class="eyebrow">KEEP EXPLORING</span><h2>Related products</h2></div><a class="text-link" href="<?= h(url('pages/products.php')) ?>">Shop all products →</a></div>
    <?php if ($otherProducts): ?><?php $detailProduct = $product; ?><div class="product-grid"><?php foreach ($otherProducts as $product): require dirname(__DIR__) . '/includes/product-card.php'; endforeach; ?></div><?php $product = $detailProduct; ?><?php else: ?><div class="empty-state"><p>No other products are available right now.</p></div><?php endif; ?>
</section>

<section class="container section-block review-section" id="reviews">
    <div class="section-heading"><div><span class="eyebrow">REAL CUSTOMER NOTES</span><h2>Ratings &amp; reviews</h2></div><span class="text-link"><?= (int) $product['review_count'] ?> verified reviews</span></div>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($canReview): ?>
        <?php $statement = database()->prepare('SELECT rating, review_text FROM reviews WHERE user_id = ? AND product_id = ?'); $statement->execute([(int) current_user()['id'], (int) $product['id']]); $existingReview = $statement->fetch(); ?>
        <form method="post" class="review-form"><?= csrf_field() ?><h3><?= $existingReview ? 'Update your review' : 'Leave a verified review' ?></h3>
            <label for="review-rating">Rating</label><select id="review-rating" name="rating" required><option value="">Choose rating</option><?php for ($star = 5; $star >= 1; $star--): ?><option value="<?= $star ?>" <?= (int) ($existingReview['rating'] ?? 0) === $star ? 'selected' : '' ?>><?= $star ?> out of 5 stars</option><?php endfor; ?></select>
            <label for="review-text">Your review</label><textarea id="review-text" name="review_text" minlength="5" maxlength="2000" rows="3" required><?= h($existingReview['review_text'] ?? '') ?></textarea>
            <button class="btn btn-primary-custom" type="submit">Publish review <span>→</span></button>
        </form>
    <?php elseif (!current_user()): ?><p class="form-hint">Sign in and order this product to leave a verified review.</p>
    <?php else: ?><p class="form-hint">Reviews are available to customers after an order is delivered.</p><?php endif; ?>
    <div class="review-list"><?php foreach ($reviews as $review): ?><article class="review-card"><div class="review-card-head"><strong><?= h($review['name']) ?></strong><span>★ <?= (int) $review['rating'] ?>/5 · Verified purchase</span></div><p><?= nl2br(h($review['review_text'])) ?></p><small><?= h(date('M j, Y', strtotime($review['created_at']))) ?></small></article><?php endforeach; ?><?php if (!$reviews): ?><div class="empty-state"><p>Be the first to share a verified review after delivery.</p></div><?php endif; ?></div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
