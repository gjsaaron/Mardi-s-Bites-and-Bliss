/**
 * Owner operational scripts for Inventory, Packages & Add-ons, Customers, Payments, and Settings.
 */

let reloadInventoryFn = null;

document.addEventListener('DOMContentLoaded', () => {
  initInventoryFilterAndRestock();
  initPackagesCatalogApi();
  initCustomersApi();
  initPaymentsAndExpensesApi();
  initSettingsHealthApi();
  initStandardOwnerForms();
});

function initInventoryFilterAndRestock() {
  const filterSelect = document.getElementById('inventoryStatusFilter');
  const tableBody = document.getElementById('inventoryTableBody');
  const emptyState = document.getElementById('inventoryEmptyState');
  const tableWrap = document.getElementById('inventoryTableWrap');

  if (tableBody && window.apiFetch) {
    const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

    async function loadInventory() {
      const lowOnly = filterSelect && filterSelect.value === 'low-only' ? '1' : '0';
      try {
        const data = await window.apiFetch(`/api/inventory/list.php?low_stock_only=${lowOnly}&limit=50&offset=0`);
        const rows = Array.isArray(data.rows) ? data.rows : [];
        if (rows.length === 0) {
          tableBody.innerHTML = '';
          emptyState?.classList.remove('d-none');
          tableWrap?.classList.add('d-none');
          return;
        }
        emptyState?.classList.add('d-none');
        tableWrap?.classList.remove('d-none');

        tableBody.innerHTML = rows.map((item) => {
          const qty = Number(item.current_stock || 0);
          const reorder = Number(item.reorder_threshold || 0);
          const isOut = qty <= 0;
          const isLow = qty <= reorder;
          const statusLabel = isOut ? 'Out of Stock' : (isLow ? 'Low Stock' : 'In Stock');
          const badgeClass = isOut ? 'text-bg-danger' : (isLow ? 'text-bg-warning text-dark' : 'text-bg-success');
          return `
            <tr class="inventory-row">
              <td class="fw-semibold">${esc(item.item_name)}</td>
              <td>${esc(item.category)}</td>
              <td><div class="fw-semibold">${qty} ${esc(item.unit_of_measure)}</div></td>
              <td>${reorder} ${esc(item.unit_of_measure)}</td>
              <td><span class="badge rounded-pill ${badgeClass}">${statusLabel}</span></td>
              <td>
                <button type="button"
                        class="btn btn-brand-outline btn-sm-touch"
                        data-bs-toggle="modal"
                        data-bs-target="#restockModal"
                        data-restock-id="${item.id}"
                        data-restock-item="${esc(item.item_name)}">
                  Restock
                </button>
              </td>
            </tr>
          `;
        }).join('');
      } catch (err) {
        tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load inventory.')}</td></tr>`;
      }
    }

    reloadInventoryFn = loadInventory;
    if (filterSelect) {
      filterSelect.addEventListener('change', loadInventory);
    }
    loadInventory();
  }

  const restockModalEl = document.getElementById('restockModal');
  if (restockModalEl) {
    const itemNameEl = document.getElementById('restockItemName');
    const restockForm = document.getElementById('restockForm');
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-restock-item]');
      if (!btn) return;
      if (itemNameEl) itemNameEl.value = btn.getAttribute('data-restock-item') || '';
      if (restockForm) restockForm.setAttribute('data-inventory-id', btn.getAttribute('data-restock-id') || '');
    });
  }
}

async function initPackagesCatalogApi() {
  const pkgGrid = document.getElementById('ownerPackagesGrid');
  const addonGrid = document.getElementById('ownerAddonsGrid');
  if ((!pkgGrid && !addonGrid) || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;

  try {
    const catalog = await window.apiFetch('/api/catalog/packages.php');
    const packages = Array.isArray(catalog.packages) ? catalog.packages : [];
    const addons = Array.isArray(catalog.addons) ? catalog.addons : [];

    if (pkgGrid) {
      if (packages.length === 0) {
        pkgGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No active packages found.</p></div>';
      } else {
        pkgGrid.innerHTML = packages.map((pkg) => {
          const tiersHtml = (pkg.tiers || []).map((t) =>
            `<span class="badge rounded-pill text-bg-light border text-dark">${t.pax_count} pax &mdash; ${formatPeso(t.price)}</span>`
          ).join(' ');
          return `
            <div class="col-md-6">
              <article class="owner-section-card owner-package-card p-3 p-md-4 h-100 d-flex flex-column">
                <h3 class="h5 mb-1">${esc(pkg.name)}</h3>
                <p class="small text-muted-brand mb-2">${esc(pkg.description || '')}</p>
                <div class="d-flex flex-wrap gap-1 mb-3">${tiersHtml}</div>
                <div class="small text-muted-brand mt-auto">${esc(pkg.inclusions_text || '')}</div>
              </article>
            </div>
          `;
        }).join('');
      }
    }

    if (addonGrid) {
      if (addons.length === 0) {
        addonGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No active add-ons found.</p></div>';
      } else {
        addonGrid.innerHTML = addons.map((addon) => {
          const tiersHtml = (addon.tiers || []).map((t) =>
            `<div class="d-flex justify-content-between small border-top pt-1 mt-1"><span>${esc(t.pax_label)}</span><strong class="text-chocolate">${formatPeso(t.price)}</strong></div>`
          ).join('');
          return `
            <div class="col-md-6">
              <article class="owner-section-card owner-package-card p-3 h-100 d-flex flex-column">
                <h3 class="h6 mb-1">${esc(addon.name)}</h3>
                <p class="small text-muted-brand mb-2">${esc(addon.description || '')}</p>
                <div class="mt-auto">${tiersHtml}</div>
              </article>
            </div>
          `;
        }).join('');
      }
    }
  } catch (err) {
    if (pkgGrid) pkgGrid.innerHTML = `<div class="col-12"><p class="small text-danger mb-0">${esc(err.message || 'Unable to load catalog.')}</p></div>`;
  }
}

async function initCustomersApi() {
  const grid = document.getElementById('customersGrid');
  if (!grid || !window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

  try {
    const data = await window.apiFetch('/api/customers/list.php?repeat_only=0&limit=50&offset=0');
    const rows = Array.isArray(data.rows) ? data.rows : [];
    if (rows.length === 0) {
      grid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No customer records yet.</p></div>';
      return;
    }

    grid.innerHTML = rows.map((c) => `
      <div class="col-md-6">
        <article class="owner-section-card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
              <div>
                <h2 class="h5 mb-0">${esc(c.full_name)}</h2>
                <div class="small text-muted-brand">Customer #${esc(c.id)}</div>
              </div>
              ${c.is_repeat_customer ? '<span class="status-badge status-badge--confirmed"><i class="bi bi-star-fill" aria-hidden="true"></i><span>Repeat Customer</span></span>' : ''}
            </div>
            <ul class="list-unstyled small d-flex flex-column gap-1 mb-3">
              <li><i class="bi bi-telephone me-2 text-golden" aria-hidden="true"></i>${esc(c.phone_normalized || '')}</li>
              <li><i class="bi bi-envelope me-2 text-golden" aria-hidden="true"></i>${esc(c.email || 'No email')}</li>
            </ul>
          </div>
          <div class="card brand-card-warm rounded-4 p-3 d-flex flex-row justify-content-between align-items-center">
            <div>
              <div class="small text-muted-brand">Total Bookings</div>
              <div class="fw-bold">${Number(c.total_bookings_count || 0)} events</div>
            </div>
          </div>
        </article>
      </div>
    `).join('');
  } catch (err) {
    grid.innerHTML = `<div class="col-12"><p class="small text-danger mb-0">${esc(err.message || 'Unable to load customers.')}</p></div>`;
  }
}

async function initPaymentsAndExpensesApi() {
  const balancesBody = document.getElementById('payBalancesBody');
  const expensesBody = document.getElementById('payExpensesBody');
  if ((!balancesBody && !expensesBody) || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const year = new Date().getFullYear();

  try {
    const cf = await window.apiFetch(`/api/finance/cashflow_summary.php?date_from=${year}-01-01&date_to=${year}-12-31`);
    const elIn = document.getElementById('payCollected');
    const elBal = document.getElementById('payBalances');
    const elOut = document.getElementById('payExpenses');
    const elNet = document.getElementById('payNet');
    if (elIn) elIn.textContent = formatPeso(cf.total_money_in || 0);
    if (elBal) elBal.textContent = formatPeso(cf.collectibles_due || 0);
    if (elOut) elOut.textContent = formatPeso(cf.total_money_out || 0);
    if (elNet) elNet.textContent = formatPeso(cf.net_cash_flow || 0);
  } catch (_) {
    // Keep 0.00 defaults
  }

  if (balancesBody) {
    try {
      const list = await window.apiFetch('/api/bookings/admin_list.php?limit=30&offset=0');
      const rows = Array.isArray(list.rows) ? list.rows : [];
      if (rows.length === 0) {
        balancesBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-brand py-4">No bookings recorded yet.</td></tr>';
      } else {
        balancesBody.innerHTML = rows.map((b) => {
          const bal = Number(b.balance_due ?? (Number(b.total_price || 0) - Number(b.amount_paid_total || 0)));
          return `
            <tr>
              <td class="fw-semibold">${esc(b.reference_code || `#${b.id}`)}</td>
              <td>
                <div class="fw-semibold">${esc(b.event_type || 'Event')}</div>
                <div class="small text-muted-brand">${esc((b.client_name || b.customer_name) || '')}</div>
              </td>
              <td>${formatPeso(b.total_price)}</td>
              <td>${formatPeso(b.amount_paid_total)}</td>
              <td class="fw-semibold ${bal > 0 ? 'text-chocolate' : ''}">${formatPeso(bal)}</td>
              <td><span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span></td>
            </tr>
          `;
        }).join('');
      }
    } catch (err) {
      balancesBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load balances.')}</td></tr>`;
    }
  }

  if (expensesBody) {
    try {
      const ledger = await window.apiFetch('/api/finance/ledger.php?type=Money_Out&limit=30&offset=0');
      const rows = Array.isArray(ledger.rows) ? ledger.rows : [];
      if (rows.length === 0) {
        expensesBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted-brand py-4">No expenses recorded yet.</td></tr>';
      } else {
        expensesBody.innerHTML = rows.map((exp) => `
          <tr>
            <td>${esc(exp.transaction_date || '')}</td>
            <td><span class="badge rounded-pill text-bg-light border text-dark">${esc(exp.category || '')}</span></td>
            <td>${esc(exp.description || '')}</td>
            <td class="fw-semibold">${formatPeso(exp.amount)}</td>
          </tr>
        `).join('');
      }
    } catch (err) {
      expensesBody.innerHTML = `<tr><td colspan="4" class="text-center text-danger py-4">${esc(err.message || 'Unable to load expenses.')}</td></tr>`;
    }
  }
}

async function initSettingsHealthApi() {
  const statusEl = document.getElementById('settingsDbHealth');
  if (!statusEl || !window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

  try {
    const health = await window.apiFetch('/api/system/health.php');
    statusEl.innerHTML = `
      <div><strong>Database:</strong> ${esc(health.database_name)} (${esc(health.node_role)})</div>
      <div><strong>Host / Port:</strong> ${esc(health.server_addr)} : ${esc(health.server_port)}</div>
      <div><strong>Ledger Rows:</strong> ${Number(health.ledger_row_count || 0).toLocaleString()}</div>
    `;
  } catch (err) {
    statusEl.innerHTML = `<span class="text-danger">${esc(err.message || 'Database health unavailable.')}</span>`;
  }
}

function initStandardOwnerForms() {
  const configs = [
    { id: 'restockForm', modalId: 'restockModal', toast: 'Inventory restock logged.' },
    { id: 'addInventoryItemForm', modalId: 'addInventoryItemModal', toast: 'Inventory item saved.' },
    { id: 'addExpenseForm', modalId: 'addExpenseModal', toast: 'Expense recorded.' },
    { id: 'ownerSettingsForm', modalId: null, toast: 'Settings saved successfully.' },
  ];

  configs.forEach((cfg) => {
    const form = document.getElementById(cfg.id);
    if (!form) return;

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!form.checkValidity()) {
        form.classList.add('was-validated');
        window.MardiUI?.showToast('Please fill in all required fields.', 'error');
        return;
      }

      if (cfg.id === 'restockForm' && window.apiFetch) {
        const itemId = parseInt(form.getAttribute('data-inventory-id') || '0', 10);
        if (itemId > 0) {
          try {
            await window.apiFetch('/api/inventory/adjust.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                inventory_item_id: itemId,
                change_type: 'Stock_In',
                quantity_change: parseFloat(document.getElementById('restockQty').value || '0'),
                remarks: document.getElementById('restockSupplier')?.value.trim() || 'Restock',
              }),
            });
            if (typeof reloadInventoryFn === 'function') await reloadInventoryFn();
          } catch (err) {
            window.MardiUI?.showToast(err.message || 'Restock failed.', 'error');
            return;
          }
        }
      }

      if (cfg.id === 'addInventoryItemForm' && window.apiFetch) {
        try {
          await window.apiFetch('/api/inventory/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              id: null,
              item_name: document.getElementById('newItemName').value.trim(),
              category: document.getElementById('newItemCategory').value.trim(),
              unit_of_measure: document.getElementById('newItemUnit').value.trim(),
              current_stock: parseFloat(document.getElementById('newItemStock').value || '0'),
              reorder_threshold: parseFloat(document.getElementById('newItemReorder').value || '0'),
            }),
          });
          if (typeof reloadInventoryFn === 'function') await reloadInventoryFn();
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Failed to save inventory item.', 'error');
          return;
        }
      }

      if (cfg.id === 'addExpenseForm' && window.apiFetch) {
        try {
          await window.apiFetch('/api/finance/expense_create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              category: document.getElementById('expCategory').value,
              description: document.getElementById('expDesc').value.trim(),
              amount: parseFloat(document.getElementById('expAmount').value || '0'),
              transaction_date: new Date().toISOString().slice(0, 10),
            }),
          });
          await initPaymentsAndExpensesApi();
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Failed to record expense.', 'error');
          return;
        }
      }

      if (cfg.modalId && typeof bootstrap !== 'undefined') {
        const modalEl = document.getElementById(cfg.modalId);
        if (modalEl) {
          bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        form.reset();
      }
      form.classList.remove('was-validated');
      window.MardiUI?.showToast(cfg.toast, 'success');
    });
  });
}
