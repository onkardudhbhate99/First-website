<?php
/**
 * OMIIZ2CX - Admin Dashboard Overview
 * Analytics, Sales Charts, Top Products & Recent Orders
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Overview & Analytics';
$pdo = getDB();

// 1. Total Revenue
$revStmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'completed'");
$totalRevenue = (float)($revStmt->fetchColumn() ?: 0);

// 2. Total Orders
$orderCountStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'completed'");
$totalOrders = (int)$orderCountStmt->fetchColumn();

// 3. Active Products
$prodCountStmt = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
$activeProducts = (int)$prodCountStmt->fetchColumn();

// 4. Total Users
$userCountStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$totalUsers = (int)$userCountStmt->fetchColumn();

// Recent Orders (Last 5)
$recentOrdersStmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5");
$recentOrders = $recentOrdersStmt->fetchAll();

// Top Selling Products (Top 5)
$topProdStmt = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.sales_count DESC 
    LIMIT 5
");
$topProducts = $topProdStmt->fetchAll();

// Prepare Category Distribution Data
$catDistStmt = $pdo->query("
    SELECT c.name, COUNT(p.id) as count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id
");
$catLabels = [];
$catCounts = [];
while ($row = $catDistStmt->fetch()) {
    $catLabels[] = $row['name'];
    $catCounts[] = (int)$row['count'];
}

require_once APP_ROOT . '/includes/admin_header.php';
?>

<!-- Sales Data for Chart.js in admin.js -->
<script>
window.ADMIN_SALES_DATA = {
  labels: ['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Today'],
  revenue: [45, 98, 142, 69, 185, 230, <?= round($totalRevenue, 2) ?>]
};
window.ADMIN_CATEGORY_DATA = {
  labels: <?= json_encode($catLabels) ?>,
  values: <?= json_encode($catCounts) ?>
};
</script>

<div class="row g-4 mb-4">
  <!-- Metric 1: Total Revenue -->
  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Total Revenue</div>
        <div class="metric-val text-primary"><?= formatPrice($totalRevenue) ?></div>
        <small class="text-success"><i class="fas fa-arrow-up"></i> +18.4% this month</small>
      </div>
      <div class="metric-icon-box bg-primary bg-opacity-10 text-primary">
        <i class="fas fa-dollar-sign"></i>
      </div>
    </div>
  </div>

  <!-- Metric 2: Completed Orders -->
  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Completed Orders</div>
        <div class="metric-val text-success"><?= $totalOrders ?></div>
        <small class="text-muted">Digital orders fulfilled</small>
      </div>
      <div class="metric-icon-box bg-success bg-opacity-10 text-success">
        <i class="fas fa-shopping-bag"></i>
      </div>
    </div>
  </div>

  <!-- Metric 3: Active Products -->
  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Active Products</div>
        <div class="metric-val text-info"><?= $activeProducts ?></div>
        <small class="text-muted">In catalog</small>
      </div>
      <div class="metric-icon-box bg-info bg-opacity-10 text-info">
        <i class="fas fa-boxes-stacked"></i>
      </div>
    </div>
  </div>

  <!-- Metric 4: Total Customers -->
  <div class="col-xl-3 col-sm-6">
    <div class="metric-card">
      <div>
        <div class="metric-title">Total Users</div>
        <div class="metric-val text-warning"><?= $totalUsers ?></div>
        <small class="text-muted">Registered buyers</small>
      </div>
      <div class="metric-icon-box bg-warning bg-opacity-10 text-warning">
        <i class="fas fa-users"></i>
      </div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="table-card p-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="font-weight-bold mb-0">Revenue Growth Trend</h5>
        <span class="badge bg-light text-secondary">Last 7 Days</span>
      </div>
      <div style="height: 280px; position: relative;">
        <canvas id="salesTrendChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="table-card p-4">
      <h5 class="font-weight-bold mb-3">Products by Category</h5>
      <div style="height: 280px; position: relative;">
        <canvas id="categoryDistributionChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Recent Orders & Top Products Row -->
<div class="row g-4">
  <!-- Recent Orders Table -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="table-card-header">
        <h5 class="font-weight-bold mb-0">Recent Orders</h5>
        <a href="<?= url('admin/orders.php') ?>" class="btn btn-sm btn-outline-primary">View All Orders</a>
      </div>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Gateway</th>
              <th>Total</th>
              <th>Status</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td>
                  <span class="font-weight-bold text-primary">#<?= e($ord['order_number']) ?></span>
                  <small class="d-block text-muted"><?= date('M d, Y', strtotime($ord['created_at'])) ?></small>
                </td>
                <td>
                  <strong class="d-block"><?= e($ord['customer_name']) ?></strong>
                  <small class="text-muted"><?= e($ord['customer_email']) ?></small>
                </td>
                <td>
                  <span class="badge bg-light text-dark text-capitalize"><?= e($ord['payment_gateway']) ?></span>
                </td>
                <td class="font-weight-bold">
                  <?= formatPrice($ord['total_amount']) ?>
                </td>
                <td>
                  <span class="badge-status badge-status-<?= e($ord['payment_status']) ?>">
                    <?= e($ord['payment_status']) ?>
                  </span>
                </td>
                <td class="text-end">
                  <a href="<?= url('admin/order_view.php?id=' . $ord['id']) ?>" class="btn btn-sm btn-outline-secondary">
                    View
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Products List -->
  <div class="col-lg-4">
    <div class="table-card p-3 p-md-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="font-weight-bold mb-0">Top Performing Items</h5>
        <a href="<?= url('admin/products.php') ?>" class="small text-primary">Products</a>
      </div>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($topProducts as $tp): ?>
          <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border" style="border-color: var(--border-subtle) !important;">
            <div class="d-flex align-items-center gap-2">
              <img src="<?= url(e($tp['thumbnail'])) ?>" alt="" class="rounded-2" style="width: 44px; height: 30px; object-fit: cover;">
              <div>
                <span class="small font-weight-bold d-block text-truncate" style="max-width: 140px;"><?= e($tp['title']) ?></span>
                <small class="text-muted"><?= e($tp['category_name']) ?></small>
              </div>
            </div>
            <div class="text-end">
              <span class="badge bg-primary rounded-pill small"><?= $tp['sales_count'] ?> sales</span>
              <strong class="d-block small text-primary"><?= formatPrice($tp['sale_price'] ?: $tp['price']) ?></strong>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
