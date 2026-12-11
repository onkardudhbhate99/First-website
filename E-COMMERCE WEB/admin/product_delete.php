<?php
/**
 * OMIIZ2CX - Admin Delete Product
 */
require_once dirname(__DIR__) . '/config/config.php';
requireEditor();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    flash('success', 'Product has been deleted.');
}

header("Location: " . url('admin/products.php'));
exit;
