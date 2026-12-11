<?php
/**
 * OMIIZ2CX - Admin Coupons & Discounts Manager
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Coupons & Discounts';
$pdo = getDB();

// Handle New Coupon Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_coupon'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $type = $_POST['type'] === 'flat' ? 'flat' : 'percentage';
        $discountVal = (float)($_POST['discount_val'] ?? 0);
        $minOrder = (float)($_POST['min_order'] ?? 0);
        $maxDiscount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
        $usageLimit = (int)($_POST['usage_limit'] ?? 100);
        $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

        if (empty($code) || $discountVal <= 0) {
            flash('danger', 'Please provide a valid coupon code and discount value.');
        } else {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO coupons (code, type, discount_val, min_order, max_discount, usage_limit, times_used, expires_at, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 0, ?, 'active', NOW())
                ");
                $ins->execute([$code, $type, $discountVal, $minOrder, $maxDiscount, $usageLimit, $expiresAt]);
                flash('success', "Coupon '{$code}' created successfully!");
            } catch (Exception $e) {
                flash('danger', 'Error: A coupon with this code already exists.');
            }
        }
        header("Location: " . url('admin/coupons.php'));
        exit;
    }
}

// Handle Coupon Delete
if (isset($_GET['delete_id']) && verify_csrf($_GET['csrf'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $del = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
    $del->execute([$delId]);
    flash('success', 'Coupon deleted.');
    header("Location: " . url('admin/coupons.php'));
    exit;
}

// Fetch all coupons
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <div>
    <h4 class="font-weight-bold mb-1">Coupons &amp; Discounts</h4>
    <p class="text-secondary small">Create percentage and flat discount codes, usage limits, and expiration dates.</p>
  </div>
  <button type="button" class="btn btn-material btn-material-primary" data-mdb-toggle="modal" data-mdb-target="#createCouponModal">
    <i class="fas fa-plus me-1"></i> Create Coupon
  </button>
</div>

<div class="table-card">
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Coupon Code</th>
          <th>Discount</th>
          <th>Min Order</th>
          <th>Usage</th>
          <th>Expiry Date</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($coupons)): ?>
          <tr>
            <td colspan="7" class="text-center py-5 text-muted">
              No discount coupons created yet.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($coupons as $c): ?>
            <tr>
              <td>
                <span class="badge bg-primary fs-6 px-3 py-2 rounded-3 font-monospace"><?= e($c['code']) ?></span>
              </td>
              <td class="font-weight-bold">
                <?= $c['type'] === 'percentage' ? $c['discount_val'] . '%' : formatPrice($c['discount_val']) ?> Off
              </td>
              <td>
                <?= formatPrice($c['min_order']) ?>
              </td>
              <td>
                <span class="badge bg-light text-secondary rounded-pill">
                  <?= $c['times_used'] ?> / <?= $c['usage_limit'] ?> used
                </span>
              </td>
              <td>
                <?= $c['expires_at'] ? date('M d, Y', strtotime($c['expires_at'])) : '<span class="text-muted">No Expiry</span>' ?>
              </td>
              <td>
                <span class="badge-status badge-status-<?= e($c['status']) ?>">
                  <?= e($c['status']) ?>
                </span>
              </td>
              <td class="text-end">
                <a href="<?= url('admin/coupons.php?delete_id=' . $c['id'] . '&csrf=' . csrf_token()) ?>" onclick="return confirm('Delete coupon <?= e($c['code']) ?>?');" class="btn btn-sm btn-outline-danger">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Create Coupon Modal -->
<div class="modal fade" id="createCouponModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-xl rounded-4">
      <div class="modal-header border-bottom">
        <h5 class="modal-title font-weight-bold">Create Discount Coupon</h5>
        <button type="button" class="btn-close" data-mdb-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="<?= url('admin/coupons.php') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="create_coupon" value="1">

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-material-label">Coupon Code <span class="text-danger">*</span></label>
            <input type="text" name="code" class="form-control form-control-material text-uppercase" placeholder="e.g. FLASH30" required>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-material-label">Discount Type</label>
              <select name="type" class="form-select form-control-material">
                <option value="percentage">Percentage (%)</option>
                <option value="flat">Flat Dollar ($)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-material-label">Discount Value <span class="text-danger">*</span></label>
              <input type="number" step="0.01" name="discount_val" class="form-control form-control-material" placeholder="20" required>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-material-label">Minimum Order ($)</label>
              <input type="number" step="0.01" name="min_order" class="form-control form-control-material" value="0.00">
            </div>
            <div class="col-6">
              <label class="form-material-label">Max Discount ($)</label>
              <input type="number" step="0.01" name="max_discount" class="form-control form-control-material" placeholder="Optional cap">
            </div>
          </div>

          <div class="row g-3">
            <div class="col-6">
              <label class="form-material-label">Usage Limit</label>
              <input type="number" name="usage_limit" class="form-control form-control-material" value="100">
            </div>
            <div class="col-6">
              <label class="form-material-label">Expiry Date</label>
              <input type="date" name="expires_at" class="form-control form-control-material">
            </div>
          </div>
        </div>

        <div class="modal-footer border-top">
          <button type="button" class="btn btn-material btn-material-outline" data-mdb-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-material btn-material-primary px-4">Create Code</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
