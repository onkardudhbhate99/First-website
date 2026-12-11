<?php
/**
 * OMIIZ2CX - Core Helper Functions & Security Utilities
 */

// Safe HTML Escaping
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Generate URL relative to BASE_URL
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return rtrim(BASE_URL, '/') . '/' . $path;
}

// Format Price with Currency Symbol
function formatPrice($amount, ?string $currency = null): string {
    $symbol = $currency ?: getSetting('currency_symbol', '₹');
    $num = is_numeric($amount) ? (float)$amount : 0.0;
    return $symbol . ' ' . number_format($num, 2);
}

// Authentication Helpers
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']['id']);
}

function isAdmin(): bool {
    return isLoggedIn() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function isEditor(): bool {
    if (!isLoggedIn()) return false;
    $role = $_SESSION['user']['role'] ?? '';
    return in_array($role, ['admin', 'editor']);
}

function requireLogin(string $redirect = ''): void {
    if (!isLoggedIn()) {
        $redirectTo = $redirect ?: $_SERVER['REQUEST_URI'] ?? url('login.php');
        $_SESSION['redirect_after_login'] = $redirectTo;
        flash('warning', 'Please sign in to access this page.');
        header("Location: " . url('login.php'));
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        flash('danger', 'Unauthorized access! Administrator credentials required.');
        header("Location: " . url('admin/login.php'));
        exit;
    }
}

function requireEditor(): void {
    if (!isEditor()) {
        flash('danger', 'Unauthorized access! Staff permissions required.');
        header("Location: " . url('admin/login.php'));
        exit;
    }
}

// CSRF Protection
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Flash Messages
function flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): void {
    $flash = getFlash();
    if ($flash) {
        $icon = match($flash['type']) {
            'success' => 'fas fa-check-circle',
            'danger' => 'fas fa-exclamation-circle',
            'warning' => 'fas fa-exclamation-triangle',
            default => 'fas fa-info-circle'
        };
        echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show shadow-sm d-flex align-items-center" role="alert">';
        echo '  <i class="' . $icon . ' me-2 fs-5"></i>';
        echo '  <div class="flex-grow-1">' . e($flash['message']) . '</div>';
        echo '  <button type="button" class="btn-close" data-mdb-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

// Shopping Cart Helpers
function getCart(): array {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function getCartCount(): int {
    return count(getCart());
}

function addToCart(int $productId): bool {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, title, price, sale_price, thumbnail FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        return false;
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Digital products: 1 per customer in cart
    $_SESSION['cart'][$productId] = [
        'id' => (int)$product['id'],
        'title' => $product['title'],
        'price' => (float)($product['sale_price'] !== null && $product['sale_price'] > 0 ? $product['sale_price'] : $product['price']),
        'original_price' => (float)$product['price'],
        'thumbnail' => $product['thumbnail']
    ];
    return true;
}

function removeFromCart(int $productId): void {
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
    }
}

function clearCart(): void {
    $_SESSION['cart'] = [];
    unset($_SESSION['coupon']);
}

// Calculate Cart Totals
function getCartTotals(): array {
    $cart = getCart();
    $subtotal = 0.0;
    foreach ($cart as $item) {
        $subtotal += (float)$item['price'];
    }

    $discount = 0.0;
    $coupon = $_SESSION['coupon'] ?? null;
    if ($coupon && $subtotal >= ($coupon['min_order'] ?? 0)) {
        if ($coupon['type'] === 'percentage') {
            $discount = ($subtotal * (float)$coupon['discount_val']) / 100.0;
            if (!empty($coupon['max_discount']) && $discount > (float)$coupon['max_discount']) {
                $discount = (float)$coupon['max_discount'];
            }
        } else {
            $discount = (float)$coupon['discount_val'];
        }
        if ($discount > $subtotal) {
            $discount = $subtotal;
        }
    } else if ($coupon) {
        // Condition not met anymore
        unset($_SESSION['coupon']);
        $coupon = null;
    }

    $taxable = max(0.0, $subtotal - $discount);
    $taxRate = (float)getSetting('tax_rate_percent', '10.0');
    $taxEnabled = getSetting('enable_tax', '1') === '1';
    $taxAmount = $taxEnabled ? round(($taxable * $taxRate) / 100.0, 2) : 0.0;
    $total = max(0.0, $taxable + $taxAmount);

    return [
        'subtotal' => $subtotal,
        'discount' => round($discount, 2),
        'tax_rate' => $taxRate,
        'tax_name' => getSetting('tax_name', 'GST / Tax'),
        'tax_amount' => $taxAmount,
        'total' => round($total, 2),
        'currency' => getSetting('currency_symbol', '$'),
        'currency_code' => getSetting('currency_code', 'USD'),
        'coupon' => $coupon,
        'items_count' => count($cart)
    ];
}

// Coupons
function applyCoupon(string $code): array {
    $code = strtoupper(trim($code));
    if (empty($code)) {
        return ['success' => false, 'message' => 'Please enter a coupon code.'];
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['success' => false, 'message' => 'Invalid or expired discount code.'];
    }

    // Check expiry
    if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at']) < strtotime(date('Y-m-d'))) {
        return ['success' => false, 'message' => 'This discount coupon has expired.'];
    }

    // Check usage limits
    if ($coupon['times_used'] >= $coupon['usage_limit']) {
        return ['success' => false, 'message' => 'Coupon usage limit has been reached.'];
    }

    // Check minimum order
    $cart = getCart();
    $subtotal = 0.0;
    foreach ($cart as $item) {
        $subtotal += (float)$item['price'];
    }

    if ($subtotal < (float)$coupon['min_order']) {
        return [
            'success' => false,
            'message' => 'Minimum order amount of ' . formatPrice($coupon['min_order']) . ' required for this coupon.'
        ];
    }

    $_SESSION['coupon'] = [
        'id' => $coupon['id'],
        'code' => $coupon['code'],
        'type' => $coupon['type'],
        'discount_val' => (float)$coupon['discount_val'],
        'min_order' => (float)$coupon['min_order'],
        'max_discount' => $coupon['max_discount'] ? (float)$coupon['max_discount'] : null
    ];

    return ['success' => true, 'message' => 'Coupon ' . $coupon['code'] . ' applied successfully!'];
}

function removeCoupon(): void {
    unset($_SESSION['coupon']);
}

// Secure token generator
function generateToken(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

// Slug generator
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

// Safe File Upload Helper
function uploadSecureFile(array $file, string $targetDir, array $allowedExtensions = ['zip', 'rar', 'pdf']): ?array {
    if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions)) {
        return null;
    }

    $safeName = uniqid('file_', true) . '.' . $ext;
    $destination = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'filename' => $safeName,
            'original_name' => $file['name'],
            'size' => round($file['size'] / (1024 * 1024), 2) . ' MB',
            'ext' => strtoupper($ext),
            'full_path' => $destination
        ];
    }

    return null;
}
