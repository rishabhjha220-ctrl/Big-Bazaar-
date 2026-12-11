<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(csrf_token(), (string) $_POST['csrf_token'])) {
    http_response_code(419);
    echo json_encode(['error' => 'Your session expired. Refresh the page and try again.']);
    exit;
}
if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Sign in to save wishlist items.', 'login' => url('auth/login.php')]);
    exit;
}
$activeStatement = database()->prepare('SELECT is_active FROM users WHERE id = ?');
$activeStatement->execute([(int) current_user()['id']]);
if ((int) $activeStatement->fetchColumn() !== 1) {
    unset($_SESSION['user']);
    session_regenerate_id(true);
    http_response_code(401);
    echo json_encode(['error' => 'This account is inactive. Sign in with an active account.']);
    exit;
}
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product.']);
    exit;
}
$pdo = database();
$statement = $pdo->prepare('SELECT id FROM products WHERE id = ? AND status = "active"');
$statement->execute([$productId]);
if (!$statement->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'Product not found.']);
    exit;
}
$statement = $pdo->prepare('SELECT id FROM wishlist_items WHERE user_id = ? AND product_id = ?');
$statement->execute([(int) current_user()['id'], $productId]);
$savedItem = $statement->fetch();
if ($savedItem) {
    $statement = $pdo->prepare('DELETE FROM wishlist_items WHERE id = ?');
    $statement->execute([(int) $savedItem['id']]);
    echo json_encode(['saved' => false, 'message' => 'Removed from wishlist.']);
    exit;
}
$statement = $pdo->prepare('INSERT INTO wishlist_items (user_id, product_id) VALUES (?, ?)');
$statement->execute([(int) current_user()['id'], $productId]);
echo json_encode(['saved' => true, 'message' => 'Saved to wishlist.']);
