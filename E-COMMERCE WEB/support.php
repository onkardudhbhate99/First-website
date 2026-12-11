<?php
/**
 * OMIIZ2CX - Customer Support & Ticket System
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDB();
$currentUser = currentUser();
$successMsg = '';
$errorMsg = '';

// Handle New Ticket Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Session expired. Please retry.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $priority = trim($_POST['priority'] ?? 'medium');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $errorMsg = 'Please complete all required fields.';
        } else {
            $ticketNumber = 'TCK-' . rand(1000, 9999);
            $userId = $currentUser['id'] ?? null;

            $ins = $pdo->prepare("
                INSERT INTO support_tickets (ticket_number, user_id, name, email, subject, message, priority, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'open', NOW())
            ");
            $ins->execute([$ticketNumber, $userId, $name, $email, $subject, $message, $priority]);

            $successMsg = "Support ticket #{$ticketNumber} has been created! Our support engineers will respond promptly.";
        }
    }
}

// Handle Ticket Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Session expired. Please retry.';
    } else {
        $ticketId = (int)$_POST['ticket_id'];
        $replyText = trim($_POST['reply_message'] ?? '');

        if (!empty($replyText)) {
            $rep = $pdo->prepare("INSERT INTO support_replies (ticket_id, user_id, message, is_admin, created_at) VALUES (?, ?, ?, 0, NOW())");
            $rep->execute([$ticketId, $currentUser['id'] ?? null, $replyText]);

            $upd = $pdo->prepare("UPDATE support_tickets SET status = 'open', updated_at = NOW() WHERE id = ?");
            $upd->execute([$ticketId]);

            $successMsg = 'Reply sent successfully!';
        }
    }
}

// Fetch user tickets if logged in
$userTickets = [];
$ticketReplies = [];
if ($currentUser) {
    $tStmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? OR email = ? ORDER BY id DESC");
    $tStmt->execute([$currentUser['id'], $currentUser['email']]);
    $userTickets = $tStmt->fetchAll();

    if (!empty($userTickets)) {
        $tIds = array_column($userTickets, 'id');
        $inC = implode(',', array_fill(0, count($tIds), '?'));
        $rStmt = $pdo->prepare("SELECT * FROM support_replies WHERE ticket_id IN ($inC) ORDER BY id ASC");
        $rStmt->execute($tIds);
        while ($r = $rStmt->fetch()) {
            $ticketReplies[$r['ticket_id']][] = $r;
        }
    }
}

$pageTitle = 'Help & Support Center';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
  <div class="mb-4">
    <h1 class="h3 font-weight-bold mb-1">Customer Support Center</h1>
    <p class="text-secondary small">Have a question about a digital product, license, or billing? We're here to help.</p>
  </div>

  <?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show p-3 rounded-4 mb-4" role="alert">
      <i class="fas fa-check-circle me-2"></i> <?= e($successMsg) ?>
      <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show p-3 rounded-4 mb-4" role="alert">
      <i class="fas fa-exclamation-circle me-2"></i> <?= e($errorMsg) ?>
      <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Contact / New Ticket Form -->
    <div class="col-lg-6">
      <div class="card-material p-4 p-md-5 h-100">
        <h4 class="font-weight-bold mb-3"><i class="fas fa-paper-plane text-primary me-2"></i> Open a Support Ticket</h4>
        <p class="text-secondary small mb-4">Submit your query directly to our developer &amp; license assistance team.</p>

        <form method="POST" action="<?= url('support.php') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="submit_ticket" value="1">

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-material-label">Your Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control form-control-material" value="<?= e($currentUser['name'] ?? '') ?>" required placeholder="Alex Johnson">
            </div>
            <div class="col-md-6">
              <label class="form-material-label">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control form-control-material" value="<?= e($currentUser['email'] ?? '') ?>" required placeholder="alex@example.com">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-material-label">Subject <span class="text-danger">*</span></label>
              <input type="text" name="subject" class="form-control form-control-material" placeholder="e.g. Question about Figma Auto-layout" required>
            </div>
            <div class="col-md-4">
              <label class="form-material-label">Priority</label>
              <select name="priority" class="form-select form-control-material">
                <option value="low">Low</option>
                <option value="medium" selected>Normal</option>
                <option value="high">High</option>
              </select>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-material-label">Message Details <span class="text-danger">*</span></label>
            <textarea name="message" rows="5" class="form-control form-control-material" placeholder="Describe your question or issue in detail..." required></textarea>
          </div>

          <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3">
            <i class="fas fa-paper-plane me-2"></i> Submit Support Request
          </button>
        </form>
      </div>
    </div>

    <!-- Active Tickets or FAQs shortcut -->
    <div class="col-lg-6">
      <?php if (!empty($userTickets)): ?>
        <div class="card-material p-4 h-100">
          <h4 class="font-weight-bold mb-3"><i class="fas fa-ticket-alt text-primary me-2"></i> Your Recent Support Tickets</h4>
          
          <div class="accordion accordion-flush" id="ticketAccordion">
            <?php foreach ($userTickets as $t): ?>
              <div class="accordion-item card-material mb-3 border-0 rounded-4 overflow-hidden">
                <h2 class="accordion-header" id="headingT<?= $t['id'] ?>">
                  <button class="accordion-button collapsed font-weight-bold d-flex justify-content-between align-items-center" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapseT<?= $t['id'] ?>" style="background: transparent; color: var(--text-primary);">
                    <div>
                      <span class="badge bg-primary me-2">#<?= e($t['ticket_number']) ?></span>
                      <?= e($t['subject']) ?>
                    </div>
                    <span class="badge badge-status badge-status-<?= e($t['status']) ?> ms-auto me-3">
                      <?= e($t['status']) ?>
                    </span>
                  </button>
                </h2>
                <div id="collapseT<?= $t['id'] ?>" class="accordion-collapse collapse" data-mdb-parent="#ticketAccordion">
                  <div class="accordion-body text-secondary pt-0">
                    <p class="mb-3 small bg-light p-3 rounded-3"><?= nl2br(e($t['message'])) ?></p>

                    <!-- Replies thread -->
                    <?php if (!empty($ticketReplies[$t['id']])): ?>
                      <h6 class="font-weight-bold small text-uppercase text-muted mb-2">Conversation History</h6>
                      <div class="d-flex flex-column gap-2 mb-3">
                        <?php foreach ($ticketReplies[$t['id']] as $rep): ?>
                          <div class="p-3 rounded-3 <?= $rep['is_admin'] ? 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25' : 'bg-light' ?>">
                            <div class="d-flex justify-content-between small mb-1">
                              <strong><?= $rep['is_admin'] ? 'Support Team' : 'You' ?></strong>
                              <span class="text-muted"><?= date('M d, H:i', strtotime($rep['created_at'])) ?></span>
                            </div>
                            <div class="small"><?= nl2br(e($rep['message'])) ?></div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>

                    <!-- Reply input -->
                    <form method="POST" action="<?= url('support.php') ?>" class="mt-3">
                      <?= csrf_field() ?>
                      <input type="hidden" name="reply_ticket" value="1">
                      <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                      <div class="input-group">
                        <input type="text" name="reply_message" class="form-control form-control-material" placeholder="Type a reply..." required>
                        <button type="submit" class="btn btn-material btn-material-primary">Reply</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="card-material p-4 p-md-5 h-100 d-flex flex-column justify-content-center">
          <div class="text-center">
            <div class="rounded-circle bg-info bg-opacity-10 text-info p-3 d-inline-flex mb-3">
              <i class="fas fa-question-circle fs-2"></i>
            </div>
            <h4 class="font-weight-bold mb-2">Looking for Quick Answers?</h4>
            <p class="text-secondary small mb-4">
              Explore our comprehensive FAQ section covering commercial licenses, download tokens, refund policies, and supported payment methods.
            </p>
            <a href="<?= url('faq.php') ?>" class="btn btn-material btn-material-outline mb-4">
              Browse Frequently Asked Questions
            </a>
          </div>

          <div class="border-top pt-4 mt-auto">
            <h6 class="font-weight-bold small text-uppercase text-muted mb-2">Direct Contact</h6>
            <div class="d-flex align-items-center gap-3 text-secondary small">
              <i class="fas fa-envelope text-primary fs-5"></i>
              <span>Email: <strong><?= e(getSetting('support_email', 'support@omiiz2cx.com')) ?></strong></span>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
