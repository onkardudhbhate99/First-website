<?php
/**
 * OMIIZ2CX - Admin System Settings
 * Branding, Payment Gateways (Razorpay/Stripe/PayPal), GST/VAT %, Currency & Downloads
 */
require_once dirname(__DIR__) . '/config/config.php';
requireAdmin();

$adminTitle = 'System Settings';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('danger', 'Session expired. Please retry.');
    } else {
        $allowedKeys = [
            'site_name', 'site_tagline', 'logo_url', 'footer_text', 'support_email',
            'currency_code', 'currency_symbol', 'tax_name', 'tax_rate_percent', 'enable_tax',
            'active_gateway', 'sandbox_mode', 'razorpay_key_id', 'razorpay_key_secret',
            'stripe_pub_key', 'stripe_secret_key', 'paypal_client_id', 'paypal_secret',
            'download_expiry_days', 'max_downloads_allowed'
        ];

        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value, setting_group) 
            VALUES (?, ?, 'general')
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");

        // For SQLite compatibility, check if driver is sqlite
        $isSqlite = Database::getDriver() === 'sqlite';
        $sqliteStmt = $pdo->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'general')");

        foreach ($allowedKeys as $k) {
            $val = $_POST[$k] ?? '';
            if ($k === 'enable_tax' || $k === 'sandbox_mode') {
                $val = isset($_POST[$k]) ? '1' : '0';
            }

            if ($isSqlite) {
                $sqliteStmt->execute([$k, $val]);
            } else {
                $stmt->execute([$k, $val]);
            }
        }

        flash('success', 'System settings saved successfully!');
        header("Location: " . url('admin/settings.php'));
        exit;
    }
}

// Reload fresh settings
$settings = [];
$sStmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($r = $sStmt->fetch()) {
    $settings[$r['setting_key']] = $r['setting_value'];
}

function s(string $key, string $default = ''): string {
    global $settings;
    return $settings[$key] ?? $default;
}

require_once APP_ROOT . '/includes/admin_header.php';
?>

<div class="mb-4">
  <h4 class="font-weight-bold mb-1">Global Website &amp; Gateway Settings</h4>
  <p class="text-secondary small">Configure payment API keys, tax rates (GST/VAT), currency symbols, and digital download rules.</p>
</div>

<form method="POST" action="<?= url('admin/settings.php') ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="save_settings" value="1">

  <div class="row g-4">
    <!-- Col 1: Branding & Localization -->
    <div class="col-lg-6">
      <!-- 1. Branding -->
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-palette text-primary me-2"></i> Website Branding</h5>
        
        <div class="mb-3">
          <label class="form-material-label">Website Name</label>
          <input type="text" name="site_name" class="form-control form-control-material" value="<?= e(s('site_name', 'OMIIZ2CX')) ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Tagline / Slogan</label>
          <input type="text" name="site_tagline" class="form-control form-control-material" value="<?= e(s('site_tagline', 'Premium Digital Products & Code')) ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-material-label">Logo Asset Path</label>
          <input type="text" name="logo_url" class="form-control form-control-material" value="<?= e(s('logo_url', 'assets/images/logo.svg')) ?>">
        </div>

        <div class="mb-3">
          <label class="form-material-label">Customer Support Email</label>
          <input type="email" name="support_email" class="form-control form-control-material" value="<?= e(s('support_email', 'support@omiiz2cx.com')) ?>">
        </div>

        <div class="mb-0">
          <label class="form-material-label">Footer Copyright Notice</label>
          <input type="text" name="footer_text" class="form-control form-control-material" value="<?= e(s('footer_text', '© 2026 OMIIZ2CX Inc.')) ?>">
        </div>
      </div>

      <!-- 2. Currency & Tax Settings -->
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-calculator text-primary me-2"></i> Currency &amp; Tax (GST / VAT)</h5>

        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-material-label">Currency Symbol</label>
            <input type="text" name="currency_symbol" class="form-control form-control-material" value="<?= e(s('currency_symbol', '$')) ?>" required>
          </div>
          <div class="col-6">
            <label class="form-material-label">ISO Currency Code</label>
            <input type="text" name="currency_code" class="form-control form-control-material" value="<?= e(s('currency_code', 'USD')) ?>" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-material-label">Tax Label Name</label>
            <input type="text" name="tax_name" class="form-control form-control-material" value="<?= e(s('tax_name', 'GST / Tax')) ?>" required>
          </div>
          <div class="col-6">
            <label class="form-material-label">Tax Rate (%)</label>
            <input type="number" step="0.01" name="tax_rate_percent" class="form-control form-control-material" value="<?= e(s('tax_rate_percent', '10.00')) ?>" required>
          </div>
        </div>

        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" name="enable_tax" value="1" id="enableTaxCheck" <?= s('enable_tax', '1') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label font-weight-bold" for="enableTaxCheck">Enable Tax Calculation on Checkout</label>
        </div>
      </div>

      <!-- 3. Digital Delivery Rules -->
      <div class="card-material p-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-shield-alt text-primary me-2"></i> Digital Delivery Protection</h5>

        <div class="row g-3">
          <div class="col-6">
            <label class="form-material-label">Token Expiry (Days)</label>
            <input type="number" name="download_expiry_days" class="form-control form-control-material" value="<?= e(s('download_expiry_days', '30')) ?>" required>
            <small class="text-muted">Enter 0 for unlimited lifetime expiry.</small>
          </div>
          <div class="col-6">
            <label class="form-material-label">Max Downloads Allowed</label>
            <input type="number" name="max_downloads_allowed" class="form-control form-control-material" value="<?= e(s('max_downloads_allowed', '10')) ?>" required>
            <small class="text-muted">Max downloads per generated token.</small>
          </div>
        </div>
      </div>
    </div>

    <!-- Col 2: Payment Gateways (Razorpay, Stripe, PayPal) -->
    <div class="col-lg-6">
      <div class="card-material p-4 mb-4">
        <h5 class="font-weight-bold mb-3"><i class="fas fa-credit-card text-primary me-2"></i> Payment Gateways &amp; API Keys</h5>

        <div class="mb-3">
          <label class="form-material-label">Default Active Gateway</label>
          <select name="active_gateway" class="form-select form-control-material">
            <option value="mock" <?= s('active_gateway', 'mock') === 'mock' ? 'selected' : '' ?>>Instant Sandbox Demo (Mock Checkout)</option>
            <option value="stripe" <?= s('active_gateway') === 'stripe' ? 'selected' : '' ?>>Stripe Gateway (Credit/Debit Cards)</option>
            <option value="razorpay" <?= s('active_gateway') === 'razorpay' ? 'selected' : '' ?>>Razorpay (UPI / Netbanking / Cards)</option>
            <option value="paypal" <?= s('active_gateway') === 'paypal' ? 'selected' : '' ?>>PayPal Express</option>
          </select>
        </div>

        <div class="form-check form-switch mb-4">
          <input class="form-check-input" type="checkbox" name="sandbox_mode" value="1" id="sandboxCheck" <?= s('sandbox_mode', '1') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label font-weight-bold text-warning" for="sandboxCheck">Sandbox / Test Mode Enabled</label>
        </div>

        <!-- Stripe Settings -->
        <div class="p-3 rounded-3 mb-3 border" style="border-color: var(--border-subtle) !important;">
          <h6 class="font-weight-bold text-primary mb-2"><i class="fab fa-stripe me-1"></i> Stripe Gateway Keys</h6>
          <div class="mb-2">
            <label class="small text-muted">Publishable Key</label>
            <input type="text" name="stripe_pub_key" class="form-control form-control-sm form-control-material" value="<?= e(s('stripe_pub_key')) ?>">
          </div>
          <div>
            <label class="small text-muted">Secret Key</label>
            <input type="password" name="stripe_secret_key" class="form-control form-control-sm form-control-material" value="<?= e(s('stripe_secret_key')) ?>">
          </div>
        </div>

        <!-- Razorpay Settings -->
        <div class="p-3 rounded-3 mb-3 border" style="border-color: var(--border-subtle) !important;">
          <h6 class="font-weight-bold text-info mb-2"><i class="fas fa-bolt me-1"></i> Razorpay Gateway Keys</h6>
          <div class="mb-2">
            <label class="small text-muted">Key ID</label>
            <input type="text" name="razorpay_key_id" class="form-control form-control-sm form-control-material" value="<?= e(s('razorpay_key_id')) ?>">
          </div>
          <div>
            <label class="small text-muted">Key Secret</label>
            <input type="password" name="razorpay_key_secret" class="form-control form-control-sm form-control-material" value="<?= e(s('razorpay_key_secret')) ?>">
          </div>
        </div>

        <!-- PayPal Settings -->
        <div class="p-3 rounded-3 mb-4 border" style="border-color: var(--border-subtle) !important;">
          <h6 class="font-weight-bold text-primary mb-2"><i class="fab fa-paypal me-1"></i> PayPal Gateway Credentials</h6>
          <div class="mb-2">
            <label class="small text-muted">Client ID</label>
            <input type="text" name="paypal_client_id" class="form-control form-control-sm form-control-material" value="<?= e(s('paypal_client_id')) ?>">
          </div>
          <div>
            <label class="small text-muted">Client Secret</label>
            <input type="password" name="paypal_secret" class="form-control form-control-sm form-control-material" value="<?= e(s('paypal_secret')) ?>">
          </div>
        </div>

        <button type="submit" class="btn btn-material btn-material-primary btn-touch-lg w-100 py-3 shadow">
          <i class="fas fa-save me-2"></i> Save All Settings
        </button>
      </div>
    </div>
  </div>
</form>

<?php require_once APP_ROOT . '/includes/admin_footer.php'; ?>
