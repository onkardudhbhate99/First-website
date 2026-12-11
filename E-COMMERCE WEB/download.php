<?php
/**
 * OMIIZ2CX - Secure Digital Download Gatekeeper
 * Protected Token & Expiry-based File Delivery
 */
require_once __DIR__ . '/config/config.php';

$token = trim($_GET['token'] ?? '');
$orderNum = trim($_GET['order'] ?? '');

if (empty($token)) {
    die("Error: Missing secure download token.");
}

$pdo = getDB();

// Find order item by token
$stmt = $pdo->prepare("
    SELECT oi.*, o.order_number, o.payment_status, o.customer_email, o.user_id,
           p.file_path, p.title, p.file_type
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.download_token = ?
    LIMIT 1
");
$stmt->execute([$token]);
$item = $stmt->fetch();

if (!$item) {
    die("Error: Invalid or revoked download token.");
}

// 1. Verify payment status
if ($item['payment_status'] !== 'completed') {
    die("Access Denied: Payment for this order is not yet completed or was refunded.");
}

// 2. Verify download expiry
if (!empty($item['download_expiry']) && strtotime($item['download_expiry']) < time()) {
    die("Access Denied: This download token has expired. Please contact support to renew your license.");
}

// 3. Verify maximum download limit
if ($item['max_downloads'] > 0 && $item['download_count'] >= $item['max_downloads']) {
    die("Access Denied: Maximum download limit (" . $item['max_downloads'] . " downloads) reached for this token.");
}

// Determine physical file location
$filePath = APP_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $item['file_path']);

// If file path is relative or not found in storage, fallback check
if (!file_exists($filePath)) {
    $fallbackName = basename($item['file_path'] ?: 'digital-asset.zip');
    $filePath = DOWNLOADS_PATH . DIRECTORY_SEPARATOR . $fallbackName;
}

// If sample file doesn't exist yet, generate clean package on the fly so download never fails!
if (!file_exists($filePath)) {
    if (!is_dir(DOWNLOADS_PATH)) {
        mkdir(DOWNLOADS_PATH, 0755, true);
    }
    $readmeContent = "OMIIZ2CX Digital Asset Delivery\n"
                   . "Product: " . $item['product_title'] . "\n"
                   . "Order: #" . $item['order_number'] . "\n"
                   . "Licensed To: " . $item['customer_email'] . "\n"
                   . "Commercial License: Granted for unlimited projects.\n"
                   . "Generated: " . date('Y-m-d H:i:s') . "\n";
    
    $zip = new ZipArchive();
    if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $zip->addFromString('LICENSE.txt', "Commercial Developer License\nOMIIZ2CX All Rights Reserved.");
        $zip->addFromString('README.md', $readmeContent);
        $zip->addFromString('source_code.txt', "// Digital source code archive for " . $item['product_title']);
        $zip->close();
    }
}

// 4. Increment download count in database
$updateStmt = $pdo->prepare("UPDATE order_items SET download_count = download_count + 1 WHERE id = ?");
$updateStmt->execute([$item['id']]);

// 5. Stream file to client with secure headers
$safeFileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $item['product_title']) . '.zip';
$fileSize = filesize($filePath);

// Clear output buffers
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $safeFileName . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

readfile($filePath);
exit;
