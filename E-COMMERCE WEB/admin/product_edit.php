<?php
/**
 * OMIIZ2CX - Admin Edit Product
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Edit Digital Product';
$pdo = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('danger', 'Product not found.');
    header("Location: " . url('admin/products.php'));
    exit;
}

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
            $thumbnailPath = $product['thumbnail'];
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $uploadedThumb = uploadSecureFile($_FILES['thumbnail'], APP_ROOT . '/assets/images/products', ['svg', 'png', 'jpg', 'jpeg', 'webp']);
                if ($uploadedThumb) {
                    $thumbnailPath = 'assets/images/products/' . $uploadedThumb['filename'];
                }
            }

            $filePath = $product['file_path'];
            if (isset($_FILES['digital_file']) && $_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedPackage = uploadSecureFile($_FILES['digital_file'], DOWNLOADS_PATH, ['zip', 'rar', 'pdf', 'tar', 'gz']);
                if ($uploadedPackage) {
                    $filePath = 'storage/downloads/' . $uploadedPackage['filename'];
                    $fileSize = $uploadedPackage['size'];
                    $fileType = $uploadedPackage['ext'] . ' Archive';
                }
            }

            $upd = $pdo->prepare("
                UPDATE products SET
                    category_id = ?, title = ?, short_desc = ?, description = ?,
                    price = ?, sale_price = ?, thumbnail = ?, demo_link = ?,
                    file_path = ?, file_size = ?, file_type = ?, version = ?,
                    status = ?, featured = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([
                $categoryId, $title, $shortDesc, $description,
                $price, $salePrice, $thumbnailPath, $demoLink,
                $filePath, $fileSize, $fileType, $version,
                $status, $featured, $id
            ]);

            flash('success', "Product '{$title}' updated successfully!");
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
      <li class="breadcrumb-item active">Edit Product #<?= $product['id'] ?></li>
    </ol>
  </nav>
  <h4 class="font-weight-bold mb-1">Edit Product: <?= e($product['title']) ?></h4>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger p-3 rounded-3 small mb-4">
    <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
  </div>
<?php endif; ?>

<form method="POST" action="<?= url('admin/product_edit.php?id=' . $product['id']) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3">Product Information</h5>

        <div class="mb-3">
          <label class="form-material-label">Product Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control form-control-material" value="<?= e($product['title']) ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Category <span class="text-danger">*</span></label>
          <select name="category_id" class="form-select form-control-material" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Short Description</label>
          <input type="text" name="short_desc" class="form-control form-control-material" value="<?= e($product['short_desc']) ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Full Description</label>
          <textarea name="description" rows="7" class="form-control form-control-material" required><?= e($product['description']) ?></textarea>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Live Preview Demo URL</label>
          <input type="url" name="demo_link" class="form-control form-control-material" value="<?= e($product['demo_link'] ?? '') ?>">
        </div>
      </div>

      <div class="card-material p-4">
        <h5 class="font-weight-bold mb-3">File Attachments</h5>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-material-label">Current Thumbnail</label>
            <div class="mb-2">
              <img src="<?= url(e($product['thumbnail'])) ?>" alt="" class="rounded-2 shadow-sm" style="max-height: 80px;">
            </div>
            <input type="file" name="thumbnail" class="form-control form-control-material" accept="image/*">
            <small class="text-muted">Upload only to replace current image</small>
          </div>

          <div class="col-md-6">
            <label class="form-material-label">Digital Download Archive</label>
            <div class="mb-2 small text-muted">
              Current: <code><?= e(basename($product['file_path'])) ?></code>
            </div>
            <input type="file" name="digital_file" class="form-control form-control-material" accept=".zip,.rar,.pdf">
            <small class="text-muted">Upload only to replace existing digital file</small>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-material-label">Version</label>
            <input type="text" name="version" class="form-control form-control-material" value="<?= e($product['version']) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-material-label">File Type Display</label>
            <input type="text" name="file_type" class="form-control form-control-material" value="<?= e($product['file_type']) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-material-label">File Size Display</label>
            <input type="text" name="file_size" class="form-control form-control-material" value="<?= e($product['file_size']) ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-material p-4 sticky-top" style="top: 90px;">
        <h5 class="font-weight-bold mb-3">Pricing &amp; Status</h5>

        <div class="mb-3">
          <label class="form-material-label">Price ($) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="price" class="form-control form-control-material" value="<?= $product['price'] ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Sale Price ($)</label>
          <input type="number" step="0.01" name="sale_price" class="form-control form-control-material" value="<?= $product['sale_price'] ?? '' ?>">
        </div>

        <div class="mb-3">
          <label class="form-material-label">Product Status</label>
          <select name="status" class="form-select form-control-material">
            <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active (Visible)</option>
            <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (Hidden)</option>
          </select>
        </div>

        <div class="form-check form-switch mb-4">
          <input class="form-check-input" type="checkbox" name="featured" value="1" id="featuredCheck" <?= $product['featured'] ? 'checked' : '' ?>>
          <label class="form-check-label font-weight-bold" for="featuredCheck">Featured Product</label>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg">
            <i class="fas fa-save me-2"></i> Update Product
          </button>
          <a href="<?= url('admin/products.php') ?>" class="btn btn-material btn-material-outline">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
