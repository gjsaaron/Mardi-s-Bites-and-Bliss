/**
 * Owner Dashboard interactions:
 * - Loads live summary from /api/dashboard/summary.php
 * - Loads low-stock items from /api/inventory/list.php?low_stock_only=1
 * - Loads pending requests & unpaid balances from /api/bookings/admin_list.php
 * - Renders monthly sales chart via Chart.js from /api/finance/sales_summary.php
 */

let ownerSalesChartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
  initSalesChart();
  initPrepTaskToggles();
  loadLiveDashboard();
});

function formatOffsetDate(isoDate, offsetDays) {
  if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(String(isoDate))) return '—';
  const [y, m, d] = String(isoDate).split('-').map(Number);
  const dt = new Date(y, m - 1, d + offsetDays);
  return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

async function loadLiveDashboard() {
  if (!window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';

  // Sync welcome name with authenticated admin
  const topbarName = document.getElementById('ownerAdminName');
  const dashName = document.getElementById('dashAdminName');
  if (dashName && topbarName && topbarName.textContent.trim()) {
    dashName.textContent = topbarName.textContent.trim();
  }

  // 1. Dashboard Summary (upcoming 7d, inventory health, pending counts)
  try {
    const summary = await window.apiFetch('/api/dashboard/summary.php');
    const upcoming = Array.isArray(summary.upcoming_events_7d) ? summary.upcoming_events_7d : [];
    const inv = summary.inventory_health || {};
    const pending = summary.pending_counts || {};

    const kpiUpcoming = document.getElementById('kpiUpcomingCount');
    const kpiPending = document.getElementById('kpiPendingCount');
    const kpiLowStock = document.getElementById('kpiLowStockCount');
    const kpiInvTotal = document.getElementById('kpiInventoryTotal');

    if (kpiUpcoming) kpiUpcoming.textContent = String(upcoming.length);
    if (kpiPending) {
      const totalPending = Number(pending.reviews || 0) + Number(pending.quotes || 0) + Number(pending.receipts || 0);
      kpiPending.textContent = String(totalPending);
    }
    if (kpiLowStock) kpiLowStock.textContent = String(Number(inv.low_stock_count || 0));
    if (kpiInvTotal) {
      const totalItems = Number(inv.total_items || 0);
      const shortageEvents = Number(inv.shortage_events_count || 0);
      if (shortageEvents > 0) {
        kpiInvTotal.textContent = `${totalItems} tracked items · ${shortageEvents} shortage event${shortageEvents === 1 ? '' : 's'} (3–7d)`;
        kpiInvTotal.classList.remove('text-muted-brand');
        kpiInvTotal.classList.add('text-chocolate', 'fw-semibold');
      } else {
        kpiInvTotal.textContent = `${totalItems} tracked items · No 3–7d shortages`;
        kpiInvTotal.classList.add('text-muted-brand');
        kpiInvTotal.classList.remove('text-chocolate', 'fw-semibold');
      }
    }

    const weeklyEmpty = document.getElementById('dashWeeklyEmpty');
    const weeklyWrap = document.getElementById('dashWeeklyTableWrap');
    const weeklyBody = document.getElementById('dashWeeklyBody');
    if (weeklyBody && weeklyWrap && weeklyEmpty) {
      if (upcoming.length === 0) {
        weeklyBody.innerHTML = '';
        weeklyWrap.classList.add('d-none');
        weeklyEmpty.classList.remove('d-none');
      } else {
        weeklyEmpty.classList.add('d-none');
        weeklyWrap.classList.remove('d-none');
        weeklyBody.innerHTML = upcoming.map((ev) => `
          <tr>
            <td>
              <div class="fw-semibold">${esc(ev.event_date || '')}</div>
              <div class="small text-muted-brand">${esc(ev.event_time || 'TBD')}</div>
            </td>
            <td>
              <div class="fw-semibold">${esc(ev.event_type || 'Event')} (${esc(ev.reference_code || '')})</div>
              <div class="small text-muted-brand">${esc(ev.event_location || '')}</div>
            </td>
            <td>${esc((ev.client_name || ev.customer_name) || 'Guest')}</td>
            <td class="small">${esc(formatOffsetDate(ev.event_date, -3))}</td>
            <td class="small">${esc(formatOffsetDate(ev.event_date, -2))}</td>
            <td><span class="badge rounded-pill text-bg-secondary">${esc(ev.status || '')}</span></td>
            <td>
              <a class="btn btn-brand-outline btn-sm-touch"
                 href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(ev.id)}">
                View
              </a>
            </td>
          </tr>
        `).join('');
        weeklyBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(weeklyBody, 'tr', 'dashWeeklyMobilePager', 5);
      }
    }

    // Recent Payment Receipts (hydrated directly from dashboard summary, no N+1 detail calls)
    const receiptsGrid = document.getElementById('dashReceiptsGrid');
    if (receiptsGrid) {
      const receipts = Array.isArray(summary.recent_receipts) ? summary.recent_receipts : [];
      const cleanBaseUrl = baseUrl.replace(/\/+$/, '');
      if (receipts.length === 0) {
        receiptsGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No payment receipts uploaded yet.</p></div>';
      } else {
        receiptsGrid.innerHTML = receipts.slice(0, 6).map((proof) => {
          const st = String(proof.verification_status || 'Pending');
          const badgeCls = st === 'Verified' ? 'text-bg-success' : (st === 'Rejected' ? 'text-bg-danger' : 'text-bg-warning text-dark');
          const proofId = proof.proof_id || proof.id;
          const imgUrl = `${cleanBaseUrl}/api/bookings/receipt_image.php?proof_id=${encodeURIComponent(proofId)}`;
          return `
            <div class="col-md-6 col-lg-4">
              <div class="card brand-card-warm rounded-4 p-3 h-100 d-flex flex-column gap-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-semibold">${esc(proof.reference_code || `#${proof.booking_id}`)}</div>
                    <div class="small text-muted-brand">${esc(proof.client_name || 'Client')}</div>
                  </div>
                  <span class="badge rounded-pill ${badgeCls}">${esc(st)}</span>
                </div>
                <a href="${imgUrl}" target="_blank" rel="noopener" class="d-block bg-white rounded border p-1 text-center">
                  <img src="${imgUrl}" alt="Receipt #${esc(proofId)}" class="img-fluid rounded" style="max-height: 150px; object-fit: contain;">
                </a>
                <div class="small text-muted-brand">
                  ${esc(proof.payment_stage === 'Full_Balance' ? 'Full Balance' : 'Down Payment')} &middot; <strong>${formatPeso(proof.verified_amount ?? proof.amount_claimed)}</strong>
                </div>
                <a class="btn btn-brand-outline btn-sm-touch mt-auto"
                   href="${cleanBaseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(proof.booking_id)}">
                  View Booking
                </a>
              </div>
            </div>
          `;
        }).join('');
        receiptsGrid.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(receiptsGrid, ':scope > div', 'dashReceiptsMobilePager', 5);
      }
    }
  } catch (err) {
    window.MardiUI?.showToast(err.message || 'Unable to load dashboard summary.', 'error');
  }

  // 2. Preparation Tasks (derived from readiness & upcoming 7d events)
  try {
    const readiness = await window.apiFetch('/api/inventory/readiness.php?days_from=0&days_to=7');
    const prepListEl = document.getElementById('dashPrepList');
    if (prepListEl) {
      const events = Array.isArray(readiness.events) ? readiness.events : [];
      const shortages = Array.isArray(readiness.shortages) ? readiness.shortages : [];
      const tasks = [];

      shortages.forEach((s) => {
        tasks.push({
          key: `shortage-${s.item_name}`,
          title: `Source ${s.deficit} more ${s.item_name} (need ${s.required_qty}, on hand ${s.current_stock})`,
          sub: 'Inventory shortage for upcoming 7-day events',
          due: 'Restock Needed',
          urgent: true,
        });
      });

      events.forEach((ev) => {
        const ref = ev.reference_code || `#${ev.id || ''}`;
        tasks.push({
          key: `prep-${ref}-${ev.event_date}`,
          title: `Ingredient prep & packing for ${ev.event_type || 'Event'}`,
          sub: `${(ev.client_name || ev.customer_name) || 'Client'} (${ref}) · ${ev.event_date || ''}`,
          due: `Event ${ev.event_date || ''}`,
          urgent: false,
        });
      });

      if (tasks.length === 0) {
        prepListEl.innerHTML = '<p class="small text-muted-brand mb-0">No preparation tasks due in the next 7 days.</p>';
      } else {
        prepListEl.innerHTML = tasks.map((t) => {
          const isDone = localStorage.getItem(`mbb_prep_${t.key}`) === '1';
          return `
            <label class="prep-task-row d-flex flex-wrap justify-content-between align-items-center gap-2 ${isDone ? 'is-done' : ''}">
              <div class="d-flex align-items-center gap-3 mb-0 flex-grow-1" style="min-width: 0;">
                <input class="form-check-input prep-task-checkbox m-0 flex-shrink-0"
                       type="checkbox"
                       data-task-key="${esc(t.key)}"
                       data-task-title="${esc(t.title)}"
                       ${isDone ? 'checked' : ''}>
                <div class="form-check-label">
                  <span class="fw-semibold prep-task-title d-block">${esc(t.title)}</span>
                  <span class="small text-muted-brand d-block">${esc(t.sub)}</span>
                </div>
              </div>
              <span class="badge rounded-pill ${t.urgent ? 'text-bg-warning text-dark' : 'text-bg-light border text-dark'}">
                ${esc(t.due)}
              </span>
            </label>
          `;
        }).join('');
        prepListEl.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(prepListEl, '.prep-task-row', 'dashPrepMobilePager', 5);
      }
    }
  } catch (_) {
    // Keep clean empty state
  }

  // 3. Low-Stock Alerts
  try {
    const lowStock = await window.apiFetch('/api/inventory/list.php?low_stock_only=1&limit=6&offset=0');
    const grid = document.getElementById('dashLowStockGrid');
    if (grid) {
      const rows = Array.isArray(lowStock.rows) ? lowStock.rows : [];
      if (rows.length === 0) {
        grid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">All tracked inventory items are currently above reorder thresholds.</p></div>';
      } else {
        grid.innerHTML = rows.map((item) => {
          const qty = Number(item.current_stock || 0);
          const isOut = qty <= 0;
          return `
            <div class="col-md-4">
              <div class="card brand-card-warm rounded-4 p-3 h-100 d-flex flex-column justify-content-between gap-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <h3 class="h6 mb-0">${esc(item.item_name)}</h3>
                  <span class="badge rounded-pill ${isOut ? 'text-bg-danger' : 'text-bg-warning text-dark'}">
                    ${isOut ? 'Out of Stock' : 'Low Stock'}
                  </span>
                </div>
                <div class="small text-muted-brand">
                  Current: <strong>${qty} ${esc(item.unit_of_measure)}</strong>
                  (Reorder at ${Number(item.reorder_threshold || 0)})
                </div>
                <a class="btn btn-brand btn-sm-touch w-100" href="${baseUrl}/pages/owner/inventory.php">
                  Restock Item
                </a>
              </div>
            </div>
          `;
        }).join('');
        grid.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(grid, ':scope > div', 'dashLowStockMobilePager', 5);
      }
    }
  } catch (_) {
    // Keep clean empty state
  }

  // 3. Pending Requests & Unpaid Balances
  try {
    const listData = await window.apiFetch('/api/bookings/admin_list.php?limit=25&offset=0');
    const allRows = Array.isArray(listData.rows) ? listData.rows : [];

    const pendingRows = allRows.filter((b) =>
      ['Pending Review', 'Awaiting Down Payment', 'Quote Sent'].includes(String(b.status || ''))
    );
    const pendingListEl = document.getElementById('dashPendingList');
    if (pendingListEl) {
      if (pendingRows.length === 0) {
        pendingListEl.innerHTML = '<p class="small text-muted-brand mb-0">No pending booking requests right now.</p>';
      } else {
        pendingListEl.innerHTML = pendingRows.slice(0, 5).map((req) => `
          <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <div class="fw-semibold">${esc(req.event_type || 'Event')} (${esc(req.reference_code || '')})</div>
              <div class="small text-muted-brand">
                ${esc((req.client_name || req.customer_name) || '')} &middot; ${esc(req.event_date || '')} &middot; ${formatPeso(req.total_price)}
              </div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge rounded-pill text-bg-warning text-dark">${esc(req.status || '')}</span>
              <a class="btn btn-brand-outline btn-sm-touch"
                 href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(req.id)}">
                Review
              </a>
            </div>
          </div>
        `).join('');
      }
    }

    const unpaidRows = allRows.filter((b) => {
      const bal = Number(b.balance_due ?? (Number(b.total_price || 0) - Number(b.amount_paid_total || 0)));
      return bal > 0 && !['Cancelled', 'Rejected'].includes(String(b.status || ''));
    });
    const unpaidListEl = document.getElementById('dashUnpaidList');
    if (unpaidListEl) {
      if (unpaidRows.length === 0) {
        unpaidListEl.innerHTML = '<p class="small text-muted-brand mb-0">No unpaid balances on active bookings.</p>';
      } else {
        unpaidListEl.innerHTML = unpaidRows.slice(0, 5).map((u) => {
          const bal = Number(u.balance_due ?? (Number(u.total_price || 0) - Number(u.amount_paid_total || 0)));
          return `
            <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <div class="fw-semibold">${esc(u.event_type || 'Event')} (${esc(u.reference_code || '')})</div>
                <div class="small text-muted-brand">
                  Paid ${formatPeso(u.amount_paid_total)} of ${formatPeso(u.total_price)}
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-chocolate">${formatPeso(bal)} due</span>
                <a class="btn btn-brand-outline btn-sm-touch"
                   href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(u.id)}">
                  View
                </a>
              </div>
            </div>
          `;
        }).join('');
      }
    }
  } catch (_) {
    // Keep clean empty states
  }

  // 4. Sales Summary Chart & KPI
  try {
    const year = new Date().getFullYear();
    const sales = await window.apiFetch(`/api/finance/sales_summary.php?date_from=${year}-01-01&date_to=${year}-12-31`);
    const kpiSales = document.getElementById('kpiTotalSales');
    if (kpiSales) {
      kpiSales.textContent = formatPeso(sales.total_sales || 0);
    }

    if (ownerSalesChartInstance) {
      const months = Array.isArray(sales.by_month) ? sales.by_month : [];
      if (months.length > 0) {
        ownerSalesChartInstance.data.labels = months.map((m) => m.month_label || m.month || '');
        ownerSalesChartInstance.data.datasets[0].data = months.map((m) => Number(m.total_sales || m.revenue || 0));
      } else {
        ownerSalesChartInstance.data.labels = ['No sales recorded yet'];
        ownerSalesChartInstance.data.datasets[0].data = [0];
      }
      ownerSalesChartInstance.update();
    }
  } catch (_) {
    // Keep chart initialized
  }
}

function initSalesChart() {
  const canvas = document.getElementById('ownerSalesChart');
  if (!canvas || typeof Chart === 'undefined') return;

  ownerSalesChartInstance = new Chart(canvas, {
    type: 'line',
    data: {
      labels: ['Loading...'],
      datasets: [
        {
          label: 'Monthly Sales (₱)',
          data: [0],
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
  document.addEventListener('change', (e) => {
    const checkbox = e.target.closest('.prep-task-checkbox');
    if (!checkbox) return;
    const row = checkbox.closest('.prep-task-row');
    if (row) {
      row.classList.toggle('is-done', checkbox.checked);
    }
    const key = checkbox.getAttribute('data-task-key');
    if (key) {
      localStorage.setItem(`mbb_prep_${key}`, checkbox.checked ? '1' : '0');
    }
    const taskTitle = checkbox.getAttribute('data-task-title') || 'Preparation task';
    window.MardiUI?.showToast(
      checkbox.checked ? `Completed: ${taskTitle}` : `Reopened: ${taskTitle}`,
      'success'
    );
  });
}
