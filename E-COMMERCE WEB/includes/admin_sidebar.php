<?php
/**
 * OMIIZ2CX - Admin Sidebar Navigation Component
 */
$currentAdminPage = basename($_SERVER['PHP_SELF']);
$currentUser = currentUser();
$userRole = $currentUser['role'] ?? 'editor';
?>
<aside class="admin-sidebar">
  <div class="admin-sidebar-header">
    <a href="<?= url('admin/') ?>" class="d-flex align-items-center gap-2 text-decoration-none">
      <img src="<?= url(getSetting('logo_url', 'assets/images/logo.svg')) ?>" alt="OMIIZ2CX" style="height: 36px;">
      <span class="badge bg-primary text-white rounded-pill px-2 py-1" style="font-size: 0.65rem;">ADMIN</span>
    </a>
  </div>

  <div class="admin-sidebar-menu">
    <div class="admin-menu-label">Main</div>
    <a href="<?= url('admin/') ?>" class="admin-nav-item <?= ($currentAdminPage === 'index.php') ? 'active' : '' ?>">
      <i class="fas fa-chart-line"></i>
      <span>Overview &amp; Analytics</span>
    </a>

    <div class="admin-menu-label">Catalog &amp; Commerce</div>
    <a href="<?= url('admin/products.php') ?>" class="admin-nav-item <?= in_array($currentAdminPage, ['products.php', 'product_add.php', 'product_edit.php']) ? 'active' : '' ?>">
      <i class="fas fa-boxes-stacked"></i>
      <span>Products</span>
    </a>
    <a href="<?= url('admin/orders.php') ?>" class="admin-nav-item <?= in_array($currentAdminPage, ['orders.php', 'order_view.php']) ? 'active' : '' ?>">
      <i class="fas fa-receipt"></i>
      <span>Orders &amp; Payments</span>
    </a>
    <a href="<?= url('admin/coupons.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'coupons.php') ? 'active' : '' ?>">
      <i class="fas fa-ticket-alt"></i>
      <span>Coupons &amp; Discounts</span>
    </a>

    <div class="admin-menu-label">Users &amp; Help</div>
    <?php if ($userRole === 'admin'): ?>
      <a href="<?= url('admin/users.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'users.php') ? 'active' : '' ?>">
        <i class="fas fa-users"></i>
        <span>User Management</span>
      </a>
    <?php endif; ?>
    <a href="<?= url('admin/support.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'support.php') ? 'active' : '' ?>">
      <i class="fas fa-headset"></i>
      <span>Support Tickets</span>
    </a>
    <a href="<?= url('admin/faqs.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'faqs.php') ? 'active' : '' ?>">
      <i class="fas fa-question-circle"></i>
      <span>Manage FAQs</span>
    </a>

    <div class="admin-menu-label">Intelligence &amp; Config</div>
    <a href="<?= url('admin/reports.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'reports.php') ? 'active' : '' ?>">
      <i class="fas fa-file-invoice-dollar"></i>
      <span>Sales Reports</span>
    </a>
    <?php if ($userRole === 'admin'): ?>
      <a href="<?= url('admin/settings.php') ?>" class="admin-nav-item <?= ($currentAdminPage === 'settings.php') ? 'active' : '' ?>">
        <i class="fas fa-sliders-h"></i>
        <span>System Settings</span>
      </a>
    <?php endif; ?>

    <div class="border-top my-3" style="border-color: var(--border-subtle) !important;"></div>
    <a href="<?= url() ?>" target="_blank" class="admin-nav-item text-muted">
      <i class="fas fa-external-link-alt"></i>
      <span>View Public Store</span>
    </a>
  </div>
</aside>
