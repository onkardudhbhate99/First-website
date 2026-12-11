<?php
/**
 * OMIIZ2CX - Admin FAQ Management
 */
require_once dirname(__DIR__) . '/config/config.php';

$adminTitle = 'FAQ Management';
$pdo = getDB();

// Handle Add FAQ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_faq'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $question = trim($_POST['question'] ?? '');
        $answer = trim($_POST['answer'] ?? '');
        $category = trim($_POST['category'] ?? 'General');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (!empty($question) && !empty($answer)) {
            $ins = $pdo->prepare("INSERT INTO faqs (question, answer, category, sort_order, status, created_at) VALUES (?, ?, ?, ?, 'active', NOW())");
            $ins->execute([$question, $answer, $category, $sortOrder]);
            flash('success', 'FAQ question created.');
        }
        header("Location: " . url('admin/faqs.php'));
        exit;
    }
}

// Handle Delete FAQ
if (isset($_GET['delete_id']) && verify_csrf($_GET['csrf'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $del = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
    $del->execute([$delId]);
    flash('success', 'FAQ deleted.');
    header("Location: " . url('admin/faqs.php'));
    exit;
}

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY category ASC, sort_order ASC")->fetchAll();

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <div>
    <h4 class="font-weight-bold mb-1">Frequently Asked Questions</h4>
    <p class="text-secondary small">Add and update questions for the public knowledge base and landing page.</p>
  </div>
  <button type="button" class="btn btn-material btn-material-primary" data-mdb-toggle="modal" data-mdb-target="#addFaqModal">
    <i class="fas fa-plus me-1"></i> Add FAQ
  </button>
</div>

<div class="table-card">
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Category</th>
          <th>Question</th>
          <th>Answer Summary</th>
          <th>Order</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($faqs as $f): ?>
          <tr>
            <td>
              <span class="badge bg-primary bg-opacity-10 text-primary font-weight-bold px-2 py-1"><?= e($f['category']) ?></span>
            </td>
            <td>
              <strong class="d-block text-primary"><?= e($f['question']) ?></strong>
            </td>
            <td>
              <span class="text-muted small text-truncate d-inline-block" style="max-width: 320px;"><?= e($f['answer']) ?></span>
            </td>
            <td>
              <?= $f['sort_order'] ?>
            </td>
            <td class="text-end">
              <a href="<?= url('admin/faqs.php?delete_id=' . $f['id'] . '&csrf=' . csrf_token()) ?>" onclick="return confirm('Delete this FAQ entry?');" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash-alt"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add FAQ Modal -->
<div class="modal fade" id="addFaqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-xl rounded-4">
      <div class="modal-header border-bottom">
        <h5 class="modal-title font-weight-bold">Add FAQ Entry</h5>
        <button type="button" class="btn-close" data-mdb-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="<?= url('admin/faqs.php') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="add_faq" value="1">

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-material-label">Question <span class="text-danger">*</span></label>
            <input type="text" name="question" class="form-control form-control-material" placeholder="e.g. Can I use these assets in client websites?" required>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-8">
              <label class="form-material-label">Category</label>
              <select name="category" class="form-select form-control-material">
                <option value="General" selected>General</option>
                <option value="Licenses">Licenses &amp; Commercial</option>
                <option value="Downloads">Downloads &amp; Files</option>
                <option value="Payments">Payments &amp; Refunds</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-material-label">Sort Order</label>
              <input type="number" name="sort_order" class="form-control form-control-material" value="0">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-material-label">Answer <span class="text-danger">*</span></label>
            <textarea name="answer" rows="4" class="form-control form-control-material" placeholder="Provide a detailed, clear explanation..." required></textarea>
          </div>
        </div>

        <div class="modal-footer border-top">
          <button type="button" class="btn btn-material btn-material-outline" data-mdb-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-material btn-material-primary px-4">Save Question</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
