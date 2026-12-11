/**
 * OMIIZ2CX - Admin Dashboard Scripts
 * Handles charts, sidebar toggles, and admin interactive actions
 */

document.addEventListener('DOMContentLoaded', () => {
  // Toggle mobile sidebar
  const sidebarToggle = document.getElementById('sidebarToggle');
  const adminSidebar = document.querySelector('.admin-sidebar');
  if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener('click', () => {
      adminSidebar.classList.toggle('show');
    });
  }

  // Admin Theme sync
  const savedTheme = localStorage.getItem('omiiz_theme') || 'light';
  document.documentElement.setAttribute('data-theme', savedTheme);

  document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', newTheme);
      localStorage.setItem('omiiz_theme', newTheme);
      updateChartThemes(newTheme);
    });
  });

  initAdminCharts();
});

let salesChartInstance = null;
let categoryChartInstance = null;

function initAdminCharts() {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const textColor = isDark ? '#94a3b8' : '#64748b';
  const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';

  // Sales Trend Chart
  const salesCanvas = document.getElementById('salesTrendChart');
  if (salesCanvas && window.Chart && window.ADMIN_SALES_DATA) {
    salesChartInstance = new Chart(salesCanvas, {
      type: 'line',
      data: {
        labels: window.ADMIN_SALES_DATA.labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{
          label: 'Revenue ($)',
          data: window.ADMIN_SALES_DATA.revenue || [120, 240, 180, 420, 310, 560, 480],
          borderColor: '#4f46e5',
          backgroundColor: 'rgba(79, 70, 229, 0.12)',
          fill: true,
          tension: 0.35,
          borderWidth: 3,
          pointBackgroundColor: '#4f46e5',
          pointRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          x: {
            grid: { color: gridColor },
            ticks: { color: textColor }
          },
          y: {
            grid: { color: gridColor },
            ticks: { color: textColor }
          }
        }
      }
    });
  }

  // Category Distribution Chart
  const catCanvas = document.getElementById('categoryDistributionChart');
  if (catCanvas && window.Chart && window.ADMIN_CATEGORY_DATA) {
    categoryChartInstance = new Chart(catCanvas, {
      type: 'doughnut',
      data: {
        labels: window.ADMIN_CATEGORY_DATA.labels || ['Admin Templates', 'SaaS Themes', 'Mobile Apps', 'Icons & UI', 'Backend APIs'],
        datasets: [{
          data: window.ADMIN_CATEGORY_DATA.values || [35, 25, 20, 12, 8],
          backgroundColor: ['#4f46e5', '#06b6d4', '#ec4899', '#f59e0b', '#10b981'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: { color: textColor, boxWidth: 12, padding: 15 }
          }
        },
        cutout: '72%'
      }
    });
  }
}

function updateChartThemes(newTheme) {
  const isDark = newTheme === 'dark';
  const textColor = isDark ? '#94a3b8' : '#64748b';
  const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';

  if (salesChartInstance) {
    salesChartInstance.options.scales.x.ticks.color = textColor;
    salesChartInstance.options.scales.x.grid.color = gridColor;
    salesChartInstance.options.scales.y.ticks.color = textColor;
    salesChartInstance.options.scales.y.grid.color = gridColor;
    salesChartInstance.update();
  }
  if (categoryChartInstance) {
    categoryChartInstance.options.plugins.legend.labels.color = textColor;
    categoryChartInstance.update();
  }
}
