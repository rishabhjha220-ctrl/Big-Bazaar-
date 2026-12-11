</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-footer" href="<?= h(url('index.php')) ?>"><span class="brand-mark">B</span><span>big<span class="brand-accent">bazaar</span></span></a>
            <p>Thoughtful everyday shopping for every home. Discover good products at prices that feel right.</p>
        </div>
        <div><h2>Explore</h2><a href="<?= h(url('pages/products.php')) ?>">All products</a><a href="<?= h(url('pages/categories.php')) ?>">Categories</a><a href="<?= h(url('user/orders.php')) ?>">Order history</a></div>
        <div><h2>Your account</h2><a href="<?= h(url('user/dashboard.php')) ?>">My account</a><a href="<?= h(url('pages/cart.php')) ?>">Shopping bag</a><?php if (current_user()): ?><form method="post" action="<?= h(url('auth/logout.php')) ?>"><?= csrf_field() ?><button class="footer-signout" type="submit">Sign out</button></form><?php else: ?><a href="<?= h(url('auth/login.php')) ?>">Sign in</a><?php endif; ?></div>
        <div><h2>Need help?</h2><p>We’re here to help with your everyday shopping.</p><span class="footer-note">Made for better everyday living.</span></div>
    </div>
    <div class="container footer-bottom"><span>© <?= date('Y') ?> Big Bazaar. All rights reserved.</span><a href="<?= h(url('admin/index.php')) ?>">Admin</a></div>
</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= h(url('assets/js/script.js')) ?>"></script>
</body>
</html>
