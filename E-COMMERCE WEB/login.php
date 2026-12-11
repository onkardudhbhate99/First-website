<?php
/**
 * OMIIZ2CX - Customer Login
 */
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    header("Location: " . url('profile.php'));
    exit;
}

$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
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
                if ($user['status'] === 'blocked') {
                    $error = 'Your account has been deactivated. Please contact support.';
                } else {
                    // Set Session
                    $_SESSION['user'] = [
                        'id' => (int)$user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'avatar' => $user['avatar']
                    ];

                    flash('success', 'Welcome back, ' . $user['name'] . '!');
                    $redirect = $_SESSION['redirect_after_login'] ?? url('profile.php');
                    unset($_SESSION['redirect_after_login']);
                    header("Location: " . $redirect);
                    exit;
                }
            } else {
                $error = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle = 'Sign In to Your Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card-material p-4 p-md-5">
        <div class="text-center mb-4">
          <div class="rounded-circle p-3 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
            <i class="fas fa-lock fs-3"></i>
          </div>
          <h2 class="font-weight-bold h3 mb-1">Welcome Back</h2>
          <p class="text-secondary small">Sign in to access your digital downloads and orders.</p>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('login.php') ?>">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-material-label">Email Address</label>
            <input type="email" name="email" id="loginEmail" class="form-control form-control-material" value="<?= e($emailVal) ?>" placeholder="you@example.com" required autofocus>
          </div>

          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-material-label mb-0">Password</label>
              <a href="<?= url('forgot_password.php') ?>" class="small text-primary">Forgot password?</a>
            </div>
            <input type="password" name="password" id="loginPass" class="form-control form-control-material" placeholder="••••••••" required>
          </div>

          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 mb-3">
            Sign In to Account
          </button>

          <!-- Quick Fill Demo Credentials -->
          <div class="p-3 bg-light rounded-3 mb-3 text-center border" style="border-color: var(--border-subtle) !important;">
            <small class="text-muted d-block mb-1">Demo Customer Credentials:</small>
            <code class="d-block small mb-2">user@omiiz2cx.com / User@12345</code>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="fillDemoCustomer()">
              Auto-Fill Customer
            </button>
          </div>

          <div class="text-center text-secondary small">
            Don't have an account yet? <a href="<?= url('signup.php') ?>" class="font-weight-bold text-primary">Create one free</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function fillDemoCustomer() {
  document.getElementById('loginEmail').value = 'user@omiiz2cx.com';
  document.getElementById('loginPass').value = 'User@12345';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
