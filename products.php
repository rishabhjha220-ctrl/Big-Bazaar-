<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$query = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$onlyOffers = isset($_GET['offers']);
$sort = (string) ($_GET['sort'] ?? 'featured');
$sortOptions = [
    'featured' => 'p.is_featured DESC, p.created_at DESC',
    'price_low' => 'COALESCE(p.discount_price, p.price) ASC, p.created_at DESC',
    'price_high' => 'COALESCE(p.discount_price, p.price) DESC, p.created_at DESC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'featured';
}
$sql = 'SELECT p.*, c.name AS category_name, (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count FROM products p JOIN categories c ON c.id = p.category_id WHERE p.status = "active"';
$params = [];
if ($query !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $term = '%' . $query . '%';
    array_push($params, $term, $term, $term);
}
if ($categorySlug !== '') {
    $sql .= ' AND c.slug = ?';
    $params[] = $categorySlug;
}
if ($onlyOffers) {
    $sql .= ' AND p.discount_price IS NOT NULL AND p.discount_price < p.price';
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$statement = database()->prepare($sql);
$statement->execute($params);
$products = $statement->fetchAll();
$wishlistIds = wishlist_product_ids();
$pageTitle = $query !== '' ? 'Search: ' . $query . ' | Big Bazaar' : 'Shop all | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading">
    <span class="eyebrow">THE GOOD STUFF</span><h1><?= $query !== '' ? 'Search results' : ($onlyOffers ? 'Everyday offers' : 'Shop all products') ?></h1>
    <?php if ($query !== ''): ?><p>Showing results for “<?= h($query) ?>”</p><?php else: ?><p>Find something lovely for your everyday.</p><?php endif; ?>
</section>
<section class="container section-block">
    <form class="filter-row" method="get">
        <label for="filter-search">Search products</label><input id="filter-search" name="q" value="<?= h($query) ?>" placeholder="Try “coffee” or “home”">
        <label for="filter-category">Category</label><select id="filter-category" name="category"><option value="">All categories</option><?php foreach (categories() as $category): ?><option value="<?= h($category['slug']) ?>" <?= $categorySlug === $category['slug'] ? 'selected' : '' ?>><?= h($category['name']) ?></option><?php endforeach; ?></select>
        <label for="filter-sort">Sort by</label><select id="filter-sort" name="sort"><option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option><option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option><option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option></select>
        <?php if ($onlyOffers): ?><input type="hidden" name="offers" value="1"><?php endif; ?>
        <button class="btn btn-primary-custom" type="submit">Find products</button>
    </form>
    <?php if ($products): ?><div class="product-grid"><?php foreach ($products as $product): require dirname(__DIR__) . '/includes/product-card.php'; endforeach; ?></div>
    <?php else: ?><div class="empty-state"><span>⌕</span><h3>No products found</h3><p>Try a different search or browse all our good finds.</p><a class="text-link" href="<?= h(url('pages/products.php')) ?>">See all products →</a></div><?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
