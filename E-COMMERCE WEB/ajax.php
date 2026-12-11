<?php
/**
 * OMIIZ2CX - AJAX Handler Endpoint
 * Handles Add to Cart, Remove from Cart, Apply Coupon, and Live Search
 */
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add_to_cart':
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product identifier.']);
            exit;
        }

        $added = addToCart($productId);
        if ($added) {
            echo json_encode([
                'success' => true,
                'message' => 'Product successfully added to your cart!',
                'cart_count' => getCartCount(),
                'totals' => getCartTotals()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unable to add product. It may be inactive.']);
        }
        exit;

    case 'remove_from_cart':
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        if ($productId > 0) {
            removeFromCart($productId);
            echo json_encode([
                'success' => true,
                'message' => 'Product removed from cart.',
                'cart_count' => getCartCount(),
                'totals' => getCartTotals()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid product id.']);
        }
        exit;

    case 'apply_coupon':
        $code = trim($_POST['coupon_code'] ?? '');
        $result = applyCoupon($code);
        if ($result['success']) {
            $result['totals'] = getCartTotals();
        }
        echo json_encode($result);
        exit;

    case 'remove_coupon':
        removeCoupon();
        echo json_encode([
            'success' => true,
            'message' => 'Discount coupon removed.',
            'totals' => getCartTotals()
        ]);
        exit;

    case 'search_suggest':
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode([]);
            exit;
        }

        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, title, slug, price, sale_price, thumbnail FROM products WHERE status = 'active' AND title LIKE ? LIMIT 5");
        $stmt->execute(["%{$q}%"]);
        $results = $stmt->fetchAll();
        echo json_encode($results);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown AJAX action.']);
        exit;
}
