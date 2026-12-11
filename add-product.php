<?php
require_once __DIR__ . '/_auth.php';
require_admin();
$product = ['name' => '', 'description' => '', 'category_id' => 0, 'price' => '', 'discount_price' => '', 'stock' => 0, 'status' => 'active', 'is_featured' => 0];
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
        $image = null;
        $galleryImages = [];
        try {
            $image = save_product_image();
            $pdo = database();
            $pdo->beginTransaction();
            $statement = database()->prepare('INSERT INTO products (category_id, name, description, price, discount_price, stock, image, status, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$categoryId, $name, trim((string) ($_POST['description'] ?? '')), $price, $discount === '' ? null : (float) $discount, $stock, $image, $_POST['status'], isset($_POST['is_featured']) ? 1 : 0]);
            $productId = (int) $pdo->lastInsertId();
            $galleryImages = save_product_gallery($productId);
            $pdo->commit();
            set_flash('success', 'Product added to your catalogue.');
            redirect('admin/products.php');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            if ($image) delete_product_image_file($image);
            foreach ($galleryImages as $galleryImage) delete_product_image_file($galleryImage);
            if ($exception instanceof RuntimeException) {
                $errors[] = $exception->getMessage();
            } else {
                error_log('Adding product failed: ' . $exception->getMessage());
                $errors[] = 'Could not save this product. Please try again.';
            }
        }
    }
}
admin_header('Add product');
?>
<section class="admin-title-row"><div><span class="eyebrow">A NEW GOOD FIND</span><h1>Add a product</h1><p>Give shoppers the details they need.</p></div></section>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php product_form('Add', $product, categories()); admin_footer(); ?>
