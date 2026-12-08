/**
 * Owner Dashboard interactions:
 * - Renders monthly sales chart via Chart.js
 * - Handles interactive preparation task checklist toggles
 * - Handles quick follow-up reminder toasts
 */

document.addEventListener('DOMContentLoaded', () => {
  initSalesChart();
  initPrepTaskToggles();
  initQuickFollowUpButtons();
});

function initSalesChart() {
  const canvas = document.getElementById('ownerSalesChart');
  if (!canvas || typeof Chart === 'undefined') return;

  const rawData = JSON.parse(canvas.getAttribute('data-chart') || '{}');
  const labels = rawData.labels || [];
  const revenue = rawData.revenue || [];

  new Chart(canvas, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Monthly Sales (₱)',
          data: revenue,
          borderColor: '#737744',
          backgroundColor: 'rgba(115, 119, 68, 0.16)',
          pointBackgroundColor: '#70401F',
          pointBorderColor: '#FFFFFF',
          pointBorderWidth: 2,
          pointRadius: 5,
          borderWidth: 3,
          fill: true,
          tension: 0.35,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
        tooltip: {
          callbacks: {
            label(context) {
              const val = Number(context.parsed.y || 0);
              return `Sales: ₱${val.toLocaleString('en-PH')}`;
            },
          },
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback(value) {
              return `₱${Number(value).toLocaleString('en-PH')}`;
            },
          },
          grid: {
            color: 'rgba(56, 39, 25, 0.08)',
          },
        },
        x: {
          grid: {
            display: false,
          },
        },
      },
    },
  });
}

function initPrepTaskToggles() {
  document.querySelectorAll('.prep-task-checkbox').forEach((checkbox) => {
    checkbox.addEventListener('change', () => {
      const row = checkbox.closest('.prep-task-row');
      if (row) {
        row.classList.toggle('is-done', checkbox.checked);
      }
      const taskTitle = checkbox.getAttribute('data-task-title') || 'Preparation task';
      if (window.MardiUI) {
        window.MardiUI.showToast(
          checkbox.checked ? `Completed: ${taskTitle}` : `Reopened: ${taskTitle}`,
          'success'
        );
      }
    });
  });
}

function initQuickFollowUpButtons() {
  document.querySelectorAll('[data-followup-target]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-followup-target') || 'customer';
      if (window.MardiUI) {
        window.MardiUI.showToast(`Payment reminder queued for ${target}.`, 'success');
      }
    });
  });
}
