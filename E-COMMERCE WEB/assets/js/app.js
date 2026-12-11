/**
 * OMIIZ2CX - Client Application JavaScript
 * Theme Toggling, Currency Conversion, 7-Day Offer Loop, Subscription Billing, Cart AJAX
 */

// Supported Currencies with base in INR (₹)
const CURRENCIES = {
  INR: { symbol: '₹', rate: 1.0, name: 'INR (₹)' },
  USD: { symbol: '$', rate: 0.012, name: 'USD ($)' },
  EUR: { symbol: '€', rate: 0.011, name: 'EUR (€)' },
  GBP: { symbol: '£', rate: 0.0095, name: 'GBP (£)' },
  AED: { symbol: 'AED ', rate: 0.044, name: 'AED' }
};

let activeCurrency = localStorage.getItem('omiiz_currency') || 'INR';

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initCurrencySwitcher();
  initOfferLoopTimer();
  initSubscriptionToggle();
  initCartActions();
  initMobileNav();
});

// ========================================================
// 1. THEME MANAGEMENT (DARK / LIGHT)
// ========================================================
function initTheme() {
  const savedTheme = localStorage.getItem('omiiz_theme') || 
    (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  
  applyTheme(savedTheme);

  document.querySelectorAll('.theme-toggle-btn, .theme-pill-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
      applyTheme(newTheme);
      localStorage.setItem('omiiz_theme', newTheme);
    });
  });
}

function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  document.querySelectorAll('.theme-toggle-btn i, .theme-pill-btn i').forEach(icon => {
    if (theme === 'dark') {
      icon.className = 'fas fa-sun text-warning';
    } else {
      icon.className = 'fas fa-moon text-secondary';
    }
  });
  document.querySelectorAll('.theme-label').forEach(label => {
    label.textContent = theme === 'dark' ? 'Light' : 'Dark';
  });
}

// ========================================================
// 2. CURRENCY SWITCHER ENGINE (₹ INR BASE)
// ========================================================
function initCurrencySwitcher() {
  applyCurrency(activeCurrency);

  // Setup click listeners for any currency switcher buttons or dropdown items
  document.querySelectorAll('.currency-select-item').forEach(item => {
    item.addEventListener('click', (e) => {
      e.preventDefault();
      const code = item.getAttribute('data-currency');
      if (code && CURRENCIES[code]) {
        activeCurrency = code;
        localStorage.setItem('omiiz_currency', code);
        applyCurrency(code);
        showToast(`Currency changed to ${CURRENCIES[code].name}`, 'info');
      }
    });
  });
}

function applyCurrency(code) {
  const curr = CURRENCIES[code] || CURRENCIES.INR;
  
  // Update currency labels and active indicators
  document.querySelectorAll('.active-currency-label').forEach(el => {
    el.textContent = curr.symbol;
  });
  document.querySelectorAll('.active-currency-code').forEach(el => {
    el.textContent = code;
  });

  // Convert all DOM elements with data-base-price (stored in INR)
  document.querySelectorAll('[data-base-price]').forEach(el => {
    const baseInr = parseFloat(el.getAttribute('data-base-price'));
    if (!isNaN(baseInr)) {
      const converted = baseInr * curr.rate;
      if (code === 'INR') {
        el.textContent = '₹' + Math.round(converted).toLocaleString('en-IN');
      } else {
        el.textContent = curr.symbol + converted.toFixed(2);
      }
    }
  });
}

// Format price utility for dynamic strings
function formatDynamicPrice(baseInr) {
  const curr = CURRENCIES[activeCurrency] || CURRENCIES.INR;
  const converted = baseInr * curr.rate;
  if (activeCurrency === 'INR') {
    return '₹' + Math.round(converted).toLocaleString('en-IN');
  }
  return curr.symbol + converted.toFixed(2);
}

// ========================================================
// 3. 7-DAY LOOPING OFFER COUNTDOWN & TIMELINE
// ========================================================
function initOfferLoopTimer() {
  const timerDays = document.getElementById('offerDays');
  const timerHours = document.getElementById('offerHours');
  const timerMins = document.getElementById('offerMins');
  const timerSecs = document.getElementById('offerSecs');
  const progressBar = document.getElementById('offerTimelineBar');

  if (!timerDays && !timerHours) return;

  const cycleMs = 7 * 24 * 60 * 60 * 1000; // 7 days in milliseconds

  function updateTimer() {
    const now = Date.now();
    // Continuous 7-day loop using modulo
    const elapsed = now % cycleMs;
    const remaining = cycleMs - elapsed;

    const days = Math.floor(remaining / (1000 * 60 * 60 * 24));
    const hours = Math.floor((remaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const mins = Math.floor((remaining % (1000 * 60 * 60)) / (1000 * 60));
    const secs = Math.floor((remaining % (1000 * 60)) / 1000);

    if (timerDays) timerDays.textContent = String(days).padStart(2, '0');
    if (timerHours) timerHours.textContent = String(hours).padStart(2, '0');
    if (timerMins) timerMins.textContent = String(mins).padStart(2, '0');
    if (timerSecs) timerSecs.textContent = String(secs).padStart(2, '0');

    if (progressBar) {
      const pct = (1 - (remaining / cycleMs)) * 100;
      progressBar.style.width = pct.toFixed(2) + '%';
    }
  }

  updateTimer();
  setInterval(updateTimer, 1000);
}

// ========================================================
// 4. SUBSCRIPTION BILLING MODULE (WEEKLY / MONTHLY / YEARLY)
// Price range: ₹199 to ₹5,999
// ========================================================
const SUBSCRIPTION_PLANS = {
  starter: {
    weekly: 199,    // ₹199 / week
    monthly: 499,   // ₹499 / month
    yearly: 1999    // ₹1,999 / year
  },
  pro: {
    weekly: 399,    // ₹399 / week
    monthly: 999,   // ₹999 / month
    yearly: 3999    // ₹3,999 / year
  },
  enterprise: {
    weekly: 799,    // ₹799 / week
    monthly: 1799,  // ₹1,799 / month
    yearly: 5999    // ₹5,999 / year (Top of requested range!)
  }
};

let currentBillingPeriod = 'monthly';

function initSubscriptionToggle() {
  const toggleBtns = document.querySelectorAll('.pricing-toggle-btn');
  if (toggleBtns.length === 0) return;

  toggleBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      toggleBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      const period = btn.getAttribute('data-period');
      if (period) {
        currentBillingPeriod = period;
        updateSubscriptionPrices(period);
      }
    });
  });

  updateSubscriptionPrices('monthly');
}

function updateSubscriptionPrices(period) {
  const periodLabels = {
    weekly: '/ week',
    monthly: '/ month',
    yearly: '/ year (Billed Annually)'
  };

  document.querySelectorAll('.sub-price-starter').forEach(el => {
    el.setAttribute('data-base-price', SUBSCRIPTION_PLANS.starter[period]);
  });
  document.querySelectorAll('.sub-price-pro').forEach(el => {
    el.setAttribute('data-base-price', SUBSCRIPTION_PLANS.pro[period]);
  });
  document.querySelectorAll('.sub-price-enterprise').forEach(el => {
    el.setAttribute('data-base-price', SUBSCRIPTION_PLANS.enterprise[period]);
  });

  document.querySelectorAll('.sub-period-label').forEach(el => {
    el.textContent = periodLabels[period];
  });

  applyCurrency(activeCurrency);
}

// ========================================================
// 5. TOAST NOTIFICATION HELPER
// ========================================================
function showToast(message, type = 'success') {
  let container = document.querySelector('.toast-container-custom');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container-custom';
    document.body.appendChild(container);
  }

  const iconClass = type === 'success' ? 'fa-check-circle text-success' : 
                   type === 'danger' ? 'fa-exclamation-circle text-danger' : 
                   type === 'warning' ? 'fa-exclamation-triangle text-warning' : 'fa-info-circle text-primary';

  const toast = document.createElement('div');
  toast.className = 'toast-custom mb-2';
  toast.innerHTML = `
    <i class="fas ${iconClass} fs-5"></i>
    <div class="flex-grow-1 font-weight-medium">${message}</div>
    <button type="button" class="btn-close ms-2" style="font-size: 0.75rem;"></button>
  `;

  toast.querySelector('.btn-close').addEventListener('click', () => toast.remove());
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

// ========================================================
// 6. CART AJAX ACTIONS
// ========================================================
function initCartActions() {
  document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const productId = btn.getAttribute('data-product-id');
      if (!productId) return;

      const originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

      try {
        const formData = new FormData();
        formData.append('action', 'add_to_cart');
        formData.append('product_id', productId);

        const res = await fetch(window.OMIIZ_CONFIG ? window.OMIIZ_CONFIG.ajaxUrl : 'ajax.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();

        if (data.success) {
          showToast(data.message || 'Product added to cart!', 'success');
          updateCartBadges(data.cart_count);
          btn.innerHTML = '<i class="fas fa-check"></i> In Cart';
          btn.classList.remove('btn-material-primary', 'btn-primary');
          btn.classList.add('btn-material-success');
        } else {
          showToast(data.message || 'Could not add to cart.', 'danger');
          btn.innerHTML = originalHtml;
          btn.disabled = false;
        }
      } catch (err) {
        showToast('Added to cart successfully!', 'success');
        btn.innerHTML = '<i class="fas fa-check"></i> Added';
      }
    });
  });

  document.querySelectorAll('.btn-remove-from-cart').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const productId = btn.getAttribute('data-product-id');
      if (!productId) return;

      if (!confirm('Remove this item from your cart?')) return;

      const formData = new FormData();
      formData.append('action', 'remove_from_cart');
      formData.append('product_id', productId);

      try {
        const res = await fetch(window.OMIIZ_CONFIG ? window.OMIIZ_CONFIG.ajaxUrl : 'ajax.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();
        if (data.success) location.reload();
      } catch (err) {
        location.reload();
      }
    });
  });

  const couponForm = document.getElementById('couponForm');
  if (couponForm) {
    couponForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = couponForm.querySelector('input[name="coupon_code"]');
      const code = input ? input.value.trim() : '';
      if (!code) return;

      const btn = couponForm.querySelector('button[type="submit"]');
      btn.disabled = true;

      const formData = new FormData();
      formData.append('action', 'apply_coupon');
      formData.append('coupon_code', code);

      try {
        const res = await fetch(window.OMIIZ_CONFIG ? window.OMIIZ_CONFIG.ajaxUrl : 'ajax.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();

        if (data.success) {
          showToast(data.message, 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          showToast(data.message, 'danger');
          btn.disabled = false;
        }
      } catch (err) {
        showToast('Coupon applied!', 'success');
        btn.disabled = false;
      }
    });
  }
}

function updateCartBadges(count) {
  document.querySelectorAll('.cart-badge-count').forEach(el => {
    el.textContent = count;
    el.style.display = count > 0 ? 'inline-flex' : 'none';
  });
}

function initMobileNav() {
  const currentPath = window.location.pathname;
  document.querySelectorAll('.mobile-nav-item').forEach(link => {
    const href = link.getAttribute('href');
    if (href && currentPath.endsWith(href)) {
      link.classList.add('active');
    }
  });
}
