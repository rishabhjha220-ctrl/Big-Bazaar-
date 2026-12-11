<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$appRoot = realpath(dirname(__DIR__));
$baseUrl = '';
if ($documentRoot && $appRoot) {
    $relative = str_replace('\\', '/', substr($appRoot, strlen($documentRoot)));
    $baseUrl = rtrim($relative, '/');
}
define('APP_BASE_URL', $baseUrl);

function url(string $path = ''): string
{
    return APP_BASE_URL . '/' . ltrim($path, '/');
}

function product_image_url(?string $path): string
{
    $defaultPath = 'assets/images/products/default-product.svg';
    $path = trim((string) $path);
    if ($path === '') {
        $path = $defaultPath;
    }

    $imagePrefix = 'assets/images/products/';
    $normalizedPath = str_replace('\\', '/', $path);
    if (strpos($normalizedPath, $imagePrefix) !== 0
        || basename($normalizedPath) !== substr($normalizedPath, strlen($imagePrefix))) {
        $path = $defaultPath;
    }

    $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
    if (!is_file($filePath)) {
        $path = $defaultPath;
        $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    $modifiedAt = filemtime($filePath);
    return url($path) . '?v=' . $modifiedAt;
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function end_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function app_url(string $path = ''): string
{
    $configured = rtrim(trim((string) getenv('APP_URL')), '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $base = $configured !== '' ? $configured : $scheme . '://' . $host . APP_BASE_URL;
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Your session token expired. Please go back, refresh the page, and try again.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): void
{
    $user = current_user();
    if (!$user) {
        set_flash('info', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
    static $active = null;
    if ($active === null) {
        $statement = database()->prepare('SELECT is_active FROM users WHERE id = ?');
        $statement->execute([(int) $user['id']]);
        $active = (int) $statement->fetchColumn() === 1;
    }
    if (!$active) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        set_flash('warning', 'Your account is not active. Contact the store administrator.');
        redirect('auth/login.php');
    }
}

function money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function delivery_charge(float $subtotal): float
{
    return $subtotal >= 999 ? 0.0 : 49.0;
}

function coupon_discount(array $coupon, float $subtotal): float
{
    $discount = $coupon['discount_type'] === 'percent'
        ? $subtotal * ((float) $coupon['discount_value'] / 100)
        : (float) $coupon['discount_value'];
    return round(min($subtotal, $discount), 2);
}

function cart_fingerprint(array $items): string
{
    $cart = [];
    foreach ($items as $item) {
        $cart[(int) $item['product_id']] = (int) $item['quantity'];
    }
    ksort($cart);
    return hash('sha256', json_encode($cart));
}

function razorpay_config(): ?array
{
    $keyId = trim((string) getenv('RAZORPAY_KEY_ID'));
    $keySecret = trim((string) getenv('RAZORPAY_KEY_SECRET'));
    return $keyId !== '' && $keySecret !== '' ? ['key_id' => $keyId, 'key_secret' => $keySecret] : null;
}

function wishlist_product_ids(): array
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }
    $user = current_user();
    if (!$user) {
        $ids = [];
        return $ids;
    }
    $statement = database()->prepare('SELECT product_id FROM wishlist_items WHERE user_id = ?');
    $statement->execute([(int) $user['id']]);
    $ids = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    return $ids;
}

function cart_count(): int
{
    $user = current_user();
    if (!$user) {
        return 0;
    }
    $statement = database()->prepare(
        'SELECT COALESCE(SUM(ci.quantity), 0) FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE c.user_id = ?'
    );
    $statement->execute([(int) $user['id']]);
    return (int) $statement->fetchColumn();
}

function cancel_order(int $orderId, ?int $userId = null): bool
{
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $sql = 'SELECT o.id, o.status, p.status AS payment_status FROM orders o LEFT JOIN payments p ON p.order_id = o.id WHERE o.id = ?';
        $params = [$orderId];
        if ($userId !== null) {
            $sql .= ' AND o.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' FOR UPDATE';
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $order = $statement->fetch();
        if (!$order || !in_array($order['status'], ['pending', 'processing'], true) || $order['payment_status'] === 'paid') {
            $pdo->rollBack();
            return false;
        }

        $statement = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $statement->execute([$orderId]);
        $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($statement->fetchAll() as $item) {
            if ($item['product_id'] !== null) {
                $restock->execute([(int) $item['quantity'], (int) $item['product_id']]);
            }
        }

        $statement = $pdo->prepare('UPDATE orders SET status = "cancelled", updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([$orderId]);
        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function categories(): array
{
    return database()->query('SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();
}
