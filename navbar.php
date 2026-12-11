<?php $navCategories = categories(); ?>
<header class="site-header">
    <div class="container header-top">
        <a class="brand" href="<?= h(url('index.php')) ?>" aria-label="Big Bazaar home">
            <span class="brand-mark">B</span>
            <span>big<span class="brand-accent">bazaar</span><small>GOOD FINDS. EVERY DAY.</small></span>
        </a>
        <form class="search-form" action="<?= h(url('pages/products.php')) ?>" method="get" role="search">
            <label class="visually-hidden" for="site-search">Search products</label>
            <input id="site-search" type="search" name="q" list="search-suggestions" data-suggestions-url="<?= h(url('api/search-suggestions.php')) ?>" autocomplete="off" value="<?= h(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" placeholder="Search for groceries, fashion, electronics...">
            <datalist id="search-suggestions"></datalist>
            <button type="submit" aria-label="Search">⌕</button>
        </form>
        <div class="header-actions">
            <?php if (current_user()): ?>
                <a class="account-link" href="<?= h(url('user/dashboard.php')) ?>">Hi, <?= h(explode(' ', current_user()['name'])[0]) ?></a>
            <?php else: ?>
                <a class="account-link" href="<?= h(url('auth/login.php')) ?>">Sign in</a>
            <?php endif; ?>
            <?php if (current_user()): ?><a class="account-link" href="<?= h(url('pages/wishlist.php')) ?>">Wishlist</a><?php endif; ?>
            <a class="cart-link" href="<?= h(url('pages/cart.php')) ?>">Bag <span class="cart-count"><?= cart_count() ?></span></a>
        </div>
    </div>
    <nav class="category-nav" aria-label="Main navigation">
        <button class="mobile-nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation">Browse categories <span aria-hidden="true">☰</span></button>
        <div class="container nav-inner" id="primary-navigation">
            <a href="<?= h(url('index.php')) ?>">Home</a>
            <a href="<?= h(url('pages/products.php')) ?>">Shop all</a>
            <?php foreach (array_slice($navCategories, 0, 6) as $category): ?>
                <a href="<?= h(url('pages/products.php?category=' . urlencode($category['slug']))) ?>"><?= h($category['name']) ?></a>
            <?php endforeach; ?>
            <?php if (current_user()): ?>
                <a class="nav-account-mobile" href="<?= h(url('user/orders.php')) ?>">My orders</a>
                <a class="nav-account-mobile" href="<?= h(url('pages/wishlist.php')) ?>">Wishlist</a>
            <?php else: ?>
                <a class="nav-account-mobile" href="<?= h(url('auth/register.php')) ?>">Create account</a>
            <?php endif; ?>
        </div>
    </nav>
    <span class="visually-hidden site-live-region" aria-live="polite" aria-atomic="true"></span>
</header>
