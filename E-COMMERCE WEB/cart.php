<?php
/**
 * OMIIZ2CX - Cart Page
 * Product List, Item Removal, Coupon Application, Order Totals Breakdown
 */
require_once __DIR__ . '/config/config.php';

// Handle coupon removal via GET
if (isset($_GET['remove_coupon'])) {
    removeCoupon();
    flash('info', 'Coupon code removed.');
    header("Location: " . url('cart.php'));
    exit;
}

$cart = getCart();
$totals = getCartTotals();
$pageTitle = 'Shopping Cart';

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="mb-4">
    <h1 class="h3 font-weight-bold mb-1">Shopping Cart</h1>
    <p class="text-secondary small">Review your chosen digital assets before completing checkout.</p>
  </div>

  <?php if (empty($cart)): ?>
    <div class="card-material p-5 text-center my-4">
      <div class="rounded-circle p-4 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
        <i class="fas fa-shopping-bag fs-1"></i>
      </div>
      <h3 class="font-weight-bold mb-2">Your cart is currently empty</h3>
      <p class="text-secondary mb-4 mx-auto" style="max-width: 480px;">
        Browse our catalog of premium Admin Dashboards, React Native Apps, and UI Design systems to get started.
      </p>
      <a href="<?= url('products.php') ?>" class="btn-material btn-material-primary btn-touch-lg px-4 py-3">
        <i class="fas fa-compass me-2"></i> Explore Products
      </a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <!-- Items Table / Mobile Cards -->
      <div class="col-lg-8">
        <div class="card-material p-3 p-md-4 mb-4">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr class="text-muted small text-uppercase">
                  <th scope="col" style="min-width: 250px;">Product</th>
                  <th scope="col" class="text-end">Price</th>
                  <th scope="col" class="text-end" style="width: 80px;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cart as $id => $item): ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-3">
                        <img src="<?= url(e($item['thumbnail'])) ?>" alt="<?= e($item['title']) ?>" class="rounded-3 shadow-sm" style="width: 70px; height: 46px; object-fit: cover;">
                        <div>
                          <a href="<?= url('product.php?id=' . $item['id']) ?>" class="text-decoration-none font-weight-bold d-block text-primary">
                            <?= e($item['title']) ?>
                          </a>
                          <span class="badge bg-light text-secondary rounded-pill small">Digital Download</span>
                        </div>
                      </div>
                    </td>
                    <td class="text-end font-weight-bold fs-6">
                      <?= formatPrice($item['price']) ?>
                    </td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-from-cart" data-product-id="<?= $item['id'] ?>" title="Remove item">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Coupon Application Box -->
        <div class="card-material p-4">
          <h5 class="font-weight-bold mb-3"><i class="fas fa-ticket-alt text-primary me-2"></i> Apply Discount Coupon</h5>
          <?php if (!empty($totals['coupon'])): ?>
            <div class="alert alert-success d-flex align-items-center justify-content-between p-3 rounded-4 mb-0">
              <div class="d-flex align-items-center gap-2">
                <i class="fas fa-check-circle fs-5"></i>
                <div>
                  <strong>Coupon '<?= e($totals['coupon']['code']) ?>' applied!</strong>
                  <span class="d-block small text-muted">You saved <?= formatPrice($totals['discount']) ?></span>
                </div>
              </div>
              <a href="<?= url('cart.php?remove_coupon=1') ?>" class="btn btn-sm btn-outline-danger">Remove</a>
            </div>
          <?php else: ?>
            <form id="couponForm" class="d-flex gap-2">
              <input type="text" name="coupon_code" class="form-control form-control-material text-uppercase" placeholder="Enter coupon code (e.g. WELCOME20)" required>
              <button type="submit" class="btn btn-material btn-material-primary px-4">Apply</button>
            </form>
            <div class="mt-2 text-muted small">
              Available promo codes: <span class="badge bg-light text-dark">WELCOME20</span> (20% off), <span class="badge bg-light text-dark">SUPER10</span> (10% off)
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Order Summary Card -->
      <div class="col-lg-4">
        <div class="card-material p-4 sticky-top" style="top: 90px; z-index: 10;">
          <h4 class="font-weight-bold mb-3">Order Summary</h4>
          
          <div class="d-flex justify-content-between py-2 border-bottom text-secondary" style="border-color: var(--border-subtle) !important;">
            <span>Subtotal (<?= $totals['items_count'] ?> <?= $totals['items_count'] === 1 ? 'item' : 'items' ?>)</span>
            <span class="font-weight-bold text-dark" style="color: var(--text-primary) !important;"><?= formatPrice($totals['subtotal']) ?></span>
          </div>

          <?php if ($totals['discount'] > 0): ?>
            <div class="d-flex justify-content-between py-2 border-bottom text-success" style="border-color: var(--border-subtle) !important;">
              <span>Coupon Discount</span>
              <span class="font-weight-bold">-<?= formatPrice($totals['discount']) ?></span>
            </div>
          <?php endif; ?>

          <?php if ($totals['tax_amount'] > 0): ?>
            <div class="d-flex justify-content-between py-2 border-bottom text-secondary" style="border-color: var(--border-subtle) !important;">
              <span><?= e($totals['tax_name']) ?> (<?= $totals['tax_rate'] ?>%)</span>
              <span><?= formatPrice($totals['tax_amount']) ?></span>
            </div>
          <?php endif; ?>

          <div class="d-flex justify-content-between py-3 mb-4">
            <span class="fs-5 font-weight-bold">Grand Total</span>
            <span class="fs-4 font-weight-bold text-primary"><?= formatPrice($totals['total']) ?></span>
          </div>

          <div class="d-grid gap-2">
            <a href="<?= url('checkout.php') ?>" class="btn-material btn-material-primary btn-touch-lg py-3 text-center">
              <i class="fas fa-lock me-2"></i> Proceed to Checkout
            </a>
            <a href="<?= url('products.php') ?>" class="btn-material btn-material-outline text-center">
              Continue Shopping
            </a>
          </div>

          <div class="text-center text-muted small mt-4">
            <i class="fas fa-shield-alt text-success me-1"></i> 100% Secure Checkout Guarantee
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
