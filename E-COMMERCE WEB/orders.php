<?php
/**
 * OMIIZ2CX - User Orders & Downloads Page
 * List of purchased products, secure download buttons, and receipts
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDB();
$currentUser = currentUser();

$orders = [];
$lookupError = '';

if ($currentUser) {
    // Fetch all orders for current user
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.id) as item_count 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE (o.user_id = ? OR o.customer_email = ?) 
        GROUP BY o.id 
        ORDER BY o.id DESC
    ");
    $stmt->execute([$currentUser['id'], $currentUser['email']]);
    $orders = $stmt->fetchAll();
} else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup_order'])) {
    // Guest Order Lookup
    $lookupNum = trim($_POST['order_number'] ?? '');
    $lookupEmail = trim($_POST['email'] ?? '');

    if (!empty($lookupNum) && !empty($lookupEmail)) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND customer_email = ?");
        $stmt->execute([$lookupNum, $lookupEmail]);
        $guestOrder = $stmt->fetch();
        if ($guestOrder) {
            $orders = [$guestOrder];
        } else {
            $lookupError = 'No matching order found for those details. Please check the order number and email.';
        }
    }
}

// Fetch all items for the retrieved orders
$orderItems = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $inClause = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.thumbnail, p.file_size, p.version, p.slug
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id IN ($inClause)
    ");
    $itemStmt->execute($orderIds);
    while ($row = $itemStmt->fetch()) {
        $orderItems[$row['order_id']][] = $row;
    }
}

$pageTitle = 'My Purchased Downloads';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
      <h1 class="h3 font-weight-bold mb-1">Purchased Products &amp; Downloads</h1>
      <p class="text-secondary small">Access and download your purchased digital assets, source codes, and invoices.</p>
    </div>
    <a href="<?= url('products.php') ?>" class="btn btn-material btn-material-primary btn-sm">
      <i class="fas fa-plus me-1"></i> Browse More Products
    </a>
  </div>

  <?php if (!$currentUser && empty($orders)): ?>
    <!-- Guest Order Lookup Card -->
    <div class="card-material p-4 max-w-700 mx-auto my-4">
      <div class="text-center mb-4">
        <i class="fas fa-search text-primary fs-2 mb-2"></i>
        <h4 class="font-weight-bold">Find Your Guest Order</h4>
        <p class="text-secondary small">Enter your Order Number and checkout email address to access your downloads.</p>
      </div>

      <?php if ($lookupError): ?>
        <div class="alert alert-danger p-3 rounded-3 small mb-3"><?= e($lookupError) ?></div>
      <?php endif; ?>

      <form method="POST" action="<?= url('orders.php') ?>">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-material-label">Order Number</label>
            <input type="text" name="order_number" class="form-control form-control-material" placeholder="e.g. ORD-2026-XXXX" required>
          </div>
          <div class="col-md-6">
            <label class="form-material-label">Email Address</label>
            <input type="email" name="email" class="form-control form-control-material" placeholder="e.g. you@example.com" required>
          </div>
        </div>
        <div class="d-flex gap-2 justify-content-end">
          <a href="<?= url('login.php') ?>" class="btn btn-material btn-material-outline">Sign In to Account</a>
          <button type="submit" name="lookup_order" value="1" class="btn btn-material btn-material-primary">
            <i class="fas fa-search me-1"></i> Find Downloads
          </button>
        </div>
      </form>
    </div>
  <?php elseif (empty($orders)): ?>
    <!-- Empty state for logged in user with no purchases -->
    <div class="card-material p-5 text-center my-4">
      <div class="rounded-circle p-4 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
        <i class="fas fa-cloud-download-alt fs-1"></i>
      </div>
      <h4 class="font-weight-bold mb-2">You haven't purchased any digital items yet</h4>
      <p class="text-secondary mb-4 mx-auto" style="max-width: 480px;">
        Browse through our collection of premium admin dashboards, UI kits, and mobile apps to start building.
      </p>
      <a href="<?= url('products.php') ?>" class="btn-material btn-material-primary btn-touch-lg px-4 py-3">
        <i class="fas fa-compass me-2"></i> Explore Products
      </a>
    </div>
  <?php else: ?>
    <!-- Orders and Item Downloads List -->
    <div class="d-flex flex-column gap-4">
      <?php foreach ($orders as $order): ?>
        <div class="card-material overflow-hidden">
          <!-- Order Card Header -->
          <div class="p-3 p-md-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3" style="background: var(--bg-surface-elevated); border-color: var(--border-color) !important;">
            <div>
              <span class="badge bg-primary rounded-pill mb-1">#<?= e($order['order_number']) ?></span>
              <div class="small text-muted">
                Placed on <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?> • Gateway: <strong class="text-capitalize"><?= e($order['payment_gateway']) ?></strong>
              </div>
            </div>

            <div class="d-flex align-items-center gap-3">
              <div class="text-end">
                <span class="small text-muted d-block">Paid Total</span>
                <strong class="fs-5 text-primary"><?= formatPrice($order['total_amount']) ?></strong>
              </div>
              <a href="<?= url('invoice.php?order=' . urlencode($order['order_number'])) ?>" target="_blank" class="btn btn-sm btn-material btn-material-outline" title="Print Receipt">
                <i class="fas fa-file-invoice me-1"></i> Receipt
              </a>
            </div>
          </div>

          <!-- Order Items -->
          <div class="p-3 p-md-4">
            <div class="d-flex flex-column gap-3">
              <?php foreach ($orderItems[$order['id']] ?? [] as $item): ?>
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between p-3 rounded-4 border gap-3" style="border-color: var(--border-subtle) !important; background: var(--bg-surface);">
                  <div class="d-flex align-items-center gap-3">
                    <img src="<?= url(e($item['thumbnail'] ?: 'assets/images/products/nexus-admin.svg')) ?>" alt="" class="rounded-3 shadow-sm" style="width: 72px; height: 50px; object-fit: cover;">
                    <div>
                      <h5 class="font-weight-bold mb-1 fs-6">
                        <a href="<?= url('product.php?id=' . $item['product_id']) ?>" class="text-reset">
                          <?= e($item['product_title']) ?>
                        </a>
                      </h5>
                      <div class="text-muted small">
                        <span>Version: <?= e($item['version'] ?: '1.0.0') ?></span>
                        <span class="mx-2">•</span>
                        <span>Size: <?= e($item['file_size'] ?: '15 MB') ?></span>
                        <span class="mx-2">•</span>
                        <span class="text-success"><i class="fas fa-download"></i> <?= $item['download_count'] ?> of <?= $item['max_downloads'] ?> downloaded</span>
                      </div>
                    </div>
                  </div>

                  <div>
                    <a href="<?= url('download.php?token=' . urlencode($item['download_token']) . '&order=' . urlencode($order['order_number'])) ?>" class="btn btn-material btn-material-success w-100 w-md-auto px-4 py-2">
                      <i class="fas fa-cloud-download-alt me-1"></i> Download Files
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
