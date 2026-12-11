<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/config/razorpay.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
$submittedToken = $_POST['csrf_token'] ?? '';
if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
    http_response_code(419);
    echo json_encode(['error' => 'Your session expired. Refresh the page and try again.']);
    exit;
}
if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Please sign in again to continue.']);
    exit;
}
$config = razorpay_config();
if (!$config) {
    http_response_code(503);
    echo json_encode(['error' => 'Online payment is not configured. Choose cash on delivery or contact the store administrator.']);
    exit;
}

$pdo = database();
try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare('SELECT id FROM cart WHERE user_id = ? FOR UPDATE');
    $statement->execute([(int) current_user()['id']]);
    $cartId = (int) $statement->fetchColumn();
    $statement = $pdo->prepare(
        'SELECT ci.product_id, ci.quantity, p.name, p.price, p.discount_price, p.stock, p.status
         FROM cart_items ci JOIN products p ON p.id = ci.product_id
         WHERE ci.cart_id = ? FOR UPDATE'
    );
    $statement->execute([$cartId]);
    $items = $statement->fetchAll();
    if (!$items) {
        throw new RuntimeException('Your cart is empty.');
    }
    $subtotal = 0.0;
    foreach ($items as $item) {
        if ($item['status'] !== 'active' || (int) $item['stock'] < (int) $item['quantity']) {
            throw new RuntimeException('An item in your cart is no longer available in that quantity.');
        }
        $subtotal += (float) ($item['discount_price'] ?: $item['price']) * (int) $item['quantity'];
    }
    $discount = 0.0;
    $couponCode = (string) ($_SESSION['checkout_coupon'] ?? '');
    if ($couponCode !== '') {
        $statement = $pdo->prepare('SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND (usage_limit IS NULL OR usage_count < usage_limit)');
        $statement->execute([$couponCode]);
        $coupon = $statement->fetch();
        if (!$coupon || $subtotal < (float) $coupon['minimum_order']) {
            throw new RuntimeException('Your coupon is no longer valid for this cart. Remove it and try again.');
        }
        $discount = coupon_discount($coupon, $subtotal);
    }
    $total = $subtotal + delivery_charge($subtotal) - $discount;
    if ($total <= 0 || $total > 10000000) {
        throw new RuntimeException('This cart total cannot be processed online.');
    }
    $fingerprint = cart_fingerprint($items);
    $gatewayOrder = razorpay_request('POST', 'orders', $config, [
        'amount' => (int) round($total * 100),
        'currency' => 'INR',
        'receipt' => 'bb-' . bin2hex(random_bytes(12)),
        'notes' => ['user_id' => (string) current_user()['id'], 'cart_fingerprint' => $fingerprint],
    ]);
    if (empty($gatewayOrder['id']) || (int) ($gatewayOrder['amount'] ?? 0) !== (int) round($total * 100)) {
        throw new RuntimeException('The payment service returned an invalid order.');
    }
    $statement = $pdo->prepare(
        'INSERT INTO payment_intents (gateway_order_id, user_id, amount_paise, cart_fingerprint, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 20 MINUTE))'
    );
    $statement->execute([$gatewayOrder['id'], (int) current_user()['id'], (int) round($total * 100), $fingerprint]);
    $pdo->commit();
    echo json_encode([
        'key_id' => $config['key_id'],
        'order_id' => $gatewayOrder['id'],
        'amount' => (int) round($total * 100),
        'currency' => 'INR',
        'prefill' => [
            'name' => current_user()['name'],
            'email' => current_user()['email'],
        ],
    ], JSON_UNESCAPED_SLASHES);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Unable to create payment order: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not start payment. Please try again.']);
}
