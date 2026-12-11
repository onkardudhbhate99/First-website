<?php
/**
 * OMIIZ2CX - Admin Reports & Financial Analytics
 * Daily / Monthly Sales, Revenue, Tax collections & Top products
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Reports & Financial Analytics';
$pdo = getDB();

// 1. Overall Aggregates
$aggStmt = $pdo->query("
    SELECT 
        COUNT(id) as total_orders,
        COALESCE(SUM(subtotal), 0) as gross_subtotal,
        COALESCE(SUM(discount_amount), 0) as total_discounts,
        COALESCE(SUM(tax_amount), 0) as total_tax,
        COALESCE(SUM(total_amount), 0) as net_revenue
    FROM orders 
    WHERE payment_status = 'completed'
");
$agg = $aggStmt->fetch();

// 2. Gateway Distribution
$gatewayStmt = $pdo->query("
    SELECT payment_gateway, COUNT(id) as count, SUM(total_amount) as volume
    FROM orders 
    WHERE payment_status = 'completed'
    GROUP BY payment_gateway
");
$gateways = $gatewayStmt->fetchAll();

// 3. Top Selling Products
$topStmt = $pdo->query("
    SELECT p.title, p.price, p.sales_count, c.name as category,
           (p.sales_count * COALESCE(p.sale_price, p.price)) as estimated_revenue
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.sales_count DESC 
    LIMIT 6
");
$topItems = $topStmt->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4">
  <h4 class="font-weight-bold mb-1">Financial Reports &amp; Analytics</h4>
  <p class="text-secondary small">Comprehensive daily and monthly financial breakdown, tax audit, and top product volume.</p>
</div>

<!-- Aggregates Grid -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Gross Subtotal</div>
        <div class="metric-val text-primary"><?= formatPrice($agg['gross_subtotal']) ?></div>
        <small class="text-muted">Before discounts &amp; tax</small>
      </div>
      <div class="metric-icon-box bg-primary bg-opacity-10 text-primary">
        <i class="fas fa-calculator"></i>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Discounts Given</div>
        <div class="metric-val text-warning"><?= formatPrice($agg['total_discounts']) ?></div>
        <small class="text-muted">Total coupon savings</small>
      </div>
      <div class="metric-icon-box bg-warning bg-opacity-10 text-warning">
        <i class="fas fa-ticket-alt"></i>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Tax Collected (<?= e(getSetting('tax_name', 'GST')) ?>)</div>
        <div class="metric-val text-info"><?= formatPrice($agg['total_tax']) ?></div>
        <small class="text-muted">Tax rate: <?= e(getSetting('tax_rate_percent', '10.0')) ?>%</small>
      </div>
      <div class="metric-icon-box bg-info bg-opacity-10 text-info">
        <i class="fas fa-percent"></i>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Net Revenue</div>
        <div class="metric-val text-success"><?= formatPrice($agg['net_revenue']) ?></div>
        <small class="text-muted"><?= $agg['total_orders'] ?> settled orders</small>
      </div>
      <div class="metric-icon-box bg-success bg-opacity-10 text-success">
        <i class="fas fa-coins"></i>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Top Products by Volume -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="table-card-header">
        <h5 class="font-weight-bold mb-0">Top-Selling Products by Revenue</h5>
      </div>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead>
            <tr>
              <th>Product Title</th>
              <th>Category</th>
              <th>Price</th>
              <th>Downloads</th>
              <th class="text-end">Est. Revenue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topItems as $item): ?>
              <tr>
                <td>
                  <strong class="text-primary"><?= e($item['title']) ?></strong>
                </td>
                <td>
                  <span class="badge bg-light text-secondary rounded-pill"><?= e($item['category']) ?></span>
                </td>
                <td>
                  <?= formatPrice($item['price']) ?>
                </td>
                <td>
                  <span class="badge bg-info bg-opacity-10 text-info"><?= $item['sales_count'] ?> sales</span>
                </td>
                <td class="text-end font-weight-bold text-success">
                  <?= formatPrice($item['estimated_revenue']) ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Gateway Volume Distribution -->
  <div class="col-lg-4">
    <div class="card-material p-4 h-100">
      <h5 class="font-weight-bold mb-3">Volume by Payment Gateway</h5>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($gateways as $gw): ?>
          <div class="p-3 rounded-3 border" style="border-color: var(--border-subtle) !important;">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="font-weight-bold text-capitalize fs-6 text-primary"><?= e($gw['payment_gateway']) ?></span>
              <span class="badge bg-light text-dark"><?= $gw['count'] ?> orders</span>
            </div>
            <div class="fs-5 font-weight-bold text-dark" style="color: var(--text-primary) !important;">
              <?= formatPrice($gw['volume']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
