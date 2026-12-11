<?php
/**
 * OMIIZ2CX - Customer Registration
 */
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    header("Location: " . url('profile.php'));
    exit;
}

$error = '';
$nameVal = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $nameVal = trim($_POST['name'] ?? '');
        $emailVal = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if (empty($nameVal) || empty($emailVal) || empty($password)) {
            $error = 'Please fill out all required fields.';
        } elseif (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPass) {
            $error = 'Passwords do not match.';
        } else {
            $pdo = getDB();
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $checkStmt->execute([$emailVal]);
            if ($checkStmt->fetch()) {
                $error = 'An account with this email address already exists. Please sign in.';
            } else {
                // Create user
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, status, created_at)
                    VALUES (?, ?, ?, 'customer', 'active', NOW())
                ");
                $ins->execute([$nameVal, $emailVal, $hash]);
                $newId = $pdo->lastInsertId();

                // Auto login
                $_SESSION['user'] = [
                    'id' => (int)$newId,
                    'name' => $nameVal,
                    'email' => $emailVal,
                    'role' => 'customer',
                    'avatar' => null
                ];

                flash('success', 'Account created successfully! Welcome to OMIIZ2CX.');
                header("Location: " . (getCartCount() > 0 ? url('cart.php') : url('profile.php')));
                exit;
            }
        }
    }
}

$pageTitle = 'Create an Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card-material p-4 p-md-5">
        <div class="text-center mb-4">
          <div class="rounded-circle p-3 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
            <i class="fas fa-user-plus fs-3"></i>
          </div>
          <h2 class="font-weight-bold h3 mb-1">Create an Account</h2>
          <p class="text-secondary small">Access premium digital products, licenses, and instant updates.</p>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('signup.php') ?>">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-material-label">Full Name</label>
            <input type="text" name="name" class="form-control form-control-material" value="<?= e($nameVal) ?>" placeholder="e.g. Alex Johnson" required autofocus>
          </div>

          <div class="mb-3">
            <label class="form-material-label">Email Address</label>
            <input type="email" name="email" class="form-control form-control-material" value="<?= e($emailVal) ?>" placeholder="you@example.com" required>
          </div>

          <div class="mb-3">
            <label class="form-material-label">Password</label>
            <input type="password" name="password" class="form-control form-control-material" placeholder="Minimum 6 characters" minlength="6" required>
          </div>

          <div class="mb-4">
            <label class="form-material-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control form-control-material" placeholder="Repeat your password" minlength="6" required>
          </div>

          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 mb-3">
            Create Free Account
          </button>

          <div class="text-center text-secondary small">
            Already have an account? <a href="<?= url('login.php') ?>" class="font-weight-bold text-primary">Sign in</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
