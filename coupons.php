<?php
require_once __DIR__ . '/_auth.php';
require_admin();
$pdo = database();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'toggle') {
        $couponId = filter_input(INPUT_POST, 'coupon_id', FILTER_VALIDATE_INT);
        if ($couponId) {
            $statement = $pdo->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?');
            $statement->execute([$couponId]);
            set_flash('success', 'Coupon visibility updated.');
            redirect('admin/coupons.php');
        }
    } elseif ($action === 'create') {
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $type = (string) ($_POST['discount_type'] ?? '');
        $value = filter_input(INPUT_POST, 'discount_value', FILTER_VALIDATE_FLOAT);
        $minimum = filter_input(INPUT_POST, 'minimum_order', FILTER_VALIDATE_FLOAT);
        $limitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
        $expiresRaw = trim((string) ($_POST['expires_at'] ?? ''));
        $usageLimit = $limitRaw === '' ? null : filter_var($limitRaw, FILTER_VALIDATE_INT);
        $expires = null;
        if ($expiresRaw !== '') {
            $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $expiresRaw);
            $expires = $parsed ? $parsed->format('Y-m-d H:i:s') : false;
        }
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) $errors[] = 'Use 3–40 letters, numbers, dashes, or underscores for the coupon code.';
        if (!in_array($type, ['percent', 'fixed'], true)) $errors[] = 'Choose a valid discount type.';
        if ($value === false || $value <= 0 || ($type === 'percent' && $value > 100)) $errors[] = 'Enter a valid discount value; percentage discounts cannot exceed 100.';
        if ($minimum === false || $minimum < 0) $errors[] = 'Minimum order value cannot be negative.';
        if ($limitRaw !== '' && ($usageLimit === false || $usageLimit < 1)) $errors[] = 'Usage limit must be a positive whole number.';
        if ($expires === false) $errors[] = 'Enter a valid coupon expiry date.';
        if (!$errors) {
            try {
                $statement = $pdo->prepare('INSERT INTO coupons (code, discount_type, discount_value, minimum_order, usage_limit, expires_at) VALUES (?, ?, ?, ?, ?, ?)');
                $statement->execute([$code, $type, $value, $minimum, $usageLimit, $expires]);
                set_flash('success', 'Coupon created.');
                redirect('admin/coupons.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $errors[] = 'A coupon with that code already exists.';
                } else {
                    throw $exception;
                }
            }
        }
    }
}
$coupons = $pdo->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();
admin_header('Coupons');
?>
<section class="admin-title-row"><div><span class="eyebrow">A LITTLE EXTRA FOR SHOPPERS</span><h1>Coupons</h1><p>Create discounts with expiry and redemption limits.</p></div></section>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="admin-form coupon-admin-form"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h2>Create a coupon</h2>
    <div class="form-two"><label>Coupon code<input name="code" required maxlength="40" pattern="[A-Za-z0-9_\-]{3,40}" placeholder="WELCOME10"></label><label>Discount type<select name="discount_type" required><option value="percent">Percent</option><option value="fixed">Fixed amount (₹)</option></select></label></div>
    <div class="form-two"><label>Discount value<input type="number" name="discount_value" min="0.01" step="0.01" required></label><label>Minimum order (₹)<input type="number" name="minimum_order" min="0" step="0.01" value="0" required></label></div>
    <div class="form-two"><label>Usage limit<input type="number" name="usage_limit" min="1" step="1" placeholder="Unlimited"></label><label>Expires at<input type="datetime-local" name="expires_at"></label></div>
    <button class="btn btn-primary-custom" type="submit">Create coupon <span>→</span></button>
</form>
<section class="admin-section"><h2>All coupons</h2><div class="table-wrap"><table class="admin-table"><thead><tr><th>Code</th><th>Discount</th><th>Minimum</th><th>Redemptions</th><th>Expiry</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($coupons as $coupon): ?><tr><td><strong><?= h($coupon['code']) ?></strong></td><td><?= $coupon['discount_type'] === 'percent' ? h((string) $coupon['discount_value']) . '%' : money($coupon['discount_value']) ?></td><td><?= money($coupon['minimum_order']) ?></td><td><?= (int) $coupon['usage_count'] ?> / <?= $coupon['usage_limit'] === null ? '∞' : (int) $coupon['usage_limit'] ?></td><td><?= $coupon['expires_at'] ? h(date('M j, Y H:i', strtotime($coupon['expires_at']))) : 'Never' ?></td><td><span class="status-pill status-<?= $coupon['is_active'] ? 'active' : 'inactive' ?>"><?= $coupon['is_active'] ? 'Active' : 'Disabled' ?></span></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="coupon_id" value="<?= (int) $coupon['id'] ?>"><button class="table-action" type="submit"><?= $coupon['is_active'] ? 'Disable' : 'Enable' ?></button></form></td></tr><?php endforeach; ?><?php if (!$coupons): ?><tr><td colspan="7" class="table-empty">No coupons yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php admin_footer(); ?>
