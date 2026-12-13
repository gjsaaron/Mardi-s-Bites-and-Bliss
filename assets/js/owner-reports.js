/**
 * Owner Reports: Period switcher, CSV export link sync, live tables, and Chart.js bar chart.
 */

let ownerReportsChartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
  initReportsChart();
  initReportTabs();
  initReportFiltersAndExport();
});

function initReportsChart() {
  const canvas = document.getElementById('ownerReportsChart');
  if (!canvas || typeof Chart === 'undefined') return;

  ownerReportsChartInstance = new Chart(canvas, {
    type: 'bar',
    data: {
      labels: ['Loading...'],
      datasets: [
        {
          label: 'Sales (₱)',
          data: [0],
          backgroundColor: '#737744',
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

function initReportFiltersAndExport() {
  const startInput = document.getElementById('reportStartDate');
  const endInput = document.getElementById('reportEndDate');
  const exportLink = document.getElementById('exportCsvLink');
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;

  function syncExportHref() {
    if (!exportLink || !startInput || !endInput) return;
    const qs = new URLSearchParams({
      report_type: 'cashflow',
      date_from: startInput.value,
      date_to: endInput.value,
    });
    exportLink.href = `${baseUrl}/api/finance/export_csv.php?${qs.toString()}`;
  }

  async function refreshReports() {
    if (!window.apiFetch || !startInput || !endInput) return;

    try {
      const qs = new URLSearchParams({
        date_from: startInput.value,
        date_to: endInput.value,
      });
      const sales = await window.apiFetch(`/api/finance/sales_summary.php?${qs.toString()}`);
      const byMonth = Array.isArray(sales.by_month) ? sales.by_month : [];
      const byPkg = Array.isArray(sales.by_package) ? sales.by_package : [];

      if (ownerReportsChartInstance) {
        if (byMonth.length > 0) {
          ownerReportsChartInstance.data.labels = byMonth.map((m) => m.month_label || m.month || '');
          ownerReportsChartInstance.data.datasets[0].data = byMonth.map((m) => Number(m.total_sales || m.revenue || 0));
        } else {
          ownerReportsChartInstance.data.labels = ['No sales recorded'];
          ownerReportsChartInstance.data.datasets[0].data = [0];
        }
        ownerReportsChartInstance.update();
      }

      const monthlyBody = document.getElementById('reportMonthlyBody');
      if (monthlyBody) {
        monthlyBody.innerHTML = byMonth.length === 0
          ? '<tr><td colspan="3" class="text-center text-muted-brand py-4">No monthly sales recorded for this range.</td></tr>'
          : byMonth.map((m) => `
              <tr>
                <td class="fw-semibold">${esc(m.month_label || m.month || '')}</td>
                <td>${Number(m.booking_count || m.bookings || 0)}</td>
                <td class="fw-bold text-olive">${formatPeso(m.total_sales || m.revenue || 0)}</td>
              </tr>
            `).join('');
      }

      const pkgBody = document.getElementById('reportPackageBody');
      if (pkgBody) {
        pkgBody.innerHTML = byPkg.length === 0
          ? '<tr><td colspan="3" class="text-center text-muted-brand py-4">No package sales recorded for this range.</td></tr>'
          : byPkg.map((p) => `
              <tr>
                <td class="fw-semibold">${esc(p.package_name || p.name || '')}</td>
                <td>${Number(p.booking_count || p.bookings || 0)}</td>
                <td class="fw-bold text-olive">${formatPeso(p.total_sales || p.revenue || 0)}</td>
              </tr>
            `).join('');
      }
    } catch (_) {
      // Keep clean state
    }

    const eventsBody = document.getElementById('reportEventsBody');
    if (eventsBody) {
      try {
        const qs = new URLSearchParams({
          date_from: startInput.value,
          date_to: endInput.value,
          limit: '50',
          offset: '0',
        });
        const list = await window.apiFetch(`/api/bookings/admin_list.php?${qs.toString()}`);
        const rows = Array.isArray(list.rows) ? list.rows : [];
        eventsBody.innerHTML = rows.length === 0
          ? '<tr><td colspan="6" class="text-center text-muted-brand py-4">No bookings in this date range.</td></tr>'
          : rows.map((b) => `
              <tr>
                <td class="fw-semibold">${esc(b.reference_code || `#${b.id}`)}</td>
                <td>${esc(b.event_type || 'Event')} (${esc((b.client_name || b.customer_name) || '')})</td>
                <td>${esc(b.event_date || '')}</td>
                <td>${formatPeso(b.total_price)}</td>
                <td>${formatPeso(b.amount_paid_total)}</td>
                <td><span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span></td>
              </tr>
            `).join('');
      } catch (_) {
        // Keep clean state
      }
    }
  }

  if (startInput && endInput) {
    startInput.addEventListener('change', () => {
      syncExportHref();
      refreshReports();
    });
    endInput.addEventListener('change', () => {
      syncExportHref();
      refreshReports();
    });
    syncExportHref();
    refreshReports();
  }
}
