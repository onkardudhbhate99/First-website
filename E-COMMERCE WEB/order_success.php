<?php
/**
 * OMIIZ2CX - Order Confirmation & Instant Access Page
 */
require_once __DIR__ . '/config/config.php';

$orderNumber = trim($_GET['order'] ?? $_SESSION['last_order_number'] ?? '');
if (empty($orderNumber)) {
    header("Location: " . url());
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    flash('danger', 'Order not found.');
    header("Location: " . url());
    exit;
}

// Fetch order items with tokens and product download paths
$itemStmt = $pdo->prepare("
    SELECT oi.*, p.file_type, p.file_size, p.thumbnail 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll();

$pageTitle = 'Order Confirmed #' . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="card-material p-4 p-md-5 text-center max-w-700 mx-auto mb-5">
    <div class="rounded-circle bg-success bg-opacity-10 text-success p-4 d-inline-flex mb-3" style="width: 80px; height: 80px; align-items: center; justify-content: center;">
      <i class="fas fa-check fs-1"></i>
    </div>
    <h1 class="h2 font-weight-bold mb-2">Thank You for Your Order!</h1>
    <p class="text-secondary mb-4">
      Your payment was verified successfully. Order <strong class="text-primary">#<?= e($order['order_number']) ?></strong> has been processed. A confirmation has been emailed to <strong><?= e($order['customer_email']) ?></strong>.
    </p>

    <div class="d-flex flex-wrap gap-2 justify-content-center mb-2">
      <a href="<?= url('invoice.php?order=' . urlencode($order['order_number'])) ?>" target="_blank" class="btn btn-material btn-material-outline">
        <i class="fas fa-file-invoice me-2 text-primary"></i> View / Print Invoice
      </a>
      <a href="<?= url('orders.php') ?>" class="btn btn-material btn-material-primary">
        <i class="fas fa-cloud-download-alt me-2"></i> All My Purchases
      </a>
    </div>
  </div>

  <!-- Downloadable Items List -->
  <div class="max-w-800 mx-auto">
    <h3 class="font-weight-bold mb-3"><i class="fas fa-download text-primary me-2"></i> Your Digital Downloads</h3>
    <div class="card-material p-3 p-md-4 mb-4">
      <div class="d-flex flex-column gap-3">
        <?php foreach ($items as $item): ?>
          <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between p-3 rounded-4 border gap-3" style="border-color: var(--border-color) !important; background: var(--bg-surface);">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= url(e($item['thumbnail'] ?: 'assets/images/products/nexus-admin.svg')) ?>" alt="" class="rounded-3 shadow-sm" style="width: 70px; height: 48px; object-fit: cover;">
              <div>
                <h5 class="font-weight-bold mb-1 fs-6"><?= e($item['product_title']) ?></h5>
                <div class="text-muted small">
                  <span><i class="fas fa-file-archive me-1"></i> <?= e($item['file_size'] ?: '15 MB') ?></span>
                  <span class="mx-2">•</span>
                  <span><i class="fas fa-shield-alt text-success me-1"></i> Lifetime Commercial License</span>
                </div>
              </div>
            </div>

            <div>
              <a href="<?= url('download.php?token=' . urlencode($item['download_token']) . '&order=' . urlencode($order['order_number'])) ?>" class="btn btn-material btn-material-success w-100 w-md-auto px-4 py-2">
                <i class="fas fa-cloud-download-alt me-1"></i> Download Now
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
