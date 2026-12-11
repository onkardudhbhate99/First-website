<?php
/**
 * OMIIZ2CX - Product Listing Page
 * Grid layout on Desktop, Scrollable Cards on Mobile, Filters & Search
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDB();

// Query Parameters
$searchQuery = trim($_GET['q'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');
$sort = trim($_GET['sort'] ?? 'popular');
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 6000;
$featuredOnly = !empty($_GET['featured']) ? 1 : 0;

// Fetch Categories for Filter
$catStmt = $pdo->query("
    SELECT c.*, COUNT(p.id) as count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.name ASC
");
$categories = $catStmt->fetchAll();

// Build Dynamic SQL Query
$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active'
";
$params = [];

if ($searchQuery !== '') {
    $sql .= " AND (p.title LIKE ? OR p.short_desc LIKE ? OR p.description LIKE ?)";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

if ($categorySlug !== '') {
    $sql .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

if ($featuredOnly) {
    $sql .= " AND p.featured = 1";
}

if ($minPrice > 0) {
    $sql .= " AND COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $minPrice;
}

if ($maxPrice < 500) {
    $sql .= " AND COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $maxPrice;
}

// Sorting logic
$sql .= match($sort) {
    'price_asc' => " ORDER BY COALESCE(p.sale_price, p.price) ASC",
    'price_desc' => " ORDER BY COALESCE(p.sale_price, p.price) DESC",
    'newest' => " ORDER BY p.id DESC",
    default => " ORDER BY p.sales_count DESC, p.featured DESC"
};

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Digital Products & Templates';
if ($categorySlug) {
    foreach ($categories as $c) {
        if ($c['slug'] === $categorySlug) {
            $pageTitle = $c['name'];
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <!-- Breadcrumbs & Header -->
  <div class="row align-items-center mb-4 g-3">
    <div class="col-md-6">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
          <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
        </ol>
      </nav>
      <h1 class="font-weight-bold mb-0 fs-3">
        <?= e($pageTitle) ?>
        <span class="badge bg-light text-secondary fs-6 rounded-pill align-middle ms-2">
          <?= count($products) ?> items
        </span>
      </h1>
    </div>

    <!-- Search & Sort Controls -->
    <div class="col-md-6 d-flex justify-content-md-end align-items-center gap-2">
      <!-- Mobile Filter Drawer Trigger -->
      <button class="btn btn-material btn-material-outline d-lg-none" type="button" data-mdb-toggle="offcanvas" data-mdb-target="#filterOffcanvas">
        <i class="fas fa-sliders-h me-1"></i> Filters
      </button>

      <!-- Sort Dropdown -->
      <form method="GET" class="d-flex align-items-center gap-2" id="sortForm">
        <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
        <?php if ($searchQuery): ?><input type="hidden" name="q" value="<?= e($searchQuery) ?>"><?php endif; ?>
        <label class="small text-muted d-none d-sm-inline text-nowrap">Sort by:</label>
        <select name="sort" class="form-select form-select-sm form-control-material" onchange="document.getElementById('sortForm').submit();" style="min-width: 150px;">
          <option value="popular" <?= $sort == 'popular' ? 'selected' : '' ?>>Most Popular</option>
          <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
        </select>
      </form>
    </div>
  </div>

  <div class="row g-4">
    <!-- Desktop Filter Sidebar -->
    <div class="col-lg-3 d-none d-lg-block">
      <div class="filter-card sticky-top" style="top: 90px; z-index: 10;">
        <div class="filter-heading">
          <span><i class="fas fa-filter text-primary me-2"></i> Filters</span>
          <?php if ($categorySlug || $searchQuery || $minPrice > 0 || $maxPrice < 500): ?>
            <a href="<?= url('products.php') ?>" class="small text-danger">Reset</a>
          <?php endif; ?>
        </div>

        <!-- Search inside filters -->
        <form method="GET" action="<?= url('products.php') ?>">
          <div class="mb-4">
            <label class="form-material-label">Search Keyword</label>
            <div class="input-group">
              <input type="text" name="q" class="form-control form-control-material" placeholder="Search..." value="<?= e($searchQuery) ?>">
              <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
            </div>
          </div>

          <!-- Categories List -->
          <div class="mb-4">
            <label class="form-material-label">Categories</label>
            <a href="<?= url('products.php' . ($searchQuery ? '?q=' . urlencode($searchQuery) : '')) ?>" class="filter-category-link <?= empty($categorySlug) ? 'active' : '' ?>">
              <span>All Categories</span>
            </a>
            <?php foreach ($categories as $cat): ?>
              <a href="<?= url('products.php?category=' . e($cat['slug']) . ($searchQuery ? '&q=' . urlencode($searchQuery) : '')) ?>" class="filter-category-link <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                <span><i class="<?= e($cat['icon']) ?> me-2 small"></i> <?= e($cat['name']) ?></span>
                <span class="badge bg-light text-secondary rounded-pill"><?= $cat['count'] ?></span>
              </a>
            <?php endforeach; ?>
          </div>

          <!-- Price Range Filter -->
          <div class="mb-4">
            <label class="form-material-label">Price Range (₹)</label>
            <div class="d-flex align-items-center gap-2 mb-2">
              <div class="input-group input-group-sm">
                <span class="input-group-text">₹</span>
                <input type="number" name="min_price" class="form-control form-control-material" value="<?= $minPrice ?>" min="0" placeholder="199">
              </div>
              <span class="text-muted">-</span>
              <div class="input-group input-group-sm">
                <span class="input-group-text">₹</span>
                <input type="number" name="max_price" class="form-control form-control-material" value="<?= $maxPrice ?>" max="6000" placeholder="5999">
              </div>
            </div>
            <button type="submit" class="btn btn-material btn-material-primary btn-sm w-100">Apply Filter</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Products Grid (Desktop 3 Cols, Mobile Native Cards) -->
    <div class="col-lg-9">
      <?php if (empty($products)): ?>
        <div class="card-material p-5 text-center my-4">
          <div class="rounded-circle bg-light text-muted p-4 d-inline-flex mb-3">
            <i class="fas fa-search fs-1"></i>
          </div>
          <h4 class="font-weight-bold mb-2">No digital products found</h4>
          <p class="text-secondary mb-4">Try clearing your search terms or selecting a different category.</p>
          <a href="<?= url('products.php') ?>" class="btn-material btn-material-primary">
            Clear All Filters
          </a>
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($products as $prod): ?>
            <div class="col-xl-4 col-md-6 col-12">
              <div class="card-material product-card">
                <!-- Thumbnail -->
                <div class="product-card-thumb">
                  <?php if ($prod['featured']): ?>
                    <span class="product-card-badge bg-primary text-white">Featured</span>
                  <?php endif; ?>
                  <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>">
                    <img src="<?= url(e($prod['thumbnail'])) ?>" alt="<?= e($prod['title']) ?>" loading="lazy">
                  </a>
                </div>

                <!-- Card Body -->
                <div class="product-card-body">
                  <a href="<?= url('products.php?category=' . e($prod['category_slug'])) ?>" class="product-category-pill">
                    <?= e($prod['category_name']) ?>
                  </a>
                  <h3 class="product-title">
                    <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>" class="text-reset">
                      <?= e($prod['title']) ?>
                    </a>
                  </h3>
                  <p class="product-desc"><?= e($prod['short_desc']) ?></p>

                  <div class="d-flex align-items-center gap-3 small text-muted mb-3">
                    <span><i class="fas fa-download me-1"></i> <?= $prod['sales_count'] ?> sales</span>
                    <span><i class="fas fa-file-archive me-1"></i> <?= e($prod['file_size']) ?></span>
                  </div>

                  <!-- Footer -->
                  <div class="product-card-footer">
                    <div class="product-price-box">
                      <span class="product-price-current" data-base-price="<?= $prod['sale_price'] ?: $prod['price'] ?>">
                        <?= formatPrice($prod['sale_price'] ?: $prod['price']) ?>
                      </span>
                      <?php if ($prod['sale_price']): ?>
                        <span class="product-price-original" data-base-price="<?= $prod['price'] ?>"><?= formatPrice($prod['price']) ?></span>
                      <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                      <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>" class="btn btn-sm btn-material-outline px-3" title="View Details">
                        <i class="fas fa-eye"></i>
                      </a>
                      <button type="button" class="btn btn-sm btn-material-primary btn-add-to-cart px-3" data-product-id="<?= $prod['id'] ?>" title="Add to Cart">
                        <i class="fas fa-cart-plus me-1"></i> Add
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Mobile Filter Offcanvas Sheet -->
<div class="offcanvas offcanvas-bottom rounded-top-4" tabindex="-1" id="filterOffcanvas" style="height: 75vh;">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title font-weight-bold"><i class="fas fa-sliders-h text-primary me-2"></i> Filter Products</h5>
    <button type="button" class="btn-close text-reset" data-mdb-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <form method="GET" action="<?= url('products.php') ?>">
      <div class="mb-4">
        <label class="form-material-label">Categories</label>
        <div class="d-flex flex-column gap-1">
          <a href="<?= url('products.php') ?>" class="filter-category-link <?= empty($categorySlug) ? 'active' : '' ?>">All Categories</a>
          <?php foreach ($categories as $cat): ?>
            <a href="<?= url('products.php?category=' . e($cat['slug'])) ?>" class="filter-category-link <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
              <?= e($cat['name']) ?> (<?= $cat['count'] ?>)
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="d-grid">
        <a href="<?= url('products.php') ?>" class="btn btn-material btn-material-outline mb-2">Reset Filters</a>
        <button type="button" class="btn btn-material btn-material-primary" data-mdb-dismiss="offcanvas">Done</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
