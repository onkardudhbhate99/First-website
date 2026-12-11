<?php
/**
 * OMIIZ2CX - Landing Page
 * Hero, Categories, Featured Products, Testimonials, FAQ & CTA
 */
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Buy Premium Digital Products, UI Kits & Source Code';
$pdo = getDB();

// Fetch Categories with product counts
$catStmt = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.id ASC
");
$categories = $catStmt->fetchAll();

// Fetch Featured Products
$featStmt = $pdo->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' AND p.featured = 1 
    ORDER BY p.sales_count DESC 
    LIMIT 6
");
$featuredProducts = $featStmt->fetchAll();

// Fetch top FAQs for landing preview
$faqStmt = $pdo->query("SELECT * FROM faqs WHERE status = 'active' ORDER BY sort_order ASC LIMIT 4");
$faqs = $faqStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- ==========================================
     HERO SECTION
     ========================================== -->
<section class="hero-section">
  <div class="container-xl">
    <div class="row align-items-center g-5">
      <div class="col-lg-7 text-center text-lg-start">
        <div class="hero-pill">
          <i class="fas fa-sparkles me-2"></i> Next-Gen Developer &amp; Creator Assets
        </div>
        <h1 class="hero-title">
          Build Faster With <span class="hero-gradient-text">World-Class</span> Digital Products.
        </h1>
        <p class="hero-subtitle mx-auto mx-lg-0">
          Supercharge your development with production-ready Admin Dashboards, React Native Apps, SaaS Landing Pages, and 3D Icon Kits. Fully responsive, clean code, and instant downloads.
        </p>

        <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
          <a href="<?= url('products.php') ?>" class="btn-material btn-material-primary btn-touch-lg px-4 py-3">
            <i class="fas fa-compass"></i> Explore Products
          </a>
          <a href="<?= url('products.php?featured=1') ?>" class="btn-material btn-material-outline btn-touch-lg px-4 py-3">
            <i class="fas fa-fire text-warning"></i> Trending Kits
          </a>
        </div>

        <!-- Metric stats -->
        <div class="hero-stats-box justify-content-center justify-content-lg-start">
          <div class="hero-stat-item">
            <h4>12,400+</h4>
            <p>Happy Customers</p>
          </div>
          <div class="hero-stat-item">
            <h4>100%</h4>
            <p>Verified Source Code</p>
          </div>
          <div class="hero-stat-item">
            <h4>24/7</h4>
            <p>Instant Delivery</p>
          </div>
        </div>
      </div>

      <div class="col-lg-5 text-center">
        <div class="position-relative">
          <img src="<?= url('assets/images/products/nexus-admin.svg') ?>" alt="Nexus Dashboard" class="img-fluid rounded-4 shadow-xl" style="transform: perspective(1000px) rotateY(-8deg) rotateX(4deg); transition: transform 0.5s ease;">
          <div class="card-material position-absolute bottom-0 start-0 p-3 shadow-lg d-none d-md-flex align-items-center gap-3" style="transform: translateY(30px) translateX(-20px); border-radius: 16px;">
            <div class="rounded-circle bg-success bg-opacity-10 text-success p-3">
              <i class="fas fa-shield-alt fs-4"></i>
            </div>
            <div class="text-start">
              <strong class="d-block text-primary font-weight-bold">Commercial License</strong>
              <small class="text-secondary">Unlimited client &amp; personal projects</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==========================================
     SOFTWARE SERVICES & POPULAR TECH TAGS
     ========================================== -->
<div class="py-3 border-bottom" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
  <div class="container-xl d-flex align-items-center gap-2 overflow-auto text-nowrap py-1">
    <span class="small font-weight-bold text-muted text-uppercase me-2"><i class="fas fa-layer-group text-primary me-1"></i> Software Services:</span>
    <a href="<?= url('products.php?q=Trading') ?>" class="software-service-pill"><i class="fas fa-robot text-info"></i> Algorithmic Trading Bots</a>
    <a href="<?= url('products.php?q=CRM') ?>" class="software-service-pill"><i class="fas fa-users-cog text-primary"></i> CRM &amp; ERP Automation</a>
    <a href="<?= url('products.php?q=Flutter') ?>" class="software-service-pill"><i class="fas fa-mobile-screen-button text-danger"></i> Flutter 3 Mobile Apps</a>
    <a href="<?= url('products.php?q=Kubernetes') ?>" class="software-service-pill"><i class="fas fa-cloud text-success"></i> Kubernetes DevOps Scripts</a>
    <a href="<?= url('products.php?q=Dashboard') ?>" class="software-service-pill"><i class="fas fa-chart-pie text-warning"></i> Admin Dashboards</a>
    <a href="<?= url('products.php?q=Auth') ?>" class="software-service-pill"><i class="fas fa-key text-secondary"></i> MicroAuth SSO Services</a>
    <a href="<?= url('products.php?q=Icons') ?>" class="software-service-pill"><i class="fas fa-palette text-purple"></i> 3D Vector Icons</a>
  </div>
</div>

<!-- ==========================================
     CATEGORIES SECTION
     ========================================== -->
<section class="py-5">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h6 class="text-primary text-uppercase font-weight-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">Browse by Category</h6>
        <h2 class="font-weight-bold mb-0">Curated Digital Collections</h2>
      </div>
      <a href="<?= url('products.php') ?>" class="text-primary font-weight-bold">View All Categories <i class="fas fa-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-3">
      <?php foreach ($categories as $cat): ?>
        <div class="col-lg col-md-4 col-6">
          <a href="<?= url('products.php?category=' . e($cat['slug'])) ?>" class="card-material p-3 text-center d-flex flex-column align-items-center justify-content-center h-100 text-decoration-none">
            <div class="rounded-circle p-3 mb-2" style="background: var(--color-primary-light); color: var(--color-primary); width: 54px; height: 54px; display: flex; align-items: center; justify-content: center;">
              <i class="<?= e($cat['icon']) ?> fs-5"></i>
            </div>
            <span class="font-weight-bold text-dark d-block text-truncate w-100" style="font-size: 0.92rem; color: var(--text-primary) !important;"><?= e($cat['name']) ?></span>
            <small class="text-muted"><?= $cat['product_count'] ?> products</small>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==========================================
     FEATURED PRODUCTS SECTION
     ========================================== -->
<section class="py-5" style="background: var(--bg-surface-elevated);">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h6 class="text-primary text-uppercase font-weight-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">Top Picks</h6>
        <h2 class="font-weight-bold mb-0">Featured Digital Assets</h2>
      </div>
      <a href="<?= url('products.php') ?>" class="btn-material btn-material-outline btn-sm">Explore All Products <i class="fas fa-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-4">
      <?php foreach ($featuredProducts as $prod): ?>
        <div class="col-lg-4 col-md-6 col-12">
          <div class="card-material product-card">
            <!-- Thumbnail & Badges -->
            <div class="product-card-thumb">
              <span class="product-card-badge bg-primary text-white">Featured</span>
              <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>">
                <img src="<?= url(e($prod['thumbnail'])) ?>" alt="<?= e($prod['title']) ?>" loading="lazy">
              </a>
            </div>

            <!-- Body -->
            <div class="product-card-body">
              <a href="<?= url('products.php?category=' . e($prod['category_slug'])) ?>" class="product-category-pill">
                <?= e($prod['category_name']) ?>
              </a>
              <h3 class="product-title">
                <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>" class="text-reset">
                  <?= e($prod['title']) ?>
                </a>
              </h3>
              <p class="product-desc"><?= e($prod['short_desc']) ?></p>

              <!-- Footer with Price & Actions -->
              <div class="product-card-footer">
                <div class="product-price-box">
                  <span class="product-price-current">
                    <?= formatPrice($prod['sale_price'] ?: $prod['price']) ?>
                  </span>
                  <?php if ($prod['sale_price']): ?>
                    <span class="product-price-original"><?= formatPrice($prod['price']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                  <a href="<?= url('product.php?slug=' . e($prod['slug'])) ?>" class="btn btn-sm btn-material-outline px-3" title="Details">
                    <i class="fas fa-eye"></i>
                  </a>
                  <button type="button" class="btn btn-sm btn-material-primary btn-add-to-cart px-3" data-product-id="<?= $prod['id'] ?>" title="Add to Cart">
                    <i class="fas fa-cart-plus me-1"></i> Add
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==========================================
     VALUE PROPOSITION SECTION
     ========================================== -->
<section class="py-5">
  <div class="container-xl">
    <div class="text-center max-w-700 mx-auto mb-5">
      <h6 class="text-primary text-uppercase font-weight-bold" style="letter-spacing: 1px;">Why OMIIZ2CX</h6>
      <h2 class="font-weight-bold">Engineered For High Performance</h2>
      <p class="text-secondary">Every single file, code template, and icon pack on our platform is hand-crafted and strictly verified.</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-3 col-md-6">
        <div class="card-material p-4 h-100 text-center">
          <div class="rounded-circle bg-primary bg-opacity-10 text-primary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
            <i class="fas fa-bolt fs-4"></i>
          </div>
          <h5 class="font-weight-bold mb-2">Instant Downloads</h5>
          <p class="text-secondary small mb-0">Get immediate access to your downloadable files via token-signed links right after payment.</p>
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <div class="card-material p-4 h-100 text-center">
          <div class="rounded-circle bg-success bg-opacity-10 text-success mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
            <i class="fas fa-check-double fs-4"></i>
          </div>
          <h5 class="font-weight-bold mb-2">Clean Architecture</h5>
          <p class="text-secondary small mb-0">Modern clean coding standards, fully modular components, and comprehensive setup documentation.</p>
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <div class="card-material p-4 h-100 text-center">
          <div class="rounded-circle bg-warning bg-opacity-10 text-warning mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
            <i class="fas fa-infinity fs-4"></i>
          </div>
          <h5 class="font-weight-bold mb-2">Lifetime Access</h5>
          <p class="text-secondary small mb-0">Re-download your purchased assets anytime from your user dashboard with free future version updates.</p>
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <div class="card-material p-4 h-100 text-center">
          <div class="rounded-circle bg-info bg-opacity-10 text-info mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
            <i class="fas fa-shield-alt fs-4"></i>
          </div>
          <h5 class="font-weight-bold mb-2">Commercial License</h5>
          <p class="text-secondary small mb-0">Use all code and designs in unlimited commercial and client projects without recurring licensing fees.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==========================================
     SUBSCRIPTION PLANS & ALL-ACCESS PASS (Rs 199 to Rs 5999)
     ========================================== -->
<section class="pricing-section py-5" id="subscriptions">
  <div class="container-xl">
    <div class="text-center max-w-700 mx-auto mb-4">
      <div class="hero-pill mb-2">
        <i class="fas fa-crown text-warning me-1"></i> Developer Memberships
      </div>
      <h2 class="font-weight-bold display-6 mb-2">Flexible Subscription Passes</h2>
      <p class="text-secondary">
        Get unlimited access to digital source code, trading bots, UI kits, and private cloud repositories.
      </p>

      <!-- Billing Period Toggle (Weekly / Monthly / Yearly) -->
      <div class="pricing-toggle-wrap mt-3">
        <button type="button" class="pricing-toggle-btn" data-period="weekly">
          Weekly
        </button>
        <button type="button" class="pricing-toggle-btn active" data-period="monthly">
          Monthly
        </button>
        <button type="button" class="pricing-toggle-btn" data-period="yearly">
          Yearly <span class="badge bg-danger rounded-pill ms-1" style="font-size: 0.65rem;">SAVE 40%</span>
        </button>
      </div>
    </div>

    <div class="row g-4 align-items-stretch justify-content-center">
      <!-- Tier 1: Starter Pass -->
      <div class="col-lg-4 col-md-6">
        <div class="pricing-card">
          <h4 class="font-weight-bold mb-1">Starter Pass</h4>
          <p class="text-secondary small mb-3">Ideal for solo freelance developers &amp; hobbyists.</p>

          <div class="pricing-price-box">
            <span class="pricing-amount sub-price-starter" data-base-price="499">₹499</span>
            <span class="pricing-period sub-period-label">/ month</span>
          </div>
          <small class="text-muted d-block mb-3">Weekly option starts from <strong>₹199</strong></small>

          <ul class="pricing-features-list">
            <li><i class="fas fa-check-circle"></i> Download 5 Full Source Code Kits</li>
            <li><i class="fas fa-check-circle"></i> Standard Commercial License</li>
            <li><i class="fas fa-check-circle"></i> Standard Community Support</li>
            <li><i class="fas fa-check-circle"></i> Complete Figma &amp; SCSS files</li>
            <li class="opacity-50"><i class="fas fa-times-circle text-muted"></i> Private Trading Bot Algorithm Access</li>
          </ul>

          <a href="<?= url('checkout.php') ?>" class="btn btn-material btn-material-outline w-100 py-3 mt-auto">
            Choose Starter Pass
          </a>
        </div>
      </div>

      <!-- Tier 2: Pro Developer (Recommended) -->
      <div class="col-lg-4 col-md-6">
        <div class="pricing-card featured-tier">
          <span class="pricing-popular-badge"><i class="fas fa-fire me-1"></i> MOST POPULAR</span>
          <h4 class="font-weight-bold mb-1 text-primary">Pro Developer</h4>
          <p class="text-secondary small mb-3">Best for SaaS founders &amp; growing digital agencies.</p>

          <div class="pricing-price-box">
            <span class="pricing-amount sub-price-pro text-primary" data-base-price="999">₹999</span>
            <span class="pricing-period sub-period-label">/ month</span>
          </div>
          <small class="text-muted d-block mb-3">Weekly option starts from <strong>₹399</strong></small>

          <ul class="pricing-features-list">
            <li><i class="fas fa-check-circle text-primary"></i> <strong>Unlimited</strong> Digital Downloads</li>
            <li><i class="fas fa-check-circle text-primary"></i> Extended Commercial &amp; Client License</li>
            <li><i class="fas fa-check-circle text-primary"></i> Access to Algorithmic Trading Bots</li>
            <li><i class="fas fa-check-circle text-primary"></i> Flutter 3 Mobile App Source Codes</li>
            <li><i class="fas fa-check-circle text-primary"></i> Priority 24/7 Creator Technical Support</li>
          </ul>

          <a href="<?= url('checkout.php') ?>" class="btn btn-material btn-material-primary w-100 py-3 shadow-lg mt-auto">
            <i class="fas fa-bolt me-2"></i> Join Pro Developer
          </a>
        </div>
      </div>

      <!-- Tier 3: All-Access Enterprise -->
      <div class="col-lg-4 col-md-6">
        <div class="pricing-card">
          <h4 class="font-weight-bold mb-1">Enterprise VIP</h4>
          <p class="text-secondary small mb-3">Full software catalog + private GitHub repo access.</p>

          <div class="pricing-price-box">
            <span class="pricing-amount sub-price-enterprise" data-base-price="1799">₹1,799</span>
            <span class="pricing-period sub-period-label">/ month</span>
          </div>
          <small class="text-muted d-block mb-3">Yearly plan only <strong>₹5,999 / year</strong></small>

          <ul class="pricing-features-list">
            <li><i class="fas fa-check-circle"></i> <strong>Complete Catalog Access</strong></li>
            <li><i class="fas fa-check-circle"></i> Multi-Seat Agency License (10 seats)</li>
            <li><i class="fas fa-check-circle"></i> Kubernetes &amp; Terraform Cloud DevOps</li>
            <li><i class="fas fa-check-circle"></i> MicroAuth SSO &amp; CRM Source Repos</li>
            <li><i class="fas fa-check-circle"></i> 1-on-1 Dedicated Technical Architecture Call</li>
          </ul>

          <a href="<?= url('checkout.php') ?>" class="btn btn-material btn-material-outline w-100 py-3 mt-auto">
            Choose Enterprise All-Access
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==========================================
     TESTIMONIALS
     ========================================== -->
<section class="py-5" style="background: var(--bg-surface-elevated);">
  <div class="container-xl">
    <div class="text-center mb-5">
      <h6 class="text-primary text-uppercase font-weight-bold" style="letter-spacing: 1px;">Customer Reviews</h6>
      <h2 class="font-weight-bold">Trusted by Thousands of Developers</h2>
    </div>

    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <div class="card-material p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="text-warning mb-3">
              <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="text-secondary fst-italic mb-4">
              "The Nexus Admin Dashboard saved us over 4 weeks of engineering time on our SaaS MVP. The Figma tokens and Bootstrap code match seamlessly."
            </p>
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center font-weight-bold" style="width: 44px; height: 44px;">
              DK
            </div>
            <div>
              <strong class="d-block text-primary">David Kim</strong>
              <small class="text-muted">Lead Architect @ FinStack</small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4 col-md-6">
        <div class="card-material p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="text-warning mb-3">
              <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="text-secondary fst-italic mb-4">
              "CryptoVault React Native template is top tier. Biometrics, animations, clean state management — everything worked out of the box."
            </p>
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-info text-white d-flex align-items-center justify-content-center font-weight-bold" style="width: 44px; height: 44px;">
              SR
            </div>
            <div>
              <strong class="d-block text-primary">Sarah Ramirez</strong>
              <small class="text-muted">Mobile Tech Lead</small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4 col-md-6">
        <div class="card-material p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="text-warning mb-3">
              <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="text-secondary fst-italic mb-4">
              "HyperIcons 3D icons are breathtaking. Crisp vectors, huge PNG renders, and Figma variants made designing our marketing site effortless."
            </p>
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center font-weight-bold" style="width: 44px; height: 44px;">
              MB
            </div>
            <div>
              <strong class="d-block text-primary">Michael Bauer</strong>
              <small class="text-muted">UI/UX Director @ StudioX</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==========================================
     FAQ PREVIEW ACCORDION
     ========================================== -->
<section class="py-5">
  <div class="container-xl">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <h6 class="text-primary text-uppercase font-weight-bold" style="letter-spacing: 1px;">Got Questions?</h6>
        <h2 class="font-weight-bold mb-3">Frequently Asked Questions</h2>
        <p class="text-secondary mb-4">
          Need more answers about licensing, payments, or file formats? Visit our full FAQ section or contact customer support anytime.
        </p>
        <a href="<?= url('faq.php') ?>" class="btn-material btn-material-outline">
          <i class="fas fa-info-circle me-1"></i> View All FAQs
        </a>
      </div>

      <div class="col-lg-7">
        <div class="accordion accordion-flush" id="faqAccordionLanding">
          <?php foreach ($faqs as $idx => $faq): ?>
            <div class="accordion-item card-material mb-3 border-0 rounded-4 overflow-hidden">
              <h2 class="accordion-header" id="heading<?= $faq['id'] ?>">
                <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?> font-weight-bold" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse<?= $faq['id'] ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>" aria-controls="collapse<?= $faq['id'] ?>" style="background: transparent; color: var(--text-primary);">
                  <i class="fas fa-question-circle text-primary me-2"></i> <?= e($faq['question']) ?>
                </button>
              </h2>
              <div id="collapse<?= $faq['id'] ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" aria-labelledby="heading<?= $faq['id'] ?>" data-mdb-parent="#faqAccordionLanding">
                <div class="accordion-body text-secondary pt-0" style="font-size: 0.95rem;">
                  <?= nl2br(e($faq['answer'])) ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==========================================
     BOTTOM CTA BANNER
     ========================================== -->
<section class="py-5">
  <div class="container-xl">
    <div class="card-material p-5 text-center text-white position-relative overflow-hidden" style="background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%);">
      <div class="position-relative" style="z-index: 2;">
        <h2 class="font-weight-bold mb-3 display-6">Ready to Accelerate Your Projects?</h2>
        <p class="mb-4 mx-auto" style="max-width: 600px; opacity: 0.9;">
          Join over 12,000+ creators building world-class web and mobile applications with OMIIZ2CX digital products.
        </p>
        <div class="d-flex flex-wrap gap-3 justify-content-center">
          <a href="<?= url('products.php') ?>" class="btn btn-light btn-lg px-4 font-weight-bold rounded-4 shadow">
            Browse All Products
          </a>
          <a href="<?= url('signup.php') ?>" class="btn btn-outline-light btn-lg px-4 rounded-4">
            Create Free Account
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
