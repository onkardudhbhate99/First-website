<?php
/**
 * OMIIZ2CX - Product Detail Page
 * Screenshots/Demo, Price, Buy Now, Add to Cart & Related Products
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDB();
$slug = trim($_GET['slug'] ?? '');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($slug) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.slug = ? AND p.status = 'active'
    ");
    $stmt->execute([$slug]);
} else if ($id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.status = 'active'
    ");
    $stmt->execute([$id]);
} else {
    header("Location: " . url('products.php'));
    exit;
}

$product = $stmt->fetch();
if (!$product) {
    flash('danger', 'The requested digital product could not be found.');
    header("Location: " . url('products.php'));
    exit;
}

// Fetch Related Products from same category
$relStmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
    LIMIT 3
");
$relStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relStmt->fetchAll();

// Handle "Buy Now" direct POST action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_now'])) {
    addToCart((int)$product['id']);
    header("Location: " . url('checkout.php'));
    exit;
}

$pageTitle = $product['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('products.php') ?>">Products</a></li>
      <li class="breadcrumb-item"><a href="<?= url('products.php?category=' . e($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e($product['title']) ?></li>
    </ol>
  </nav>

  <div class="row g-5">
    <!-- Left Column: Gallery & Description -->
    <div class="col-lg-8">
      <!-- Main Product Image / Screenshot Preview -->
      <div class="card-material mb-4 overflow-hidden position-relative">
        <img src="<?= url(e($product['thumbnail'])) ?>" alt="<?= e($product['title']) ?>" class="w-100 img-fluid">
        <?php if ($product['featured']): ?>
          <span class="product-card-badge bg-primary text-white m-3">Featured Item</span>
        <?php endif; ?>
      </div>

      <!-- Action bar for Live Demo & Details -->
      <?php if (!empty($product['demo_link'])): ?>
        <div class="d-flex gap-3 mb-4">
          <a href="<?= e($product['demo_link']) ?>" target="_blank" rel="noopener" class="btn btn-material btn-material-outline flex-grow-1">
            <i class="fas fa-external-link-alt me-2 text-primary"></i> Launch Interactive Live Demo
          </a>
        </div>
      <?php endif; ?>

      <!-- Product Description & Specifications -->
      <div class="card-material p-4 mb-4">
        <h4 class="font-weight-bold mb-3">Product Overview</h4>
        <div class="text-secondary" style="font-size: 1.05rem; line-height: 1.75;">
          <p><?= nl2br(e($product['description'])) ?></p>
        </div>

        <hr class="my-4" style="border-color: var(--border-color);">

        <h5 class="font-weight-bold mb-3"><i class="fas fa-check-circle text-success me-2"></i> What's Included in Download</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="d-flex align-items-center gap-2 text-secondary">
              <i class="fas fa-file-code text-primary"></i>
              <span>Full clean source code and assets</span>
            </div>
          </div>
          <div class="col-md-6">
            <div class="d-flex align-items-center gap-2 text-secondary">
              <i class="fas fa-book-open text-primary"></i>
              <span>Step-by-step setup documentation</span>
            </div>
          </div>
          <div class="col-md-6">
            <div class="d-flex align-items-center gap-2 text-secondary">
              <i class="fas fa-certificate text-primary"></i>
              <span>Standard commercial license included</span>
            </div>
          </div>
          <div class="col-md-6">
            <div class="d-flex align-items-center gap-2 text-secondary">
              <i class="fas fa-sync-alt text-primary"></i>
              <span>Lifetime free product version updates</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Column: Pricing & Purchase Card (Sticky) -->
    <div class="col-lg-4">
      <div class="card-material p-4 sticky-top" style="top: 90px; z-index: 10;">
        <a href="<?= url('products.php?category=' . e($product['category_slug'])) ?>" class="product-category-pill d-inline-block">
          <?= e($product['category_name']) ?>
        </a>
        <h1 class="h3 font-weight-bold mb-2"><?= e($product['title']) ?></h1>

        <!-- Sales & Rating count -->
        <div class="d-flex align-items-center gap-2 mb-3 small text-muted">
          <div class="text-warning">
            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
          </div>
          <span>(5.0)</span>
          <span>•</span>
          <span><?= $product['sales_count'] ?> Downloads</span>
        </div>

        <!-- Pricing Block -->
        <div class="p-3 rounded-4 mb-4" style="background: var(--color-primary-light);">
          <div class="d-flex align-items-baseline gap-2">
            <span class="fs-2 font-weight-bold text-primary" data-base-price="<?= $product['sale_price'] ?: $product['price'] ?>">
              <?= formatPrice($product['sale_price'] ?: $product['price']) ?>
            </span>
            <?php if ($product['sale_price']): ?>
              <span class="text-muted text-decoration-line-through fs-5" data-base-price="<?= $product['price'] ?>">
                <?= formatPrice($product['price']) ?>
              </span>
              <span class="badge bg-danger rounded-pill ms-auto">SALE</span>
            <?php endif; ?>
          </div>
          <small class="text-muted d-block mt-1">One-time payment • Lifetime commercial access</small>
        </div>

        <!-- Action Buttons -->
        <form method="POST" action="<?= url('product.php?slug=' . e($product['slug'])) ?>" class="d-grid gap-2 mb-4">
          <?= csrf_field() ?>
          <input type="hidden" name="buy_now" value="1">
          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg py-3">
            <i class="fas fa-bolt"></i> Buy Now (Instant Checkout)
          </button>
          <button type="button" class="btn btn-material btn-material-outline btn-touch-lg py-3 btn-add-to-cart" data-product-id="<?= $product['id'] ?>">
            <i class="fas fa-cart-plus"></i> Add to Cart
          </button>
        </form>

        <!-- Technical Attributes List -->
        <div class="border-top pt-3" style="border-color: var(--border-color) !important;">
          <h6 class="font-weight-bold small text-uppercase text-muted mb-3">Asset Specifications</h6>
          <div class="d-flex justify-content-between py-1 border-bottom small" style="border-color: var(--border-subtle) !important;">
            <span class="text-secondary">Version</span>
            <strong>v<?= e($product['version']) ?></strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom small" style="border-color: var(--border-subtle) !important;">
            <span class="text-secondary">File Format</span>
            <strong><?= e($product['file_type']) ?></strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom small" style="border-color: var(--border-subtle) !important;">
            <span class="text-secondary">Download Size</span>
            <strong><?= e($product['file_size']) ?></strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom small" style="border-color: var(--border-subtle) !important;">
            <span class="text-secondary">Delivery</span>
            <strong class="text-success"><i class="fas fa-check-circle"></i> Instant Token</strong>
          </div>
        </div>

        <!-- Safe Checkout Assurance -->
        <div class="d-flex align-items-center gap-2 mt-4 text-muted small">
          <i class="fas fa-lock text-success fs-5"></i>
          <span>Guaranteed 256-bit encrypted checkout via Stripe, Razorpay &amp; PayPal.</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Related Products Section -->
  <?php if (!empty($relatedProducts)): ?>
    <div class="mt-5 pt-4">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <h3 class="font-weight-bold mb-0">Related Digital Products</h3>
        <a href="<?= url('products.php?category=' . e($product['category_slug'])) ?>" class="text-primary font-weight-bold">See more</a>
      </div>
      <div class="row g-4">
        <?php foreach ($relatedProducts as $rel): ?>
          <div class="col-lg-4 col-md-6 col-12">
            <div class="card-material product-card">
              <div class="product-card-thumb">
                <a href="<?= url('product.php?slug=' . e($rel['slug'])) ?>">
                  <img src="<?= url(e($rel['thumbnail'])) ?>" alt="<?= e($rel['title']) ?>" loading="lazy">
                </a>
              </div>
              <div class="product-card-body">
                <h4 class="product-title">
                  <a href="<?= url('product.php?slug=' . e($rel['slug'])) ?>" class="text-reset">
                    <?= e($rel['title']) ?>
                  </a>
                </h4>
                <div class="product-card-footer">
                  <span class="product-price-current">
                    <?= formatPrice($rel['sale_price'] ?: $rel['price']) ?>
                  </span>
                  <a href="<?= url('product.php?slug=' . e($rel['slug'])) ?>" class="btn btn-sm btn-material-primary px-3">
                    View
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
