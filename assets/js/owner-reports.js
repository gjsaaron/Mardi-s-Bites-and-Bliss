/**
 * Owner Reports: Period switcher, CSV export link sync, live tables, and Chart.js bar chart.
 */

let ownerReportsChartInstance = null;
let refreshReportsFn = null;

document.addEventListener('DOMContentLoaded', () => {
  initReportsChart();
  initReportTabs();
  initReportFiltersAndExport();
  initExcelImporter();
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
  const exportTypeEl = document.getElementById('reportExportType');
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
      if (exportTypeEl) {
        exportTypeEl.value = target === 'per-event' ? 'bookings' : (target === 'monthly' || target === 'by-package' ? 'sales' : 'cashflow');
        exportTypeEl.dispatchEvent(new Event('change'));
      }
    });
  });
}

function initReportFiltersAndExport() {
  const startInput = document.getElementById('reportStartDate');
  const endInput = document.getElementById('reportEndDate');
  const exportTypeEl = document.getElementById('reportExportType');
  const eventsSearchEl = document.getElementById('reportEventsSearch');
  const exportLink = document.getElementById('exportCsvLink');
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  let searchTimer = null;

  function syncExportHref() {
    if (!startInput || !endInput) return;
    const reportType = exportTypeEl ? exportTypeEl.value : 'cashflow';
    const qs = new URLSearchParams({
      report_type: reportType,
      date_from: startInput.value,
      date_to: endInput.value,
    });
    const url = `${baseUrl}/api/finance/export_csv.php?${qs.toString()}`;
    if (exportLink) exportLink.href = url;
    const mobileLink = document.getElementById('exportCsvLinkMobile');
    if (mobileLink) mobileLink.href = url;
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
        if (byMonth.length === 0) {
          monthlyBody.innerHTML = '<tr><td colspan="3" class="text-center text-muted-brand py-4">No monthly sales recorded for this range.</td></tr>';
          document.getElementById('reportMonthlyMobilePager')?.classList.add('d-none');
        } else {
          monthlyBody.innerHTML = byMonth.map((m) => `
            <tr class="report-row">
              <td class="fw-semibold">${esc(m.month_label || m.month || '')}</td>
              <td>${Number(m.booking_count || m.bookings || 0)}</td>
              <td class="fw-bold text-olive">${formatPeso(m.total_sales || m.revenue || 0)}</td>
            </tr>
          `).join('');
          monthlyBody.dataset.mobilePage = '0';
          window.MardiMobilePager?.apply(monthlyBody, 'tr.report-row', 'reportMonthlyMobilePager', 5);
        }
      }

      const pkgBody = document.getElementById('reportPackageBody');
      if (pkgBody) {
        if (byPkg.length === 0) {
          pkgBody.innerHTML = '<tr><td colspan="3" class="text-center text-muted-brand py-4">No package sales recorded for this range.</td></tr>';
          document.getElementById('reportPkgMobilePager')?.classList.add('d-none');
        } else {
          pkgBody.innerHTML = byPkg.map((p) => `
            <tr class="report-row">
              <td class="fw-semibold">${esc(p.package_name || p.name || '')}</td>
              <td>${Number(p.booking_count || p.bookings || 0)}</td>
              <td class="fw-bold text-olive">${formatPeso(p.total_sales || p.revenue || 0)}</td>
            </tr>
          `).join('');
          pkgBody.dataset.mobilePage = '0';
          window.MardiMobilePager?.apply(pkgBody, 'tr.report-row', 'reportPkgMobilePager', 5);
        }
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
        if (eventsSearchEl?.value.trim()) qs.set('search', eventsSearchEl.value.trim());
        const list = await window.apiFetch(`/api/bookings/admin_list.php?${qs.toString()}`);
        const rows = Array.isArray(list.rows) ? list.rows : [];
        if (rows.length === 0) {
          eventsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-brand py-4">No bookings in this date range.</td></tr>';
          document.getElementById('reportEventsMobilePager')?.classList.add('d-none');
        } else {
          eventsBody.innerHTML = rows.map((b) => `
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
        }
      } catch (_) {
        // Keep clean state
      }
    }
  }

  refreshReportsFn = refreshReports;

  if (startInput && endInput) {
    startInput.addEventListener('change', () => {
      syncExportHref();
      refreshReports();
    });
    endInput.addEventListener('change', () => {
      syncExportHref();
      refreshReports();
    });
    exportTypeEl?.addEventListener('change', syncExportHref);
    eventsSearchEl?.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(refreshReports, 300);
    });
    syncExportHref();
    refreshReports();
  }
}

function initExcelImporter() {
  const previewForm = document.getElementById('excelPreviewForm');
  const fileInput = document.getElementById('excelImportFile');
  const previewBtn = document.getElementById('excelPreviewBtn');
  const previewPanel = document.getElementById('excelPreviewPanel');
  const summaryEl = document.getElementById('excelPreviewSummary');
  const errorsBox = document.getElementById('excelErrorsBox');
  const tablesEl = document.getElementById('excelPreviewTables');
  const commitBtn = document.getElementById('excelCommitBtn');
  const resetBtn = document.getElementById('excelResetBtn');
  const resultEl = document.getElementById('excelCommitResult');

  if (!previewForm || !fileInput || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  let stagedImportToken = '';

  function clearPreview() {
    stagedImportToken = '';
    previewPanel?.classList.add('d-none');
    if (summaryEl) summaryEl.innerHTML = '';
    if (errorsBox) {
      errorsBox.innerHTML = '';
      errorsBox.classList.add('d-none');
    }
    if (tablesEl) tablesEl.innerHTML = '';
    previewForm.reset();
  }

  resetBtn?.addEventListener('click', clearPreview);

  previewForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      window.MardiUI?.showToast('Please select a .xlsx file first.', 'error');
      return;
    }

    const fd = new FormData();
    fd.append('excel_file', file);

    if (previewBtn) previewBtn.disabled = true;
    resultEl?.classList.add('d-none');

    try {
      const data = await window.apiFetch('/api/import/excel_preview.php', {
        method: 'POST',
        body: fd,
      });

      stagedImportToken = data.import_token || '';
      const s = data.summary || {};
      const bValid = Number(s.bookings_valid || 0);
      const stValid = Number(s.stock_valid || 0);
      const expValid = Number(s.expenses_valid || 0);
      const errCount = Number(s.error_count || 0);

      if (summaryEl) {
        summaryEl.innerHTML = `
          <span class="badge rounded-pill text-bg-success">Bookings: ${bValid}</span>
          <span class="badge rounded-pill text-bg-primary">Stock: ${stValid}</span>
          <span class="badge rounded-pill text-bg-secondary">Expenses: ${expValid}</span>
          <span class="badge rounded-pill ${errCount > 0 ? 'text-bg-warning text-dark' : 'text-bg-light border text-dark'}">Warnings/Errors: ${errCount}</span>
        `;
      }

      const errs = Array.isArray(data.errors) ? data.errors : [];
      if (errorsBox) {
        if (errs.length > 0) {
          errorsBox.innerHTML = `<strong>Skipped / Invalid Rows (${errs.length}):</strong><ul class="mb-0 mt-1 ps-3">${errs.map((er) => `<li>${esc(er)}</li>`).join('')}</ul>`;
          errorsBox.classList.remove('d-none');
        } else {
          errorsBox.classList.add('d-none');
          errorsBox.innerHTML = '';
        }
      }

      const pr = data.preview_rows || {};
      const blocks = [];
      if (Array.isArray(pr.bookings) && pr.bookings.length > 0) {
        blocks.push(`
          <div>
            <h3 class="h6 mb-2">Bookings Sample (first ${pr.bookings.length} of ${bValid})</h3>
            <div class="brand-table-wrap">
              <table class="table table-sm table-striped brand-table mb-0">
                <thead><tr><th>Date</th><th>Client</th><th>Event</th><th>Package / Pax</th><th>Total</th><th>Paid</th></tr></thead>
                <tbody>${pr.bookings.map((r) => `
                  <tr>
                    <td>${esc(r.event_date || '')}</td>
                    <td>${esc(r.full_name || '')}</td>
                    <td>${esc(r.event_type || '')}</td>
                    <td>${esc(r.package_label || '')} ${r.pax_label ? `(${esc(r.pax_label)})` : ''}</td>
                    <td>${formatPeso(r.total_price || 0)}</td>
                    <td>${formatPeso(r.paid_amount || 0)}</td>
                  </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>
        `);
      }
      if (Array.isArray(pr.stock) && pr.stock.length > 0) {
        blocks.push(`
          <div>
            <h3 class="h6 mb-2">Stock Sample (first ${pr.stock.length} of ${stValid})</h3>
            <div class="brand-table-wrap">
              <table class="table table-sm table-striped brand-table mb-0">
                <thead><tr><th>Item</th><th>Category</th><th>Qty</th><th>Unit</th><th>Reorder</th></tr></thead>
                <tbody>${pr.stock.map((r) => `
                  <tr>
                    <td>${esc(r.item_name || '')}</td>
                    <td>${esc(r.category || '')}</td>
                    <td>${Number(r.quantity || 0)}</td>
                    <td>${esc(r.unit_of_measure || '')}</td>
                    <td>${Number(r.reorder_threshold || 0)}</td>
                  </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>
        `);
      }
      if (Array.isArray(pr.expenses) && pr.expenses.length > 0) {
        blocks.push(`
          <div>
            <h3 class="h6 mb-2">Expenses Sample (first ${pr.expenses.length} of ${expValid})</h3>
            <div class="brand-table-wrap">
              <table class="table table-sm table-striped brand-table mb-0">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th></tr></thead>
                <tbody>${pr.expenses.map((r) => `
                  <tr>
                    <td>${esc(r.transaction_date || '')}</td>
                    <td>${esc(r.category || '')}</td>
                    <td>${esc(r.description || '')}</td>
                    <td>${formatPeso(r.amount || 0)}</td>
                  </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>
        `);
      }
      if (tablesEl) {
        tablesEl.innerHTML = blocks.length > 0
          ? blocks.join('')
          : '<p class="small text-muted-brand mb-0">No valid rows parsed to preview.</p>';
      }

      if (commitBtn) {
        commitBtn.disabled = !stagedImportToken || (bValid + stValid + expValid === 0);
      }
      previewPanel?.classList.remove('d-none');
      window.MardiUI?.showToast('Workbook parsed. Review preview before committing.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to preview Excel file.', 'error');
    } finally {
      if (previewBtn) previewBtn.disabled = false;
    }
  });

  commitBtn?.addEventListener('click', async () => {
    if (!stagedImportToken) {
      window.MardiUI?.showToast('No staged import token. Upload and preview a file first.', 'error');
      return;
    }
    commitBtn.disabled = true;
    try {
      const res = await window.apiFetch('/api/import/excel_commit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ import_token: stagedImportToken }),
      });

      const msg = `Committed: ${Number(res.imported_bookings || 0)} bookings (${Number(res.skipped_duplicates || 0)} duplicates skipped), ${Number(res.imported_customers || 0)} customers, ${Number(res.imported_stock || 0)} stock items, ${Number(res.imported_expenses || 0)} expenses.`;
      if (resultEl) {
        resultEl.textContent = msg;
        resultEl.classList.remove('d-none');
      }
      clearPreview();
      window.MardiUI?.showToast('Historical import committed successfully.', 'success');
      if (typeof refreshReportsFn === 'function') await refreshReportsFn();
    } catch (err) {
      commitBtn.disabled = false;
      window.MardiUI?.showToast(err.message || 'Failed to commit historical import.', 'error');
    }
  });
}
