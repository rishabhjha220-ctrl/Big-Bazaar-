<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login();
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$quantity = $quantity && $quantity > 0 ? min($quantity, 20) : 1;
$buyNow = ($_POST['next'] ?? '') === 'checkout';
if (!$productId || $productId < 1) {
    http_response_code(400);
    exit('Invalid product.');
}
$pdo = database();
$pdo->beginTransaction();
try {
    $statement = $pdo->prepare('SELECT id, stock, status FROM products WHERE id = ? FOR UPDATE');
    $statement->execute([$productId]);
    $product = $statement->fetch();
    if (!$product || $product['status'] !== 'active' || (int) $product['stock'] < 1) {
        throw new RuntimeException('That item is not available right now.');
    }
    $statement = $pdo->prepare('INSERT INTO cart (user_id) VALUES (?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
    $statement->execute([(int) current_user()['id']]);
    $cartId = (int) $pdo->lastInsertId();
    $statement = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $statement->execute([$cartId, $productId]);
    $existing = $statement->fetch();
    $requestedQuantity = $quantity + (int) ($existing['quantity'] ?? 0);
    if ($requestedQuantity > (int) $product['stock']) {
        throw new RuntimeException('Only ' . (int) $product['stock'] . ' of that item are available.');
    }
    $newQuantity = min((int) $product['stock'], $requestedQuantity);
    if ($existing) {
        $statement = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $statement->execute([$newQuantity, $existing['id']]);
    } else {
        $statement = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $statement->execute([$cartId, $productId, $newQuantity]);
    }
    $pdo->commit();
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('warning', $exception->getMessage());
    redirect('pages/cart.php');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
set_flash('success', 'Added to your bag.');
redirect($buyNow ? 'pages/checkout.php' : 'pages/cart.php');
