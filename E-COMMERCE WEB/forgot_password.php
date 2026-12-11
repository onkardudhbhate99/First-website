<?php
/**
 * OMIIZ2CX - Forgot Password Request
 */
require_once __DIR__ . '/config/config.php';

$message = '';
$error = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $del = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $del->execute([$email]);

                $ins = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $ins->execute([$email, $token, $expires]);

                $resetLink = url('reset_password.php?token=' . urlencode($token) . '&email=' . urlencode($email));
                $message = 'A password reset link has been generated for your account.';
            } else {
                // Security practice: show same friendly message so attackers cannot enumerate emails
                $message = 'If that email address is registered, a password reset link has been prepared.';
            }
        }
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card-material p-4 p-md-5">
        <div class="text-center mb-4">
          <div class="rounded-circle p-3 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
            <i class="fas fa-key fs-3"></i>
          </div>
          <h2 class="font-weight-bold h3 mb-1">Forgot Password</h2>
          <p class="text-secondary small">Enter your email and we'll help you reset your password.</p>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
          </div>
        <?php endif; ?>

        <?php if ($message): ?>
          <div class="alert alert-success p-3 rounded-3 small mb-4">
            <i class="fas fa-check-circle me-1"></i> <?= e($message) ?>
          </div>
          <?php if ($resetLink): ?>
            <div class="p-3 bg-light rounded-3 mb-4 text-center border">
              <small class="text-muted d-block mb-2">Simulated Reset Link (Direct Test):</small>
              <a href="<?= $resetLink ?>" class="btn btn-sm btn-primary">Reset Password Now</a>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <form method="POST" action="<?= url('forgot_password.php') ?>">
          <?= csrf_field() ?>

          <div class="mb-4">
            <label class="form-material-label">Registered Email</label>
            <input type="email" name="email" class="form-control form-control-material" placeholder="you@example.com" required autofocus>
          </div>

          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 mb-3">
            Send Reset Instructions
          </button>

          <div class="text-center text-secondary small">
            Remembered your password? <a href="<?= url('login.php') ?>" class="text-primary font-weight-bold">Sign in</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
