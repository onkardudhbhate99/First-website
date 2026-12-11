<?php
/**
 * OMIIZ2CX - Web Database Installer & Environment Checker
 */
require_once __DIR__ . '/config/config.php';

$step = $_GET['step'] ?? '1';
$error = '';
$success = '';

// Check prerequisites
$phpVersionOk = version_compare(PHP_VERSION, '7.4.0', '>=');
$hasPdoMysql = extension_loaded('pdo_mysql');
$hasPdoSqlite = extension_loaded('pdo_sqlite');
$hasZip = extension_loaded('zip');
$storageWritable = is_writable(STORAGE_PATH);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install_mysql'])) {
    $host = trim($_POST['db_host'] ?? '127.0.0.1');
    $port = trim($_POST['db_port'] ?? '3306');
    $name = trim($_POST['db_name'] ?? 'omiiz2cx_db');
    $user = trim($_POST['db_user'] ?? 'root');
    $pass = $_POST['db_pass'] ?? '';

    try {
        // Connect to MySQL server (without selecting db first)
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        // Create Database if needed
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");

        // Import database.sql
        Database::importSqlFile(__DIR__ . '/database.sql', $pdo);

        $success = "Database '{$name}' created and initialized successfully with all tables and demo data!";
        $step = 'complete';

    } catch (Exception $e) {
        $error = "MySQL Error: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install_sqlite'])) {
    try {
        $pdo = Database::getConnection();
        $success = "Zero-config SQLite database initialized and verified in storage/database.sqlite!";
        $step = 'complete';
    } catch (Exception $e) {
        $error = "SQLite Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>OMIIZ2CX — Quick Installer</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/logo.svg') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body style="background: var(--bg-body); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem;">

<div class="card-material p-4 p-md-5 max-w-700 w-100" style="max-width: 680px;">
  <div class="text-center mb-4">
    <img src="<?= url('assets/images/logo.svg') ?>" alt="OMIIZ2CX" style="height: 44px;" class="mb-3">
    <h3 class="font-weight-bold mb-1">OMIIZ2CX Database Setup</h3>
    <p class="text-secondary small">Quick 1-Click Database Installer &amp; Health Check</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger p-3 rounded-3 small mb-4">
      <i class="fas fa-exclamation-triangle me-2"></i> <?= e($error) ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success p-3 rounded-3 small mb-4">
      <i class="fas fa-check-circle me-2"></i> <?= e($success) ?>
    </div>
  <?php endif; ?>

  <?php if ($step === 'complete'): ?>
    <div class="text-center py-4">
      <div class="rounded-circle bg-success bg-opacity-10 text-success p-4 d-inline-flex mb-3">
        <i class="fas fa-check-circle fs-1"></i>
      </div>
      <h4 class="font-weight-bold mb-3">Setup Successfully Completed!</h4>
      <p class="text-secondary mb-4">
        Your digital store is ready. You can now log into the Admin Dashboard or explore the public storefront.
      </p>

      <div class="p-3 bg-light rounded-3 text-start mb-4 border">
        <h6 class="font-weight-bold mb-2 small text-uppercase text-muted">Pre-Configured Accounts:</h6>
        <div class="small mb-1">👑 <strong>Super Admin:</strong> <code>admin@omiiz2cx.com</code> / <code>Admin@12345</code></div>
        <div class="small mb-1">✍️ <strong>Catalog Editor:</strong> <code>editor@omiiz2cx.com</code> / <code>Editor@12345</code></div>
        <div class="small">🛍️ <strong>Demo Customer:</strong> <code>user@omiiz2cx.com</code> / <code>User@12345</code></div>
      </div>

      <div class="d-flex gap-2 justify-content-center">
        <a href="<?= url() ?>" class="btn btn-material btn-material-outline">Open Storefront</a>
        <a href="<?= url('admin/login.php') ?>" class="btn btn-material btn-material-primary">Open Admin Dashboard</a>
      </div>
    </div>
  <?php else: ?>
    <!-- Environment Status -->
    <div class="card p-3 bg-light border-0 rounded-3 mb-4">
      <h6 class="font-weight-bold mb-2 small text-uppercase text-muted">Server Prerequisites:</h6>
      <div class="row g-2 small">
        <div class="col-6">
          <i class="fas <?= $phpVersionOk ? 'fa-check text-success' : 'fa-times text-danger' ?> me-1"></i>
          PHP 7.4+ (<?= PHP_VERSION ?>)
        </div>
        <div class="col-6">
          <i class="fas <?= $hasPdoMysql ? 'fa-check text-success' : 'fa-times text-danger' ?> me-1"></i>
          PDO MySQL Extension
        </div>
        <div class="col-6">
          <i class="fas <?= $hasZip ? 'fa-check text-success' : 'fa-times text-danger' ?> me-1"></i>
          ZipArchive Support
        </div>
        <div class="col-6">
          <i class="fas <?= $storageWritable ? 'fa-check text-success' : 'fa-times text-danger' ?> me-1"></i>
          Storage Directory Writable
        </div>
      </div>
    </div>

    <!-- MySQL Setup Form -->
    <form method="POST" action="<?= url('install.php') ?>">
      <h5 class="font-weight-bold mb-3"><i class="fas fa-database text-primary me-2"></i> MySQL Connection Parameters</h5>

      <div class="row g-3 mb-3">
        <div class="col-md-8">
          <label class="form-material-label">Database Host</label>
          <input type="text" name="db_host" class="form-control form-control-material" value="127.0.0.1" required>
        </div>
        <div class="col-md-4">
          <label class="form-material-label">Port</label>
          <input type="text" name="db_port" class="form-control form-control-material" value="3306" required>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-material-label">Database Name</label>
        <input type="text" name="db_name" class="form-control form-control-material" value="omiiz2cx_db" required>
        <small class="text-muted">Will be created automatically if it does not exist.</small>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-material-label">Database Username</label>
          <input type="text" name="db_user" class="form-control form-control-material" value="root" required>
        </div>
        <div class="col-md-6">
          <label class="form-material-label">Database Password</label>
          <input type="password" name="db_pass" class="form-control form-control-material" placeholder="Leave blank if no password">
        </div>
      </div>

      <button type="submit" name="install_mysql" value="1" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 mb-3 shadow">
        <i class="fas fa-play me-2"></i> Run 1-Click MySQL Installation
      </button>
    </form>

    <div class="text-center my-3 text-muted small">— OR —</div>

    <!-- Zero-Config SQLite Fallback Button -->
    <form method="POST" action="<?= url('install.php') ?>">
      <button type="submit" name="install_sqlite" value="1" class="btn btn-material btn-material-outline w-100 py-2">
        <i class="fas fa-feather-alt me-2 text-info"></i> Instant Zero-Config SQLite Mode (No Server Needed)
      </button>
    </form>
  <?php endif; ?>
</div>

</body>
</html>
