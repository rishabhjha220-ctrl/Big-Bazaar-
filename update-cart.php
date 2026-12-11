<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login();
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$adjust = (string) ($_POST['adjust'] ?? '');
if (!$itemId || !in_array($adjust, ['', 'increase', 'decrease'], true)
    || ($adjust === '' && (!$quantity || $quantity < 1 || $quantity > 99))) {
    set_flash('warning', 'Choose a valid quantity.');
    redirect('pages/cart.php');
}
$pdo = database();
$pdo->beginTransaction();
try {
    $statement = $pdo->prepare(
        'SELECT ci.quantity, p.stock FROM cart_items ci
         JOIN cart c ON c.id = ci.cart_id JOIN products p ON p.id = ci.product_id
         WHERE ci.id = ? AND c.user_id = ? FOR UPDATE'
    );
    $statement->execute([$itemId, (int) current_user()['id']]);
    $item = $statement->fetch();
    if (!$item) {
        throw new RuntimeException('That cart item is no longer available.');
    }
    if ($adjust === 'increase') {
        $quantity = (int) $item['quantity'] + 1;
    } elseif ($adjust === 'decrease') {
        $quantity = (int) $item['quantity'] - 1;
    }
    if ($quantity < 1 && $adjust === 'decrease') {
        $statement = $pdo->prepare('DELETE FROM cart_items WHERE id = ?');
        $statement->execute([$itemId]);
    } else {
        if (!$quantity || $quantity < 1) {
            throw new RuntimeException('Cart quantity must be at least one.');
        }
        if ($quantity > (int) $item['stock']) {
            throw new RuntimeException('You cannot add more than the available stock.');
        }
        $statement = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $statement->execute([$quantity, $itemId]);
    }
    $pdo->commit();
    set_flash('success', $quantity < 1 && $adjust === 'decrease' ? 'Item removed from your bag.' : 'Your bag has been updated.');
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('warning', $exception->getMessage());
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
redirect('pages/cart.php');
