<?php
/**
 * OMIIZ2CX - Admin Secure Authentication
 */
require_once dirname(__DIR__) . '/config/config.php';

if (isEditor()) {
    header("Location: " . url('admin/index.php'));
    exit;
}

$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh.';
    } else {
        $emailVal = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($emailVal) || empty($password)) {
            $error = 'Please enter both your email address and password.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$emailVal]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if (!in_array($user['role'], ['admin', 'editor'])) {
                    $error = 'Access denied. You do not have staff administrator privileges.';
                } elseif ($user['status'] === 'blocked') {
                    $error = 'Your account has been deactivated.';
                } else {
                    $_SESSION['user'] = [
                        'id' => (int)$user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'avatar' => $user['avatar']
                    ];

                    flash('success', 'Welcome to Admin Dashboard, ' . $user['name'] . '!');
                    header("Location: " . url('admin/index.php'));
                    exit;
                }
            } else {
                $error = 'Invalid administrative credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Portal Sign In — OMIIZ2CX</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/logo.svg') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body style="background: radial-gradient(circle at 50% 20%, rgba(79, 70, 229, 0.15) 0%, #090d16 80%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem;">

<div class="card-material p-4 p-md-5" style="max-width: 440px; width: 100%; background: #0f172a; border-color: #1e293b; color: #f8fafc;">
  <div class="text-center mb-4">
    <img src="<?= url(getSetting('logo_url', 'assets/images/logo.svg')) ?>" alt="OMIIZ2CX" style="height: 42px;" class="mb-3">
    <h3 class="font-weight-bold mb-1">Admin Portal</h3>
    <p class="text-muted small">Super Admin &amp; Staff Access</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger p-3 rounded-3 small mb-4">
      <i class="fas fa-exclamation-triangle me-1"></i> <?= e($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= url('admin/login.php') ?>">
    <?= csrf_field() ?>

    <div class="mb-3">
      <label class="form-material-label text-light">Admin Email</label>
      <input type="email" name="email" id="adminEmail" class="form-control form-control-material bg-dark text-white border-secondary" value="<?= e($emailVal) ?>" placeholder="admin@omiiz2cx.com" required autofocus>
    </div>

    <div class="mb-4">
      <label class="form-material-label text-light">Password</label>
      <input type="password" name="password" id="adminPass" class="form-control form-control-material bg-dark text-white border-secondary" placeholder="••••••••" required>
    </div>

    <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 mb-3">
      <i class="fas fa-shield-alt me-2"></i> Sign In to Dashboard
    </button>

    <div class="p-3 rounded-3 mb-3 text-center" style="background: #1e293b; border: 1px solid #334155;">
      <small class="text-muted d-block mb-1">Pre-configured Admin Accounts:</small>
      <div class="d-flex gap-2 justify-content-center">
        <button type="button" class="btn btn-sm btn-outline-info" onclick="fillAdmin('admin@omiiz2cx.com', 'Admin@12345')">Super Admin</button>
        <button type="button" class="btn btn-sm btn-outline-warning" onclick="fillAdmin('editor@omiiz2cx.com', 'Editor@12345')">Editor</button>
      </div>
    </div>

    <div class="text-center">
      <a href="<?= url() ?>" class="text-muted small"><i class="fas fa-arrow-left me-1"></i> Return to Public Storefront</a>
    </div>
  </form>
</div>

<script>
function fillAdmin(email, pass) {
  document.getElementById('adminEmail').value = email;
  document.getElementById('adminPass').value = pass;
}
</script>

</body>
</html>
