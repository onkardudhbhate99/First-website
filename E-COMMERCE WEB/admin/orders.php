<?php
/**
 * OMIIZ2CX - Admin Orders & Payments Management
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Order & Payment Management';
$pdo = getDB();

// Handle Status & Refund Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $orderId = (int)$_POST['order_id'];
        $paymentStatus = trim($_POST['payment_status'] ?? 'completed');
        $refundReason = trim($_POST['refund_reason'] ?? '');

        $upd = $pdo->prepare("
            UPDATE orders SET 
                payment_status = ?, 
                refund_reason = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$paymentStatus, $refundReason ?: null, $orderId]);
        flash('success', "Order #{$orderId} status updated to {$paymentStatus}.");
        header("Location: " . url('admin/orders.php'));
        exit;
    }
}

// Search & Filter
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$gatewayFilter = trim($_GET['gateway'] ?? '');

$sql = "SELECT * FROM orders WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (order_number LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR transaction_id LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($statusFilter !== '') {
    $sql .= " AND payment_status = ?";
    $params[] = $statusFilter;
}
if ($gatewayFilter !== '') {
    $sql .= " AND payment_gateway = ?";
    $params[] = $gatewayFilter;
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <div>
    <h4 class="font-weight-bold mb-1">Customer Orders</h4>
    <p class="text-secondary small">Review customer transactions, gateways, statuses, and issue refunds.</p>
  </div>
</div>

<!-- Filters -->
<div class="card-material p-3 mb-4">
  <form method="GET" action="<?= url('admin/orders.php') ?>" class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" class="form-control form-control-sm form-control-material" placeholder="Search by Order #, Email, Customer, Trx ID..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm form-control-material">
        <option value="">All Payment Statuses</option>
        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="refunded" <?= $statusFilter === 'refunded' ? 'selected' : '' ?>>Refunded</option>
        <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>Failed</option>
      </select>
    </div>
    <div class="col-md-2">
      <select name="gateway" class="form-select form-select-sm form-control-material">
        <option value="">All Gateways</option>
        <option value="stripe" <?= $gatewayFilter === 'stripe' ? 'selected' : '' ?>>Stripe</option>
        <option value="razorpay" <?= $gatewayFilter === 'razorpay' ? 'selected' : '' ?>>Razorpay</option>
        <option value="paypal" <?= $gatewayFilter === 'paypal' ? 'selected' : '' ?>>PayPal</option>
        <option value="mock" <?= $gatewayFilter === 'mock' ? 'selected' : '' ?>>Sandbox Mock</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
      <?php if ($q || $statusFilter || $gatewayFilter): ?>
        <a href="<?= url('admin/orders.php') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Orders Table -->
<div class="table-card">
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Order # &amp; Date</th>
          <th>Customer</th>
          <th>Amount</th>
          <th>Gateway &amp; Trx ID</th>
          <th>Payment Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr>
            <td colspan="6" class="text-center py-5 text-muted">
              No orders found matching your filters.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($orders as $ord): ?>
            <tr>
              <td>
                <span class="font-weight-bold text-primary">#<?= e($ord['order_number']) ?></span>
                <small class="d-block text-muted"><?= date('M d, Y h:i A', strtotime($ord['created_at'])) ?></small>
              </td>
              <td>
                <strong class="d-block"><?= e($ord['customer_name']) ?></strong>
                <small class="text-muted"><?= e($ord['customer_email']) ?></small>
              </td>
              <td>
                <span class="fs-6 font-weight-bold text-dark" style="color: var(--text-primary) !important;">
                  <?= formatPrice($ord['total_amount']) ?>
                </span>
                <?php if ($ord['discount_amount'] > 0): ?>
                  <small class="d-block text-success">-<?= formatPrice($ord['discount_amount']) ?> coupon</small>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge bg-light text-dark text-capitalize mb-1"><?= e($ord['payment_gateway']) ?></span>
                <?php if (!empty($ord['transaction_id'])): ?>
                  <code class="d-block small text-muted" style="font-size: 0.75rem;"><?= substr(e($ord['transaction_id']), 0, 18) ?>...</code>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge-status badge-status-<?= e($ord['payment_status']) ?>">
                  <?= e($ord['payment_status']) ?>
                </span>
              </td>
              <td class="text-end">
                <div class="d-flex gap-2 justify-content-end">
                  <a href="<?= url('invoice.php?order=' . urlencode($ord['order_number'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="View Receipt">
                    <i class="fas fa-file-invoice"></i>
                  </a>
                  <a href="<?= url('admin/order_view.php?id=' . $ord['id']) ?>" class="btn btn-sm btn-outline-primary" title="View / Refund Order">
                    <i class="fas fa-eye"></i> Details
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
