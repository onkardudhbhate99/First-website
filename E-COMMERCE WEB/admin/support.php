<?php
/**
 * OMIIZ2CX - Admin Support Tickets Management
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'Support Management';
$pdo = getDB();

// Handle Admin Reply / Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_reply'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $ticketId = (int)$_POST['ticket_id'];
        $replyMsg = trim($_POST['reply_message'] ?? '');
        $newStatus = trim($_POST['status'] ?? 'answered');

        if (!empty($replyMsg)) {
            $ins = $pdo->prepare("INSERT INTO support_replies (ticket_id, user_id, message, is_admin, created_at) VALUES (?, ?, ?, 1, NOW())");
            $ins->execute([$ticketId, (int)$_SESSION['user']['id'], $replyMsg]);
        }

        $upd = $pdo->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
        $upd->execute([$newStatus, $ticketId]);

        flash('success', 'Ticket updated and response saved.');
        header("Location: " . url('admin/support.php'));
        exit;
    }
}

// Fetch all support tickets
$tickets = $pdo->query("SELECT * FROM support_tickets ORDER BY id DESC")->fetchAll();

// Fetch replies for all tickets
$replies = [];
if (!empty($tickets)) {
    $tIds = array_column($tickets, 'id');
    $inC = implode(',', array_fill(0, count($tIds), '?'));
    $rStmt = $pdo->prepare("SELECT * FROM support_replies WHERE ticket_id IN ($inC) ORDER BY id ASC");
    $rStmt->execute($tIds);
    while ($row = $rStmt->fetch()) {
        $replies[$row['ticket_id']][] = $row;
    }
}

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4">
  <h4 class="font-weight-bold mb-1">Customer Support Inquiries</h4>
  <p class="text-secondary small">Respond to client questions, technical issues, and license support tickets.</p>
</div>

<div class="d-flex flex-column gap-3">
  <?php if (empty($tickets)): ?>
    <div class="card-material p-5 text-center text-muted">
      No customer support tickets submitted yet.
    </div>
  <?php else: ?>
    <?php foreach ($tickets as $t): ?>
      <div class="card-material overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: var(--bg-surface-elevated); border-color: var(--border-color) !important;">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary rounded-pill">#<?= e($t['ticket_number']) ?></span>
            <h5 class="font-weight-bold mb-0 fs-6"><?= e($t['subject']) ?></h5>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-secondary text-uppercase"><?= e($t['priority']) ?> priority</span>
            <span class="badge badge-status badge-status-<?= e($t['status']) ?>"><?= e($t['status']) ?></span>
          </div>
        </div>

        <div class="p-3 p-md-4">
          <div class="d-flex align-items-center justify-content-between mb-3 small text-muted">
            <div>From: <strong><?= e($t['name']) ?></strong> (<?= e($t['email']) ?>)</div>
            <div>Submitted: <?= date('M d, Y h:i A', strtotime($t['created_at'])) ?></div>
          </div>

          <div class="p-3 rounded-3 bg-light text-secondary small mb-3 border">
            <?= nl2br(e($t['message'])) ?>
          </div>

          <!-- Conversation replies -->
          <?php if (!empty($replies[$t['id']])): ?>
            <h6 class="small font-weight-bold text-uppercase text-muted mb-2">Replies:</h6>
            <div class="d-flex flex-column gap-2 mb-3">
              <?php foreach ($replies[$t['id']] as $r): ?>
                <div class="p-3 rounded-3 <?= $r['is_admin'] ? 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25' : 'bg-light text-secondary border' ?>">
                  <div class="d-flex justify-content-between small mb-1">
                    <strong><?= $r['is_admin'] ? '<i class="fas fa-shield-alt me-1"></i> Admin Staff Response' : 'Customer Reply' ?></strong>
                    <span class="text-muted"><?= date('M d, H:i', strtotime($r['created_at'])) ?></span>
                  </div>
                  <div class="small"><?= nl2br(e($r['message'])) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Admin Response Form -->
          <form method="POST" action="<?= url('admin/support.php') ?>" class="border-top pt-3" style="border-color: var(--border-subtle) !important;">
            <?= csrf_field() ?>
            <input type="hidden" name="admin_reply" value="1">
            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">

            <div class="row g-2 align-items-center">
              <div class="col-md-7">
                <input type="text" name="reply_message" class="form-control form-control-sm form-control-material" placeholder="Type official response..." required>
              </div>
              <div class="col-md-3">
                <select name="status" class="form-select form-select-sm form-control-material">
                  <option value="answered" selected>Mark as Answered</option>
                  <option value="closed">Mark as Closed</option>
                  <option value="open">Keep Open</option>
                </select>
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Send Reply</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
