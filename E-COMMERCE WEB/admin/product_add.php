<?php
/**
 * OMIIZ2CX - Admin Add Product
 * Secure file upload & screenshot management
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Add New Digital Product';
$pdo = getDB();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please retry.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $shortDesc = trim($_POST['short_desc'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $salePrice = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
        $demoLink = trim($_POST['demo_link'] ?? '');
        $version = trim($_POST['version'] ?? '1.0.0');
        $fileType = trim($_POST['file_type'] ?? 'ZIP Archive');
        $fileSize = trim($_POST['file_size'] ?? '15 MB');
        $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
        $featured = !empty($_POST['featured']) ? 1 : 0;

        if (empty($title) || $categoryId <= 0 || empty($shortDesc) || empty($description) || $price <= 0) {
            $error = 'Please fill out all required fields with valid pricing.';
        } else {
            $slug = slugify($title);
            // Ensure unique slug
            $sCheck = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
            $sCheck->execute([$slug]);
            if ($sCheck->fetch()) {
                $slug .= '-' . time();
            }

            // 1. Handle Thumbnail Upload
            $thumbnailPath = 'assets/images/products/nexus-admin.svg'; // fallback
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $uploadedThumb = uploadSecureFile($_FILES['thumbnail'], APP_ROOT . '/assets/images/products', ['svg', 'png', 'jpg', 'jpeg', 'webp']);
                if ($uploadedThumb) {
                    $thumbnailPath = 'assets/images/products/' . $uploadedThumb['filename'];
                }
            }

            // 2. Handle Digital Package File Upload
            $filePath = 'storage/downloads/nexus-admin-v2.zip'; // fallback
            if (isset($_FILES['digital_file']) && $_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedPackage = uploadSecureFile($_FILES['digital_file'], DOWNLOADS_PATH, ['zip', 'rar', 'pdf', 'tar', 'gz']);
                if ($uploadedPackage) {
                    $filePath = 'storage/downloads/' . $uploadedPackage['filename'];
                    $fileSize = $uploadedPackage['size'];
                    $fileType = $uploadedPackage['ext'] . ' Archive';
                }
            }

            // Insert Product
            $stmt = $pdo->prepare("
                INSERT INTO products (
                    category_id, title, slug, short_desc, description, price, sale_price,
                    thumbnail, demo_link, file_path, file_size, file_type, version,
                    sales_count, status, featured, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, NOW())
            ");
            $stmt->execute([
                $categoryId,
                $title,
                $slug,
                $shortDesc,
                $description,
                $price,
                $salePrice,
                $thumbnailPath,
                $demoLink,
                $filePath,
                $fileSize,
                $fileType,
                $version,
                $status,
                $featured
            ]);

            flash('success', "Digital product '{$title}' created successfully!");
            header("Location: " . url('admin/products.php'));
            exit;
        }
    }
}

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small mb-1">
      <li class="breadcrumb-item"><a href="<?= url('admin/products.php') ?>">Products</a></li>
      <li class="breadcrumb-item active">Add Product</li>
    </ol>
  </nav>
  <h4 class="font-weight-bold mb-1">Add New Digital Asset</h4>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger p-3 rounded-3 small mb-4">
    <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
  </div>
<?php endif; ?>

<form method="POST" action="<?= url('admin/product_add.php') ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="row g-4">
    <!-- Main Info -->
    <div class="col-lg-8">
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3">Product Details</h5>

        <div class="mb-3">
          <label class="form-material-label">Product Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control form-control-material" placeholder="e.g. Nexus Admin Dashboard UI Kit" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Category <span class="text-danger">*</span></label>
          <select name="category_id" class="form-select form-control-material" required>
            <option value="">Select Category...</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Short Tagline / Catchphrase <span class="text-danger">*</span></label>
          <input type="text" name="short_desc" class="form-control form-control-material" placeholder="e.g. Modern responsive dashboard in Bootstrap 5 with Figma tokens." required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Full Description &amp; Features <span class="text-danger">*</span></label>
          <textarea name="description" rows="7" class="form-control form-control-material" placeholder="Explain what is included, compatibility, code architecture, etc..." required></textarea>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Live Preview Demo URL</label>
          <input type="url" name="demo_link" class="form-control form-control-material" placeholder="https://demo.example.com">
        </div>
      </div>

      <!-- File Uploads -->
      <div class="card-material p-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-upload text-primary me-2"></i> File Uploads</h5>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-material-label">Screenshot / Thumbnail</label>
            <input type="file" name="thumbnail" class="form-control form-control-material" accept="image/*">
            <small class="text-muted">Recommended 800x500 SVG, PNG or WebP</small>
          </div>
          <div class="col-md-6">
            <label class="form-material-label">Digital Download Archive (.zip / .pdf)</label>
            <input type="file" name="digital_file" class="form-control form-control-material" accept=".zip,.rar,.pdf">
            <small class="text-muted">Stored securely in protected storage directory</small>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-material-label">Version</label>
            <input type="text" name="version" class="form-control form-control-material" value="1.0.0">
          </div>
          <div class="col-md-4">
            <label class="form-material-label">File Type Display</label>
            <input type="text" name="file_type" class="form-control form-control-material" value="ZIP Archive">
          </div>
          <div class="col-md-4">
            <label class="form-material-label">Estimated Size</label>
            <input type="text" name="file_size" class="form-control form-control-material" value="15.0 MB">
          </div>
        </div>
      </div>
    </div>

    <!-- Pricing & Status Sidebar -->
    <div class="col-lg-4">
      <div class="card-material p-4 sticky-top" style="top: 90px;">
        <h5 class="font-weight-bold mb-3">Pricing &amp; Visibility</h5>

        <div class="mb-3">
          <label class="form-material-label">Standard Price ($) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="price" class="form-control form-control-material" placeholder="49.00" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Discount / Sale Price ($)</label>
          <input type="number" step="0.01" name="sale_price" class="form-control form-control-material" placeholder="Leave empty if not on sale">
        </div>

        <div class="mb-3">
          <label class="form-material-label">Status</label>
          <select name="status" class="form-select form-control-material">
            <option value="active" selected>Active (Published)</option>
            <option value="inactive">Inactive (Draft)</option>
          </select>
        </div>

        <div class="form-check form-switch mb-4">
          <input class="form-check-input" type="checkbox" name="featured" value="1" id="featuredCheck">
          <label class="form-check-label font-weight-bold" for="featuredCheck">Mark as Featured</label>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg">
            <i class="fas fa-save me-2"></i> Save &amp; Publish
          </button>
          <a href="<?= url('admin/products.php') ?>" class="btn btn-material btn-material-outline">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
