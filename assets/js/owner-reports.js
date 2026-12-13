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
    if (!startInput || !endInput) return;
    const qs = new URLSearchParams({
      report_type: 'cashflow',
      date_from: startInput.value,
      date_to: endInput.value,
    });
    const url = `${baseUrl}/api/finance/export_csv.php?${qs.toString()}`;
    if (exportLink) exportLink.href = url;
    const mobileExport = document.getElementById('exportCsvLinkMobile');
    if (mobileExport) mobileExport.href = url;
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
              <tr class="report-row">
                <td class="fw-semibold">${esc(m.month_label || m.month || '')}</td>
                <td>${Number(m.booking_count || m.bookings || 0)}</td>
                <td class="fw-bold text-olive">${formatPeso(m.total_sales || m.revenue || 0)}</td>
              </tr>
            `).join('');
        monthlyBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(monthlyBody, 'tr.report-row', 'reportMonthlyMobilePager', 5);
      }

      const pkgBody = document.getElementById('reportPackageBody');
      if (pkgBody) {
        pkgBody.innerHTML = byPkg.length === 0
          ? '<tr><td colspan="3" class="text-center text-muted-brand py-4">No package sales recorded for this range.</td></tr>'
          : byPkg.map((p) => `
              <tr class="report-row">
                <td class="fw-semibold">${esc(p.package_name || p.name || '')}</td>
                <td>${Number(p.booking_count || p.bookings || 0)}</td>
                <td class="fw-bold text-olive">${formatPeso(p.total_sales || p.revenue || 0)}</td>
              </tr>
            `).join('');
        pkgBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(pkgBody, 'tr.report-row', 'reportPkgMobilePager', 5);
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
              <tr class="report-row">
                <td class="fw-semibold">${esc(b.reference_code || `#${b.id}`)}</td>
                <td>${esc(b.event_type || 'Event')} (${esc((b.client_name || b.customer_name) || '')})</td>
                <td>${esc(b.event_date || '')}</td>
                <td>${formatPeso(b.total_price)}</td>
                <td>${formatPeso(b.amount_paid_total)}</td>
                <td><span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span></td>
              </tr>
            `).join('');
        eventsBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(eventsBody, 'tr.report-row', 'reportEventsMobilePager', 5);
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

  initExcelImporter();
}

function initExcelImporter() {
  const previewForm = document.getElementById('excelPreviewForm');
  const fileInput = document.getElementById('excelImportFile');
  const resultWrap = document.getElementById('excelPreviewResult');
  const countsEl = document.getElementById('excelPreviewCounts');
  const errorsEl = document.getElementById('excelPreviewErrors');
  const commitBtn = document.getElementById('excelCommitBtn');
  const clearBtn = document.getElementById('excelCancelPreviewBtn');
  if (!previewForm || !fileInput) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  let pendingToken = '';

  function clearPreview() {
    pendingToken = '';
    resultWrap?.classList.add('d-none');
    if (countsEl) countsEl.innerHTML = '';
    if (errorsEl) { errorsEl.classList.add('d-none'); errorsEl.innerHTML = ''; }
  }

  clearBtn?.addEventListener('click', () => {
    previewForm.reset();
    clearPreview();
  });

  previewForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!fileInput.files || !fileInput.files[0]) {
      window.MardiUI?.showToast('Please choose an .xlsx file first.', 'error');
      return;
    }

    const fd = new FormData();
    fd.append('excel_file', fileInput.files[0]);
    const previewBtn = document.getElementById('excelPreviewBtn');
    if (previewBtn) previewBtn.disabled = true;
    try {
      const data = await window.apiFetch('/api/import/excel_preview.php', { method: 'POST', body: fd });
      pendingToken = data.import_token || '';
      const s = data.summary || {};
      if (countsEl) {
        countsEl.innerHTML = `
          <span class="badge rounded-pill text-bg-success">Bookings valid: ${Number(s.bookings_valid || 0)}</span>
          <span class="badge rounded-pill text-bg-success">Stock valid: ${Number(s.stock_valid || 0)}</span>
          <span class="badge rounded-pill text-bg-success">Expenses valid: ${Number(s.expenses_valid || 0)}</span>
          <span class="badge rounded-pill ${Number(s.error_count || 0) > 0 ? 'text-bg-warning text-dark' : 'text-bg-light border text-dark'}">Errors: ${Number(s.error_count || 0)}</span>
        `;
      }
      const errs = Array.isArray(data.errors) ? data.errors : [];
      if (errorsEl) {
        if (errs.length > 0) {
          errorsEl.innerHTML = errs.slice(0, 15).map((msg) => `<div>${esc(msg)}</div>`).join('');
          errorsEl.classList.remove('d-none');
        } else {
          errorsEl.classList.add('d-none');
        }
      }
      resultWrap?.classList.remove('d-none');
      window.MardiUI?.showToast('Excel preview ready. Review counts and click Commit to import.', 'success');
    } catch (err) {
      clearPreview();
      window.MardiUI?.showToast(err.message || 'Excel preview failed.', 'error');
    } finally {
      if (previewBtn) previewBtn.disabled = false;
    }
  });

  commitBtn?.addEventListener('click', async () => {
    if (!pendingToken) {
      window.MardiUI?.showToast('Run Preview Import first.', 'error');
      return;
    }
    commitBtn.disabled = true;
    try {
      const res = await window.apiFetch('/api/import/excel_commit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ import_token: pendingToken }),
      });
      window.MardiUI?.showToast(
        `Imported: ${res.imported_bookings} bookings, ${res.imported_stock} stock, ${res.imported_expenses} expenses (${res.skipped_duplicates} duplicates skipped).`,
        'success'
      );
      previewForm.reset();
      clearPreview();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Excel commit failed.', 'error');
    } finally {
      commitBtn.disabled = false;
    }
  });
}
