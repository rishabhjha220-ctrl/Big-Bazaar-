<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_login();
$statement = database()->prepare(
    'SELECT p.*, c.name AS category_name,
        (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
     FROM wishlist_items w JOIN products p ON p.id = w.product_id
     JOIN categories c ON c.id = p.category_id
     WHERE w.user_id = ? AND p.status = "active" ORDER BY w.created_at DESC'
);
$statement->execute([(int) current_user()['id']]);
$products = $statement->fetchAll();
$wishlistIds = wishlist_product_ids();
$pageTitle = 'Your wishlist | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">YOUR SAVED FINDS</span><h1>Your wishlist</h1><p>Keep the things you love close by.</p></section>
<section class="container section-block"><?php if ($products): ?><div class="product-grid"><?php foreach ($products as $product): require dirname(__DIR__) . '/includes/product-card.php'; endforeach; ?></div><?php else: ?><div class="empty-state"><span>♡</span><h2>Your wishlist is empty</h2><p>Save something lovely while you browse.</p><a class="btn btn-primary-custom" href="<?= h(url('pages/products.php')) ?>">Browse products <span>→</span></a></div><?php endif; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
