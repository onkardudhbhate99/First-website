<?php
/**
 * OMIIZ2CX - Site Footer Template
 * Desktop Footer + Mobile Bottom Navigation Bar (4 Native Tabs) + Search Modal
 */
$footerText = getSetting('footer_text', '© ' . date('Y') . ' OMIIZ2CX Digital Technologies Inc. All rights reserved.');
$cartCount = getCartCount();
$isAuth = isLoggedIn();
$currentFile = basename($_SERVER['PHP_SELF']);
?>
  </main> <!-- /main-wrapper -->

  <!-- ==========================================
       DESKTOP FOOTER
       ========================================== -->
  <footer class="site-footer">
    <div class="container-xl">
      <div class="row g-4 justify-content-between">
        <!-- Col 1: Brand Info -->
        <div class="col-lg-4 col-md-6">
          <img src="<?= url(getSetting('logo_url', 'assets/images/logo.svg')) ?>" alt="OMIIZ2CX" style="height: 40px;" class="mb-3">
          <p class="text-secondary small mb-4">
            OMIIZ2CX is the premier marketplace for modern developers, designers, and digital creators. Discover production-ready source code, UI kits, mobile apps, and developer templates.
          </p>
          <div class="d-flex gap-3 text-secondary fs-5">
            <a href="#" class="text-secondary"><i class="fab fa-github"></i></a>
            <a href="#" class="text-secondary"><i class="fab fa-twitter"></i></a>
            <a href="#" class="text-secondary"><i class="fab fa-discord"></i></a>
            <a href="#" class="text-secondary"><i class="fab fa-youtube"></i></a>
          </div>
        </div>

        <!-- Col 2: Products -->
        <div class="col-lg-2 col-md-6 col-6">
          <h6 class="footer-heading">Digital Assets</h6>
          <ul class="footer-links">
            <li><a href="<?= url('products.php?category=admin-templates') ?>">Admin Dashboards</a></li>
            <li><a href="<?= url('products.php?category=saas-web-themes') ?>">SaaS Themes</a></li>
            <li><a href="<?= url('products.php?category=mobile-app-code') ?>">Mobile App Code</a></li>
            <li><a href="<?= url('products.php?category=ui-ux-icons') ?>">UI Kits &amp; Icons</a></li>
            <li><a href="<?= url('products.php?category=backend-apis') ?>">Backend &amp; APIs</a></li>
          </ul>
        </div>

        <!-- Col 3: Support -->
        <div class="col-lg-2 col-md-6 col-6">
          <h6 class="footer-heading">Support &amp; Help</h6>
          <ul class="footer-links">
            <li><a href="<?= url('orders.php') ?>">My Downloads</a></li>
            <li><a href="<?= url('faq.php') ?>">FAQ &amp; Licensing</a></li>
            <li><a href="<?= url('support.php') ?>">Contact Support</a></li>
            <li><a href="<?= url('faq.php#refunds') ?>">Refund Policy</a></li>
            <li><a href="<?= url('faq.php#licenses') ?>">Commercial License</a></li>
          </ul>
        </div>

        <!-- Col 4: Trust Badges -->
        <div class="col-lg-3 col-md-6">
          <h6 class="footer-heading">Secure Payments</h6>
          <p class="text-secondary small mb-3">
            All checkouts are protected by 256-bit SSL encryption. We support Stripe, Razorpay, and PayPal.
          </p>
          <div class="d-flex flex-wrap gap-2 text-muted fs-4">
            <i class="fab fa-cc-visa text-primary"></i>
            <i class="fab fa-cc-mastercard text-danger"></i>
            <i class="fab fa-cc-stripe text-info"></i>
            <i class="fab fa-cc-paypal text-primary"></i>
            <i class="fab fa-cc-apple-pay"></i>
          </div>
        </div>
      </div>

      <div class="footer-bottom d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
        <div><?= e($footerText) ?></div>
        <div class="d-flex gap-3">
          <a href="<?= url('faq.php') ?>" class="text-muted">Terms of Service</a>
          <a href="<?= url('faq.php') ?>" class="text-muted">Privacy Policy</a>
          <a href="<?= url('admin/login.php') ?>" class="text-muted">Staff Login</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- ==========================================
       MOBILE BOTTOM NAVIGATION (4 NATIVE TABS)
       ========================================== -->
  <nav class="mobile-bottom-nav">
    <div class="mobile-bottom-nav-inner">
      <!-- 1. Home -->
      <a href="<?= url() ?>" class="mobile-nav-item <?= ($currentFile == 'index.php') ? 'active' : '' ?>">
        <i class="fas fa-home"></i>
        <span>Home</span>
      </a>

      <!-- 2. Products -->
      <a href="<?= url('products.php') ?>" class="mobile-nav-item <?= ($currentFile == 'products.php' || $currentFile == 'product.php') ? 'active' : '' ?>">
        <i class="fas fa-cube"></i>
        <span>Products</span>
      </a>

      <!-- 3. Cart (With Counter Badge) -->
      <a href="<?= url('cart.php') ?>" class="mobile-nav-item <?= ($currentFile == 'cart.php' || $currentFile == 'checkout.php') ? 'active' : '' ?>">
        <i class="fas fa-shopping-bag"></i>
        <span>Cart</span>
        <span class="cart-badge-count mobile-nav-badge" style="<?= $cartCount > 0 ? '' : 'display:none;' ?>">
          <?= $cartCount ?>
        </span>
      </a>

      <!-- 4. Profile -->
      <a href="<?= $isAuth ? url('profile.php') : url('login.php') ?>" class="mobile-nav-item <?= in_array($currentFile, ['profile.php', 'login.php', 'signup.php', 'orders.php']) ? 'active' : '' ?>">
        <i class="fas fa-user"></i>
        <span><?= $isAuth ? 'Profile' : 'Sign In' ?></span>
      </a>
    </div>
  </nav>

  <!-- ==========================================
       GLOBAL SEARCH MODAL
       ========================================== -->
  <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-xl rounded-4">
        <div class="modal-body p-4">
          <form action="<?= url('products.php') ?>" method="GET">
            <div class="d-flex align-items-center gap-2 mb-3">
              <i class="fas fa-search text-primary fs-4"></i>
              <input type="text" name="q" class="form-control form-control-lg border-0 shadow-none ps-0" placeholder="Search templates, apps, icons..." autofocus>
              <button type="button" class="btn-close" data-mdb-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="small text-muted mb-2">Popular searches:</div>
            <div class="d-flex flex-wrap gap-2">
              <a href="<?= url('products.php?q=Dashboard') ?>" class="badge bg-light text-dark text-decoration-none p-2 rounded-3">Bootstrap Dashboard</a>
              <a href="<?= url('products.php?q=React') ?>" class="badge bg-light text-dark text-decoration-none p-2 rounded-3">React Native</a>
              <a href="<?= url('products.php?q=SaaS') ?>" class="badge bg-light text-dark text-decoration-none p-2 rounded-3">SaaS Vue 3</a>
              <a href="<?= url('products.php?q=Icons') ?>" class="badge bg-light text-dark text-decoration-none p-2 rounded-3">3D Icons</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Toast Notification Container -->
  <div class="toast-container-custom"></div>

  <!-- MDBootstrap & Scripts -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.js"></script>
  <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
