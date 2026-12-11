<?php
/**
 * OMIIZ2CX - Printable / Downloadable Invoice & Receipt
 */
require_once __DIR__ . '/config/config.php';

$orderNumber = trim($_GET['order'] ?? '');
if (empty($orderNumber)) {
    die("Error: Missing order reference.");
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    die("Error: Order not found.");
}

// Fetch order items
$itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll();

$siteName = getSetting('site_name', 'OMIIZ2CX');
$logoUrl = getSetting('logo_url', 'assets/images/logo.svg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice #<?= e($order['order_number']) ?> — <?= e($siteName) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    body {
      background-color: #f1f5f9;
      color: #0f172a;
      padding: 2rem 0;
    }
    .invoice-card {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.06);
      padding: 3rem;
      max-width: 840px;
      margin: 0 auto;
    }
    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .invoice-card {
        box-shadow: none;
        border: none;
        padding: 0;
      }
      .no-print {
        display: none !important;
      }
    }
  </style>
</head>
<body>

<div class="container">
  <!-- Actions top bar (No print) -->
  <div class="d-flex justify-content-between align-items-center max-w-800 mx-auto mb-4 no-print" style="max-width: 840px;">
    <a href="<?= url('orders.php') ?>" class="btn btn-sm btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i> Back to Orders
    </a>
    <div class="d-flex gap-2">
      <button onclick="window.print()" class="btn btn-sm btn-primary">
        <i class="fas fa-print me-1"></i> Print Invoice
      </button>
    </div>
  </div>

  <div class="invoice-card">
    <!-- Invoice Header -->
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
      <div>
        <img src="<?= url($logoUrl) ?>" alt="<?= e($siteName) ?>" style="height: 44px;" class="mb-2">
        <p class="text-muted small mb-0">OMIIZ2CX Digital Technologies Inc.<br>Support: <?= e(getSetting('support_email', 'support@omiiz2cx.com')) ?></p>
      </div>

      <div class="text-end">
        <h2 class="font-weight-bold text-primary mb-1">INVOICE</h2>
        <div class="text-muted small">Invoice #: <strong><?= e($order['order_number']) ?></strong></div>
        <div class="text-muted small">Date: <?= date('F d, Y', strtotime($order['created_at'])) ?></div>
        <div class="mt-2">
          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill font-weight-bold">
            <i class="fas fa-check-circle me-1"></i> PAID &amp; COMPLETED
          </span>
        </div>
      </div>
    </div>

    <!-- Client & Payment Information -->
    <div class="row mb-4">
      <div class="col-sm-6">
        <h6 class="text-muted text-uppercase font-weight-bold small">Billed To:</h6>
        <div class="font-weight-bold fs-6"><?= e($order['customer_name']) ?></div>
        <div class="text-secondary small"><?= e($order['customer_email']) ?></div>
        <?php if (!empty($order['customer_phone'])): ?>
          <div class="text-secondary small"><?= e($order['customer_phone']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
        <h6 class="text-muted text-uppercase font-weight-bold small">Payment Information:</h6>
        <div class="small">Method: <strong class="text-capitalize"><?= e($order['payment_gateway']) ?></strong></div>
        <?php if (!empty($order['transaction_id'])): ?>
          <div class="small text-muted">Trx ID: <code><?= e($order['transaction_id']) ?></code></div>
        <?php endif; ?>
        <div class="small text-muted">Currency: <?= e($order['currency']) ?></div>
      </div>
    </div>

    <!-- Line Items Table -->
    <div class="table-responsive mb-4">
      <table class="table align-middle">
        <thead class="bg-light">
          <tr class="small text-muted text-uppercase">
            <th scope="col">Description</th>
            <th scope="col">License</th>
            <th scope="col" class="text-end">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td>
                <strong class="d-block text-dark"><?= e($item['product_title']) ?></strong>
                <small class="text-muted">Instant Digital Download (Token: <?= substr(e($item['download_token']), 0, 14) ?>...)</small>
              </td>
              <td>
                <span class="badge bg-light text-dark rounded-pill">Commercial Dev</span>
              </td>
              <td class="text-end font-weight-bold">
                <?= formatPrice($item['price'], $order['currency'] === 'USD' ? '$' : $order['currency']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Calculations Box -->
    <div class="row justify-content-end mb-4">
      <div class="col-md-5">
        <div class="d-flex justify-content-between py-1 border-bottom small">
          <span class="text-muted">Subtotal</span>
          <strong><?= formatPrice($order['subtotal']) ?></strong>
        </div>
        <?php if ($order['discount_amount'] > 0): ?>
          <div class="d-flex justify-content-between py-1 border-bottom small text-success">
            <span>Discount (<?= e($order['coupon_code'] ?? 'Promo') ?>)</span>
            <strong>-<?= formatPrice($order['discount_amount']) ?></strong>
          </div>
        <?php endif; ?>
        <?php if ($order['tax_amount'] > 0): ?>
          <div class="d-flex justify-content-between py-1 border-bottom small">
            <span class="text-muted">Tax / VAT</span>
            <strong><?= formatPrice($order['tax_amount']) ?></strong>
          </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-2 fs-5 font-weight-bold">
          <span>Total Paid</span>
          <span class="text-primary"><?= formatPrice($order['total_amount']) ?></span>
        </div>
      </div>
    </div>

    <!-- Footer Note -->
    <div class="border-top pt-3 text-center text-muted small">
      Thank you for choosing OMIIZ2CX. For support inquiries or billing questions, reach us at <?= e(getSetting('support_email', 'support@omiiz2cx.com')) ?>.
    </div>
  </div>
</div>

</body>
</html>
