<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login();
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
if ($itemId) {
    $statement = database()->prepare('DELETE ci FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE ci.id = ? AND c.user_id = ?');
    $statement->execute([$itemId, (int) current_user()['id']]);
}
set_flash('success', 'Item removed from your bag.');
redirect('pages/cart.php');
