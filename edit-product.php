<?php
require_once __DIR__ . '/_auth.php';
require_admin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = database()->prepare('SELECT * FROM products WHERE id = ?');
$statement->execute([$id ?: 0]);
$product = $statement->fetch();
if (!$product) {
    http_response_code(404);
    admin_header('Product not found');
    echo '<div class="empty-state"><h1>Product not found</h1><a class="text-link" href="' . h(url('admin/products.php')) . '">Back to products →</a></div>';
    admin_footer();
    exit;
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $product = array_merge($product, $_POST);
    $product['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $name = trim((string) ($_POST['name'] ?? ''));
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $discount = trim((string) ($_POST['discount_price'] ?? ''));
    $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 160) $errors[] = 'Enter a product name between 2 and 160 characters.';
    if (!$categoryId || !$price || $price <= 0 || $stock === false || $stock < 0) $errors[] = 'Enter a valid category, price, and stock quantity.';
    if (!in_array($_POST['status'] ?? '', ['active', 'inactive'], true)) $errors[] = 'Choose a valid product status.';
    if ($discount !== '' && (!is_numeric($discount) || (float) $discount <= 0 || (float) $discount >= (float) $price)) $errors[] = 'Discount price must be greater than zero and lower than the regular price.';
    if (!$errors) {
        $previousImage = $product['image'];
        $image = $previousImage;
        $galleryImages = [];
        try {
            $image = save_product_image($previousImage);
            $pdo = database();
            $pdo->beginTransaction();
            $statement = database()->prepare('UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, discount_price = ?, stock = ?, image = ?, status = ?, is_featured = ? WHERE id = ?');
            $statement->execute([$categoryId, $name, trim((string) ($_POST['description'] ?? '')), $price, $discount === '' ? null : (float) $discount, $stock, $image, $_POST['status'], isset($_POST['is_featured']) ? 1 : 0, $id]);
            $galleryImages = save_product_gallery((int) $id);
            $pdo->commit();
            if ($image !== $previousImage) delete_product_image_file($previousImage);
            set_flash('success', 'Product details updated.');
            redirect('admin/products.php');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            if ($image !== $previousImage) delete_product_image_file($image);
            foreach ($galleryImages as $galleryImage) delete_product_image_file($galleryImage);
            if ($exception instanceof RuntimeException) {
                $errors[] = $exception->getMessage();
            } else {
                error_log('Updating product failed: ' . $exception->getMessage());
                $errors[] = 'Could not update this product. Please try again.';
            }
        }
    }
}
admin_header('Edit product');
?>
<section class="admin-title-row"><div><span class="eyebrow">KEEP IT FRESH</span><h1>Edit product</h1><p>Update this good find in your catalogue.</p></div></section>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php product_form('Save', $product, categories()); admin_footer(); ?>
