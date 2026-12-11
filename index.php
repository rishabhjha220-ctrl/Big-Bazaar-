<?php
require_once __DIR__ . '/config/bootstrap.php';

$db = database();
$trending = $db->query(
    'SELECT p.*, c.name AS category_name, (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count FROM products p JOIN categories c ON c.id = p.category_id WHERE p.status = "active" ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 4'
)->fetchAll();
$bestSellers = $db->query(
    'SELECT p.*, c.name AS category_name, SUM(oi.quantity) AS units_sold, (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count FROM products p JOIN categories c ON c.id = p.category_id JOIN order_items oi ON oi.product_id = p.id JOIN orders o ON o.id = oi.order_id AND o.status != "cancelled" WHERE p.status = "active" GROUP BY p.id ORDER BY units_sold DESC, p.created_at DESC LIMIT 4'
)->fetchAll();
$newArrivals = $db->query(
    'SELECT p.*, c.name AS category_name, (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count FROM products p JOIN categories c ON c.id = p.category_id WHERE p.status = "active" ORDER BY p.created_at DESC LIMIT 4'
)->fetchAll();
$specialOffers = $db->query(
    'SELECT p.*, c.name AS category_name, (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count FROM products p JOIN categories c ON c.id = p.category_id WHERE p.status = "active" AND p.discount_price IS NOT NULL AND p.discount_price < p.price ORDER BY p.created_at DESC LIMIT 4'
)->fetchAll();
$wishlistIds = wishlist_product_ids();
$categoryList = categories();
$pageTitle = 'Big Bazaar | Everyday shopping, made easy';
require __DIR__ . '/includes/header.php';
?>
<section class="container hero-section">
    <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> THE EVERYDAY EDIT</span>
        <h1>Good finds.<br><em>Every day.</em></h1>
        <p>Everything your home needs, all in one happy place. Shop thoughtfully picked essentials at prices you’ll love.</p>
        <a class="btn btn-primary-custom" href="<?= h(url('pages/products.php')) ?>">Explore the collection <span>→</span></a>
        <div class="hero-trust"><span>✦ Carefully picked</span><span>✦ Great everyday value</span></div>
    </div>
    <div class="hero-art" aria-label="A curated selection of everyday products">
        <div class="hero-sun"></div><div class="hero-leaf leaf-one"></div><div class="hero-leaf leaf-two"></div>
        <div class="hero-bag"><div class="bag-handle"></div><span>good<br>things<br><b>inside</b></span></div>
        <div class="hero-product product-orange">✿</div><div class="hero-product product-green">◒</div>
        <div class="hero-caption"><span>01 / 04</span><span>THE LITTLE THINGS, DONE BETTER</span></div>
    </div>
</section>

<section class="container section-block">
    <div class="section-heading"><div><span class="eyebrow">SHOP YOUR WAY</span><h2>What are you looking for?</h2></div><a class="text-link" href="<?= h(url('pages/categories.php')) ?>">All categories <span>→</span></a></div>
    <div class="category-grid">
        <?php
        $categoryIcons = ['Electronics' => '⌁', 'Fashion' => '✳', 'Men\'s Clothing' => '◉', 'Women\'s Clothing' => '✿', 'Grocery' => '⌂', 'Home Appliances' => '▧', 'Beauty Products' => '✧', 'Sports Products' => '↗', 'Mobile Accessories' => '▯', 'Home and Kitchen' => '♨'];
        foreach (array_slice($categoryList, 0, 10) as $index => $category):
        ?>
            <a class="category-tile category-tone-<?= $index % 5 ?>" href="<?= h(url('pages/products.php?category=' . urlencode($category['slug']))) ?>">
                <span class="category-icon"><?= h($categoryIcons[$category['name']] ?? '✦') ?></span>
                <span><?= h($category['name']) ?></span><span class="tile-arrow">↗</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section-block products-section">
    <div class="section-heading"><div><span class="eyebrow">PEOPLE ARE LOVING</span><h2>Trending right now</h2></div><a class="text-link" href="<?= h(url('pages/products.php')) ?>">Shop all <span>→</span></a></div>
    <?php if ($trending): ?><div class="product-grid"><?php foreach ($trending as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div><?php else: ?><div class="empty-state"><h3>Fresh finds are on their way</h3></div><?php endif; ?>
</section>

<section class="offer-band">
    <div class="container offer-inner"><div><span class="eyebrow">A LITTLE SOMETHING EXTRA</span><h2>Lovely finds. <em>Lovely prices.</em></h2><p>Discover fresh picks and limited-time everyday offers.</p></div><a href="<?= h(url('pages/products.php?offers=1')) ?>" class="btn btn-light-custom">Shop the offers <span>→</span></a><span class="offer-sparkle">✳</span></div>
</section>

<section class="container section-block products-section">
    <div class="section-heading"><div><span class="eyebrow">CUSTOMER FAVOURITES</span><h2>Best sellers</h2></div><a class="text-link" href="<?= h(url('pages/products.php')) ?>">Explore products <span>→</span></a></div>
    <?php if ($bestSellers): ?><div class="product-grid"><?php foreach ($bestSellers as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div><?php else: ?><div class="empty-state"><h3>Our best sellers are still waiting for their first order</h3></div><?php endif; ?>
</section>

<section class="container section-block products-section">
    <div class="section-heading"><div><span class="eyebrow">JUST LANDED</span><h2>New arrivals</h2></div><a class="text-link" href="<?= h(url('pages/products.php')) ?>">See everything <span>→</span></a></div>
    <div class="product-grid"><?php foreach ($newArrivals as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div>
</section>

<section class="container section-block products-section">
    <div class="section-heading"><div><span class="eyebrow">GOOD THINGS, BETTER PRICES</span><h2>Special offers</h2></div><a class="text-link" href="<?= h(url('pages/products.php?offers=1')) ?>">All offers <span>→</span></a></div>
    <?php if ($specialOffers): ?><div class="product-grid"><?php foreach ($specialOffers as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div><?php else: ?><div class="empty-state"><h3>No offers right now—check back soon.</h3></div><?php endif; ?>
</section>
<?php unset($wishlistIds); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
