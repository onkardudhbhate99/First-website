<?php
/**
 * OMIIZ2CX - Checkout Page
 * Payment Gateway Selection (Razorpay, Stripe, PayPal, Mock) & Order Summary
 */
require_once __DIR__ . '/config/config.php';

$cart = getCart();
if (empty($cart)) {
    flash('warning', 'Your cart is empty. Please add items before checking out.');
    header("Location: " . url('products.php'));
    exit;
}

$totals = getCartTotals();
$currentUser = currentUser();
$activeGateway = getSetting('active_gateway', 'mock');
$pageTitle = 'Secure Checkout';

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="mb-4">
    <h1 class="h3 font-weight-bold mb-1">Complete Your Purchase</h1>
    <p class="text-secondary small">Instant digital access will be granted immediately after payment verification.</p>
  </div>

  <form method="POST" action="<?= url('payment_process.php') ?>" id="checkoutForm">
    <?= csrf_field() ?>

    <div class="row g-4">
      <!-- Left Column: Billing Details & Payment Gateway -->
      <div class="col-lg-8">
        <!-- 1. Customer Information -->
        <div class="card-material p-4 mb-4">
          <div class="checkout-step-header">
            <span class="step-number">1</span>
            <span>Customer &amp; Delivery Information</span>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-material-label">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="customer_name" class="form-control form-control-material" value="<?= e($currentUser['name'] ?? '') ?>" required placeholder="e.g. Alex Johnson">
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="customer_email" class="form-control form-control-material" value="<?= e($currentUser['email'] ?? '') ?>" required placeholder="e.g. alex@example.com">
              <small class="text-muted">Digital download tokens &amp; receipt will be delivered here.</small>
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Phone Number (Optional)</label>
              <input type="tel" name="customer_phone" class="form-control form-control-material" placeholder="+1 (555) 000-0000">
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Country / Region</label>
              <select name="customer_country" class="form-select form-control-material">
                <option value="US" selected>United States</option>
                <option value="IN">India</option>
                <option value="GB">United Kingdom</option>
                <option value="CA">Canada</option>
                <option value="AU">Australia</option>
                <option value="DE">Germany</option>
                <option value="OTHER">International / Other</option>
              </select>
            </div>
          </div>
        </div>

        <!-- 2. Payment Gateway Selection -->
        <div class="card-material p-4 mb-4">
          <div class="checkout-step-header">
            <span class="step-number">2</span>
            <span>Select Payment Method</span>
          </div>

          <div class="row g-3">
            <!-- Mock / Instant Sandbox Payment -->
            <div class="col-md-6">
              <label class="gateway-card-option d-block w-100 <?= $activeGateway === 'mock' ? 'selected' : '' ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <input type="radio" name="payment_gateway" value="mock" <?= $activeGateway === 'mock' ? 'checked' : '' ?> class="form-check-input mt-0">
                    <strong class="text-primary">Instant Sandbox / Test Checkout</strong>
                  </div>
                  <span class="badge bg-success bg-opacity-20 text-success">Recommended Demo</span>
                </div>
                <small class="text-muted d-block">1-Click instant test payment simulation with real token generation.</small>
              </label>
            </div>

            <!-- Stripe (Cards) -->
            <div class="col-md-6">
              <label class="gateway-card-option d-block w-100 <?= $activeGateway === 'stripe' ? 'selected' : '' ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <input type="radio" name="payment_gateway" value="stripe" <?= $activeGateway === 'stripe' ? 'checked' : '' ?> class="form-check-input mt-0">
                    <strong>Credit / Debit Card (Stripe)</strong>
                  </div>
                  <i class="fab fa-stripe text-primary fs-3"></i>
                </div>
                <small class="text-muted d-block">Visa, Mastercard, Amex via Stripe Gateway.</small>
              </label>
            </div>

            <!-- Razorpay -->
            <div class="col-md-6">
              <label class="gateway-card-option d-block w-100 <?= $activeGateway === 'razorpay' ? 'selected' : '' ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <input type="radio" name="payment_gateway" value="razorpay" <?= $activeGateway === 'razorpay' ? 'checked' : '' ?> class="form-check-input mt-0">
                    <strong>Razorpay (UPI / Cards / Netbanking)</strong>
                  </div>
                  <i class="fas fa-bolt text-info fs-4"></i>
                </div>
                <small class="text-muted d-block">Fast UPI, Google Pay, PhonePe, Cards &amp; Netbanking.</small>
              </label>
            </div>

            <!-- PayPal -->
            <div class="col-md-6">
              <label class="gateway-card-option d-block w-100 <?= $activeGateway === 'paypal' ? 'selected' : '' ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <input type="radio" name="payment_gateway" value="paypal" <?= $activeGateway === 'paypal' ? 'checked' : '' ?> class="form-check-input mt-0">
                    <strong>PayPal Checkout</strong>
                  </div>
                  <i class="fab fa-paypal text-primary fs-4"></i>
                </div>
                <small class="text-muted d-block">Pay safely with your PayPal balance or linked bank card.</small>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Order Review & Pay CTA -->
      <div class="col-lg-4">
        <div class="card-material p-4 sticky-top" style="top: 90px; z-index: 10;">
          <h4 class="font-weight-bold mb-3">Order Items (<?= $totals['items_count'] ?>)</h4>
          
          <div class="mb-3 max-h-300 overflow-auto">
            <?php foreach ($cart as $item): ?>
              <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="border-color: var(--border-subtle) !important;">
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= url(e($item['thumbnail'])) ?>" alt="" class="rounded-2" style="width: 44px; height: 30px; object-fit: cover;">
                  <span class="small font-weight-bold text-truncate" style="max-width: 170px;"><?= e($item['title']) ?></span>
                </div>
                <span class="small font-weight-bold"><?= formatPrice($item['price']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="d-flex justify-content-between py-1 small text-secondary">
            <span>Subtotal</span>
            <span><?= formatPrice($totals['subtotal']) ?></span>
          </div>

          <?php if ($totals['discount'] > 0): ?>
            <div class="d-flex justify-content-between py-1 small text-success">
              <span>Discount (<?= e($totals['coupon']['code'] ?? '') ?>)</span>
              <span>-<?= formatPrice($totals['discount']) ?></span>
            </div>
          <?php endif; ?>

          <?php if ($totals['tax_amount'] > 0): ?>
            <div class="d-flex justify-content-between py-1 small text-secondary">
              <span><?= e($totals['tax_name']) ?> (<?= $totals['tax_rate'] ?>%)</span>
              <span><?= formatPrice($totals['tax_amount']) ?></span>
            </div>
          <?php endif; ?>

          <div class="d-flex justify-content-between py-3 border-top mt-2 mb-4" style="border-color: var(--border-color) !important;">
            <span class="fs-5 font-weight-bold">Total Due</span>
            <span class="fs-4 font-weight-bold text-primary"><?= formatPrice($totals['total']) ?></span>
          </div>

          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 shadow-lg">
            <i class="fas fa-lock me-2"></i> Pay <?= formatPrice($totals['total']) ?> &amp; Download
          </button>

          <p class="text-center text-muted small mt-3 mb-0">
            By completing this purchase, you agree to our <a href="<?= url('faq.php') ?>">Terms of Service</a> &amp; License Agreement.
          </p>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const options = document.querySelectorAll('.gateway-card-option');
  options.forEach(opt => {
    opt.addEventListener('click', () => {
      options.forEach(o => o.classList.remove('selected'));
      opt.classList.add('selected');
      const radio = opt.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
