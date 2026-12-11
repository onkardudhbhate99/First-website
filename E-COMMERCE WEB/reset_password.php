<?php
/**
 * OMIIZ2CX - Reset Password Action
 */
require_once __DIR__ . '/config/config.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$error = '';
$success = false;

$pdo = getDB();

if (empty($token) || empty($email)) {
    flash('danger', 'Invalid or missing password reset parameters.');
    header("Location: " . url('login.php'));
    exit;
}

// Verify token
$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? LIMIT 1");
$stmt->execute([$email, $token]);
$resetRecord = $stmt->fetch();

if (!$resetRecord || strtotime($resetRecord['expires_at']) < time()) {
    $error = 'This password reset link is invalid or has expired. Please request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $newPass = trim($_POST['password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $upd->execute([$hash, $email]);

            // Clear token
            $del = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $del->execute([$email]);

            $success = true;
            flash('success', 'Your password has been reset successfully! Please log in.');
            header("Location: " . url('login.php'));
            exit;
        }
    }
}

$pageTitle = 'Choose New Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card-material p-4 p-md-5">
        <div class="text-center mb-4">
          <div class="rounded-circle p-3 d-inline-flex mb-3" style="background: var(--color-primary-light); color: var(--color-primary);">
            <i class="fas fa-unlock-alt fs-3"></i>
          </div>
          <h2 class="font-weight-bold h3 mb-1">Set New Password</h2>
          <p class="text-secondary small">Enter your new secure password below for <strong><?= e($email) ?></strong>.</p>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> <?= e($error) ?>
          </div>
          <div class="text-center">
            <a href="<?= url('forgot_password.php') ?>" class="btn btn-outline-primary btn-sm">Request New Link</a>
          </div>
        <?php else: ?>
          <form method="POST" action="<?= url('reset_password.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <input type="hidden" name="email" value="<?= e($email) ?>">

            <div class="mb-3">
              <label class="form-material-label">New Password</label>
              <input type="password" name="password" class="form-control form-control-material" placeholder="At least 6 characters" minlength="6" required autofocus>
            </div>

            <div class="mb-4">
              <label class="form-material-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control form-control-material" placeholder="Repeat your new password" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3">
              Update Password
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
