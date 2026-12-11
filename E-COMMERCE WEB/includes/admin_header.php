<?php
/**
 * OMIIZ2CX - Admin Header Layout
 */
if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

requireEditor();

$currentUser = currentUser();
$siteName = getSetting('site_name', 'OMIIZ2CX');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($adminTitle) ? e($adminTitle) . ' — ' . e($siteName) . ' Admin' : 'Admin Dashboard — ' . e($siteName) ?></title>
  
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/logo.svg') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
  
  <!-- Chart.js for reports -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="admin-layout">
  <!-- Sidebar -->
  <?php require_once __DIR__ . '/admin_sidebar.php'; ?>

  <!-- Main Content Area -->
  <div class="admin-main-content">
    <!-- Admin Topbar -->
    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-sm btn-link p-1 text-primary d-lg-none" id="sidebarToggle">
          <i class="fas fa-bars fs-5"></i>
        </button>
        <h5 class="mb-0 font-weight-bold d-none d-sm-inline">
          <?= isset($adminTitle) ? e($adminTitle) : 'Administration' ?>
        </h5>
      </div>

      <div class="d-flex align-items-center gap-3">
        <!-- Theme Toggle -->
        <button class="theme-toggle-btn" title="Toggle Dark/Light Mode">
          <i class="fas fa-moon"></i>
        </button>

        <!-- User Dropdown -->
        <div class="dropdown">
          <button class="btn btn-material btn-material-outline dropdown-toggle d-flex align-items-center gap-2 px-3 py-1" type="button" id="adminUserDropdown" data-mdb-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-user-shield text-primary"></i>
            <span class="d-none d-md-inline"><?= e($currentUser['name']) ?></span>
            <span class="badge bg-primary text-white rounded-pill ms-1 text-uppercase" style="font-size: 0.65rem;">
              <?= e($currentUser['role']) ?>
            </span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4" aria-labelledby="adminUserDropdown">
            <li><a class="dropdown-item py-2" href="<?= url('profile.php') ?>"><i class="fas fa-user me-2"></i> Profile</a></li>
            <li><a class="dropdown-item py-2" href="<?= url('admin/settings.php') ?>"><i class="fas fa-cog me-2"></i> Settings</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item py-2 text-danger" href="<?= url('admin/logout.php') ?>"><i class="fas fa-sign-out-alt me-2"></i> Sign Out</a></li>
          </ul>
        </div>
      </div>
    </header>

    <div class="admin-body-content">
      <?php renderFlash(); ?>
