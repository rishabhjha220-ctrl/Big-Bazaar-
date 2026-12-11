<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$pageTitle = 'Categories | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
$categoryIcons = ['Electronics' => '⌁', 'Fashion' => '✳', 'Men\'s Clothing' => '◉', 'Women\'s Clothing' => '✿', 'Grocery' => '⌂', 'Home Appliances' => '▧', 'Beauty Products' => '✧', 'Sports Products' => '↗', 'Mobile Accessories' => '▯', 'Home and Kitchen' => '♨'];
?>
<section class="container page-heading"><span class="eyebrow">A PLACE FOR EVERYTHING</span><h1>Shop by category</h1><p>Explore the things you use, love, and reach for every day.</p></section>
<section class="container section-block category-page-grid"><?php foreach (categories() as $index => $category): ?><a class="category-tile category-tone-<?= $index % 5 ?>" href="<?= h(url('pages/products.php?category=' . urlencode($category['slug']))) ?>"><span class="category-icon"><?= h($categoryIcons[$category['name']] ?? '✦') ?></span><span><?= h($category['name']) ?></span><span class="tile-arrow">↗</span></a><?php endforeach; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
