<?php
/**
 * OMIIZ2CX - Payment Processing Endpoint
 * Creates Order, Generates Cryptographic Download Tokens & Receipts
 */
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . url('checkout.php'));
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    flash('danger', 'Security token expired. Please retry.');
    header("Location: " . url('checkout.php'));
    exit;
}

$cart = getCart();
if (empty($cart)) {
    flash('warning', 'Your shopping cart is empty.');
    header("Location: " . url('products.php'));
    exit;
}

$totals = getCartTotals();
$customerName = trim($_POST['customer_name'] ?? '');
$customerEmail = trim($_POST['customer_email'] ?? '');
$customerPhone = trim($_POST['customer_phone'] ?? '');
$paymentGateway = trim($_POST['payment_gateway'] ?? 'mock');

if (empty($customerName) || empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    flash('danger', 'Please enter a valid name and email address.');
    header("Location: " . url('checkout.php'));
    exit;
}

$pdo = getDB();
$userId = currentUser()['id'] ?? null;

// Generate Order ID & Transaction ID
$orderNumber = 'ORD-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
$transactionId = match($paymentGateway) {
    'stripe' => 'pi_' . substr(bin2hex(random_bytes(12)), 0, 24),
    'razorpay' => 'pay_' . substr(bin2hex(random_bytes(10)), 0, 20),
    'paypal' => 'PAYID-' . strtoupper(substr(bin2hex(random_bytes(10)), 0, 20)),
    default => 'mock_trx_' . bin2hex(random_bytes(8))
};

try {
    $pdo->beginTransaction();

    // 1. Insert into orders table
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_number, user_id, customer_name, customer_email, customer_phone,
            subtotal, coupon_code, discount_amount, tax_amount, total_amount,
            currency, payment_gateway, transaction_id, payment_status, order_status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', 'completed', NOW())
    ");
    $couponCode = $totals['coupon']['code'] ?? null;
    $currencyCode = getSetting('currency_code', 'USD');

    $stmt->execute([
        $orderNumber,
        $userId,
        $customerName,
        $customerEmail,
        $customerPhone,
        $totals['subtotal'],
        $couponCode,
        $totals['discount'],
        $totals['tax_amount'],
        $totals['total'],
        $currencyCode,
        $paymentGateway,
        $transactionId
    ]);

    $orderId = $pdo->lastInsertId();

    // 2. Insert order items & generate download tokens
    $expiryDays = (int)getSetting('download_expiry_days', '30');
    $maxDownloads = (int)getSetting('max_downloads_allowed', '10');
    $expiryDate = $expiryDays > 0 ? date('Y-m-d H:i:s', strtotime("+{$expiryDays} days")) : null;

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id, product_id, product_title, price, download_token,
            download_count, max_downloads, download_expiry, created_at
        ) VALUES (?, ?, ?, ?, ?, 0, ?, ?, NOW())
    ");

    $updateSalesStmt = $pdo->prepare("UPDATE products SET sales_count = sales_count + 1 WHERE id = ?");

    foreach ($cart as $productId => $item) {
        $token = 'tok_' . bin2hex(random_bytes(16));
        $itemStmt->execute([
            $orderId,
            $item['id'],
            $item['title'],
            $item['price'],
            $token,
            $maxDownloads,
            $expiryDate
        ]);
        $updateSalesStmt->execute([$item['id']]);
    }

    // 3. Update coupon usage
    if ($couponCode) {
        $cStmt = $pdo->prepare("UPDATE coupons SET times_used = times_used + 1 WHERE UPPER(code) = ?");
        $cStmt->execute([strtoupper($couponCode)]);
    }

    $pdo->commit();

    // 4. Clear cart & store order in session for instant access
    clearCart();
    $_SESSION['last_order_number'] = $orderNumber;

    flash('success', 'Order completed successfully! Your downloads are ready below.');
    header("Location: " . url('order_success.php?order=' . urlencode($orderNumber)));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('danger', 'Payment Processing Error: ' . $e->getMessage());
    header("Location: " . url('checkout.php'));
    exit;
}
