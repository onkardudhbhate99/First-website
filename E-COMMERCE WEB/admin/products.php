<?php
/**
 * OMIIZ2CX - Admin Product Management
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Product Management';
$pdo = getDB();

// Handle Status Toggle via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $prodId = (int)$_POST['product_id'];
        $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
        $upd = $pdo->prepare("UPDATE products SET status = ? WHERE id = ?");
        $upd->execute([$newStatus, $prodId]);
        flash('success', "Product status changed to {$newStatus}.");
        header("Location: " . url('admin/products.php'));
        exit;
    }
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Filter & Search
$q = trim($_GET['q'] ?? '');
$catId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$status = trim($_GET['status'] ?? '');

$sql = "
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= " AND (p.title LIKE ? OR p.short_desc LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($catId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $catId;
}
if ($status !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <div>
    <h4 class="font-weight-bold mb-1">Catalog Products</h4>
    <p class="text-secondary small">Manage digital files, pricing, active status, and storefront display.</p>
  </div>
  <a href="<?= url('admin/product_add.php') ?>" class="btn btn-material btn-material-primary">
    <i class="fas fa-plus me-1"></i> Add New Product
  </a>
</div>

<!-- Search & Filter Bar -->
<div class="card-material p-3 mb-4">
  <form method="GET" action="<?= url('admin/products.php') ?>" class="row g-2 align-items-center">
    <div class="col-md-4">
      <input type="text" name="q" class="form-control form-control-sm form-control-material" placeholder="Search by title..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
      <select name="category_id" class="form-select form-select-sm form-control-material">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $catId == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm form-control-material">
        <option value="">All Statuses</option>
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active Only</option>
        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive Only</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
      <?php if ($q || $catId || $status): ?>
        <a href="<?= url('admin/products.php') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Products Table -->
<div class="table-card">
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Product</th>
          <th>Category</th>
          <th>Price</th>
          <th>Sales</th>
          <th>Status</th>
          <th>Featured</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr>
            <td colspan="7" class="text-center py-5 text-muted">
              No products found matching your search criteria.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="<?= url(e($p['thumbnail'])) ?>" alt="" class="rounded-2 shadow-sm" style="width: 56px; height: 38px; object-fit: cover;">
                  <div>
                    <strong class="d-block text-primary"><?= e($p['title']) ?></strong>
                    <small class="text-muted">v<?= e($p['version']) ?> • <?= e($p['file_size']) ?> (<?= e($p['file_type']) ?>)</small>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge bg-light text-secondary rounded-pill"><?= e($p['category_name']) ?></span>
              </td>
              <td>
                <span class="font-weight-bold text-dark" style="color: var(--text-primary) !important;">
                  <?= formatPrice($p['sale_price'] ?: $p['price']) ?>
                </span>
                <?php if ($p['sale_price']): ?>
                  <small class="d-block text-muted text-decoration-line-through"><?= formatPrice($p['price']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge bg-info bg-opacity-10 text-info px-2 py-1"><?= $p['sales_count'] ?></span>
              </td>
              <td>
                <!-- Quick Status Toggle Form -->
                <form method="POST" action="<?= url('admin/products.php') ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="toggle_status" value="1">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <input type="hidden" name="new_status" value="<?= $p['status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" class="btn btn-sm badge-status border-0 <?= $p['status'] === 'active' ? 'badge-status-active' : 'badge-status-inactive' ?>" title="Click to toggle status">
                    <?= e($p['status']) ?>
                  </button>
                </form>
              </td>
              <td>
                <?= $p['featured'] ? '<i class="fas fa-star text-warning" title="Featured"></i>' : '<span class="text-muted">—</span>' ?>
              </td>
              <td class="text-end">
                <div class="d-flex gap-2 justify-content-end">
                  <a href="<?= url('product.php?slug=' . e($p['slug'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="View Public Page">
                    <i class="fas fa-external-link-alt"></i>
                  </a>
                  <a href="<?= url('admin/product_edit.php?id=' . $p['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit Product">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="<?= url('admin/product_delete.php?id=' . $p['id']) ?>" onclick="return confirm('Are you sure you want to delete this product?');" class="btn btn-sm btn-outline-danger" title="Delete">
                    <i class="fas fa-trash-alt"></i>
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
