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
  initSettingsFormApi();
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
          document.getElementById('inventoryMobilePager')?.classList.add('d-none');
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
    document.querySelectorAll('#openAddInventoryBtn, [data-open-add-inventory]').forEach((btn) => btn.addEventListener('click', () => {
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
      document.getElementById('viewInventoryLogsBtn')?.classList.add('d-none');
    }));

    // Edit button handler (combines edit, stock adjust, logs, and delete inside modal)
    tableBody.addEventListener('click', (e) => {
      const editBtn = e.target.closest('[data-edit-inventory-id]');
      if (!editBtn) return;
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

      const adjustWrap = document.getElementById('editStockAdjustWrap');
      const curStockText = document.getElementById('editCurrentStockText');
      const adjType = document.getElementById('editAdjustType');
      const adjQty = document.getElementById('editAdjustQty');
      const adjRemarks = document.getElementById('editAdjustRemarks');
      if (adjustWrap) adjustWrap.classList.remove('d-none');
      if (curStockText) curStockText.textContent = `Current: ${item.current_stock ?? 0} ${item.unit_of_measure || ''}`;
      if (adjType) adjType.value = '';
      if (adjQty) adjQty.value = '';
      if (adjRemarks) adjRemarks.value = '';

      document.getElementById('deleteInventoryItemBtn')?.classList.remove('d-none');
      document.getElementById('viewInventoryLogsBtn')?.classList.remove('d-none');

      const modalEl = document.getElementById('addInventoryItemModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });

    document.getElementById('deleteInventoryItemBtn')?.addEventListener('click', async () => {
      const id = Number(document.getElementById('editInventoryId')?.value || '0');
      const item = inventoryRowsById[id];
      const name = item?.item_name || 'this item';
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
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        window.MardiUI?.showToast('Inventory item deleted.', 'success');
        await loadInventory();
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Unable to delete item.', 'error');
      }
    });

    document.getElementById('viewInventoryLogsBtn')?.addEventListener('click', () => {
      const id = Number(document.getElementById('editInventoryId')?.value || '0');
      const item = inventoryRowsById[id];
      if (!id) return;
      const modalEl = document.getElementById('addInventoryItemModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getInstance(modalEl)?.hide();
      }
      openInventoryLogsModal(id, item?.item_name || 'Item');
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

  // Inventory Stock Audit Logs Modal (P1-5 / FR-13)
  const logsModalEl = document.getElementById('inventoryLogsModal');
  const logsModalTitle = document.getElementById('inventoryLogsModalLabel');
  const logsBody = document.getElementById('inventoryLogsBody');
  const logsInfo = document.getElementById('logsPaginationInfo');
  const logsPrev = document.getElementById('logsPrevBtn');
  const logsNext = document.getElementById('logsNextBtn');
  const logsLimit = 20;
  let logsItemId = null;
  let logsOffset = 0;

  async function loadInventoryLogs() {
    if (!logsBody || !window.apiFetch) return;
    const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
    const qs = new URLSearchParams({
      limit: String(logsLimit),
      offset: String(logsOffset),
    });
    if (logsItemId) qs.set('inventory_item_id', String(logsItemId));

    try {
      const data = await window.apiFetch(`/api/inventory/logs.php?${qs.toString()}`);
      const rows = Array.isArray(data.rows) ? data.rows : [];
      const total = Number(data.total || 0);

      if (rows.length === 0) {
        logsBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted-brand py-4">No stock audit logs recorded.</td></tr>';
      } else {
        logsBody.innerHTML = rows.map((r) => {
          const dt = String(r.created_at || '').slice(0, 16).replace('T', ' ');
          const delta = Number(r.quantity_change || 0);
          return `
            <tr>
              <td class="text-nowrap small">${esc(dt)}</td>
              <td class="fw-semibold">${esc(r.item_name || '')}</td>
              <td><span class="badge rounded-pill text-bg-light border text-dark">${esc(r.change_type || '')}</span></td>
              <td class="fw-semibold">${delta > 0 ? `+${delta}` : delta}</td>
              <td>${Number(r.resulting_stock || 0)}</td>
              <td class="small">${esc(r.admin_name || 'System')}</td>
              <td class="small text-muted-brand">${esc(r.remarks || '—')}</td>
            </tr>
          `;
        }).join('');
      }

      const start = total === 0 ? 0 : logsOffset + 1;
      const end = Math.min(logsOffset + rows.length, total);
      if (logsInfo) logsInfo.textContent = `Showing ${start}–${end} of ${total} logs`;
      if (logsPrev) logsPrev.disabled = logsOffset <= 0;
      if (logsNext) logsNext.disabled = (logsOffset + logsLimit) >= total;
    } catch (err) {
      logsBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">${esc(err.message || 'Unable to load stock logs.')}</td></tr>`;
    }
  }

  function openInventoryLogsModal(itemId, itemLabel) {
    if (!logsModalEl) return;
    logsItemId = itemId || null;
    logsOffset = 0;
    if (logsModalTitle) {
      logsModalTitle.textContent = itemId ? `Stock Logs — ${itemLabel}` : 'All Inventory Stock Audit Logs';
    }
    if (logsBody) {
      logsBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted-brand py-4">Loading logs...</td></tr>';
    }
    if (typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(logsModalEl).show();
    }
    loadInventoryLogs();
  }

  document.getElementById('openAllLogsBtn')?.addEventListener('click', () => openInventoryLogsModal(null, 'All'));
  logsPrev?.addEventListener('click', () => {
    if (logsOffset >= logsLimit) {
      logsOffset -= logsLimit;
      loadInventoryLogs();
    }
  });
  logsNext?.addEventListener('click', () => {
    logsOffset += logsLimit;
    loadInventoryLogs();
  });
}

async function initPackagesCatalogApi() {
  const pkgGrid = document.getElementById('ownerPackagesGrid');
  const addonGrid = document.getElementById('ownerAddonsGrid');
  if ((!pkgGrid && !addonGrid) || !window.apiFetch) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  let adminPackagesById = {};
  let adminAddonsById = {};

  const pkgPhotosGrid = document.getElementById('pkgPhotosGrid');
  const pkgHeroPhotoInput = document.getElementById('pkgHeroPhotoInput');
  const pkgGalleryPhotoInput = document.getElementById('pkgGalleryPhotoInput');
  const baseUrlPkg = (window.BASE_URL || '/Mardi-s-Bites-and-Bliss').replace(/\/+$/, '');

  function renderPackagePhotos(photos) {
    if (!pkgPhotosGrid) return;
    if (!Array.isArray(photos) || photos.length === 0) {
      pkgPhotosGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No custom photos uploaded yet (using default fallback photos).</p></div>';
      return;
    }
    pkgPhotosGrid.innerHTML = photos.map((p) => `
      <div class="col-6 col-sm-4 col-md-3">
        <div class="border rounded-3 p-1 bg-white h-100 d-flex flex-column gap-1">
          <div class="position-relative">
            <img src="${esc(p.url)}" alt="${esc(p.filename)}" class="img-fluid rounded-2 w-100" style="aspect-ratio: 4 / 3; object-fit: cover;">
            ${p.is_hero ? '<span class="badge text-bg-success position-absolute top-0 start-0 m-1">Hero</span>' : ''}
          </div>
          <button type="button"
                  class="btn btn-outline-danger btn-sm w-100 py-0"
                  data-remove-pkg-photo="${esc(p.filename)}">
            Remove
          </button>
        </div>
      </div>
    `).join('');
  }

  async function loadPackagePhotos(pkgName) {
    if (!pkgPhotosGrid) return;
    const cleanName = String(pkgName || '').trim();
    if (!cleanName) {
      renderPackagePhotos([]);
      return;
    }
    try {
      const res = await window.apiFetch(`/api/catalog/package_photos.php?name=${encodeURIComponent(cleanName)}`);
      renderPackagePhotos(res.photos || []);
    } catch (_) {
      renderPackagePhotos([]);
    }
  }

  async function uploadPackagePhoto(file, role) {
    const pkgName = document.getElementById('pkgName')?.value.trim() || '';
    if (!pkgName) {
      window.MardiUI?.showToast('Please enter the Package Name first before uploading photos.', 'error');
      return;
    }
    const fd = new FormData();
    fd.append('name', pkgName);
    fd.append('role', role);
    fd.append('photo', file);
    const res = await fetch(`${baseUrlPkg}/api/catalog/package_photos.php`, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.error || 'Failed to upload package photo.');
    }
    renderPackagePhotos(json.data?.photos || []);
  }

  pkgHeroPhotoInput?.addEventListener('change', async () => {
    const file = pkgHeroPhotoInput.files?.[0];
    if (!file) return;
    try {
      await uploadPackagePhoto(file, 'hero');
      window.MardiUI?.showToast('Hero photo updated.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Hero upload failed.', 'error');
    } finally {
      pkgHeroPhotoInput.value = '';
    }
  });

  pkgGalleryPhotoInput?.addEventListener('change', async () => {
    const files = Array.from(pkgGalleryPhotoInput.files || []);
    if (files.length === 0) return;
    try {
      for (const file of files) {
        await uploadPackagePhoto(file, 'gallery');
      }
      window.MardiUI?.showToast('Gallery photo(s) added.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Gallery upload failed.', 'error');
    } finally {
      pkgGalleryPhotoInput.value = '';
    }
  });

  pkgPhotosGrid?.addEventListener('click', async (e) => {
    const rmBtn = e.target.closest('[data-remove-pkg-photo]');
    if (!rmBtn) return;
    const filename = rmBtn.getAttribute('data-remove-pkg-photo') || '';
    const pkgName = document.getElementById('pkgName')?.value.trim() || '';
    if (!filename || !pkgName) return;
    try {
      const res = await window.apiFetch('/api/catalog/package_photos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', name: pkgName, filename }),
      });
      renderPackagePhotos(res.photos || []);
      window.MardiUI?.showToast('Photo removed.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Unable to remove photo.', 'error');
    }
  });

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

  function addAddonTierRow(paxLabel = '', price = '') {
    const container = document.getElementById('addonTiersContainer');
    if (!container) return;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center addon-tier-row';
    row.innerHTML = `
      <div class="col-6">
        <input type="text" class="form-control form-control-sm addon-tier-label" maxlength="80" placeholder="e.g. 50-70 pax or Standard Event Rental" value="${esc(paxLabel)}" required>
      </div>
      <div class="col-4">
        <input type="number" class="form-control form-control-sm addon-tier-price" min="0" step="0.01" placeholder="Price (₱)" value="${esc(price)}" required>
      </div>
      <div class="col-2 d-grid">
        <button type="button" class="btn btn-outline-danger btn-sm addon-tier-remove" aria-label="Remove tier">&times;</button>
      </div>
    `;
    container.appendChild(row);
  }

  async function loadPackages() {
    try {
      const adminCatRes = await window.apiFetch('/api/catalog/admin_packages.php');
      const packages = Array.isArray(adminCatRes.packages) ? adminCatRes.packages : [];
      const addons = Array.isArray(adminCatRes.addons) ? adminCatRes.addons : [];
      adminPackagesById = {};
      packages.forEach((p) => { adminPackagesById[p.id] = p; });
      adminAddonsById = {};
      addons.forEach((a) => { adminAddonsById[a.id] = a; });

      if (pkgGrid) {
        if (packages.length === 0) {
          pkgGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No packages found.</p></div>';
        } else {
          pkgGrid.innerHTML = packages.map((pkg) => {
            const activeTiers = (pkg.tiers || []).filter((t) => t.is_active !== false);
            const tiersHtml = activeTiers.map((t) =>
              `<div class="d-inline-flex align-items-center gap-1 badge rounded-pill text-bg-light border text-dark py-1 px-2">
                 <span>${t.pax_count} pax &mdash; ${formatPeso(t.price)}</span>
                 <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-chocolate text-decoration-none fw-semibold"
                         data-map-package-tier-id="${t.id}"
                         data-map-tier-label="${esc(pkg.name)} (${t.pax_count} pax)"
                         title="Configure consumables for this tier">
                   Recipe
                 </button>
               </div>`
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
        }
      }

      if (addonGrid) {
        if (addons.length === 0) {
          addonGrid.innerHTML = '<div class="col-12"><p class="small text-muted-brand mb-0">No optional add-ons found.</p></div>';
        } else {
          addonGrid.innerHTML = addons.map((addon) => {
            const activeTiers = (addon.tiers || []).filter((t) => t.is_active !== false);
            const tiersHtml = activeTiers.map((t) =>
              `<div class="d-flex justify-content-between align-items-center small border-top pt-1 mt-1 gap-2">
                 <span>${esc(t.pax_label)}</span>
                 <div class="d-flex align-items-center gap-2">
                   <strong class="text-chocolate">${formatPeso(t.price)}</strong>
                   <button type="button" class="btn btn-brand-outline btn-sm py-0 px-2"
                           data-map-addon-tier-id="${t.id}"
                           data-map-tier-label="${esc(addon.name)} (${esc(t.pax_label)})">
                     Recipe
                   </button>
                 </div>
               </div>`
            ).join('');
            const statusBadge = addon.is_active
              ? '<span class="badge rounded-pill text-bg-success">Active</span>'
              : '<span class="badge rounded-pill text-bg-secondary">Inactive</span>';
            return `
              <div class="col-md-6">
                <article class="owner-section-card owner-package-card p-3 h-100 d-flex flex-column ${!addon.is_active ? 'opacity-75' : ''}">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <h3 class="h6 mb-0">${esc(addon.name)}</h3>
                    ${statusBadge}
                  </div>
                  <p class="small text-muted-brand mb-2">${esc(addon.description || '')}</p>
                  <div class="mb-3">${tiersHtml || '<p class="small text-muted-brand mb-0">No active tiers.</p>'}</div>
                  <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-edit-addon-id="${addon.id}">
                      Edit Add-on
                    </button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-toggle-addon-id="${addon.id}" data-next-active="${addon.is_active ? '0' : '1'}">
                      ${addon.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  </div>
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

  reloadPackagesFn = loadPackages;
  await loadPackages();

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
    renderPackagePhotos([]);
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

      loadPackagePhotos(pkg.name || '');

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

  // Optional Add-ons Create / Edit / Toggle Handlers
  document.getElementById('openAddAddonBtn')?.addEventListener('click', () => {
    const form = document.getElementById('addonSaveForm');
    form?.reset();
    form?.classList.remove('was-validated');
    document.getElementById('addonEditId').value = '';
    document.getElementById('addonFormModalLabel').textContent = 'Add Optional Add-on';
    document.getElementById('addonIsActive').checked = true;
    const container = document.getElementById('addonTiersContainer');
    if (container) container.innerHTML = '';
    addAddonTierRow('Standard Event Rental', 3000);
  });

  document.getElementById('addAddonTierBtn')?.addEventListener('click', () => addAddonTierRow('', ''));
  document.getElementById('addonTiersContainer')?.addEventListener('click', (e) => {
    const rm = e.target.closest('.addon-tier-remove');
    if (!rm) return;
    const rows = document.querySelectorAll('#addonTiersContainer .addon-tier-row');
    if (rows.length <= 1) {
      window.MardiUI?.showToast('At least one pricing tier is required.', 'error');
      return;
    }
    rm.closest('.addon-tier-row')?.remove();
  });

  addonGrid?.addEventListener('click', async (e) => {
    const editBtn = e.target.closest('[data-edit-addon-id]');
    if (editBtn) {
      const id = Number(editBtn.getAttribute('data-edit-addon-id') || '0');
      const addon = adminAddonsById[id];
      if (!addon) return;

      document.getElementById('addonEditId').value = String(addon.id);
      document.getElementById('addonFormModalLabel').textContent = `Edit ${addon.name}`;
      document.getElementById('addonName').value = addon.name || '';
      document.getElementById('addonDesc').value = addon.description || '';
      document.getElementById('addonIsActive').checked = addon.is_active !== false;

      const container = document.getElementById('addonTiersContainer');
      if (container) container.innerHTML = '';
      const activeTiers = (addon.tiers || []).filter((t) => t.is_active !== false);
      if (activeTiers.length > 0) {
        activeTiers.forEach((t) => addAddonTierRow(t.pax_label, t.price));
      } else {
        addAddonTierRow('Standard Event Rental', 0);
      }

      const modalEl = document.getElementById('addonFormModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
      return;
    }

    const toggleBtn = e.target.closest('[data-toggle-addon-id]');
    if (toggleBtn) {
      const id = Number(toggleBtn.getAttribute('data-toggle-addon-id') || '0');
      const nextActive = toggleBtn.getAttribute('data-next-active') === '1';
      try {
        await window.apiFetch('/api/catalog/toggle_addon.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ addon_id: id, is_active: nextActive }),
        });
        window.MardiUI?.showToast(`Add-on ${nextActive ? 'activated' : 'deactivated'}.`, 'success');
        await loadPackages();
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Unable to update add-on status.', 'error');
      }
    }
  });

  const addonForm = document.getElementById('addonSaveForm');
  addonForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!addonForm.checkValidity()) {
      addonForm.classList.add('was-validated');
      window.MardiUI?.showToast('Please complete all required add-on fields.', 'error');
      return;
    }

    const tiers = Array.from(document.querySelectorAll('#addonTiersContainer .addon-tier-row')).map((row) => ({
      pax_label: row.querySelector('.addon-tier-label')?.value.trim() || '',
      price: parseFloat(row.querySelector('.addon-tier-price')?.value || '0'),
    }));

    const seen = new Set();
    for (const t of tiers) {
      if (!t.pax_label) {
        window.MardiUI?.showToast('Each pricing tier requires an option / pax label.', 'error');
        return;
      }
      const key = t.pax_label.toLowerCase();
      if (seen.has(key)) {
        window.MardiUI?.showToast(`Duplicate tier option "${t.pax_label}".`, 'error');
        return;
      }
      seen.add(key);
    }

    const editId = document.getElementById('addonEditId').value;
    try {
      await window.apiFetch('/api/catalog/save_addon.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: editId ? parseInt(editId, 10) : null,
          name: document.getElementById('addonName').value.trim(),
          description: document.getElementById('addonDesc').value.trim(),
          is_active: document.getElementById('addonIsActive').checked,
          tiers,
        }),
      });
      const modalEl = document.getElementById('addonFormModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
      window.MardiUI?.showToast('Add-on saved successfully.', 'success');
      await loadPackages();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to save add-on.', 'error');
    }
  });

  // Tier Consumable Recipe Mapping Modal (P0-4 / FR-14)
  let inventoryCatalog = [];
  const mappingsModalEl = document.getElementById('tierMappingsModal');
  const mappingsRowsEl = document.getElementById('tierMappingsRows');
  const mappingsForm = document.getElementById('tierMappingsForm');

  function renderMappingRow(selectedItemId = '', reqQty = '1') {
    if (!mappingsRowsEl) return;
    const emptyHint = mappingsRowsEl.querySelector('.mapping-empty-hint');
    if (emptyHint) emptyHint.remove();

    const optionsHtml = inventoryCatalog.map((it) => {
      const sel = Number(it.id) === Number(selectedItemId) ? 'selected' : '';
      return `<option value="${it.id}" data-unit="${esc(it.unit_of_measure)}" data-stock="${Number(it.current_stock || 0)}" ${sel}>
        ${esc(it.item_name)} (On hand: ${Number(it.current_stock || 0)} ${esc(it.unit_of_measure)})
      </option>`;
    }).join('');

    const matched = inventoryCatalog.find((it) => Number(it.id) === Number(selectedItemId)) || inventoryCatalog[0];
    const unitLabel = matched ? matched.unit_of_measure : 'unit';

    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center p-2 rounded border bg-light mapping-item-row';
    row.innerHTML = `
      <div class="col-12 col-md-6">
        <select class="form-select form-select-sm map-item-select" required>
          <option value="">Select consumable...</option>
          ${optionsHtml}
        </select>
      </div>
      <div class="col-7 col-md-4">
        <div class="input-group input-group-sm">
          <input type="number" class="form-control map-req-qty" min="0.01" step="0.01" value="${esc(reqQty)}" required>
          <span class="input-group-text map-unit-label">${esc(unitLabel)}</span>
        </div>
      </div>
      <div class="col-5 col-md-2 d-grid">
        <button type="button" class="btn btn-outline-danger btn-sm map-row-remove">Remove</button>
      </div>
    `;
    mappingsRowsEl.appendChild(row);
  }

  async function openTierMappings(packageTierId, addonTierId, tierLabel) {
    if (!mappingsModalEl || !mappingsRowsEl) return;
    document.getElementById('mapPackageTierId').value = packageTierId ? String(packageTierId) : '';
    document.getElementById('mapAddonTierId').value = addonTierId ? String(addonTierId) : '';
    const subEl = document.getElementById('tierMappingsSubtitle');
    if (subEl) subEl.textContent = tierLabel || 'Selected Tier';
    mappingsRowsEl.innerHTML = '<p class="small text-muted-brand mb-0">Loading consumable mappings...</p>';

    if (typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(mappingsModalEl).show();
    }

    try {
      const qs = packageTierId
        ? `package_tier_id=${encodeURIComponent(packageTierId)}`
        : `addon_tier_id=${encodeURIComponent(addonTierId)}`;
      const [invRes, mapRes] = await Promise.all([
        window.apiFetch('/api/inventory/list.php?limit=100&offset=0'),
        window.apiFetch(`/api/inventory/mappings.php?${qs}`),
      ]);
      inventoryCatalog = Array.isArray(invRes.rows) ? invRes.rows : [];
      const mappings = Array.isArray(mapRes.mappings) ? mapRes.mappings : [];

      mappingsRowsEl.innerHTML = '';
      if (mappings.length === 0) {
        mappingsRowsEl.innerHTML = '<p class="small text-muted-brand mb-0 mapping-empty-hint">No consumables mapped to this tier yet. Click "Add Consumable" to assign items.</p>';
      } else {
        mappings.forEach((m) => renderMappingRow(m.inventory_item_id, m.required_quantity));
      }
    } catch (err) {
      mappingsRowsEl.innerHTML = `<p class="small text-danger mb-0">${esc(err.message || 'Unable to load consumable mappings.')}</p>`;
    }
  }

  document.addEventListener('click', (e) => {
    const pkgMapBtn = e.target.closest('[data-map-package-tier-id]');
    if (pkgMapBtn) {
      openTierMappings(
        Number(pkgMapBtn.getAttribute('data-map-package-tier-id') || '0'),
        null,
        pkgMapBtn.getAttribute('data-map-tier-label') || ''
      );
      return;
    }
    const addonMapBtn = e.target.closest('[data-map-addon-tier-id]');
    if (addonMapBtn) {
      openTierMappings(
        null,
        Number(addonMapBtn.getAttribute('data-map-addon-tier-id') || '0'),
        addonMapBtn.getAttribute('data-map-tier-label') || ''
      );
    }
  });

  document.getElementById('addMappingRowBtn')?.addEventListener('click', () => {
    if (inventoryCatalog.length === 0) {
      window.MardiUI?.showToast('No active inventory items found. Add items in Inventory first.', 'error');
      return;
    }
    renderMappingRow('', '1');
  });

  mappingsRowsEl?.addEventListener('change', (e) => {
    const sel = e.target.closest('.map-item-select');
    if (!sel) return;
    const row = sel.closest('.mapping-item-row');
    const unitEl = row?.querySelector('.map-unit-label');
    const opt = sel.selectedOptions && sel.selectedOptions[0];
    if (unitEl && opt) {
      unitEl.textContent = opt.getAttribute('data-unit') || 'unit';
    }
  });

  mappingsRowsEl?.addEventListener('click', (e) => {
    const rm = e.target.closest('.map-row-remove');
    if (!rm) return;
    rm.closest('.mapping-item-row')?.remove();
    if (mappingsRowsEl.querySelectorAll('.mapping-item-row').length === 0) {
      mappingsRowsEl.innerHTML = '<p class="small text-muted-brand mb-0 mapping-empty-hint">All mappings cleared. Click "Save Recipe Mappings" to confirm or "Add Consumable".</p>';
    }
  });

  mappingsForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const pkgTierId = parseInt(document.getElementById('mapPackageTierId')?.value || '0', 10) || null;
    const addonTierId = parseInt(document.getElementById('mapAddonTierId')?.value || '0', 10) || null;

    const mappings = [];
    const seenIds = new Set();
    let invalid = false;

    mappingsRowsEl?.querySelectorAll('.mapping-item-row').forEach((row) => {
      const itemId = parseInt(row.querySelector('.map-item-select')?.value || '0', 10);
      const qty = parseFloat(row.querySelector('.map-req-qty')?.value || '0');
      if (!itemId || !qty || qty <= 0) {
        invalid = true;
        return;
      }
      if (seenIds.has(itemId)) {
        invalid = 'duplicate';
        return;
      }
      seenIds.add(itemId);
      mappings.push({ inventory_item_id: itemId, required_quantity: qty });
    });

    if (invalid === 'duplicate') {
      window.MardiUI?.showToast('Each consumable can only be listed once per tier.', 'error');
      return;
    }
    if (invalid) {
      window.MardiUI?.showToast('Select a valid consumable and quantity > 0 for every row.', 'error');
      return;
    }

    const saveBtn = document.getElementById('saveTierMappingsBtn');
    if (saveBtn) saveBtn.disabled = true;
    try {
      const payload = pkgTierId ? { package_tier_id: pkgTierId, mappings } : { addon_tier_id: addonTierId, mappings };
      const res = await window.apiFetch('/api/inventory/mappings_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      if (mappingsModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(mappingsModalEl).hide();
      }
      window.MardiUI?.showToast(`Saved ${Number(res.saved_count || 0)} consumable mapping(s).`, 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to save consumable mappings.', 'error');
    } finally {
      if (saveBtn) saveBtn.disabled = false;
    }
  });
}

async function initCustomersApi() {
  const grid = document.getElementById('customersGrid');
  if (!grid || !window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const searchEl = document.getElementById('custSearchInput');
  const repeatEl = document.getElementById('custRepeatOnly');
  const prevBtn = document.getElementById('custPrevBtn');
  const nextBtn = document.getElementById('custNextBtn');
  const infoEl = document.getElementById('custPaginationInfo');
  const detailModalEl = document.getElementById('customerDetailModal');
  const detailBody = document.getElementById('customerDetailBody');
  const detailTitle = document.getElementById('customerDetailModalLabel');
  const getPageLimit = () => (window.MardiMobilePager?.isMobile() ? 5 : 20);
  let pageOffset = 0;

  async function loadCustomers() {
    const pageLimit = getPageLimit();
    const qs = new URLSearchParams({
      repeat_only: repeatEl && repeatEl.checked ? '1' : '0',
      limit: String(pageLimit),
      offset: String(pageOffset),
    });
    if (searchEl && searchEl.value.trim()) {
      qs.set('search', searchEl.value.trim());
    }

    try {
      const data = await window.apiFetch(`/api/customers/list.php?${qs.toString()}`);
      const rows = Array.isArray(data.rows) ? data.rows : [];
      const total = Number(data.total || 0);

      const start = total === 0 ? 0 : pageOffset + 1;
      const end = Math.min(pageOffset + rows.length, total);
      if (infoEl) infoEl.textContent = `Showing ${start}–${end} of ${total} customers`;
      if (prevBtn) prevBtn.disabled = pageOffset <= 0;
      if (nextBtn) nextBtn.disabled = (pageOffset + pageLimit) >= total;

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
            <div class="card brand-card-warm rounded-4 p-3 d-flex flex-row justify-content-between align-items-center gap-2">
              <div>
                <div class="small text-muted-brand">Total Bookings</div>
                <div class="fw-bold">${Number(c.total_bookings_count || 0)} events</div>
              </div>
              <button type="button" class="btn btn-brand-outline btn-sm-touch" data-customer-detail-id="${c.id}">
                View History
              </button>
            </div>
          </article>
        </div>
      `).join('');
    } catch (err) {
      grid.innerHTML = `<div class="col-12"><p class="small text-danger mb-0">${esc(err.message || 'Unable to load customers.')}</p></div>`;
    }
  }

  searchEl?.addEventListener('input', debounce(() => {
    pageOffset = 0;
    loadCustomers();
  }, 300));
  repeatEl?.addEventListener('change', () => {
    pageOffset = 0;
    loadCustomers();
  });
  prevBtn?.addEventListener('click', () => {
    const pageLimit = getPageLimit();
    if (pageOffset >= pageLimit) {
      pageOffset -= pageLimit;
      loadCustomers();
    }
  });
  nextBtn?.addEventListener('click', () => {
    const pageLimit = getPageLimit();
    pageOffset += pageLimit;
    loadCustomers();
  });

  grid.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-customer-detail-id]');
    if (!btn) return;
    const customerId = Number(btn.getAttribute('data-customer-detail-id') || '0');
    if (!customerId || !detailModalEl || !detailBody) return;

    if (detailTitle) detailTitle.textContent = 'Customer History';
    detailBody.innerHTML = '<p class="small text-muted-brand mb-0">Loading customer history...</p>';
    if (typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(detailModalEl).show();
    }

    try {
      const res = await window.apiFetch(`/api/customers/detail.php?customer_id=${encodeURIComponent(customerId)}`);
      const cust = res.customer || {};
      const bookings = Array.isArray(res.bookings) ? res.bookings : [];
      if (detailTitle) detailTitle.textContent = cust.full_name || 'Customer History';

      const bookingsHtml = bookings.length === 0
        ? '<p class="small text-muted-brand mb-0">No bookings recorded for this customer yet.</p>'
        : `<div class="d-flex flex-column gap-2">${bookings.map((b) => `
            <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <div class="fw-semibold">${esc(b.reference_code || `#${b.id}`)} &middot; ${esc(b.event_type || 'Event')}</div>
                <div class="small text-muted-brand">${esc(b.event_date || '')} ${b.event_time ? `(${esc(b.event_time)})` : ''} &middot; ${esc(b.event_location || '')}</div>
                <div class="small">Total: <strong>${formatPeso(b.total_price)}</strong> &middot; Paid: ${formatPeso(b.amount_paid_total)} &middot; Balance: ${formatPeso(b.balance_due)}</div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span>
                <a class="btn btn-brand-outline btn-sm-touch" href="booking-details.php?booking_id=${encodeURIComponent(b.id)}">Open</a>
              </div>
            </div>
          `).join('')}</div>`;

      detailBody.innerHTML = `
        <div class="p-3 rounded bg-light border mb-3 small">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
            <strong>${esc(cust.full_name || '')}</strong>
            ${cust.is_repeat_customer ? '<span class="badge rounded-pill text-bg-success">Repeat Customer</span>' : ''}
          </div>
          <div>Phone: ${esc(cust.phone_normalized || cust.phone_raw || '—')} &middot; Email: ${esc(cust.email || 'None')}</div>
          <div>Total Active Bookings: <strong>${Number(cust.total_bookings_count || 0)}</strong></div>
        </div>
        <h3 class="h6 mb-2">Chronological Booking History</h3>
        ${bookingsHtml}
      `;
    } catch (err) {
      detailBody.innerHTML = `<p class="small text-danger mb-0">${esc(err.message || 'Unable to load customer detail.')}</p>`;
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
  const cfFromEl = document.getElementById('cfFilterFrom');
  const cfToEl = document.getElementById('cfFilterTo');
  const cfAllBtn = document.getElementById('cfAllTimeBtn');
  const cfYearBtn = document.getElementById('cfThisYearBtn');

  function getCurrentYearBounds() {
    const year = new Date().getFullYear();
    return { from: `${year}-01-01`, to: `${year}-12-31` };
  }

  function syncCfPresetButtons() {
    const fromVal = cfFromEl?.value || '';
    const toVal = cfToEl?.value || '';
    const yr = getCurrentYearBounds();
    const isAllTime = fromVal === '' && toVal === '';
    const isThisYear = fromVal === yr.from && toVal === yr.to;

    if (cfAllBtn) {
      cfAllBtn.classList.toggle('btn-brand', isAllTime);
      cfAllBtn.classList.toggle('btn-brand-outline', !isAllTime);
      cfAllBtn.setAttribute('aria-pressed', isAllTime ? 'true' : 'false');
    }
    if (cfYearBtn) {
      cfYearBtn.classList.toggle('btn-brand', isThisYear);
      cfYearBtn.classList.toggle('btn-brand-outline', !isThisYear);
      cfYearBtn.setAttribute('aria-pressed', isThisYear ? 'true' : 'false');
    }
  }

  async function refreshCashflowCards() {
    syncCfPresetButtons();
    try {
      const qs = new URLSearchParams();
      if (cfFromEl?.value) qs.set('date_from', cfFromEl.value);
      if (cfToEl?.value) qs.set('date_to', cfToEl.value);
      const suffix = qs.toString() ? `?${qs.toString()}` : '';
      const cf = await window.apiFetch(`/api/finance/cashflow_summary.php${suffix}`);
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

  cfFromEl?.addEventListener('change', refreshCashflowCards);
  cfToEl?.addEventListener('change', refreshCashflowCards);
  cfAllBtn?.addEventListener('click', () => {
    if (cfFromEl) cfFromEl.value = '';
    if (cfToEl) cfToEl.value = '';
    refreshCashflowCards();
  });
  cfYearBtn?.addEventListener('click', () => {
    const yr = getCurrentYearBounds();
    if (cfFromEl) cfFromEl.value = yr.from;
    if (cfToEl) cfToEl.value = yr.to;
    refreshCashflowCards();
  });

  await refreshCashflowCards();

  if (balancesBody) {
    const balPrevBtn = document.getElementById('payBalancesPrevBtn');
    const balNextBtn = document.getElementById('payBalancesNextBtn');
    const balInfoEl = document.getElementById('payBalancesPaginationInfo');
    const getBalLimit = () => (window.MardiMobilePager?.isMobile() ? 5 : 10);
    let balOffset = 0;

    async function loadBookingBalances() {
      const balLimit = getBalLimit();
      if (balPrevBtn) balPrevBtn.disabled = true;
      if (balNextBtn) balNextBtn.disabled = true;
      try {
        const list = await window.apiFetch(`/api/bookings/admin_list.php?limit=${balLimit}&offset=${balOffset}`);
        const rows = Array.isArray(list.rows) ? list.rows : [];
        const total = Number(list.total || 0);
        const start = total === 0 ? 0 : balOffset + 1;
        const end = Math.min(balOffset + rows.length, total);

        if (balInfoEl) {
          balInfoEl.textContent = total === 0
            ? 'Showing 0 bookings'
            : `Showing ${start.toLocaleString()}–${end.toLocaleString()} of ${total.toLocaleString()} bookings`;
        }
        if (balPrevBtn) balPrevBtn.disabled = balOffset <= 0;
        if (balNextBtn) balNextBtn.disabled = (balOffset + balLimit) >= total;

        if (rows.length === 0) {
          balancesBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-brand py-4">No bookings found.</td></tr>';
        } else {
          balancesBody.innerHTML = rows.map((b) => {
            const bal = Number(b.balance_due || 0);
            return `
              <tr class="pay-balance-row">
                <td><a href="booking-details.php?booking_id=${encodeURIComponent(b.id)}" class="fw-semibold text-decoration-none">${esc(b.reference_code)}</a></td>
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
        }
      } catch (err) {
        if (balPrevBtn) balPrevBtn.disabled = balOffset <= 0;
        if (balNextBtn) balNextBtn.disabled = true;
        balancesBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load balances.')}</td></tr>`;
      }
    }

    balPrevBtn?.addEventListener('click', () => {
      const balLimit = getBalLimit();
      if (balOffset >= balLimit) {
        balOffset -= balLimit;
        loadBookingBalances();
      }
    });
    balNextBtn?.addEventListener('click', () => {
      balOffset += getBalLimit();
      loadBookingBalances();
    });

    await loadBookingBalances();
  }

  if (expensesBody) {
    const getExpLimit = () => (window.MardiMobilePager?.isMobile() ? 5 : 20);
    let expOffset = 0;
    let expensesById = {};

    const typeEl = document.getElementById('expFilterType');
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
        limit: String(expLimit),
        offset: String(expOffset),
      });
      if (typeEl?.value) params.set('type', typeEl.value);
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
          expensesBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-brand py-4">No matching ledger records found.</td></tr>';
        } else {
          expensesBody.innerHTML = rows.map((exp) => {
            const isMoneyIn = exp.transaction_type === 'Money_In';
            const isManualExpense = !isMoneyIn && (exp.booking_id === null || exp.booking_id === undefined);
            const typeBadge = isMoneyIn
              ? '<span class="badge rounded-pill text-bg-success">Money In</span>'
              : '<span class="badge rounded-pill text-bg-secondary">Money Out</span>';
            const refLink = exp.booking_id
              ? ` <a href="booking-details.php?booking_id=${encodeURIComponent(exp.booking_id)}" class="small fw-semibold text-decoration-none">${esc(exp.reference_code || `#${exp.booking_id}`)}</a>`
              : '';
            const actionsHtml = isManualExpense
              ? `<div class="d-flex gap-1">
                   <button type="button" class="btn btn-brand-outline btn-sm-touch" data-edit-expense-id="${exp.id}">Edit</button>
                   <button type="button" class="btn btn-outline-danger btn-sm-touch" data-delete-expense-id="${exp.id}">Delete</button>
                 </div>`
              : '<span class="small text-muted-brand">Booking-linked</span>';
            return `
              <tr>
                <td>${esc(exp.transaction_date || '')}</td>
                <td>${typeBadge}</td>
                <td><span class="badge rounded-pill text-bg-light border text-dark">${esc(exp.category || '')}</span></td>
                <td>${esc(exp.description || '')}${refLink}</td>
                <td class="fw-semibold ${isMoneyIn ? 'text-olive' : ''}">${isMoneyIn ? '+' : ''}${formatPeso(exp.amount)}</td>
                <td>${actionsHtml}</td>
              </tr>
            `;
          }).join('');
        }

        const start = total === 0 ? 0 : expOffset + 1;
        const end = Math.min(expOffset + rows.length, total);
        if (infoEl) infoEl.textContent = `Showing ${start}–${end} of ${total} records`;
        if (prevBtn) prevBtn.disabled = expOffset <= 0;
        if (nextBtn) nextBtn.disabled = (expOffset + expLimit) >= total;
      } catch (err) {
        expensesBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load ledger.')}</td></tr>`;
      }
    }

    reloadExpensesFn = async () => {
      await refreshCashflowCards();
      await loadExpenses();
    };

    typeEl?.addEventListener('change', () => { expOffset = 0; loadExpenses(); });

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
      const expLimit = getExpLimit();
      if (expOffset >= expLimit) { expOffset -= expLimit; loadExpenses(); }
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
  if (!statusEl || !window.apiFetch) return;
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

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

async function initSettingsFormApi() {
  const form = document.getElementById('ownerSettingsForm');
  if (!form || !window.apiFetch) return;

  const bizNameEl = document.getElementById('setBizName');
  const taglineEl = document.getElementById('setBizTagline');
  const phoneEl = document.getElementById('setBizPhone');
  const emailEl = document.getElementById('setBizEmail');
  const dpEl = document.getElementById('setDownPayment');
  const prepEl = document.getElementById('setPrepDays');
  const capEl = document.getElementById('setDefaultCap');
  const minDaysEl = document.getElementById('setStockMinDays');
  const maxDaysEl = document.getElementById('setStockMaxDays');
  const updatedEl = document.getElementById('settingsUpdatedAt');
  const saveBtn = document.getElementById('saveSettingsBtn');
  const channelsListEl = document.getElementById('settingsPaymentChannelsList');
  const addChannelBtn = document.getElementById('addPaymentChannelBtn');
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const baseUrl = (window.BASE_URL || '/Mardi-s-Bites-and-Bliss').replace(/\/+$/, '');
  let paymentChannelsState = [];

  function renderPaymentChannels() {
    if (!channelsListEl) return;
    if (!Array.isArray(paymentChannelsState) || paymentChannelsState.length === 0) {
      channelsListEl.innerHTML = '<p class="small text-muted-brand mb-0">No payment channels configured. Click Add Channel to add one.</p>';
      return;
    }
    channelsListEl.innerHTML = paymentChannelsState.map((ch, idx) => {
      const qrPath = String(ch.qr_image || '').trim();
      const qrUrl = qrPath ? `${baseUrl}/${qrPath.replace(/^\/+/, '')}` : '';
      return `
        <div class="p-3 rounded border bg-white payment-channel-row" data-channel-idx="${idx}">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1">Method</label>
              <input type="text" class="form-control form-control-sm ch-method" maxlength="80" value="${esc(ch.method || '')}" placeholder="e.g. GCash" required>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1">Account Name</label>
              <input type="text" class="form-control form-control-sm ch-name" maxlength="120" value="${esc(ch.account_name || '')}" placeholder="Account holder name" required>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1">Account / Mobile #</label>
              <input type="text" class="form-control form-control-sm ch-number" maxlength="80" value="${esc(ch.account_number || '')}" placeholder="0917 555 0148" required>
            </div>
            <div class="col-12 col-md-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2">
                ${qrUrl ? `<img src="${esc(qrUrl)}" alt="QR" class="rounded border" style="width: 38px; height: 38px; object-fit: cover;">` : '<span class="small text-muted-brand">No QR</span>'}
                <label class="btn btn-brand-outline btn-sm mb-0" style="cursor: pointer;">
                  <i class="bi bi-qr-code" aria-hidden="true"></i>
                  <span>${qrUrl ? 'Change QR' : 'Upload QR'}</span>
                  <input type="file" class="d-none ch-qr-input" accept="image/jpeg,image/png,image/webp">
                </label>
                ${qrUrl ? `
                  <button type="button" class="btn btn-outline-secondary btn-sm ch-qr-remove-btn" title="Remove QR image" aria-label="Remove QR image">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                  </button>
                ` : ''}
              </div>
              <button type="button" class="btn btn-outline-danger btn-sm ch-remove-btn" title="Remove channel" aria-label="Remove channel">
                <i class="bi bi-trash" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <input type="hidden" class="ch-qr-path" value="${esc(qrPath)}">
        </div>
      `;
    }).join('');
  }

  function syncPaymentChannelsFromDom() {
    if (!channelsListEl) return paymentChannelsState;
    const rows = Array.from(channelsListEl.querySelectorAll('.payment-channel-row'));
    return rows.map((row) => ({
      method: row.querySelector('.ch-method')?.value.trim() || '',
      account_name: row.querySelector('.ch-name')?.value.trim() || '',
      account_number: row.querySelector('.ch-number')?.value.trim() || '',
      qr_image: row.querySelector('.ch-qr-path')?.value.trim() || '',
    }));
  }

  function readPaymentChannelsForSave() {
    return syncPaymentChannelsFromDom().filter((c) => c.method !== '' && c.account_number !== '');
  }

  addChannelBtn?.addEventListener('click', () => {
    paymentChannelsState = syncPaymentChannelsFromDom();
    paymentChannelsState.push({
      method: '',
      account_name: bizNameEl?.value.trim() || "Mardi's Bites & Bliss",
      account_number: '',
      qr_image: '',
    });
    renderPaymentChannels();
    const lastMethodInput = channelsListEl?.querySelector('.payment-channel-row:last-child .ch-method');
    lastMethodInput?.focus();
  });

  channelsListEl?.addEventListener('click', (e) => {
    const removeQrBtn = e.target.closest('.ch-qr-remove-btn');
    if (removeQrBtn) {
      const row = removeQrBtn.closest('.payment-channel-row');
      const idx = Number(row?.getAttribute('data-channel-idx') ?? '-1');
      paymentChannelsState = syncPaymentChannelsFromDom();
      if (idx >= 0 && idx < paymentChannelsState.length) {
        paymentChannelsState[idx].qr_image = '';
      }
      renderPaymentChannels();
      window.MardiUI?.showToast('QR image removed. Click Save Settings to apply.', 'info');
      return;
    }

    const removeBtn = e.target.closest('.ch-remove-btn');
    if (!removeBtn) return;
    const row = removeBtn.closest('.payment-channel-row');
    const idx = Number(row?.getAttribute('data-channel-idx') ?? '-1');
    paymentChannelsState = syncPaymentChannelsFromDom();
    if (idx >= 0 && idx < paymentChannelsState.length) {
      paymentChannelsState.splice(idx, 1);
    }
    renderPaymentChannels();
  });

  channelsListEl?.addEventListener('change', async (e) => {
    const fileInput = e.target.closest('.ch-qr-input');
    if (!fileInput || !fileInput.files?.[0]) return;
    const row = fileInput.closest('.payment-channel-row');
    const idx = Number(row?.getAttribute('data-channel-idx') ?? '-1');
    const fd = new FormData();
    fd.append('qr_file', fileInput.files[0]);

    try {
      const uploaded = await window.apiFetch('/api/system/upload_qr.php', {
        method: 'POST',
        body: fd,
      });
      paymentChannelsState = syncPaymentChannelsFromDom();
      if (idx >= 0 && idx < paymentChannelsState.length) {
        paymentChannelsState[idx].qr_image = uploaded?.qr_image || '';
      }
      renderPaymentChannels();
      window.MardiUI?.showToast('QR image uploaded. Click Save Settings to apply.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Unable to upload QR image.', 'error');
    } finally {
      fileInput.value = '';
    }
  });

  function applySettingsToForm(s) {
    if (!s) return;
    if (bizNameEl) bizNameEl.value = s.business_name || '';
    if (taglineEl) taglineEl.value = s.tagline || '';
    if (phoneEl) phoneEl.value = s.contact_mobile || '';
    if (emailEl) emailEl.value = s.contact_email || '';
    if (dpEl) dpEl.value = String(s.down_payment_percent ?? Math.round(Number(s.down_payment_rate || 0.5) * 100));
    if (prepEl) prepEl.value = String(s.prep_lead_days ?? 3);
    if (capEl) capEl.value = String(s.default_daily_capacity ?? 3);
    if (minDaysEl) minDaysEl.value = String(s.stock_alert_min_days ?? 3);
    if (maxDaysEl) maxDaysEl.value = String(s.stock_alert_max_days ?? 7);
    if (Array.isArray(s.payment_channels)) {
      paymentChannelsState = s.payment_channels.map((c) => ({ ...c }));
      renderPaymentChannels();
    }
    if (updatedEl) {
      updatedEl.textContent = s.updated_at ? `Last updated: ${String(s.updated_at).slice(0, 19).replace('T', ' ')}` : '';
    }
  }

  try {
    const live = await window.apiFetch('/api/settings/get.php');
    applySettingsToForm(live);
  } catch (err) {
    window.MardiUI?.showToast(err.message || 'Unable to load live platform settings.', 'error');
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      window.MardiUI?.showToast('Please fix the highlighted settings fields.', 'error');
      return;
    }

    const minD = parseInt(minDaysEl?.value || '3', 10);
    const maxD = parseInt(maxDaysEl?.value || '7', 10);
    if (maxD < minD) {
      maxDaysEl?.setCustomValidity('Max days must be >= min days.');
      form.classList.add('was-validated');
      window.MardiUI?.showToast('Stock Alert Max Days must be greater than or equal to Min Days.', 'error');
      return;
    }
    maxDaysEl?.setCustomValidity('');

    if (saveBtn) saveBtn.disabled = true;
    try {
      const channelsPayload = readPaymentChannelsForSave();
      const payload = {
        business_name: bizNameEl?.value.trim() || '',
        tagline: taglineEl?.value.trim() || '',
        contact_mobile: phoneEl?.value.trim() || '',
        contact_email: emailEl?.value.trim() || '',
        payment_number: (channelsPayload[0]?.account_number || phoneEl?.value.trim() || '0917 555 0148'),
        down_payment_percent: parseInt(dpEl?.value || '50', 10),
        prep_lead_days: parseInt(prepEl?.value || '3', 10),
        stock_alert_min_days: minD,
        stock_alert_max_days: maxD,
        default_daily_capacity: parseInt(capEl?.value || '3', 10),
        payment_channels: channelsPayload,
      };

      const saved = await window.apiFetch('/api/settings/save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      applySettingsToForm(saved);
      form.classList.remove('was-validated');
      window.MardiUI?.showToast('Platform settings saved successfully.', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to save settings.', 'error');
    } finally {
      if (saveBtn) saveBtn.disabled = false;
    }
  });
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
        const firstInvalid = form.querySelector(':invalid');
        const validationMsg = firstInvalid?.validity?.rangeUnderflow
          ? 'Numeric values must be 0 or greater.'
          : (firstInvalid?.validationMessage || 'Please fill in all required fields.');
        window.MardiUI?.showToast(validationMsg, 'error');
        firstInvalid?.focus();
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
          const adjType = document.getElementById('editAdjustType')?.value || '';
          const adjQty = parseFloat(document.getElementById('editAdjustQty')?.value || '0');
          if (editId && adjType && adjQty > 0) {
            await window.apiFetch('/api/inventory/adjust.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                inventory_item_id: parseInt(editId, 10),
                change_type: adjType,
                quantity_change: adjQty,
                remarks: document.getElementById('editAdjustRemarks')?.value.trim() || 'Adjustment',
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
