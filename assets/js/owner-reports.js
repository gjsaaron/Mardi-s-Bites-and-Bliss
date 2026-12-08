/**
 * Owner Reports: Period switcher (Weekly / Monthly / Per-Event) + Chart.js bar chart.
 */

document.addEventListener('DOMContentLoaded', () => {
  initReportsChart();
  initReportTabs();
});

function initReportsChart() {
  const canvas = document.getElementById('ownerReportsChart');
  if (!canvas || typeof Chart === 'undefined') return;

  const raw = JSON.parse(canvas.getAttribute('data-chart') || '{}');
  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: raw.labels || [],
      datasets: [
        {
          label: 'Revenue (₱)',
          data: raw.revenue || [],
          backgroundColor: '#737744',
          borderRadius: 6,
        },
        {
          label: 'Expenses (₱)',
          data: raw.expenses || [],
          backgroundColor: '#A66A2C',
          borderRadius: 6,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback(value) {
              return `₱${Number(value).toLocaleString('en-PH')}`;
            },
          },
        },
      },
    },
  });
}

function initReportTabs() {
  const buttons = document.querySelectorAll('[data-report-view]');
  const panels = document.querySelectorAll('[data-report-panel]');
  if (buttons.length === 0) return;

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-report-view');
      buttons.forEach((b) => {
        const active = b === btn;
        b.classList.toggle('btn-brand', active);
        b.classList.toggle('btn-brand-outline', !active);
      });
      panels.forEach((panel) => {
        panel.classList.toggle('d-none', panel.getAttribute('data-report-panel') !== target);
      });
    });
  });
}
