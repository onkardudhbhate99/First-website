<?php
/**
 * OMIIZ2CX - FAQ & Knowledge Base Page
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDB();
$stmt = $pdo->query("SELECT * FROM faqs WHERE status = 'active' ORDER BY category ASC, sort_order ASC");
$faqs = $stmt->fetchAll();

// Group by category
$groupedFaqs = [];
foreach ($faqs as $faq) {
    $cat = $faq['category'] ?: 'General';
    $groupedFaqs[$cat][] = $faq;
}

$pageTitle = 'Frequently Asked Questions & Licensing';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-5">
  <div class="text-center max-w-700 mx-auto mb-5">
    <div class="hero-pill mb-2">
      <i class="fas fa-question-circle me-1"></i> Knowledge Base &amp; FAQ
    </div>
    <h1 class="display-6 font-weight-bold mb-3">Frequently Asked Questions</h1>
    <p class="text-secondary">
      Everything you need to know about licensing, downloads, updates, and checkout security.
    </p>
  </div>

  <div class="row justify-content-center">
    <div class="col-lg-9">
      <?php foreach ($groupedFaqs as $category => $items): ?>
        <div class="mb-5" id="<?= strtolower(preg_replace('/[^a-z0-9]/', '', $category)) ?>">
          <h3 class="font-weight-bold mb-3 d-flex align-items-center gap-2">
            <span class="badge bg-primary rounded-circle p-2" style="font-size: 0.6rem;">&nbsp;</span>
            <?= e($category) ?>
          </h3>

          <div class="accordion accordion-flush" id="faq_group_<?= md5($category) ?>">
            <?php foreach ($items as $idx => $faq): ?>
              <div class="accordion-item card-material mb-3 border-0 rounded-4 overflow-hidden">
                <h2 class="accordion-header" id="heading_<?= $faq['id'] ?>">
                  <button class="accordion-button collapsed font-weight-bold" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse_<?= $faq['id'] ?>" style="background: transparent; color: var(--text-primary);">
                    <i class="fas fa-chevron-right text-primary me-3 small"></i> <?= e($faq['question']) ?>
                  </button>
                </h2>
                <div id="collapse_<?= $faq['id'] ?>" class="accordion-collapse collapse" data-mdb-parent="#faq_group_<?= md5($category) ?>">
                  <div class="accordion-body text-secondary pt-0" style="font-size: 0.98rem; line-height: 1.7;">
                    <?= nl2br(e($faq['answer'])) ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Support CTA footer inside FAQ -->
      <div class="card-material p-4 text-center mt-5" style="background: var(--color-primary-light);">
        <h4 class="font-weight-bold text-primary mb-2">Still have questions?</h4>
        <p class="text-secondary small mb-3">Can't find the answer you're looking for? Reach out to our technical support team.</p>
        <a href="<?= url('support.php') ?>" class="btn btn-material btn-material-primary px-4">
          <i class="fas fa-headset me-2"></i> Contact Customer Support
        </a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
