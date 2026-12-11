<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/config/razorpay.php';
require_login();
$pdo = database();
$userStatement = $pdo->prepare('SELECT name, email, mobile FROM users WHERE id = ? AND is_active = 1');
$userStatement->execute([(int) current_user()['id']]);
$userDetails = $userStatement->fetch();
if (!$userDetails) {
    unset($_SESSION['user']);
    set_flash('warning', 'Your account is not active.');
    redirect('auth/login.php');
}
$statement = $pdo->prepare(
    'SELECT ci.product_id, ci.quantity, p.id, p.name, p.price, p.discount_price, p.stock, p.status
     FROM cart_items ci JOIN cart c ON c.id = ci.cart_id JOIN products p ON p.id = ci.product_id
     WHERE c.user_id = ?'
);
$statement->execute([(int) current_user()['id']]);
$items = $statement->fetchAll();
if (!$items) {
    set_flash('info', 'Your cart is empty.');
    redirect('pages/cart.php');
}
$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float) ($item['discount_price'] ?: $item['price']) * (int) $item['quantity'];
}
$delivery = delivery_charge($subtotal);
$couponCode = (string) ($_SESSION['checkout_coupon'] ?? '');
$coupon = null;
$discount = 0.0;
if ($couponCode !== '') {
    $statement = $pdo->prepare(
        'SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())
         AND (usage_limit IS NULL OR usage_count < usage_limit)'
    );
    $statement->execute([$couponCode]);
    $coupon = $statement->fetch();
    if ($coupon && $subtotal >= (float) $coupon['minimum_order']) {
        $discount = coupon_discount($coupon, $subtotal);
    } else {
        unset($_SESSION['checkout_coupon']);
        $couponCode = '';
        $coupon = null;
    }
}
$total = max(0, $subtotal + $delivery - $discount);
$errors = [];
$address = $_SESSION['checkout_address'] ?? [
    'full_name' => $userDetails['name'],
    'email' => $userDetails['email'],
    'mobile' => $userDetails['mobile'],
    'address_line' => '',
    'city' => '',
    'state' => '',
    'pin_code' => '',
];
unset($_SESSION['checkout_address']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string) ($_POST['form_action'] ?? 'place_cod');
    foreach ($address as $field => $default) {
        $address[$field] = trim((string) ($_POST[$field] ?? $default));
    }

    if ($formAction === 'apply_coupon' || $formAction === 'remove_coupon') {
        $_SESSION['checkout_address'] = $address;
        if ($formAction === 'remove_coupon') {
            unset($_SESSION['checkout_coupon']);
            set_flash('info', 'Coupon removed.');
        } else {
            $submittedCoupon = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
            if ($submittedCoupon === '') {
                unset($_SESSION['checkout_coupon']);
                set_flash('info', 'Coupons are optional. Continue to place your order without one.');
            } else {
                $statement = $pdo->prepare(
                    'SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())
                     AND (usage_limit IS NULL OR usage_count < usage_limit)'
                );
                $statement->execute([$submittedCoupon]);
                $candidate = $statement->fetch();
                if ($candidate && $subtotal >= (float) $candidate['minimum_order']) {
                    $_SESSION['checkout_coupon'] = $submittedCoupon;
                    set_flash('success', 'Coupon applied. Your total has been updated.');
                } else {
                    set_flash('warning', 'That coupon is invalid, expired, used up, or does not meet the minimum order.');
                }
            }
        }
        redirect('pages/checkout.php');
    }

    if (mb_strlen($address['full_name']) < 2 || mb_strlen($address['full_name']) > 100) $errors[] = 'Enter the recipient’s full name.';
    if (!filter_var($address['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($address['email']) > 190) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $address['mobile'])) $errors[] = 'Enter a valid mobile number.';
    if (mb_strlen($address['address_line']) < 5 || mb_strlen($address['address_line']) > 255) $errors[] = 'Enter a complete delivery address.';
    if (mb_strlen($address['city']) < 2 || mb_strlen($address['city']) > 100) $errors[] = 'Enter a valid city.';
    if (mb_strlen($address['state']) < 2 || mb_strlen($address['state']) > 100) $errors[] = 'Enter a valid state.';
    if (!preg_match('/^[0-9]{6}$/', $address['pin_code'])) $errors[] = 'Enter a valid 6-digit PIN code.';
    if (!in_array($formAction, ['place_cod', 'verify_razorpay'], true)) $errors[] = 'Choose a supported payment method.';

    $paymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
    $gatewayOrderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
    $gatewaySignature = trim((string) ($_POST['razorpay_signature'] ?? ''));
    $paymentConfig = razorpay_config();
    if ($formAction === 'verify_razorpay') {
        if (!$paymentConfig || !preg_match('/^[A-Za-z0-9_-]{10,64}$/', $paymentId) || !preg_match('/^[A-Za-z0-9_-]{10,64}$/', $gatewayOrderId) || !preg_match('/^[a-f0-9]{64}$/i', $gatewaySignature)) {
            $errors[] = 'The payment confirmation was invalid. Please try again or choose cash on delivery.';
        } else {
            $expectedSignature = hash_hmac('sha256', $gatewayOrderId . '|' . $paymentId, $paymentConfig['key_secret']);
            if (!hash_equals($expectedSignature, strtolower($gatewaySignature))) {
                $errors[] = 'The payment signature could not be verified.';
            } else {
                try {
                    $gatewayPayment = razorpay_request('GET', 'payments/' . rawurlencode($paymentId), $paymentConfig);
                    if (($gatewayPayment['order_id'] ?? '') !== $gatewayOrderId || ($gatewayPayment['status'] ?? '') !== 'captured') {
                        $errors[] = 'The payment is not confirmed as captured. Please contact the store if you were charged.';
                    }
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }
        }
    } elseif ($formAction !== 'place_cod') {
        $errors[] = 'Online payment details are invalid.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $statement = $pdo->prepare('SELECT id FROM cart WHERE user_id = ? FOR UPDATE');
            $statement->execute([(int) current_user()['id']]);
            $cartId = (int) $statement->fetchColumn();
            $lockedItems = $pdo->prepare(
                'SELECT ci.product_id, ci.quantity, p.name, p.price, p.discount_price, p.stock, p.status
                 FROM cart_items ci JOIN products p ON p.id = ci.product_id
                 WHERE ci.cart_id = ? FOR UPDATE'
            );
            $lockedItems->execute([$cartId]);
            $currentItems = $lockedItems->fetchAll();
            if (!$currentItems) throw new RuntimeException('Your cart is empty.');
            $currentSubtotal = 0.0;
            foreach ($currentItems as $item) {
                if ($item['status'] !== 'active' || (int) $item['stock'] < (int) $item['quantity']) {
                    throw new RuntimeException('One or more items no longer have enough stock. Please review your cart.');
                }
                $currentSubtotal += (float) ($item['discount_price'] ?: $item['price']) * (int) $item['quantity'];
            }
            $currentDelivery = delivery_charge($currentSubtotal);
            $lockedCoupon = null;
            $currentDiscount = 0.0;
            $couponId = null;
            if ($couponCode !== '') {
                $couponStatement = $pdo->prepare(
                    'SELECT * FROM coupons WHERE code = ? AND is_active = 1
                     AND (expires_at IS NULL OR expires_at > NOW())
                     AND (usage_limit IS NULL OR usage_count < usage_limit) FOR UPDATE'
                );
                $couponStatement->execute([$couponCode]);
                $lockedCoupon = $couponStatement->fetch();
                if (!$lockedCoupon || $currentSubtotal < (float) $lockedCoupon['minimum_order']) {
                    throw new RuntimeException('Your coupon is no longer valid for this cart.');
                }
                $currentDiscount = coupon_discount($lockedCoupon, $currentSubtotal);
                $couponId = (int) $lockedCoupon['id'];
            }
            $currentTotal = max(0, $currentSubtotal + $currentDelivery - $currentDiscount);
            if ($formAction === 'verify_razorpay') {
                $intentStatement = $pdo->prepare(
                    'SELECT * FROM payment_intents WHERE gateway_order_id = ? AND user_id = ?
                     AND status = "created" AND expires_at > NOW() FOR UPDATE'
                );
                $intentStatement->execute([$gatewayOrderId, (int) current_user()['id']]);
                $intent = $intentStatement->fetch();
                $fingerprint = cart_fingerprint($currentItems);
                if (!$intent
                    || (int) $intent['amount_paise'] !== (int) round($currentTotal * 100)
                    || (int) ($gatewayPayment['amount'] ?? 0) !== (int) $intent['amount_paise']
                    || !hash_equals($intent['cart_fingerprint'], $fingerprint)) {
                    throw new RuntimeException('The cart changed after payment started. Please contact the store before trying again.');
                }
            }
            $saveAddress = $pdo->prepare(
                'INSERT INTO addresses (user_id, full_name, mobile, address_line, city, state, pin_code) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $saveAddress->execute([(int) current_user()['id'], $address['full_name'], $address['mobile'], $address['address_line'], $address['city'], $address['state'], $address['pin_code']]);
            $addressId = (int) $pdo->lastInsertId();
            $paymentMethod = $formAction === 'verify_razorpay' ? 'razorpay' : 'cod';
            $createOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, address_id, coupon_id, customer_name, customer_email, customer_mobile,
                 delivery_address, city, state, pin_code, subtotal, delivery_charge, discount_amount, total_amount, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $createOrder->execute([
                (int) current_user()['id'], $addressId, $couponId, $address['full_name'], $address['email'], $address['mobile'],
                $address['address_line'], $address['city'], $address['state'], $address['pin_code'],
                $currentSubtotal, $currentDelivery, $currentDiscount, $currentTotal, $paymentMethod,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $addOrderItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)');
            $decreaseStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($currentItems as $item) {
                $price = (float) ($item['discount_price'] ?: $item['price']);
                $addOrderItem->execute([$orderId, $item['product_id'], $item['name'], $price, $item['quantity']]);
                $decreaseStock->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
                if ($decreaseStock->rowCount() !== 1) throw new RuntimeException('Stock changed while placing your order. Please try again.');
            }
            if ($lockedCoupon) {
                $pdo->prepare('UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?')->execute([$couponId]);
            }
            $paymentStatus = $formAction === 'verify_razorpay' ? 'paid' : 'pending';
            $paymentReference = $formAction === 'verify_razorpay' ? $paymentId : null;
            $payment = $pdo->prepare('INSERT INTO payments (order_id, amount, method, status, transaction_reference) VALUES (?, ?, ?, ?, ?)');
            $payment->execute([$orderId, $currentTotal, $paymentMethod, $paymentStatus, $paymentReference]);
            if ($formAction === 'verify_razorpay') {
                $pdo->prepare('UPDATE payment_intents SET status = "paid" WHERE gateway_order_id = ?')->execute([$gatewayOrderId]);
            }
            $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
            $pdo->commit();
            unset($_SESSION['checkout_coupon'], $_SESSION['checkout_address']);
            redirect('user/order-confirmation.php?id=' . $orderId);
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Checkout failed: ' . $exception->getMessage());
            $errors[] = 'We could not place the order. Please try again or contact the store.';
        }
    }
}
$pageTitle = 'Checkout | Big Bazaar';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container page-heading"><span class="eyebrow">ALMOST YOURS</span><h1>Checkout</h1><p>Where should we bring your good finds?</p></section>
<section class="container checkout-layout">
    <div class="checkout-form">
        <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="form-stack checkout-main-form" data-online-form>
            <?= csrf_field() ?>
            <h2>Delivery details</h2>
            <label>Customer name<input name="full_name" autocomplete="name" required maxlength="100" value="<?= h($address['full_name']) ?>"></label>
            <label>Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= h($address['email']) ?>"></label>
            <label>Mobile number<input name="mobile" type="tel" autocomplete="tel" required maxlength="20" value="<?= h($address['mobile']) ?>"></label>
            <label>Delivery address<textarea name="address_line" rows="3" required maxlength="255"><?= h($address['address_line']) ?></textarea></label>
            <div class="form-two"><label>City<input name="city" required maxlength="100" value="<?= h($address['city']) ?>"></label><label>State<input name="state" required maxlength="100" value="<?= h($address['state']) ?>"></label></div>
            <label>PIN code<input name="pin_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required value="<?= h($address['pin_code']) ?>"></label>
            <h2 class="mt-3">Coupon code <span class="form-hint">(optional)</span></h2>
            <p class="form-hint">You can place your order without a coupon.</p>
            <?php if ($coupon): ?><div class="applied-coupon"><span><strong><?= h($couponCode) ?></strong> applied</span><button class="text-button remove-link" type="button" data-checkout-action="remove_coupon">Remove</button></div>
            <?php else: ?><label class="coupon-entry">Enter coupon<input name="coupon_code" maxlength="40" placeholder="e.g. WELCOME10"><button class="btn btn-outline-custom" type="button" data-checkout-action="apply_coupon">Apply</button></label><?php endif; ?>
            <h2 class="mt-3">Payment method</h2>
            <p class="form-hint">Cash on delivery is available. <?php if (!$paymentConfig = razorpay_config()): ?>Online payment is currently unavailable.<?php endif; ?></p>
            <button class="btn btn-primary-custom w-100" type="submit" name="form_action" value="place_cod">Place COD order <span>→</span></button>
            <?php if ($paymentConfig): ?><button class="btn btn-outline-custom w-100" type="button" data-online-checkout data-payment-url="<?= h(url('api/create-payment-order.php')) ?>">Pay securely online</button><p class="form-hint">Card and UPI are processed by Razorpay. Big Bazaar does not store payment credentials.</p><?php endif; ?>
        </form>
    </div>
    <aside class="cart-summary checkout-summary"><span class="eyebrow">ORDER SUMMARY</span>
        <?php foreach ($items as $item): ?><div class="summary-row"><span><?= h($item['name']) ?> × <?= (int) $item['quantity'] ?></span><strong><?= money(($item['discount_price'] ?: $item['price']) * $item['quantity']) ?></strong></div><?php endforeach; ?>
        <hr><div class="summary-row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
        <div class="summary-row"><span>Delivery charge</span><strong><?= $delivery ? money($delivery) : 'Free' ?></strong></div>
        <?php if ($discount > 0): ?><div class="summary-row coupon-saving"><span>Coupon discount</span><strong>−<?= money($discount) ?></strong></div><?php endif; ?>
        <hr><div class="summary-row summary-total"><span>Final total</span><strong><?= money($total) ?></strong></div>
        <a class="continue-link" href="<?= h(url('pages/cart.php')) ?>">← Back to your cart</a>
    </aside>
</section>
<?php if (razorpay_config()): ?><script src="https://checkout.razorpay.com/v1/checkout.js" defer></script><?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
