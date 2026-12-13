/**
 * Owner operational scripts for Inventory, Packages & Add-ons, Customers, Payments, and Settings.
 */

let reloadInventoryFn = null;
let reloadPackagesFn = null;
let reloadExpensesFn = null;

function getLocalIsoDate(offsetDays = 0) {
  const dt = new Date();
  dt.setHours(0, 0, 0, 0);
  dt.setDate(dt.getDate() + offsetDays);
  const y = dt.getFullYear();
  const m = String(dt.getMonth() + 1).padStart(2, '0');
  const d = String(dt.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function debounce(fn, delayMs = 300) {
  let timer = null;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delayMs);
  };
}

document.addEventListener('DOMContentLoaded', () => {
  initInventoryFilterAndRestock();
  initPackagesCatalogApi();
  initCustomersApi();
  initPaymentsAndExpensesApi();
  initSettingsHealthApi();
  initStandardOwnerForms();
});

function initInventoryFilterAndRestock() {
  const searchInput = document.getElementById('inventorySearchInput');
  const categorySelect = document.getElementById('inventoryCategoryFilter');
  const filterSelect = document.getElementById('inventoryStatusFilter');
  const includeInactiveEl = document.getElementById('inventoryIncludeInactive');
  const tableBody = document.getElementById('inventoryTableBody');
  const emptyState = document.getElementById('inventoryEmptyState');
  const tableWrap = document.getElementById('inventoryTableWrap');

  if (tableBody && window.apiFetch) {
    const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
    const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
    let inventoryRowsById = {};

    async function loadInventory() {
      const lowOnly = filterSelect && filterSelect.value === 'low-only' ? '1' : '0';
      const category = categorySelect ? categorySelect.value.trim() : '';
      const search = searchInput ? searchInput.value.trim() : '';
      const includeInactive = includeInactiveEl && includeInactiveEl.checked ? '1' : '0';

      const params = new URLSearchParams({
        low_stock_only: lowOnly,
        include_inactive: includeInactive,
        limit: '100',
        offset: '0',
      });
      if (category) params.set('category', category);
      if (search) params.set('search', search);

      try {
        const data = await window.apiFetch(`/api/inventory/list.php?${params.toString()}`);
        const rows = Array.isArray(data.rows) ? data.rows : [];
        inventoryRowsById = {};
        rows.forEach((r) => { inventoryRowsById[r.id] = r; });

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
          const unitCost = Number(item.unit_cost || 0);
          const isActive = item.is_active !== false;
          const isOut = qty <= 0;
          const isLow = qty <= reorder;
          const statusLabel = !isActive
            ? 'Inactive'
            : (isOut ? 'Out of Stock' : (isLow ? 'Low Stock' : 'In Stock'));
          const badgeClass = !isActive
            ? 'text-bg-secondary'
            : (isOut ? 'text-bg-danger' : (isLow ? 'text-bg-warning text-dark' : 'text-bg-success'));

          return `
            <tr class="inventory-row ${!isActive ? 'opacity-75' : ''}">
              <td class="fw-semibold">${esc(item.item_name)}</td>
              <td>${esc(item.category)}</td>
              <td><div class="fw-semibold">${qty} ${esc(item.unit_of_measure)}</div></td>
              <td>${formatPeso(unitCost)}</td>
              <td>${reorder} ${esc(item.unit_of_measure)}</td>
              <td><span class="badge rounded-pill ${badgeClass}">${statusLabel}</span></td>
              <td>
                <button type="button"
                        class="btn btn-brand-outline btn-sm-touch"
                        data-edit-inventory-id="${item.id}">
                  Edit
                </button>
              </td>
            </tr>
          `;
        }).join('');
        tableBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(tableBody, 'tr.inventory-row', 'inventoryMobilePager', 5);
      } catch (err) {
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">${esc(err.message || 'Unable to load inventory.')}</td></tr>`;
      }
    }

    reloadInventoryFn = loadInventory;
    filterSelect?.addEventListener('change', loadInventory);
    categorySelect?.addEventListener('change', loadInventory);
    includeInactiveEl?.addEventListener('change', loadInventory);
    searchInput?.addEventListener('input', debounce(loadInventory, 300));
    loadInventory();

    // Open Add Modal (reset to create mode)
    const resetAddInventoryModal = () => {
      const form = document.getElementById('addInventoryItemForm');
      form?.reset();
      form?.classList.remove('was-validated');
      const idEl = document.getElementById('editInventoryId');
      const titleEl = document.getElementById('addInventoryItemModalLabel');
      const stockWrap = document.getElementById('newItemStockWrap');
      const stockEl = document.getElementById('newItemStock');
      const activeEl = document.getElementById('newItemIsActive');
      if (idEl) idEl.value = '';
      if (titleEl) titleEl.textContent = 'Add Inventory Item';
      if (stockWrap) stockWrap.classList.remove('d-none');
      if (stockEl) { stockEl.required = true; stockEl.value = '10'; }
      if (activeEl) activeEl.checked = true;
      document.getElementById('editStockAdjustWrap')?.classList.add('d-none');
      document.getElementById('deleteInventoryItemBtn')?.classList.add('d-none');
    };
    document.getElementById('openAddInventoryBtn')?.addEventListener('click', resetAddInventoryModal);
    document.getElementById('openAddInventoryBtnMobile')?.addEventListener('click', resetAddInventoryModal);

    // Edit / Adjust & Delete button handlers
    tableBody.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-edit-inventory-id]');
      if (editBtn) {
        const id = Number(editBtn.getAttribute('data-edit-inventory-id') || '0');
        const item = inventoryRowsById[id];
        if (!item) return;

        document.getElementById('editInventoryId').value = String(item.id);
        document.getElementById('addInventoryItemModalLabel').textContent = 'Edit Inventory Item';
        document.getElementById('newItemName').value = item.item_name || '';
        document.getElementById('newItemCategory').value = item.category || '';
        document.getElementById('newItemUnit').value = item.unit_of_measure || '';
        document.getElementById('newItemReorder').value = String(item.reorder_threshold ?? 0);
        document.getElementById('newItemUnitCost').value = String(item.unit_cost ?? 0);
        document.getElementById('newItemIsActive').checked = item.is_active !== false;

        const stockWrap = document.getElementById('newItemStockWrap');
        const stockEl = document.getElementById('newItemStock');
        if (stockWrap) stockWrap.classList.add('d-none');
        if (stockEl) { stockEl.required = false; stockEl.value = String(item.current_stock ?? 0); }

        const adjWrap = document.getElementById('editStockAdjustWrap');
        const adjCur = document.getElementById('editCurrentStockDisplay');
        const adjType = document.getElementById('editAdjustType');
        const adjQty = document.getElementById('editAdjustQty');
        const adjRem = document.getElementById('editAdjustRemarks');
        const delModalBtn = document.getElementById('deleteInventoryItemBtn');
        if (adjWrap) adjWrap.classList.remove('d-none');
        if (adjCur) adjCur.textContent = `Current: ${Number(item.current_stock ?? 0)} ${item.unit_of_measure || ''}`;
        if (adjType) adjType.value = '';
        if (adjQty) adjQty.value = '';
        if (adjRem) adjRem.value = '';
        if (delModalBtn) {
          delModalBtn.classList.remove('d-none');
          delModalBtn.setAttribute('data-delete-id', String(item.id));
          delModalBtn.setAttribute('data-delete-name', item.item_name || 'this item');
        }

        const modalEl = document.getElementById('addInventoryItemModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        return;
      }
    });

    document.getElementById('deleteInventoryItemBtn')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      const id = Number(btn.getAttribute('data-delete-id') || '0');
      const name = btn.getAttribute('data-delete-name') || 'this item';
      if (!id || !window.confirm(`Delete "${name}"? Items mapped to packages cannot be deleted.`)) {
        return;
      }
      try {
        await window.apiFetch('/api/inventory/delete.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ inventory_item_id: id }),
        });
        const modalEl = document.getElementById('addInventoryItemModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
          bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        window.MardiUI?.showToast('Inventory item deleted.', 'success');
        await loadInventory();
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Unable to delete item.', 'error');
      }
    });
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
      const changeTypeEl = document.getElementById('adjustChangeType');
      if (changeTypeEl) changeTypeEl.value = 'Stock_In';
    });
  }
}

async function initPackagesCatalogApi() {
  const pkgGrid = document.getElementById('ownerPackagesGrid');
  const addonGrid = document.getElementById('ownerAddonsGrid');
  if ((!pkgGrid && !addonGrid) || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  let adminPackagesById = {};

  function addTierRow(pax = '', price = '') {
    const container = document.getElementById('pkgTiersContainer');
    if (!container) return;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center pkg-tier-row';
    row.innerHTML = `
      <div class="col-5">
        <input type="number" class="form-control form-control-sm pkg-tier-pax" min="1" max="2000" placeholder="Pax (e.g. 50)" value="${esc(pax)}" required>
      </div>
      <div class="col-5">
        <input type="number" class="form-control form-control-sm pkg-tier-price" min="0" step="0.01" placeholder="Price (₱)" value="${esc(price)}" required>
      </div>
      <div class="col-2 d-grid">
        <button type="button" class="btn btn-outline-danger btn-sm pkg-tier-remove" aria-label="Remove tier">&times;</button>
      </div>
    `;
    container.appendChild(row);
  }

  async function loadPackages() {
    try {
      const [adminPkgsRes, publicCat] = await Promise.all([
        window.apiFetch('/api/catalog/admin_packages.php'),
        window.apiFetch('/api/catalog/packages.php'),
      ]);
      const packages = Array.isArray(adminPkgsRes.packages) ? adminPkgsRes.packages : [];
      const addons = Array.isArray(publicCat.addons) ? publicCat.addons : [];
      adminPackagesById = {};
      packages.forEach((p) => { adminPackagesById[p.id] = p; });

      if (pkgGrid) {
        if (packages.length === 0) {
          pkgGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No packages found.</p></div>';
        } else {
          pkgGrid.innerHTML = packages.map((pkg) => {
            const activeTiers = (pkg.tiers || []).filter((t) => t.is_active !== false);
            const tiersHtml = activeTiers.map((t) =>
              `<span class="badge rounded-pill text-bg-light border text-dark d-inline-flex align-items-center gap-1">${t.pax_count} pax &mdash; ${formatPeso(t.price)} <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-olive text-decoration-none" data-map-type="package_tier_id" data-map-id="${t.id}" data-map-label="${esc(pkg.name)} (${t.pax_count} pax)" title="Manage Recipe"><i class="bi bi-list-check" aria-hidden="true"></i> Recipe</button></span>`
            ).join(' ');
            const statusBadge = pkg.is_active
              ? '<span class="badge rounded-pill text-bg-success">Active</span>'
              : '<span class="badge rounded-pill text-bg-secondary">Inactive</span>';
            return `
              <div class="col-md-6">
                <article class="owner-section-card owner-package-card p-3 p-md-4 h-100 d-flex flex-column ${!pkg.is_active ? 'opacity-75' : ''}">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <h3 class="h5 mb-0">${esc(pkg.name)}</h3>
                    ${statusBadge}
                  </div>
                  <p class="small text-muted-brand mb-2">${esc(pkg.description || '')}</p>
                  <div class="d-flex flex-wrap gap-1 mb-3">${tiersHtml}</div>
                  <div class="small text-muted-brand mb-3">${esc(pkg.inclusions_text || '')}</div>
                  <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-edit-package-id="${pkg.id}">
                      Edit Package
                    </button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-toggle-package-id="${pkg.id}" data-next-active="${pkg.is_active ? '0' : '1'}">
                      ${pkg.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  </div>
                </article>
              </div>
            `;
          }).join('');
          pkgGrid.dataset.mobilePage = '0';
          window.MardiMobilePager?.apply(pkgGrid, ':scope > div', 'ownerPackagesPager', 5);
        }
      }

      if (addonGrid) {
        if (addons.length === 0) {
          addonGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No active add-ons found.</p></div>';
        } else {
          addonGrid.innerHTML = addons.map((addon) => {
            const tiersHtml = (addon.tiers || []).map((t) =>
              `<div class="d-flex justify-content-between align-items-center small border-top pt-1 mt-1"><span>${esc(t.pax_label)}</span><span class="d-flex align-items-center gap-2"><strong class="text-chocolate">${formatPeso(t.price)}</strong><button type="button" class="btn btn-brand-outline btn-sm py-0 px-2" data-map-type="addon_tier_id" data-map-id="${t.id}" data-map-label="${esc(addon.name)} (${esc(t.pax_label)})">Recipe</button></span></div>`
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
          pkgGrid.dataset.mobilePage = '0';
          window.MardiMobilePager?.apply(pkgGrid, ':scope > div', 'ownerPackagesPager', 5);
        }
      }
    } catch (err) {
      if (pkgGrid) pkgGrid.innerHTML = `<div class="col-12"><p class="small text-danger mb-0">${esc(err.message || 'Unable to load catalog.')}</p></div>`;
    }
  }

  reloadPackagesFn = loadPackages;
  await loadPackages();

  // P0-4: Tier Recipe / Consumables Mapping Modal
  const mapModalEl = document.getElementById('tierMappingsModal');
  const mapRowsEl = document.getElementById('tierMappingsRows');
  const mapForm = document.getElementById('tierMappingsForm');
  let cachedInvItems = [];

  async function ensureInventoryOptions() {
    if (cachedInvItems.length > 0 || !window.apiFetch) return cachedInvItems;
    try {
      const invRes = await window.apiFetch('/api/inventory/list.php?limit=100&offset=0');
      cachedInvItems = Array.isArray(invRes.rows) ? invRes.rows : [];
    } catch (_) {
      cachedInvItems = [];
    }
    return cachedInvItems;
  }

  function appendMappingRow(itemId = '', qty = '') {
    if (!mapRowsEl) return;
    const opts = ['<option value="">Select consumable...</option>']
      .concat(cachedInvItems.map((it) => `<option value="${it.id}" ${String(it.id) === String(itemId) ? 'selected' : ''}>${esc(it.item_name)} (${esc(it.unit_of_measure)})</option>`))
      .join('');
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center mapping-row';
    row.innerHTML = `
      <div class="col-7">
        <select class="form-select form-select-sm map-item-select" required>${opts}</select>
      </div>
      <div class="col-3">
        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm map-qty-input" placeholder="Qty" value="${qty !== '' ? qty : ''}" required>
      </div>
      <div class="col-2 text-end">
        <button type="button" class="btn btn-brand-danger btn-sm remove-mapping-row" aria-label="Remove"><i class="bi bi-trash"></i></button>
      </div>
    `;
    mapRowsEl.appendChild(row);
  }

  document.addEventListener('click', async (e) => {
    const rmBtn = e.target.closest('.remove-mapping-row');
    if (rmBtn) {
      rmBtn.closest('.mapping-row')?.remove();
      return;
    }

    const trigger = e.target.closest('[data-map-id]');
    if (!trigger || !mapModalEl || !mapRowsEl) return;
    const mapType = trigger.getAttribute('data-map-type');
    const mapId = trigger.getAttribute('data-map-id');
    const mapLabel = trigger.getAttribute('data-map-label') || 'Tier';

    document.getElementById('mapTargetType').value = mapType;
    document.getElementById('mapTargetId').value = mapId;
    document.getElementById('tierMappingsModalLabel').textContent = `Recipe — ${mapLabel}`;
    mapRowsEl.innerHTML = '<p class="small text-muted-brand mb-0">Loading mappings...</p>';
    bootstrap.Modal.getOrCreateInstance(mapModalEl).show();

    await ensureInventoryOptions();
    try {
      const data = await window.apiFetch(`/api/inventory/mappings.php?${mapType}=${encodeURIComponent(mapId)}`);
      const mappings = Array.isArray(data.mappings) ? data.mappings : [];
      mapRowsEl.innerHTML = '';
      if (mappings.length === 0) {
        appendMappingRow();
      } else {
        mappings.forEach((m) => appendMappingRow(m.inventory_item_id, m.required_quantity));
      }
    } catch (err) {
      mapRowsEl.innerHTML = `<p class="small text-danger mb-0">${esc(err.message || 'Unable to load mappings.')}</p>`;
    }
  });

  document.getElementById('addMappingRowBtn')?.addEventListener('click', async () => {
    await ensureInventoryOptions();
    appendMappingRow();
  });

  mapForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const mapType = document.getElementById('mapTargetType').value;
    const mapId = parseInt(document.getElementById('mapTargetId').value || '0', 10);
    if (!mapType || !mapId) return;

    const mappings = [];
    mapRowsEl.querySelectorAll('.mapping-row').forEach((r) => {
      const iid = parseInt(r.querySelector('.map-item-select')?.value || '0', 10);
      const qty = parseFloat(r.querySelector('.map-qty-input')?.value || '0');
      if (iid > 0 && qty > 0) {
        mappings.push({ inventory_item_id: iid, required_quantity: qty });
      }
    });

    try {
      const payload = { [mapType]: mapId, mappings };
      const res = await window.apiFetch('/api/inventory/mappings_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      bootstrap.Modal.getOrCreateInstance(mapModalEl).hide();
      window.MardiUI?.showToast(`Saved ${res.saved_count} recipe mapping(s).`, 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to save recipe mappings.', 'error');
    }
  });

  document.getElementById('openAddPackageBtn')?.addEventListener('click', () => {
    const form = document.getElementById('packageSaveForm');
    form?.reset();
    form?.classList.remove('was-validated');
    document.getElementById('pkgEditId').value = '';
    document.getElementById('packageFormModalLabel').textContent = 'Add Package';
    document.getElementById('pkgIsActive').checked = true;
    const container = document.getElementById('pkgTiersContainer');
    if (container) container.innerHTML = '';
    addTierRow(50, 9500);
    addTierRow(100, 17500);
  });

  document.getElementById('addPkgTierBtn')?.addEventListener('click', () => addTierRow('', ''));
  document.getElementById('pkgTiersContainer')?.addEventListener('click', (e) => {
    const rm = e.target.closest('.pkg-tier-remove');
    if (!rm) return;
    const rows = document.querySelectorAll('#pkgTiersContainer .pkg-tier-row');
    if (rows.length <= 1) {
      window.MardiUI?.showToast('At least one pax tier is required.', 'error');
      return;
    }
    rm.closest('.pkg-tier-row')?.remove();
  });

  pkgGrid?.addEventListener('click', async (e) => {
    const editBtn = e.target.closest('[data-edit-package-id]');
    if (editBtn) {
      const id = Number(editBtn.getAttribute('data-edit-package-id') || '0');
      const pkg = adminPackagesById[id];
      if (!pkg) return;

      document.getElementById('pkgEditId').value = String(pkg.id);
      document.getElementById('packageFormModalLabel').textContent = `Edit ${pkg.name}`;
      document.getElementById('pkgName').value = pkg.name || '';
      document.getElementById('pkgDesc').value = pkg.description || '';
      document.getElementById('pkgInclusions').value = pkg.inclusions_text || '';
      document.getElementById('pkgIsActive').checked = pkg.is_active !== false;

      const container = document.getElementById('pkgTiersContainer');
      if (container) container.innerHTML = '';
      const activeTiers = (pkg.tiers || []).filter((t) => t.is_active !== false);
      if (activeTiers.length > 0) {
        activeTiers.forEach((t) => addTierRow(t.pax_count, t.price));
      } else {
        addTierRow(50, 0);
      }

      const modalEl = document.getElementById('packageFormModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
      return;
    }

    const toggleBtn = e.target.closest('[data-toggle-package-id]');
    if (toggleBtn) {
      const id = Number(toggleBtn.getAttribute('data-toggle-package-id') || '0');
      const nextActive = toggleBtn.getAttribute('data-next-active') === '1';
      try {
        await window.apiFetch('/api/catalog/toggle_package.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ package_id: id, is_active: nextActive }),
        });
        window.MardiUI?.showToast(`Package ${nextActive ? 'activated' : 'deactivated'}.`, 'success');
        await loadPackages();
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Unable to update package status.', 'error');
      }
    }
  });

  const pkgForm = document.getElementById('packageSaveForm');
  pkgForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!pkgForm.checkValidity()) {
      pkgForm.classList.add('was-validated');
      window.MardiUI?.showToast('Please complete all required package fields.', 'error');
      return;
    }

    const tiers = Array.from(document.querySelectorAll('#pkgTiersContainer .pkg-tier-row')).map((row) => ({
      pax_count: parseInt(row.querySelector('.pkg-tier-pax')?.value || '0', 10),
      price: parseFloat(row.querySelector('.pkg-tier-price')?.value || '0'),
    }));

    const editId = document.getElementById('pkgEditId').value;
    try {
      await window.apiFetch('/api/catalog/save_package.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: editId ? parseInt(editId, 10) : null,
          name: document.getElementById('pkgName').value.trim(),
          description: document.getElementById('pkgDesc').value.trim(),
          inclusions_text: document.getElementById('pkgInclusions').value.trim(),
          is_active: document.getElementById('pkgIsActive').checked,
          tiers,
        }),
      });
      const modalEl = document.getElementById('packageFormModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
      window.MardiUI?.showToast('Package saved successfully.', 'success');
      await loadPackages();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to save package.', 'error');
    }
  });
}

async function initCustomersApi() {
  const grid = document.getElementById('customersGrid');
  if (!grid || !window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const searchInput = document.getElementById('customersSearchInput');
  const repeatSelect = document.getElementById('customersRepeatFilter');
  const prevBtn = document.getElementById('customersPrevPage');
  const nextBtn = document.getElementById('customersNextPage');
  const pageInfo = document.getElementById('customersPaginationInfo');

  const getLimit = () => 5;
  let currentOffset = 0;
  let totalRows = 0;

  async function loadCustomers() {
    const limit = getLimit();
    const params = new URLSearchParams({
      repeat_only: repeatSelect?.value === '1' ? '1' : '0',
      limit: String(limit),
      offset: String(currentOffset),
    });
    const search = searchInput ? searchInput.value.trim() : '';
    if (search) params.set('search', search);

    try {
      const data = await window.apiFetch(`/api/customers/list.php?${params.toString()}`);
      const rows = Array.isArray(data.rows) ? data.rows : [];
      totalRows = Number(data.total || 0);

      if (pageInfo) {
        pageInfo.textContent = totalRows === 0
          ? 'Showing 0 of 0'
          : `Showing ${currentOffset + 1}–${Math.min(currentOffset + rows.length, totalRows)} of ${totalRows}`;
      }
      if (prevBtn) prevBtn.disabled = currentOffset <= 0;
      if (nextBtn) nextBtn.disabled = (currentOffset + limit) >= totalRows;

      if (rows.length === 0) {
        grid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No matching customer records found.</p></div>';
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

  searchInput?.addEventListener('input', debounce(() => { currentOffset = 0; loadCustomers(); }, 250));
  repeatSelect?.addEventListener('change', () => { currentOffset = 0; loadCustomers(); });
  prevBtn?.addEventListener('click', () => {
    const lim = getLimit();
    currentOffset = Math.max(0, currentOffset - lim);
    loadCustomers();
  });
  nextBtn?.addEventListener('click', () => {
    const lim = getLimit();
    if (currentOffset + lim < totalRows) {
      currentOffset += lim;
      loadCustomers();
    }
  });

  await loadCustomers();
}

async function initPaymentsAndExpensesApi() {
  const balancesBody = document.getElementById('payBalancesBody');
  const expensesBody = document.getElementById('payExpensesBody');
  if ((!balancesBody && !expensesBody) || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const year = new Date().getFullYear();

  const cfFromEl = document.getElementById('cfFilterFrom');
  const cfToEl = document.getElementById('cfFilterTo');
  const cfMobileLabel = document.getElementById('cfMobilePeriodLabel');

  async function refreshCashflowCards() {
    try {
      const qs = new URLSearchParams();
      const fromVal = cfFromEl ? cfFromEl.value : `${year}-01-01`;
      const toVal = cfToEl ? cfToEl.value : `${year}-12-31`;
      if (fromVal) qs.set('date_from', fromVal);
      if (toVal) qs.set('date_to', toVal);
      if (cfMobileLabel) {
        cfMobileLabel.textContent = (!fromVal && !toVal)
          ? 'Summary: All Time'
          : `Summary: ${fromVal || '...'} to ${toVal || '...'}`;
      }
      const queryStr = qs.toString();
      const cf = await window.apiFetch(`/api/finance/cashflow_summary.php${queryStr ? `?${queryStr}` : ''}`);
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
  }

  document.querySelectorAll('[data-cf-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-cf-preset]').forEach((b) => {
        b.classList.remove('btn-brand');
        b.classList.add('btn-brand-outline');
      });
      btn.classList.remove('btn-brand-outline');
      btn.classList.add('btn-brand');

      const preset = btn.getAttribute('data-cf-preset');
      const now = new Date();
      if (preset === 'all') {
        if (cfFromEl) cfFromEl.value = '';
        if (cfToEl) cfToEl.value = '';
      } else if (preset === 'month') {
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        if (cfFromEl) cfFromEl.value = `${y}-${m}-01`;
        if (cfToEl) cfToEl.value = getLocalIsoDate(0);
      } else {
        if (cfFromEl) cfFromEl.value = `${year}-01-01`;
        if (cfToEl) cfToEl.value = `${year}-12-31`;
      }
      refreshCashflowCards();
    });
  });

  [cfFromEl, cfToEl].forEach((el) => {
    el?.addEventListener('change', () => {
      document.querySelectorAll('[data-cf-preset]').forEach((b) => {
        b.classList.remove('btn-brand');
        b.classList.add('btn-brand-outline');
      });
      refreshCashflowCards();
    });
  });

  await refreshCashflowCards();

  if (balancesBody) {
    try {
      const list = await window.apiFetch('/api/bookings/admin_list.php?limit=30&offset=0');
      const rows = Array.isArray(list.rows) ? list.rows : [];
      if (rows.length === 0) {
        balancesBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-brand py-4">No bookings found.</td></tr>';
      } else {
        balancesBody.innerHTML = rows.map((b) => {
          const bal = Number(b.balance_due || 0);
          return `
            <tr class="pay-balance-row">
              <td><a href="booking-details.php?id=${encodeURIComponent(b.id)}" class="fw-semibold text-decoration-none">${esc(b.reference_code)}</a></td>
              <td>
                <div class="fw-semibold">${esc(b.event_type || '')}</div>
                <div class="small text-muted-brand">${esc(b.client_name || '')}</div>
              </td>
              <td>${formatPeso(b.total_price)}</td>
              <td>${formatPeso(b.amount_paid_total)}</td>
              <td class="fw-semibold ${bal > 0 ? 'text-chocolate' : ''}">${formatPeso(bal)}</td>
              <td><span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span></td>
            </tr>
          `;
        }).join('');
        balancesBody.dataset.mobilePage = '0';
        window.MardiMobilePager?.apply(balancesBody, 'tr.pay-balance-row', 'payBalancesMobilePager', 5);
      }
    } catch (err) {
      balancesBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load balances.')}</td></tr>`;
    }
  }

  if (expensesBody) {
    const getExpLimit = () => 5;
    let expOffset = 0;
    let expensesById = {};

    const fromEl = document.getElementById('expFilterFrom');
    const toEl = document.getElementById('expFilterTo');
    const catEl = document.getElementById('expFilterCategory');
    const searchEl = document.getElementById('expFilterSearch');
    const prevBtn = document.getElementById('expPrevBtn');
    const nextBtn = document.getElementById('expNextBtn');
    const infoEl = document.getElementById('expPaginationInfo');

    async function loadExpenses() {
      const expLimit = getExpLimit();
      const params = new URLSearchParams({
        type: 'Money_Out',
        limit: String(expLimit),
        offset: String(expOffset),
      });
      if (fromEl?.value) params.set('date_from', fromEl.value);
      if (toEl?.value) params.set('date_to', toEl.value);
      if (catEl?.value) params.set('category', catEl.value);
      if (searchEl?.value.trim()) params.set('search', searchEl.value.trim());

      try {
        const ledger = await window.apiFetch(`/api/finance/ledger.php?${params.toString()}`);
        const rows = Array.isArray(ledger.rows) ? ledger.rows : [];
        const total = Number(ledger.total || 0);
        expensesById = {};
        rows.forEach((r) => { expensesById[r.id] = r; });

        if (rows.length === 0) {
          expensesBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted-brand py-4">No matching expenses found.</td></tr>';
        } else {
          expensesBody.innerHTML = rows.map((exp) => {
            const isManual = exp.booking_id === null || exp.booking_id === undefined;
            const actionsHtml = isManual
              ? `<div class="d-flex gap-1">
                   <button type="button" class="btn btn-brand-outline btn-sm-touch" data-edit-expense-id="${exp.id}">Edit</button>
                   <button type="button" class="btn btn-outline-danger btn-sm-touch" data-delete-expense-id="${exp.id}">Delete</button>
                 </div>`
              : '<span class="small text-muted-brand">Booking-linked</span>';
            return `
              <tr>
                <td>${esc(exp.transaction_date || '')}</td>
                <td><span class="badge rounded-pill text-bg-light border text-dark">${esc(exp.category || '')}</span></td>
                <td>${esc(exp.description || '')}</td>
                <td class="fw-semibold">${formatPeso(exp.amount)}</td>
                <td>${actionsHtml}</td>
              </tr>
            `;
          }).join('');
        }

        const start = total === 0 ? 0 : expOffset + 1;
        const end = Math.min(expOffset + rows.length, total);
        if (infoEl) infoEl.textContent = `Showing ${start}–${end} of ${total} expenses`;
        if (prevBtn) prevBtn.disabled = expOffset <= 0;
        if (nextBtn) nextBtn.disabled = (expOffset + getExpLimit()) >= total;
      } catch (err) {
        expensesBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${esc(err.message || 'Unable to load expenses.')}</td></tr>`;
      }
    }

    reloadExpensesFn = async () => {
      await refreshCashflowCards();
      await loadExpenses();
    };

    // Preset buttons
    document.querySelectorAll('[data-exp-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-exp-preset]').forEach((b) => {
          b.classList.remove('btn-brand');
          b.classList.add('btn-brand-outline');
        });
        btn.classList.remove('btn-brand-outline');
        btn.classList.add('btn-brand');

        const preset = btn.getAttribute('data-exp-preset');
        const now = new Date();
        if (preset === 'all') {
          if (fromEl) fromEl.value = '';
          if (toEl) toEl.value = '';
        } else if (preset === 'week') {
          const day = now.getDay(); // 0=Sun..6=Sat
          const diffToMon = day === 0 ? -6 : 1 - day;
          if (fromEl) fromEl.value = getLocalIsoDate(diffToMon);
          if (toEl) toEl.value = getLocalIsoDate(0);
        } else if (preset === '7d') {
          if (fromEl) fromEl.value = getLocalIsoDate(-6);
          if (toEl) toEl.value = getLocalIsoDate(0);
        } else if (preset === 'month') {
          const y = now.getFullYear();
          const m = String(now.getMonth() + 1).padStart(2, '0');
          if (fromEl) fromEl.value = `${y}-${m}-01`;
          if (toEl) toEl.value = getLocalIsoDate(0);
        }
        expOffset = 0;
        loadExpenses();
      });
    });

    [fromEl, toEl, catEl].forEach((el) => {
      el?.addEventListener('change', () => { expOffset = 0; loadExpenses(); });
    });
    searchEl?.addEventListener('input', debounce(() => { expOffset = 0; loadExpenses(); }, 300));
    prevBtn?.addEventListener('click', () => {
      const lim = getExpLimit();
      if (expOffset >= lim) { expOffset -= lim; loadExpenses(); }
    });
    nextBtn?.addEventListener('click', () => { expOffset += getExpLimit(); loadExpenses(); });

    document.getElementById('openAddExpenseBtn')?.addEventListener('click', () => {
      const form = document.getElementById('addExpenseForm');
      form?.reset();
      form?.classList.remove('was-validated');
      document.getElementById('expEditId').value = '';
      document.getElementById('addExpenseModalLabel').textContent = 'Record Expense';
      const dateEl = document.getElementById('expDate');
      if (dateEl) dateEl.value = getLocalIsoDate(0);
    });

    expensesBody.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-edit-expense-id]');
      if (editBtn) {
        const id = Number(editBtn.getAttribute('data-edit-expense-id') || '0');
        const exp = expensesById[id];
        if (!exp) return;

        document.getElementById('expEditId').value = String(exp.id);
        document.getElementById('addExpenseModalLabel').textContent = 'Edit Expense';
        document.getElementById('expDate').value = exp.transaction_date || getLocalIsoDate(0);
        document.getElementById('expCategory').value = exp.category || 'Ingredients';
        document.getElementById('expAmount').value = String(exp.amount ?? '');
        document.getElementById('expDesc').value = exp.description || '';

        const modalEl = document.getElementById('addExpenseModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        return;
      }

      const delBtn = e.target.closest('[data-delete-expense-id]');
      if (delBtn) {
        const id = Number(delBtn.getAttribute('data-delete-expense-id') || '0');
        if (!id || !window.confirm('Delete this expense record?')) return;
        try {
          await window.apiFetch('/api/finance/expense_delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ transaction_id: id }),
          });
          window.MardiUI?.showToast('Expense deleted.', 'success');
          await reloadExpensesFn();
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Failed to delete expense.', 'error');
        }
      }
    });

    await loadExpenses();
  }
}

async function initSettingsHealthApi() {
  const statusEl = document.getElementById('settingsDbHealth');
  const settingsForm = document.getElementById('ownerSettingsForm');
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

  if (statusEl && window.apiFetch) {
    try {
      const [health, rep] = await Promise.all([
        window.apiFetch('/api/system/health.php'),
        window.apiFetch('/api/system/replication.php').catch(() => ({ count: 0, standbys: [] })),
      ]);
      statusEl.innerHTML = `
        <div class="d-flex flex-wrap gap-3 small">
          <span><strong>Node Role:</strong> ${esc(health.node_role || 'PRIMARY')}</span>
          <span><strong>Host:</strong> ${esc(health.server_addr || 'local')}:${esc(health.server_port || 5432)}</span>
          <span><strong>Ledger Rows:</strong> ${Number(health.ledger_row_count || 0).toLocaleString()}</span>
          <span><strong>Standbys Streaming:</strong> ${Number(rep.count || 0)}</span>
        </div>
      `;
    } catch (err) {
      statusEl.innerHTML = `<span class="small text-danger">${esc(err.message || 'Unable to load DB health.')}</span>`;
    }
  }

  if (settingsForm && window.apiFetch) {
    const channelsListEl = document.getElementById('settingsPaymentChannelsList');
    const baseUrl = (window.BASE_URL || '/Mardi-s-Bites-and-Bliss').replace(/\/+$/, '');

    function appendChannelRow(ch = {}) {
      if (!channelsListEl) return;
      const row = document.createElement('div');
      row.className = 'p-3 rounded border bg-white payment-channel-row';
      const qrPath = ch.qr_image || '';
      const qrPreviewSrc = qrPath ? `${baseUrl}/${qrPath.replace(/^\/+/, '')}` : '';
      row.innerHTML = `
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label small mb-1">Method</label>
            <input type="text" class="form-control form-control-sm ch-method" maxlength="80" placeholder="e.g. GCash, Maya, BPI" value="${esc(ch.method || '')}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small mb-1">Account Name</label>
            <input type="text" class="form-control form-control-sm ch-account-name" maxlength="120" value="${esc(ch.account_name || '')}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small mb-1">Account Number</label>
            <input type="text" class="form-control form-control-sm ch-account-number" maxlength="80" value="${esc(ch.account_number || '')}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small mb-1">QR Code Image</label>
            <div class="d-flex align-items-center gap-2">
              <input type="hidden" class="ch-qr-image" value="${esc(qrPath)}">
              <input type="file" class="form-control form-control-sm ch-qr-file" accept="image/jpeg,image/png,image/webp">
              <button type="button" class="btn btn-outline-danger btn-sm remove-channel-row" title="Remove channel" aria-label="Remove channel">
                <i class="bi bi-trash"></i>
              </button>
            </div>
            <div class="small mt-1 ch-qr-status ${qrPath ? 'text-success' : 'text-muted-brand'}">
              ${qrPath ? `<a href="${esc(qrPreviewSrc)}" target="_blank" rel="noopener">QR uploaded</a>` : 'No QR uploaded yet'}
            </div>
          </div>
        </div>
      `;
      channelsListEl.appendChild(row);
    }

    document.getElementById('addPaymentChannelBtn')?.addEventListener('click', () => {
      if (channelsListEl && channelsListEl.querySelector('p')) {
        channelsListEl.innerHTML = '';
      }
      appendChannelRow();
    });

    channelsListEl?.addEventListener('click', (e) => {
      const rmBtn = e.target.closest('.remove-channel-row');
      if (rmBtn) {
        rmBtn.closest('.payment-channel-row')?.remove();
      }
    });

    channelsListEl?.addEventListener('change', async (e) => {
      const fileInput = e.target.closest('.ch-qr-file');
      if (!fileInput || !fileInput.files || !fileInput.files[0]) return;
      const row = fileInput.closest('.payment-channel-row');
      const hiddenEl = row?.querySelector('.ch-qr-image');
      const statusEl2 = row?.querySelector('.ch-qr-status');

      const fd = new FormData();
      fd.append('qr_file', fileInput.files[0]);
      try {
        const res = await window.apiFetch('/api/system/upload_qr.php', { method: 'POST', body: fd });
        if (hiddenEl) hiddenEl.value = res.qr_image || '';
        if (statusEl2) {
          const url = `${baseUrl}/${String(res.qr_image || '').replace(/^\/+/, '')}`;
          statusEl2.className = 'small mt-1 ch-qr-status text-success';
          statusEl2.innerHTML = `<a href="${esc(url)}" target="_blank" rel="noopener">QR uploaded (click Save Settings)</a>`;
        }
        window.MardiUI?.showToast('QR uploaded. Click Save Settings to apply.', 'success');
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'QR upload failed.', 'error');
      }
    });

    try {
      const s = await window.apiFetch('/api/system/settings.php');
      if (s) {
        document.getElementById('setBizName').value = s.business_name || '';
        document.getElementById('setBizPhone').value = s.contact_phone || '';
        document.getElementById('setBizEmail').value = s.contact_email || '';
        document.getElementById('setGcash').value = s.gcash_number || '';
        document.getElementById('setDownPayment').value = String(s.down_payment_percent ?? 50);
        document.getElementById('setPrepDays').value = String(s.prep_lead_days ?? 3);
        document.getElementById('setReminderDays').value = String(s.reminder_lead_days ?? 2);
        document.getElementById('setDefaultCapacity').value = String(s.default_daily_capacity ?? 3);

        if (channelsListEl) {
          const chs = Array.isArray(s.payment_channels) ? s.payment_channels : [];
          channelsListEl.innerHTML = '';
          if (chs.length === 0) {
            appendChannelRow();
          } else {
            chs.forEach((ch) => appendChannelRow(ch));
          }
        }
      }
    } catch (_) {
      // Keep default values if load fails
    }

    settingsForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!settingsForm.checkValidity()) {
        settingsForm.classList.add('was-validated');
        window.MardiUI?.showToast('Please fill in all required fields.', 'error');
        return;
      }

      const paymentChannels = [];
      channelsListEl?.querySelectorAll('.payment-channel-row').forEach((row) => {
        const method = row.querySelector('.ch-method')?.value.trim() || '';
        const accName = row.querySelector('.ch-account-name')?.value.trim() || '';
        const accNum = row.querySelector('.ch-account-number')?.value.trim() || '';
        const qrImg = row.querySelector('.ch-qr-image')?.value.trim() || '';
        if (method && accName && accNum) {
          paymentChannels.push({
            method,
            account_name: accName,
            account_number: accNum,
            qr_image: qrImg,
          });
        }
      });

      const saveBtn = document.getElementById('saveSettingsBtn');
      if (saveBtn) saveBtn.disabled = true;
      try {
        await window.apiFetch('/api/system/settings.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            business_name: document.getElementById('setBizName').value.trim(),
            contact_phone: document.getElementById('setBizPhone').value.trim(),
            contact_email: document.getElementById('setBizEmail').value.trim(),
            gcash_number: document.getElementById('setGcash').value.trim(),
            down_payment_percent: parseInt(document.getElementById('setDownPayment').value || '50', 10),
            prep_lead_days: parseInt(document.getElementById('setPrepDays').value || '3', 10),
            reminder_lead_days: parseInt(document.getElementById('setReminderDays').value || '2', 10),
            default_daily_capacity: parseInt(document.getElementById('setDefaultCapacity').value || '3', 10),
            payment_channels: paymentChannels,
          }),
        });
        settingsForm.classList.remove('was-validated');
        window.MardiUI?.showToast('Settings saved to PostgreSQL.', 'success');
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Failed to save settings.', 'error');
      } finally {
        if (saveBtn) saveBtn.disabled = false;
      }
    });
  }
}

function initStandardOwnerForms() {
  const configs = [
    { id: 'restockForm', modalId: 'restockModal', toast: 'Inventory stock adjusted.' },
    { id: 'addInventoryItemForm', modalId: 'addInventoryItemModal', toast: 'Inventory item saved.' },
    { id: 'addExpenseForm', modalId: 'addExpenseModal', toast: 'Expense saved.' },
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
                change_type: document.getElementById('adjustChangeType')?.value || 'Stock_In',
                quantity_change: parseFloat(document.getElementById('restockQty').value || '0'),
                remarks: document.getElementById('restockSupplier')?.value.trim() || 'Adjustment',
              }),
            });
            if (typeof reloadInventoryFn === 'function') await reloadInventoryFn();
          } catch (err) {
            window.MardiUI?.showToast(err.message || 'Stock adjustment failed.', 'error');
            return;
          }
        }
      }

      if (cfg.id === 'addInventoryItemForm' && window.apiFetch) {
        const editId = document.getElementById('editInventoryId')?.value || '';
        const adjType = document.getElementById('editAdjustType')?.value || '';
        const adjQty = parseFloat(document.getElementById('editAdjustQty')?.value || '0');
        const adjRemarks = document.getElementById('editAdjustRemarks')?.value.trim() || 'Adjustment';

        if (editId && adjType && !(adjQty > 0)) {
          window.MardiUI?.showToast('Enter a quantity greater than zero for stock adjustment.', 'error');
          return;
        }

        try {
          await window.apiFetch('/api/inventory/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              id: editId ? parseInt(editId, 10) : null,
              item_name: document.getElementById('newItemName').value.trim(),
              category: document.getElementById('newItemCategory').value.trim(),
              unit_of_measure: document.getElementById('newItemUnit').value.trim(),
              current_stock: parseFloat(document.getElementById('newItemStock')?.value || '0'),
              reorder_threshold: parseFloat(document.getElementById('newItemReorder').value || '0'),
              unit_cost: parseFloat(document.getElementById('newItemUnitCost')?.value || '0'),
              is_active: document.getElementById('newItemIsActive')?.checked ?? true,
            }),
          });

          if (editId && adjType && adjQty > 0) {
            await window.apiFetch('/api/inventory/adjust.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                inventory_item_id: parseInt(editId, 10),
                change_type: adjType,
                quantity_change: adjQty,
                remarks: adjRemarks,
              }),
            });
          }

          if (typeof reloadInventoryFn === 'function') await reloadInventoryFn();
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Failed to save inventory item.', 'error');
          return;
        }
      }

      if (cfg.id === 'addExpenseForm' && window.apiFetch) {
        const editId = document.getElementById('expEditId')?.value || '';
        const endpoint = editId ? '/api/finance/expense_update.php' : '/api/finance/expense_create.php';
        const payload = {
          category: document.getElementById('expCategory').value,
          description: document.getElementById('expDesc').value.trim(),
          amount: parseFloat(document.getElementById('expAmount').value || '0'),
          transaction_date: document.getElementById('expDate')?.value || getLocalIsoDate(0),
        };
        if (editId) payload.transaction_id = parseInt(editId, 10);

        try {
          await window.apiFetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
          });
          if (typeof reloadExpensesFn === 'function') await reloadExpensesFn();
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Failed to save expense.', 'error');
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
