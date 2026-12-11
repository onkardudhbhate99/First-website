<?php
/**
 * OMIIZ2CX - User Profile & Account Settings
 */
require_once __DIR__ . '/config/config.php';
requireLogin();

$pdo = getDB();
$userId = (int)$_SESSION['user']['id'];

// Fetch fresh user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: " . url('logout.php'));
    exit;
}

$profileSuccess = '';
$profileError = '';
$passwordSuccess = '';
$passwordError = '';

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $profileError = 'Session expired. Please retry.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileError = 'Please provide a valid name and email address.';
        } else {
            // Check email uniqueness if changed
            if ($email !== $user['email']) {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $check->execute([$email, $userId]);
                if ($check->fetch()) {
                    $profileError = 'That email is already in use by another account.';
                }
            }

            if (!$profileError) {
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $upd->execute([$name, $email, $userId]);

                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                $user['name'] = $name;
                $user['email'] = $email;
                $profileSuccess = 'Your profile details have been updated successfully!';
            }
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $passwordError = 'Session expired. Please retry.';
    } else {
        $currentPass = trim($_POST['current_password'] ?? '');
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPass, $user['password'])) {
            $passwordError = 'Your current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $passwordError = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $passwordError = 'New passwords do not match.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->execute([$hash, $userId]);
            $passwordSuccess = 'Password changed successfully!';
        }
    }
}

// Fetch user stats (Order count, downloads)
$orderCountStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? OR customer_email = ?");
$orderCountStmt->execute([$userId, $user['email']]);
$totalOrders = (int)$orderCountStmt->fetchColumn();

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="mb-4">
    <h1 class="h3 font-weight-bold mb-1">Account Settings</h1>
    <p class="text-secondary small">Manage your personal profile, security credentials, and view account activity.</p>
  </div>

  <div class="row g-4">
    <!-- Left Navigation / User Card -->
    <div class="col-lg-4">
      <div class="card-material p-4 text-center mb-4">
        <div class="rounded-circle bg-primary bg-opacity-10 text-primary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
          <i class="fas fa-user fs-1"></i>
        </div>
        <h4 class="font-weight-bold mb-1"><?= e($user['name']) ?></h4>
        <span class="badge bg-light text-secondary rounded-pill mb-3"><?= e($user['email']) ?></span>

        <div class="d-flex justify-content-around py-3 border-top border-bottom" style="border-color: var(--border-subtle) !important;">
          <div>
            <strong class="fs-4 text-primary d-block"><?= $totalOrders ?></strong>
            <small class="text-muted">Purchases</small>
          </div>
          <div>
            <strong class="fs-4 text-success d-block text-capitalize"><?= e($user['role']) ?></strong>
            <small class="text-muted">Account Tier</small>
          </div>
        </div>

        <div class="d-grid gap-2 mt-4">
          <a href="<?= url('orders.php') ?>" class="btn btn-material btn-material-primary">
            <i class="fas fa-cloud-download-alt me-2"></i> View My Downloads
          </a>
          <a href="<?= url('support.php') ?>" class="btn btn-material btn-material-outline">
            <i class="fas fa-headset me-2"></i> Support Tickets
          </a>
          <?php if (isEditor()): ?>
            <a href="<?= url('admin/') ?>" class="btn btn-material btn-material-outline text-primary">
              <i class="fas fa-gauge me-2"></i> Open Admin Panel
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right Column: Settings Forms -->
    <div class="col-lg-8">
      <!-- 1. Profile Information -->
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-user-edit text-primary me-2"></i> Personal Information</h5>

        <?php if ($profileSuccess): ?>
          <div class="alert alert-success p-3 rounded-3 small mb-3"><?= e($profileSuccess) ?></div>
        <?php endif; ?>
        <?php if ($profileError): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-3"><?= e($profileError) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= url('profile.php') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="update_profile" value="1">

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-material-label">Full Name</label>
              <input type="text" name="name" class="form-control form-control-material" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Email Address</label>
              <input type="email" name="email" class="form-control form-control-material" value="<?= e($user['email']) ?>" required>
            </div>
          </div>

          <div class="text-end">
            <button type="submit" class="btn btn-material btn-material-primary px-4">Save Changes</button>
          </div>
        </form>
      </div>

      <!-- 2. Security & Password Change -->
      <div class="card-material p-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-shield-alt text-primary me-2"></i> Change Password</h5>

        <?php if ($passwordSuccess): ?>
          <div class="alert alert-success p-3 rounded-3 small mb-3"><?= e($passwordSuccess) ?></div>
        <?php endif; ?>
        <?php if ($passwordError): ?>
          <div class="alert alert-danger p-3 rounded-3 small mb-3"><?= e($passwordError) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= url('profile.php') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="change_password" value="1">

          <div class="mb-3">
            <label class="form-material-label">Current Password</label>
            <input type="password" name="current_password" class="form-control form-control-material" placeholder="Enter current password" required>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-material-label">New Password</label>
              <input type="password" name="new_password" class="form-control form-control-material" placeholder="Minimum 6 characters" minlength="6" required>
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control form-control-material" placeholder="Repeat new password" minlength="6" required>
            </div>
          </div>

          <div class="text-end">
            <button type="submit" class="btn btn-material btn-material-primary px-4">Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
