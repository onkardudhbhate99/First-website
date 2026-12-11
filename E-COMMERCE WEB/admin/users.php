<?php
/**
 * OMIIZ2CX - Admin User Management
 * View registered users, block/unblock, and view order histories
 */
require_once dirname(__DIR__) . '/config/config.php';
requireAdmin();

$adminTitle = 'User Management';
$pdo = getDB();

// Handle Block / Unblock / Role Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_user'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $targetId = (int)$_POST['user_id'];
        $act = $_POST['action_type'] ?? '';

        // Prevent self-blocking
        if ($targetId === (int)$_SESSION['user']['id']) {
            flash('danger', 'You cannot alter your own administrative account status.');
        } else {
            if ($act === 'block') {
                $upd = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                $upd->execute([$targetId]);
                flash('warning', "User #{$targetId} has been blocked.");
            } elseif ($act === 'unblock') {
                $upd = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                $upd->execute([$targetId]);
                flash('success', "User #{$targetId} has been unblocked.");
            } elseif ($act === 'change_role') {
                $newRole = in_array($_POST['role'], ['customer', 'editor', 'admin']) ? $_POST['role'] : 'customer';
                $upd = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $upd->execute([$newRole, $targetId]);
                flash('success', "User #{$targetId} role updated to {$newRole}.");
            }
        }
        header("Location: " . url('admin/users.php'));
        exit;
    }
}

// Fetch all users with order counts & total spent
$usersStmt = $pdo->query("
    SELECT u.*, COUNT(DISTINCT o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON (u.id = o.user_id OR u.email = o.customer_email) AND o.payment_status = 'completed'
    GROUP BY u.id
    ORDER BY u.id DESC
");
$users = $usersStmt->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4">
  <h4 class="font-weight-bold mb-1">Registered Users</h4>
  <p class="text-secondary small">View client accounts, change access roles, and block fraudulent users.</p>
</div>

<div class="table-card">
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>User</th>
          <th>Role</th>
          <th>Status</th>
          <th>Orders Placed</th>
          <th>Total Spent</th>
          <th>Joined</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center font-weight-bold" style="width: 38px; height: 38px;">
                  <?= strtoupper(substr($u['name'], 0, 1)) ?>
                </div>
                <div>
                  <strong class="d-block text-primary"><?= e($u['name']) ?></strong>
                  <small class="text-muted"><?= e($u['email']) ?></small>
                </div>
              </div>
            </td>
            <td>
              <span class="badge bg-light text-dark text-capitalize font-weight-bold px-2 py-1">
                <?= e($u['role']) ?>
              </span>
            </td>
            <td>
              <span class="badge-status badge-status-<?= e($u['status']) ?>">
                <?= e($u['status']) ?>
              </span>
            </td>
            <td>
              <span class="badge bg-info bg-opacity-10 text-info"><?= $u['order_count'] ?> orders</span>
            </td>
            <td class="font-weight-bold">
              <?= formatPrice($u['total_spent']) ?>
            </td>
            <td class="text-muted small">
              <?= date('M d, Y', strtotime($u['created_at'])) ?>
            </td>
            <td class="text-end">
              <div class="d-flex gap-2 justify-content-end">
                <!-- Block / Unblock form -->
                <?php if ($u['id'] !== (int)$_SESSION['user']['id']): ?>
                  <form method="POST" action="<?= url('admin/users.php') ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_user" value="1">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <?php if ($u['status'] === 'active'): ?>
                      <input type="hidden" name="action_type" value="block">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Block User" onclick="return confirm('Block this user?');">
                        <i class="fas fa-ban"></i>
                      </button>
                    <?php else: ?>
                      <input type="hidden" name="action_type" value="unblock">
                      <button type="submit" class="btn btn-sm btn-outline-success" title="Unblock User">
                        <i class="fas fa-check"></i>
                      </button>
                    <?php endif; ?>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
