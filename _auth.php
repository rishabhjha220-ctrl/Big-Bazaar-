<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';

function require_admin(): void
{
    if (empty($_SESSION['admin']) || !is_array($_SESSION['admin'])) {
        set_flash('info', 'Sign in to access the store dashboard.');
        redirect('admin/index.php');
    }
    static $active = null;
    if ($active === null) {
        $statement = database()->prepare('SELECT is_active FROM admins WHERE id = ?');
        $statement->execute([(int) $_SESSION['admin']['id']]);
        $active = (int) $statement->fetchColumn() === 1;
    }
    if (!$active) {
        unset($_SESSION['admin']);
        session_regenerate_id(true);
        set_flash('warning', 'This admin account is inactive.');
        redirect('admin/index.php');
    }
}

function admin_header(string $title): void
{
    require_admin();
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($title) ?> | Big Bazaar Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= h(url('assets/css/style.css')) ?>" rel="stylesheet"></head><body class="admin-body">
    <header class="admin-header"><div class="container admin-header-inner"><a class="brand brand-footer" href="<?= h(url('admin/dashboard.php')) ?>"><span class="brand-mark">B</span><span>big<span class="brand-accent">bazaar</span><small>STORE ADMIN</small></span></a><nav><a href="<?= h(url('admin/dashboard.php')) ?>">Overview</a><a href="<?= h(url('admin/products.php')) ?>">Products</a><a href="<?= h(url('admin/categories.php')) ?>">Categories</a><a href="<?= h(url('admin/coupons.php')) ?>">Coupons</a><a href="<?= h(url('admin/orders.php')) ?>">Orders</a><a href="<?= h(url('admin/customers.php')) ?>">Customers</a><a href="<?= h(url('admin/reports.php')) ?>">Reports</a></nav><form method="post" action="<?= h(url('admin/logout.php')) ?>"><?= csrf_field() ?><button type="submit" class="admin-signout">Sign out</button></form></div></header>
    <main class="container admin-main"><?php $flash = get_flash(); if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?></main><script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= h(url('assets/js/script.js')) ?>"></script></body></html><?php
}

function store_uploaded_product_image(array $file): string
{
    if (!isset($file['error'], $file['size'], $file['tmp_name'])
        || !is_int($file['error']) || !is_int($file['size'])
        || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK
        || $file['size'] < 1 || $file['size'] > 2 * 1024 * 1024
        || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Choose an image under 2 MB and try again.');
    }
    $imageInfo = getimagesize($file['tmp_name']);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$imageInfo || !isset($extensions[$mime]) || $imageInfo['mime'] !== $mime) {
        throw new RuntimeException('Product images must be valid JPEG, PNG, or WebP files.');
    }
    $directory = dirname(__DIR__) . '/assets/images/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product image folder could not be created.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The product image could not be saved.');
    }
    return 'assets/images/products/' . $filename;
}

function save_product_image(?string $currentImage = null): ?string
{
    if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return $currentImage;
    }
    return store_uploaded_product_image($_FILES['image']);
}

function save_product_gallery(int $productId): array
{
    if (!isset($_FILES['gallery'])) {
        return [];
    }
    $files = $_FILES['gallery'];
    if (!is_array($files) || !is_array($files['name'] ?? null) || !is_array($files['error'] ?? null)
        || !is_array($files['tmp_name'] ?? null) || !is_array($files['size'] ?? null)) {
        throw new RuntimeException('Choose valid product images and try again.');
    }
    $pendingCount = 0;
    foreach ($files['error'] as $error) {
        if ($error !== UPLOAD_ERR_NO_FILE) $pendingCount++;
    }
    if ($pendingCount === 0) {
        return [];
    }
    $savedPaths = [];
    $pdo = database();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $countStatement = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = ?');
        $countStatement->execute([$productId]);
        $existingCount = (int) $countStatement->fetchColumn();
        if ($existingCount + $pendingCount > 5) {
            throw new RuntimeException('A product can have up to 5 additional images.');
        }
        $orderStatement = $pdo->prepare('SELECT COALESCE(MAX(sort_order) + 1, 0) FROM product_images WHERE product_id = ?');
        $orderStatement->execute([$productId]);
        $sortOrder = (int) $orderStatement->fetchColumn();
        $statement = $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
        foreach ($files['name'] as $index => $name) {
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
            $path = store_uploaded_product_image($file);
            $savedPaths[] = $path;
            $statement->execute([$productId, $path, $sortOrder++]);
        }
        if ($ownsTransaction) $pdo->commit();
        return $savedPaths;
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        foreach ($savedPaths as $path) {
            $fullPath = dirname(__DIR__) . '/' . $path;
            if (is_file($fullPath)) unlink($fullPath);
        }
        throw $exception;
    }
}

function delete_product_image_file(?string $path): void
{
    if (!is_string($path) || strpos($path, 'assets/images/products/') !== 0
        || basename($path) !== substr($path, strlen('assets/images/products/'))) {
        return;
    }
    $fullPath = dirname(__DIR__) . '/' . $path;
    if (is_file($fullPath)) unlink($fullPath);
}

function product_form(string $action, array $product, array $categoryList): void
{
    ?>
    <form method="post" enctype="multipart/form-data" class="admin-form"><?= csrf_field() ?>
        <label>Product name<input name="name" required maxlength="160" value="<?= h($product['name'] ?? '') ?>"></label>
        <label>Description<textarea name="description" rows="5"><?= h($product['description'] ?? '') ?></textarea></label>
        <div class="form-two"><label>Category<select name="category_id" required><option value="">Choose category</option><?php foreach ($categoryList as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option><?php endforeach; ?></select></label><label>Stock<input type="number" name="stock" min="0" max="1000000" required value="<?= h((string) ($product['stock'] ?? 0)) ?>"></label></div>
        <div class="form-two"><label>Price (₹)<input type="number" name="price" min="0.01" step="0.01" required value="<?= h((string) ($product['price'] ?? '')) ?>"></label><label>Discount price (₹)<input type="number" name="discount_price" min="0.01" step="0.01" value="<?= h((string) ($product['discount_price'] ?? '')) ?>"><span class="form-hint">Leave blank when there is no discount.</span></label></div>
        <label>Product image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><span class="form-hint">JPEG, PNG or WebP; maximum 2 MB.</span></label>
        <?php if (!empty($product['image'])): ?><p class="form-hint">Current image: <?= h(basename($product['image'])) ?></p><?php endif; ?>
        <label>More product images<input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple><span class="form-hint">Optional: up to 5 additional JPEG, PNG or WebP images, 2 MB each.</span></label>
        <label class="radio-option"><input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>> Feature this product on the homepage</label>
        <label>Status<select name="status"><option value="active" <?= ($product['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= ($product['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
        <div class="admin-form-actions"><button class="btn btn-primary-custom" type="submit"><?= h($action) ?> product <span>→</span></button><a class="text-link" href="<?= h(url('admin/products.php')) ?>">Cancel</a></div>
    </form>
    <?php
}
