<?php
/**
 * OMIIZ2CX - Admin Order Detail & Refund Manager
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Order Details';
$pdo = getDB();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    flash('danger', 'Order not found.');
    header("Location: " . url('admin/orders.php'));
    exit;
}

// Handle Status & Refund POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_refund'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('danger', 'Session expired.');
    } else {
        $newStatus = trim($_POST['payment_status'] ?? 'refunded');
        $refundReason = trim($_POST['refund_reason'] ?? '');

        $upd = $pdo->prepare("
            UPDATE orders SET 
                payment_status = ?, 
                refund_reason = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$newStatus, $refundReason, $orderId]);
        flash('success', "Order payment status updated to {$newStatus}.");
        header("Location: " . url('admin/order_view.php?id=' . $orderId));
        exit;
    }
}

// Fetch order items
$itemStmt = $pdo->prepare("
    SELECT oi.*, p.thumbnail, p.file_size, p.version 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-1">
        <li class="breadcrumb-item"><a href="<?= url('admin/orders.php') ?>">Orders</a></li>
        <li class="breadcrumb-item active">Order #<?= e($order['order_number']) ?></li>
      </ol>
    </nav>
    <h4 class="font-weight-bold mb-0">Order #<?= e($order['order_number']) ?></h4>
  </div>

  <div class="d-flex gap-2">
    <a href="<?= url('invoice.php?order=' . urlencode($order['order_number'])) ?>" target="_blank" class="btn btn-material btn-material-outline btn-sm">
      <i class="fas fa-print me-1"></i> View Printable Invoice
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Items Table -->
  <div class="col-lg-8">
    <div class="table-card mb-4">
      <div class="table-card-header">
        <h5 class="font-weight-bold mb-0">Purchased Digital Items (<?= count($items) ?>)</h5>
      </div>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead>
            <tr>
              <th>Item</th>
              <th>Price</th>
              <th>Token &amp; Downloads</th>
              <th class="text-end">Test Download</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <img src="<?= url(e($it['thumbnail'] ?: 'assets/images/products/nexus-admin.svg')) ?>" alt="" class="rounded-2 shadow-sm" style="width: 50px; height: 34px; object-fit: cover;">
                    <div>
                      <strong class="d-block text-primary"><?= e($it['product_title']) ?></strong>
                      <small class="text-muted">Size: <?= e($it['file_size'] ?: '15 MB') ?></small>
                    </div>
                  </div>
                </td>
                <td class="font-weight-bold">
                  <?= formatPrice($it['price']) ?>
                </td>
                <td>
                  <code class="small d-block"><?= substr(e($it['download_token']), 0, 16) ?>...</code>
                  <small class="text-muted">Downloaded <?= $it['download_count'] ?> of <?= $it['max_downloads'] ?> times</small>
                </td>
                <td class="text-end">
                  <a href="<?= url('download.php?token=' . urlencode($it['download_token']) . '&order=' . urlencode($order['order_number'])) ?>" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-download"></i> Test
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Refund & Status Box -->
    <div class="card-material p-4">
      <h5 class="font-weight-bold mb-3"><i class="fas fa-undo text-danger me-2"></i> Manage Payment Status &amp; Refunds</h5>
      <p class="text-secondary small mb-3">
        Update payment status manually or record a processed refund with internal justification notes.
      </p>

      <form method="POST" action="<?= url('admin/order_view.php?id=' . $orderId) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="process_refund" value="1">

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-material-label">Payment Status</label>
            <select name="payment_status" class="form-select form-control-material">
              <option value="completed" <?= $order['payment_status'] === 'completed' ? 'selected' : '' ?>>Completed (Paid)</option>
              <option value="pending" <?= $order['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
              <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
              <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-material-label">Refund / Status Reason</label>
            <input type="text" name="refund_reason" class="form-control form-control-material" value="<?= e($order['refund_reason'] ?? '') ?>" placeholder="e.g. Customer requested refund due to duplicate purchase">
          </div>
        </div>

        <div class="text-end">
          <button type="submit" class="btn btn-material btn-material-primary px-4">Update Order Status</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Customer & Financial Breakdown -->
  <div class="col-lg-4">
    <!-- Customer Details Card -->
    <div class="card-material p-4 mb-4">
      <h5 class="font-weight-bold mb-3">Customer Information</h5>
      <div class="mb-3">
        <label class="small text-muted d-block">Full Name</label>
        <strong><?= e($order['customer_name']) ?></strong>
      </div>
      <div class="mb-3">
        <label class="small text-muted d-block">Email Address</label>
        <a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a>
      </div>
      <?php if (!empty($order['customer_phone'])): ?>
        <div class="mb-3">
          <label class="small text-muted d-block">Phone Number</label>
          <span><?= e($order['customer_phone']) ?></span>
        </div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="small text-muted d-block">Payment Method</label>
        <span class="badge bg-light text-dark text-capitalize fs-6"><?= e($order['payment_gateway']) ?></span>
      </div>
      <?php if (!empty($order['transaction_id'])): ?>
        <div>
          <label class="small text-muted d-block">Transaction ID</label>
          <code><?= e($order['transaction_id']) ?></code>
        </div>
      <?php endif; ?>
    </div>

    <!-- Financial Breakdown Card -->
    <div class="card-material p-4">
      <h5 class="font-weight-bold mb-3">Financial Breakdown</h5>
      
      <div class="d-flex justify-content-between py-1 border-bottom small" style="border-color: var(--border-subtle) !important;">
        <span class="text-secondary">Subtotal</span>
        <strong><?= formatPrice($order['subtotal']) ?></strong>
      </div>

      <?php if ($order['discount_amount'] > 0): ?>
        <div class="d-flex justify-content-between py-1 border-bottom small text-success" style="border-color: var(--border-subtle) !important;">
          <span>Discount (<?= e($order['coupon_code'] ?? '') ?>)</span>
          <strong>-<?= formatPrice($order['discount_amount']) ?></strong>
        </div>
      <?php endif; ?>

      <?php if ($order['tax_amount'] > 0): ?>
        <div class="d-flex justify-content-between py-1 border-bottom small text-secondary" style="border-color: var(--border-subtle) !important;">
          <span>Tax</span>
          <strong><?= formatPrice($order['tax_amount']) ?></strong>
        </div>
      <?php endif; ?>

      <div class="d-flex justify-content-between py-3 fs-5 font-weight-bold">
        <span>Total Paid</span>
        <span class="text-primary"><?= formatPrice($order['total_amount']) ?></span>
      </div>
    </div>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
