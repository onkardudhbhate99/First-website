<?php
/**
 * OMIIZ2CX - Site Header Template
 * Mobile Top AppBar + Desktop Sticky Navbar
 */
if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$currentUser = currentUser();
$cartCount = getCartCount();
$siteName = getSetting('site_name', 'OMIIZ2CX');
$logoUrl = getSetting('logo_url', 'assets/images/logo.svg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' . e($siteName) : e($siteName) . ' — ' . e(getSetting('site_tagline', 'Digital Products')) ?></title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/logo.svg') ?>">
  
  <!-- Google Fonts (Inter & Roboto) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  
  <!-- Font Awesome 6 Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- MDBootstrap 5 UI Framework -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css">
  
  <!-- Custom Stylesheet -->
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  
  <script>
    // Initialize Theme immediately to prevent flash of wrong theme
    (function() {
      const theme = localStorage.getItem('omiiz_theme') || 
        (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    })();
    window.OMIIZ_CONFIG = {
      baseUrl: '<?= url() ?>',
      ajaxUrl: '<?= url('ajax.php') ?>'
    };
  </script>
</head>
<body>

  <!-- ==========================================
       7-DAY LOOPING DISCOUNT OFFER & TIMELINE BANNER
       ========================================== -->
  <div class="offer-loop-banner">
    <div class="container-xl d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="offer-badge-pulse">
          <i class="fas fa-fire"></i> 40% OFF
        </span>
        <span class="font-weight-bold">
          Festive Software Flash Sale: Use coupon <code class="text-warning bg-black bg-opacity-40 px-2 py-1 rounded">SUPER40</code> at checkout!
        </span>
      </div>

      <div class="d-flex align-items-center gap-3">
        <div class="small opacity-80 d-none d-md-inline">Offer ends in:</div>
        <div class="countdown-box-mini">
          <span class="countdown-unit" id="offerDays">06</span><span class="opacity-60">:</span>
          <span class="countdown-unit" id="offerHours">23</span><span class="opacity-60">:</span>
          <span class="countdown-unit" id="offerMins">59</span><span class="opacity-60">:</span>
          <span class="countdown-unit" id="offerSecs">59</span>
        </div>
      </div>
    </div>
    <div class="offer-timeline-wrap">
      <div class="offer-timeline-bar" id="offerTimelineBar" style="width: 85%;"></div>
    </div>
  </div>

  <!-- ==========================================
       MOBILE TOP APPBAR (NATIVE MOBILE EXPERIENCE)
       ========================================== -->
  <header class="mobile-appbar">
    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-sm btn-link p-1 text-primary" type="button" data-mdb-toggle="offcanvas" data-mdb-target="#mobileDrawer" aria-controls="mobileDrawer">
        <i class="fas fa-bars fs-5"></i>
      </button>
      <a href="<?= url() ?>" class="appbar-brand">
        <img src="<?= url($logoUrl) ?>" alt="<?= e($siteName) ?>" style="height: 32px;">
      </a>
    </div>

    <div class="d-flex align-items-center gap-2">
      <!-- Currency Switcher Mobile -->
      <div class="dropdown">
        <button class="btn btn-sm currency-select-btn" type="button" data-mdb-toggle="dropdown" aria-expanded="false" title="Switch Currency">
          <span class="active-currency-label">₹</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3">
          <li><a class="dropdown-item py-1 small currency-select-item" href="#" data-currency="INR">🇮🇳 INR (₹) - Rupee</a></li>
          <li><a class="dropdown-item py-1 small currency-select-item" href="#" data-currency="USD">🇺🇸 USD ($) - Dollar</a></li>
          <li><a class="dropdown-item py-1 small currency-select-item" href="#" data-currency="EUR">🇪🇺 EUR (€) - Euro</a></li>
          <li><a class="dropdown-item py-1 small currency-select-item" href="#" data-currency="GBP">🇬🇧 GBP (£) - Pound</a></li>
          <li><a class="dropdown-item py-1 small currency-select-item" href="#" data-currency="AED">🇦🇪 AED - Dirham</a></li>
        </ul>
      </div>

      <!-- Theme Switcher -->
      <button class="theme-pill-btn btn-sm" style="padding: 0.25rem 0.55rem;" title="Toggle Theme">
        <i class="fas fa-moon"></i>
      </button>

      <!-- Cart Button on Mobile -->
      <a href="<?= url('cart.php') ?>" class="btn btn-sm btn-link p-2 text-secondary position-relative">
        <i class="fas fa-shopping-bag fs-5"></i>
        <span class="cart-badge-count mobile-nav-badge" style="top: 2px; right: 2px; <?= $cartCount > 0 ? '' : 'display:none;' ?>">
          <?= $cartCount ?>
        </span>
      </a>
    </div>
  </header>

  <!-- ==========================================
       DESKTOP TOP NAVBAR (PROFESSIONAL DESKTOP)
       ========================================== -->
  <nav class="desktop-navbar navbar navbar-expand-lg">
    <div class="container-xl">
      <!-- Brand Logo -->
      <a class="navbar-brand me-4" href="<?= url() ?>">
        <img src="<?= url($logoUrl) ?>" alt="<?= e($siteName) ?>">
      </a>

      <!-- Desktop Search Bar -->
      <form action="<?= url('products.php') ?>" method="GET" class="search-input-group me-auto">
        <i class="fas fa-search text-muted"></i>
        <input type="text" name="q" placeholder="Search templates, apps, trading bots, APIs..." value="<?= e($_GET['q'] ?? '') ?>">
      </form>

      <!-- Nav Links -->
      <ul class="navbar-nav align-items-center gap-1 ms-3">
        <li class="nav-item">
          <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>" href="<?= url() ?>">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'products.php' && empty($_GET['category'])) ? 'active' : '' ?>" href="<?= url('products.php') ?>">All Products</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= url('#subscriptions') ?>">Subscriptions</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="catDropdown" role="button" data-mdb-toggle="dropdown" aria-expanded="false">
            Categories
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4" aria-labelledby="catDropdown">
            <li><a class="dropdown-item py-2" href="<?= url('products.php?category=admin-templates') ?>"><i class="fas fa-chart-pie me-2 text-primary"></i> Admin Dashboards</a></li>
            <li><a class="dropdown-item py-2" href="<?= url('products.php?category=saas-web-themes') ?>"><i class="fas fa-globe me-2 text-info"></i> SaaS &amp; Web Themes</a></li>
            <li><a class="dropdown-item py-2" href="<?= url('products.php?category=mobile-app-code') ?>"><i class="fas fa-mobile-alt me-2 text-danger"></i> Mobile App Code</a></li>
            <li><a class="dropdown-item py-2" href="<?= url('products.php?category=ui-ux-icons') ?>"><i class="fas fa-palette me-2 text-warning"></i> UI/UX Kits &amp; Icons</a></li>
            <li><a class="dropdown-item py-2" href="<?= url('products.php?category=backend-apis') ?>"><i class="fas fa-server me-2 text-success"></i> Backend &amp; APIs</a></li>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= url('faq.php') ?>">FAQ</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= url('support.php') ?>">Support</a>
        </li>
      </ul>

      <!-- Right Controls -->
      <div class="d-flex align-items-center gap-2 ms-4">
        <!-- Currency Switcher Desktop -->
        <div class="dropdown">
          <button class="currency-select-btn" type="button" id="currDropdown" data-mdb-toggle="dropdown" aria-expanded="false" title="Switch Currency">
            <span class="active-currency-label">₹</span>
            <span class="active-currency-code small">INR</span>
            <i class="fas fa-chevron-down ms-1" style="font-size: 0.65rem;"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4" aria-labelledby="currDropdown">
            <li><a class="dropdown-item py-2 currency-select-item" href="#" data-currency="INR">🇮🇳 INR (₹) - Indian Rupee</a></li>
            <li><a class="dropdown-item py-2 currency-select-item" href="#" data-currency="USD">🇺🇸 USD ($) - US Dollar</a></li>
            <li><a class="dropdown-item py-2 currency-select-item" href="#" data-currency="EUR">🇪🇺 EUR (€) - Euro</a></li>
            <li><a class="dropdown-item py-2 currency-select-item" href="#" data-currency="GBP">🇬🇧 GBP (£) - British Pound</a></li>
            <li><a class="dropdown-item py-2 currency-select-item" href="#" data-currency="AED">🇦🇪 AED (د.إ) - UAE Dirham</a></li>
          </ul>
        </div>

        <!-- Small Theme Toggle Pill -->
        <button class="theme-pill-btn" title="Toggle Dark/Light Mode">
          <i class="fas fa-moon"></i>
          <span class="theme-label small d-none d-xxl-inline">Theme</span>
        </button>

        <!-- Cart Button -->
        <a href="<?= url('cart.php') ?>" class="btn-sm-compact btn-material-outline position-relative px-3 py-2" title="Shopping Cart">
          <i class="fas fa-shopping-bag"></i>
          <span class="d-none d-xl-inline">Cart</span>
          <span class="cart-badge-count badge rounded-pill bg-danger ms-1 <?= $cartCount > 0 ? '' : 'd-none' ?>">
            <?= $cartCount ?>
          </span>
        </a>
          <i class="fas fa-shopping-bag"></i>
          <span class="d-none d-xl-inline">Cart</span>
          <span class="cart-badge-count badge rounded-pill bg-danger ms-1 <?= $cartCount > 0 ? '' : 'd-none' ?>">
            <?= $cartCount ?>
          </span>
        </a>

        <!-- User Authentication Links -->
        <?php if ($currentUser): ?>
          <div class="dropdown">
            <button class="btn btn-material btn-material-outline dropdown-toggle d-flex align-items-center gap-2 px-3 py-2" type="button" id="userMenu" data-mdb-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-user-circle text-primary fs-5"></i>
              <span><?= e($currentUser['name']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4" aria-labelledby="userMenu">
              <li class="px-3 py-2 border-bottom">
                <small class="text-muted d-block">Signed in as</small>
                <strong><?= e($currentUser['email']) ?></strong>
              </li>
              <li>
                <a class="dropdown-item py-2" href="<?= url('orders.php') ?>">
                  <i class="fas fa-cloud-download-alt me-2 text-primary"></i> My Downloads &amp; Orders
                </a>
              </li>
              <li>
                <a class="dropdown-item py-2" href="<?= url('profile.php') ?>">
                  <i class="fas fa-user-cog me-2 text-secondary"></i> Account Profile
                </a>
              </li>
              <li>
                <a class="dropdown-item py-2" href="<?= url('support.php') ?>">
                  <i class="fas fa-headset me-2 text-info"></i> Support Tickets
                </a>
              </li>
              <?php if (isEditor()): ?>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <a class="dropdown-item py-2 text-primary font-weight-bold" href="<?= url('admin/') ?>">
                    <i class="fas fa-gauge me-2"></i> Admin Dashboard
                  </a>
                </li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item py-2 text-danger" href="<?= url('logout.php') ?>">
                  <i class="fas fa-sign-out-alt me-2"></i> Sign Out
                </a>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= url('login.php') ?>" class="btn-material btn-material-outline px-3 py-2">Sign In</a>
          <a href="<?= url('signup.php') ?>" class="btn-material btn-material-primary px-3 py-2">Get Started</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <!-- Mobile Offcanvas Drawer -->
  <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileDrawer" aria-labelledby="mobileDrawerLabel">
    <div class="offcanvas-header border-bottom">
      <img src="<?= url($logoUrl) ?>" alt="<?= e($siteName) ?>" style="height: 36px;">
      <button type="button" class="btn-close text-reset" data-mdb-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
      <div class="mb-4">
        <form action="<?= url('products.php') ?>" method="GET" class="search-input-group w-100">
          <i class="fas fa-search text-muted"></i>
          <input type="text" name="q" placeholder="Search digital assets...">
        </form>
      </div>

      <div class="list-group list-group-flush mb-4">
        <a href="<?= url() ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-home me-3 text-primary"></i> Home
        </a>
        <a href="<?= url('products.php') ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-th-large me-3 text-primary"></i> All Digital Products
        </a>
        <a href="<?= url('orders.php') ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-cloud-download-alt me-3 text-primary"></i> My Downloads &amp; Purchases
        </a>
        <a href="<?= url('cart.php') ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-shopping-bag me-3 text-primary"></i> Cart (<?= $cartCount ?>)
        </a>
        <a href="<?= url('faq.php') ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-question-circle me-3 text-primary"></i> FAQ &amp; Licensing
        </a>
        <a href="<?= url('support.php') ?>" class="list-group-item list-group-item-action py-3 border-0 rounded-3 mb-1">
          <i class="fas fa-headset me-3 text-primary"></i> Help &amp; Support
        </a>
      </div>

      <?php if ($currentUser): ?>
        <div class="p-3 bg-light rounded-4 mb-3">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="fas fa-user-circle fs-4 text-primary"></i>
            <strong><?= e($currentUser['name']) ?></strong>
          </div>
          <div class="small text-muted mb-3"><?= e($currentUser['email']) ?></div>
          <div class="d-flex gap-2">
            <a href="<?= url('profile.php') ?>" class="btn btn-sm btn-outline-primary flex-grow-1">Profile</a>
            <a href="<?= url('logout.php') ?>" class="btn btn-sm btn-outline-danger">Sign Out</a>
          </div>
        </div>
      <?php else: ?>
        <div class="d-grid gap-2 mb-3">
          <a href="<?= url('login.php') ?>" class="btn btn-material btn-material-outline">Sign In</a>
          <a href="<?= url('signup.php') ?>" class="btn btn-material btn-material-primary">Create Free Account</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <main class="main-wrapper">
    <div class="container-xl mt-3">
      <?php renderFlash(); ?>
    </div>
