/**
 * Owner Bookings list filtering & Booking Details full API integration.
 */

document.addEventListener('DOMContentLoaded', () => {
  initBookingsListApi();
  initBookingDetailApi();
});

function toLocalIsoBookingDate(offsetDays = 0) {
  const dt = new Date();
  dt.setHours(0, 0, 0, 0);
  dt.setDate(dt.getDate() + offsetDays);
  const y = dt.getFullYear();
  const m = String(dt.getMonth() + 1).padStart(2, '0');
  const d = String(dt.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function initBookingsListApi() {
  const searchInput = document.getElementById('bookingsSearchInput');
  const statusSelect = document.getElementById('bookingsStatusFilter');
  const dateFromInput = document.getElementById('bookingsDateFrom');
  const dateToInput = document.getElementById('bookingsDateTo');
  const resetBtn = document.getElementById('bookingsResetFiltersBtn');
  const prevBtn = document.getElementById('bookingsPrevBtn');
  const nextBtn = document.getElementById('bookingsNextBtn');
  const paginationInfo = document.getElementById('bookingsPaginationInfo');
  const tableBody = document.getElementById('bookingsTableBody');
  const emptyState = document.getElementById('bookingsEmptyState');
  const tableWrap = document.getElementById('bookingsTableWrap');

  if (!searchInput || !statusSelect || !tableBody) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const getPageLimit = () => (window.MardiMobilePager?.isMobile() ? 5 : 20);
  let currentOffset = 0;
  let debounceTimer = null;
  let listReqSeq = 0;

  async function loadBookings() {
    if (!window.apiFetch) return;
    const reqSeq = ++listReqSeq;
    if (prevBtn) prevBtn.disabled = true;
    if (nextBtn) nextBtn.disabled = true;
    const pageLimit = getPageLimit();
    const query = searchInput.value.trim();
    const rawStatus = statusSelect.value;
    const apiStatus = rawStatus === 'all' ? '' : rawStatus;
    const dateFrom = dateFromInput ? dateFromInput.value : '';
    const dateTo = dateToInput ? dateToInput.value : '';

    const qs = new URLSearchParams({
      search: query,
      status: apiStatus,
      limit: String(pageLimit),
      offset: String(currentOffset),
    });
    if (dateFrom) qs.set('date_from', dateFrom);
    if (dateTo) qs.set('date_to', dateTo);

    try {
      const data = await window.apiFetch(`/api/bookings/admin_list.php?${qs.toString()}`);
      if (reqSeq !== listReqSeq) return;
      const rows = Array.isArray(data.rows) ? data.rows : [];
      const total = Number(data.total || 0);

      const start = total === 0 ? 0 : currentOffset + 1;
      const end = Math.min(currentOffset + rows.length, total);
      if (paginationInfo) {
        paginationInfo.textContent = `Showing ${start}–${end} of ${total} bookings`;
      }
      if (prevBtn) prevBtn.disabled = currentOffset <= 0;
      if (nextBtn) nextBtn.disabled = (currentOffset + pageLimit) >= total;

      if (rows.length === 0) {
        tableBody.innerHTML = '';
        emptyState?.classList.remove('d-none');
        tableWrap?.classList.add('d-none');
        return;
      }

      emptyState?.classList.add('d-none');
      tableWrap?.classList.remove('d-none');

      tableBody.innerHTML = rows.map((b) => {
        const balance = Number(b.balance_due ?? (Number(b.total_price || 0) - Number(b.amount_paid_total || 0)));
        return `
          <tr class="booking-table-row">
            <td class="fw-semibold text-nowrap">${esc(b.reference_code || `#${b.id}`)}</td>
            <td>
              <div class="fw-semibold">${esc(b.event_type || 'Event')}</div>
              <div class="small text-muted-brand">${esc(b.client_name || b.customer_name || '')} &middot; ${esc(b.event_location || '')}</div>
            </td>
            <td>
              <div class="fw-semibold">${esc(b.event_date || '')} ${b.event_time ? `(${esc(b.event_time)})` : ''}</div>
              <div class="small text-muted-brand">${esc(b.booking_source || 'Website')} &middot; ${esc(b.phone_normalized || '')}</div>
            </td>
            <td>
              <div class="fw-semibold">${formatPeso(b.total_price)}</div>
              <div class="small ${balance > 0 ? 'text-chocolate fw-semibold' : 'text-muted-brand'}">
                ${balance > 0 ? `${formatPeso(balance)} balance` : 'Fully paid'}
              </div>
            </td>
            <td><span class="badge rounded-pill text-bg-secondary">${esc(b.status || '')}</span></td>
            <td>
              <a class="btn btn-brand-outline btn-sm-touch"
                 href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(b.id)}">
                View Details
              </a>
            </td>
          </tr>
        `;
      }).join('');
    } catch (err) {
      if (reqSeq !== listReqSeq) return;
      if (prevBtn) prevBtn.disabled = currentOffset <= 0;
      if (nextBtn) nextBtn.disabled = true;
      tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load bookings.')}</td></tr>`;
    }
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      currentOffset = 0;
      loadBookings();
    }, 250);
  });
  [statusSelect, dateFromInput, dateToInput].forEach((el) => {
    el?.addEventListener('change', () => {
      currentOffset = 0;
      loadBookings();
    });
  });
  resetBtn?.addEventListener('click', () => {
    searchInput.value = '';
    statusSelect.value = 'all';
    if (dateFromInput) dateFromInput.value = '';
    if (dateToInput) dateToInput.value = '';
    currentOffset = 0;
    loadBookings();
  });
  prevBtn?.addEventListener('click', () => {
    const pageLimit = getPageLimit();
    if (currentOffset >= pageLimit) {
      currentOffset -= pageLimit;
      loadBookings();
    }
  });
  nextBtn?.addEventListener('click', () => {
    const pageLimit = getPageLimit();
    currentOffset += pageLimit;
    loadBookings();
  });

  // Manual Walk-In / Messenger Booking Builder (P0-3 / FR-08)
  const manualForm = document.getElementById('manualBookingForm');
  const openManualBtns = document.querySelectorAll('#openManualBookingBtn, [data-open-manual-booking]');
  const itemsContainer = document.getElementById('mbItemsContainer');
  const totalPriceInput = document.getElementById('mbTotalPrice');
  let manualCatalog = null;

  async function ensureManualCatalog() {
    if (manualCatalog) return manualCatalog;
    const pubCat = await window.apiFetch('/api/catalog/packages.php');
    const packageTiers = [];
    (Array.isArray(pubCat.packages) ? pubCat.packages : []).forEach((pkg) => {
      (Array.isArray(pkg.tiers) ? pkg.tiers : []).forEach((tier) => {
        packageTiers.push({
          id: Number(tier.id),
          label: `${pkg.name} (${tier.pax_count} pax) — ${formatPeso(tier.price)}`,
          price: Number(tier.price || 0),
        });
      });
    });
    const addonTiers = [];
    (Array.isArray(pubCat.addons) ? pubCat.addons : []).forEach((addon) => {
      (Array.isArray(addon.tiers) ? addon.tiers : []).forEach((tier) => {
        addonTiers.push({
          id: Number(tier.id),
          label: `${addon.name} (${tier.pax_label}) — ${formatPeso(tier.price)}`,
          price: Number(tier.price || 0),
        });
      });
    });
    manualCatalog = { packageTiers, addonTiers };
    return manualCatalog;
  }

  function recalcManualTotal() {
    if (!itemsContainer || !totalPriceInput) return;
    let sum = 0;
    itemsContainer.querySelectorAll('.mb-item-row').forEach((row) => {
      const kind = row.getAttribute('data-mb-kind');
      const qty = Math.max(1, parseInt(row.querySelector('.mb-item-qty')?.value || '1', 10) || 1);
      if (kind === 'Custom') {
        const unitPrice = Math.max(0, parseFloat(row.querySelector('.mb-custom-price')?.value || '0') || 0);
        sum += qty * unitPrice;
      } else {
        const sel = row.querySelector('.mb-tier-select');
        const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
        const unitPrice = opt ? parseFloat(opt.getAttribute('data-price') || '0') : 0;
        sum += qty * unitPrice;
      }
    });
    totalPriceInput.value = sum.toFixed(2);
  }

  function addManualItemRow(kind) {
    if (!itemsContainer) return;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center mb-item-row bg-white p-2 rounded border';
    row.setAttribute('data-mb-kind', kind);

    if (kind === 'Package' || kind === 'Addon') {
      const list = kind === 'Package' ? (manualCatalog?.packageTiers || []) : (manualCatalog?.addonTiers || []);
      const optionsHtml = list.length > 0
        ? list.map((t) => `<option value="${t.id}" data-price="${t.price}">${esc(t.label)}</option>`).join('')
        : '<option value="" data-price="0">No tiers available</option>';

      row.innerHTML = `
        <div class="col-12 col-md-7">
          <label class="form-label small mb-1">${kind === 'Package' ? 'Package Tier' : 'Add-on Tier'}</label>
          <select class="form-select form-select-sm mb-tier-select" required>${optionsHtml}</select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small mb-1">Qty</label>
          <input type="number" class="form-control form-control-sm mb-item-qty" min="1" max="500" value="1" required>
        </div>
        <div class="col-6 col-md-2 d-grid pt-md-4">
          <button type="button" class="btn btn-outline-danger btn-sm mb-remove-item" aria-label="Remove item">Remove</button>
        </div>
      `;
    } else {
      row.innerHTML = `
        <div class="col-12 col-md-5">
          <label class="form-label small mb-1">Custom Item Label</label>
          <input type="text" class="form-control form-control-sm mb-custom-label" maxlength="180" placeholder="e.g. Custom 120 pax Set" required>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small mb-1">Unit Price (₱)</label>
          <input type="number" class="form-control form-control-sm mb-custom-price" min="0" step="0.01" value="0" required>
        </div>
        <div class="col-4 col-md-2">
          <label class="form-label small mb-1">Qty</label>
          <input type="number" class="form-control form-control-sm mb-item-qty" min="1" max="500" value="1" required>
        </div>
        <div class="col-2 col-md-2 d-grid pt-4">
          <button type="button" class="btn btn-outline-danger btn-sm mb-remove-item" aria-label="Remove item">&times;</button>
        </div>
      `;
    }

    itemsContainer.appendChild(row);
    recalcManualTotal();
  }

  openManualBtns.forEach((btn) => btn.addEventListener('click', async () => {
    if (!manualForm) return;
    manualForm.reset();
    manualForm.classList.remove('was-validated');
    const dateEl = document.getElementById('mbEventDate');
    if (dateEl) {
      const todayIso = toLocalIsoBookingDate(0);
      dateEl.min = todayIso;
      dateEl.value = todayIso;
    }
    const statusEl = document.getElementById('mbStatus');
    if (statusEl) statusEl.value = 'Confirmed';
    if (itemsContainer) itemsContainer.innerHTML = '<p class="small text-muted-brand mb-0">Loading catalog tiers...</p>';

    try {
      await ensureManualCatalog();
      if (itemsContainer) {
        itemsContainer.innerHTML = '';
        addManualItemRow(manualCatalog.packageTiers.length > 0 ? 'Package' : 'Custom');
      }
    } catch (err) {
      if (itemsContainer) {
        itemsContainer.innerHTML = '';
        addManualItemRow('Custom');
      }
      window.MardiUI?.showToast(err.message || 'Could not load catalog; using custom item.', 'error');
    }
  }));

  document.getElementById('mbAddPackageBtn')?.addEventListener('click', async () => {
    await ensureManualCatalog().catch(() => {});
    addManualItemRow('Package');
  });
  document.getElementById('mbAddAddonBtn')?.addEventListener('click', async () => {
    await ensureManualCatalog().catch(() => {});
    addManualItemRow('Addon');
  });
  document.getElementById('mbAddCustomBtn')?.addEventListener('click', () => addManualItemRow('Custom'));

  itemsContainer?.addEventListener('click', (e) => {
    const rm = e.target.closest('.mb-remove-item');
    if (!rm) return;
    if (itemsContainer.querySelectorAll('.mb-item-row').length <= 1) {
      window.MardiUI?.showToast('At least one booking item is required.', 'error');
      return;
    }
    rm.closest('.mb-item-row')?.remove();
    recalcManualTotal();
  });
  itemsContainer?.addEventListener('change', recalcManualTotal);
  itemsContainer?.addEventListener('input', recalcManualTotal);

  manualForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!manualForm.checkValidity()) {
      manualForm.classList.add('was-validated');
      window.MardiUI?.showToast('Please complete all required booking fields.', 'error');
      return;
    }

    const items = [];
    itemsContainer?.querySelectorAll('.mb-item-row').forEach((row) => {
      const kind = row.getAttribute('data-mb-kind');
      const qty = parseInt(row.querySelector('.mb-item-qty')?.value || '1', 10);
      if (kind === 'Package') {
        const tierId = parseInt(row.querySelector('.mb-tier-select')?.value || '0', 10);
        if (tierId > 0) items.push({ item_type: 'Package', package_tier_id: tierId, quantity: qty });
      } else if (kind === 'Addon') {
        const tierId = parseInt(row.querySelector('.mb-tier-select')?.value || '0', 10);
        if (tierId > 0) items.push({ item_type: 'Addon', addon_tier_id: tierId, quantity: qty });
      } else {
        const label = row.querySelector('.mb-custom-label')?.value.trim() || '';
        const unitPrice = parseFloat(row.querySelector('.mb-custom-price')?.value || '0') || 0;
        if (label) items.push({ item_type: 'Custom', custom_label: label, quantity: qty, unit_price: unitPrice });
      }
    });

    if (items.length === 0) {
      window.MardiUI?.showToast('Add at least one valid package, add-on, or custom item.', 'error');
      return;
    }

    const submitBtn = document.getElementById('mbSubmitBtn');
    if (submitBtn) submitBtn.disabled = true;
    try {
      const payload = {
        full_name: document.getElementById('mbFullName').value.trim(),
        phone: document.getElementById('mbPhone').value.trim(),
        email: document.getElementById('mbEmail').value.trim() || null,
        event_type: document.getElementById('mbEventType').value.trim(),
        event_date: document.getElementById('mbEventDate').value,
        event_time: document.getElementById('mbEventTime').value || null,
        event_location: document.getElementById('mbEventLocation').value.trim(),
        items,
        special_requests: document.getElementById('mbSpecialRequests').value.trim() || null,
        promo_notes: document.getElementById('mbPromoNotes').value.trim() || null,
        total_price: parseFloat(totalPriceInput?.value || '0') || 0,
        down_payment_verified: parseFloat(document.getElementById('mbDpVerified')?.value || '0') || 0,
        status: document.getElementById('mbStatus').value,
      };

      const created = await window.apiFetch('/api/bookings/manual_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const modalEl = document.getElementById('manualBookingModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
      window.MardiUI?.showToast(`Manual booking ${created.reference_code} created.`, 'success');
      currentOffset = 0;
      await loadBookings();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to create manual booking.', 'error');
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  loadBookings();
}

function initBookingDetailApi() {
  const detailContent = document.getElementById('bookingDetailContent');
  const detailEmpty = document.getElementById('bookingDetailEmpty');
  if (!detailContent) return;

  const params = new URLSearchParams(window.location.search);
  const bookingId = parseInt(params.get('booking_id') || params.get('id') || '0', 10);
  if (!bookingId || !window.apiFetch) {
    detailContent.classList.add('d-none');
    detailEmpty?.classList.remove('d-none');
    return;
  }

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const dpRate = Math.min(1, Math.max(0.1, parseFloat(detailContent.dataset.dpRate || '0.5') || 0.5));
  const dpPct = parseInt(detailContent.dataset.dpPct || String(Math.round(dpRate * 100)), 10) || 50;
  let currentBooking = null;
  let isUpdating = false;

  async function loadDetail() {
    try {
      const detail = await window.apiFetch(`/api/bookings/detail.php?booking_id=${bookingId}`);
      const b = detail.booking || detail;
      currentBooking = b;
      const cust = detail.customer || {};
      const clientName = cust.full_name || b.client_name || b.customer_name || '';
      const clientPhone = cust.phone_normalized || cust.phone_raw || b.phone_normalized || '';
      const clientEmail = cust.email || b.email || '';

      document.getElementById('bdRefCode').textContent = b.reference_code || `#${bookingId}`;
      document.getElementById('bdStatusBadge').textContent = b.status || '—';
      document.getElementById('bdEventTitle').textContent = b.event_type || 'Booking Details';
      document.getElementById('bdClient').textContent = [clientName, clientPhone, clientEmail].filter(Boolean).join(' · ') || '—';
      const repeatBadge = document.getElementById('bdRepeatBadge');
      if (repeatBadge) {
        const count = Number(cust.total_bookings_count || 0);
        const isRepeat = Boolean(cust.is_repeat_customer);
        repeatBadge.classList.toggle('d-none', !isRepeat);
        if (isRepeat) {
          repeatBadge.textContent = count > 0 ? `Repeat Customer (${count} bookings)` : 'Repeat Customer';
        }
      }

      document.getElementById('bdDateTime').textContent = `${b.event_date || ''} ${b.event_time ? `· ${b.event_time}` : ''}`;
      document.getElementById('bdVenue').textContent = b.event_location || '—';
      document.getElementById('bdFinancials').textContent = `${formatPeso(b.total_price)} / Paid ${formatPeso(b.amount_paid_total)}`;
      const verifiedDpEl = document.getElementById('bdVerifiedDp');
      if (verifiedDpEl) verifiedDpEl.textContent = formatPeso(b.down_payment_verified || 0);
      document.getElementById('bdBalance').textContent = formatPeso(b.balance_due);
      document.getElementById('bdSpecialRequests').textContent = b.special_requests || 'None';
      document.getElementById('bdPromoNotes').textContent = b.promo_notes || 'None';

      const pinnedReqEl = document.getElementById('bdPinnedRequests');
      const pinnedPromoEl = document.getElementById('bdPinnedPromo');
      if (pinnedReqEl) {
        pinnedReqEl.textContent = b.special_requests || 'No special dietary or styling requests.';
      }
      if (pinnedPromoEl) {
        if (b.promo_notes) {
          pinnedPromoEl.textContent = `Internal / Promo Note: ${b.promo_notes}`;
          pinnedPromoEl.classList.remove('d-none');
        } else {
          pinnedPromoEl.textContent = '';
          pinnedPromoEl.classList.add('d-none');
        }
      }

      const compAlert = document.getElementById('bdCompetingAlert');
      const compList = document.getElementById('bdCompetingList');
      const competing = Array.isArray(detail.competing_inquiries) ? detail.competing_inquiries : [];
      if (compAlert && compList) {
        if (competing.length === 0) {
          compAlert.classList.add('d-none');
          compList.innerHTML = '';
        } else {
          compAlert.classList.remove('d-none');
          compList.innerHTML = competing.map((c) => `
            <div>
              <a href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(c.id)}" class="fw-semibold text-decoration-none">
                ${esc(c.reference_code || `#${c.id}`)}
              </a> &middot; ${esc(c.client_name || '')} (${esc(c.status || '')})
            </div>
          `).join('');
        }
      }

      const status = String(b.status || '');
      const total = Number(b.total_price || 0);
      const paid = Number(b.amount_paid_total || 0);
      const dpVerified = Number(b.down_payment_verified || 0);
      const balanceDue = Number(b.balance_due ?? Math.max(0, total - paid));
      const isFullyPaid = Boolean(b.is_fully_paid) || (total > 0 && balanceDue <= 0);
      const isPendingOrQuote = ['Pending Review', 'Quote Sent'].includes(status);
      const isAwaitingDp = status === 'Awaiting Down Payment';
      const isConfirmed = status === 'Confirmed';
      const canRescheduleOrCancel = isAwaitingDp || isConfirmed;

      const approveBtn = document.getElementById('btnApproveBooking');
      if (approveBtn) {
        approveBtn.classList.toggle('d-none', !isPendingOrQuote);
        approveBtn.disabled = !isPendingOrQuote || total <= 0;
        approveBtn.title = total <= 0 ? 'Set a custom quote price greater than zero before approving.' : '';
      }

      const setQuoteBtn = document.getElementById('btnSetQuote');
      if (setQuoteBtn) {
        setQuoteBtn.classList.toggle('d-none', !isPendingOrQuote);
        setQuoteBtn.disabled = !isPendingOrQuote;
      }

      const rejectBtn = document.getElementById('btnRejectBooking');
      if (rejectBtn) {
        rejectBtn.classList.toggle('d-none', !isPendingOrQuote);
        rejectBtn.disabled = !isPendingOrQuote;
      }

      const reschedBtn = document.getElementById('btnRescheduleBooking');
      if (reschedBtn) {
        reschedBtn.classList.toggle('d-none', !canRescheduleOrCancel);
        reschedBtn.disabled = !canRescheduleOrCancel;
      }

      const cancelBtn = document.getElementById('btnCancelBooking');
      if (cancelBtn) {
        cancelBtn.classList.toggle('d-none', !canRescheduleOrCancel);
        cancelBtn.disabled = !canRescheduleOrCancel;
      }

      const completeBtn = document.getElementById('btnCompleteBooking');
      if (completeBtn) {
        const showComplete = isConfirmed && isFullyPaid;
        completeBtn.classList.toggle('d-none', !showComplete);
        completeBtn.disabled = !showComplete;
      }

      const dpBtn = document.getElementById('btnMarkDpPaid');
      if (dpBtn) {
        const dpTarget = Math.round(total * dpRate * 100) / 100;
        const dpNeeded = Math.max(0, Math.round((dpTarget - paid) * 100) / 100);
        const showDp = (isAwaitingDp && total > 0 && dpNeeded > 0)
          || (isConfirmed && dpVerified <= 0 && !isFullyPaid && total > 0 && dpNeeded > 0);
        dpBtn.classList.toggle('d-none', !showDp);
        dpBtn.disabled = !showDp;
        dpBtn.setAttribute('data-dp-needed', dpNeeded.toFixed(2));
        const dpSpan = dpBtn.querySelector('span');
        if (dpSpan) dpSpan.textContent = `Mark DP Paid (${dpPct}%)`;
      }

      const fullPaidBtn = document.getElementById('btnMarkFullyPaid');
      if (fullPaidBtn) {
        const showFull = (isAwaitingDp || isConfirmed) && !isFullyPaid && total > 0 && balanceDue > 0;
        fullPaidBtn.classList.toggle('d-none', !showFull);
        fullPaidBtn.disabled = !showFull;
        fullPaidBtn.setAttribute('data-balance-due', balanceDue.toFixed(2));
      }

      const itemsList = document.getElementById('bdItemsList');
      const items = Array.isArray(detail.items) ? detail.items : [];
      if (itemsList) {
        if (items.length === 0) {
          itemsList.innerHTML = '<p class="small text-muted-brand mb-0">Custom quote or no line items recorded.</p>';
        } else {
          itemsList.innerHTML = items.map((it) => `
            <div class="p-3 rounded border bg-white d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold">${esc(it.label || it.item_name || it.item_label || it.item_type)}</div>
                <div class="small text-muted-brand">Qty: ${Number(it.quantity || 1)} &middot; Unit: ${formatPeso(it.unit_price || 0)}</div>
              </div>
              <div class="fw-bold text-chocolate">${formatPeso(it.line_total ?? it.subtotal ?? it.unit_price ?? 0)}</div>
            </div>
          `).join('');
        }
      }

      const proofsList = document.getElementById('bdProofsList');
      const proofs = Array.isArray(detail.proofs) ? detail.proofs : [];
      const cleanBaseUrl = baseUrl.replace(/\/+$/, '');
      if (proofsList) {
        if (proofs.length === 0) {
          proofsList.innerHTML = '<p class="small text-muted-brand mb-0">No payment proofs uploaded yet.</p>';
        } else {
          proofsList.innerHTML = proofs.map((p) => {
            const imgUrl = `${cleanBaseUrl}/api/bookings/receipt_image.php?proof_id=${encodeURIComponent(p.id)}&v=${Date.now()}`;
            const st = String(p.verification_status || 'Pending');
            const badgeCls = st === 'Verified' ? 'text-bg-success' : (st === 'Rejected' ? 'text-bg-danger' : 'text-bg-warning text-dark');
            return `
              <div class="card brand-card-warm rounded-3 p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <div>
                    <strong>${esc(p.payment_stage || 'Payment')}</strong>
                    <span class="badge rounded-pill ${badgeCls} ms-1">${esc(st)}</span>
                  </div>
                  <span class="small text-muted-brand">
                    Ref: ${esc(p.reference_number || '—')} &middot; Claimed: ${formatPeso(p.amount_claimed)}
                    ${p.verified_amount != null ? ` &middot; Verified: <strong>${formatPeso(p.verified_amount)}</strong>` : ''}
                  </span>
                </div>
                ${p.rejection_reason ? `<div class="alert alert-danger py-2 px-3 small mb-2">Rejection reason: ${esc(p.rejection_reason)}</div>` : ''}
                <div class="bg-white rounded border p-2 text-center mb-2" style="min-height: 160px;">
                  <img src="${imgUrl}"
                       alt="Payment receipt #${esc(p.id)}"
                       class="img-fluid rounded receipt-preview-trigger"
                       style="max-height: 300px; width: auto; object-fit: contain; cursor: zoom-in;"
                       data-receipt-url="${imgUrl}"
                       data-receipt-label="${esc(p.payment_stage || 'Payment')} — Ref: ${esc(p.reference_number || `#${p.id}`)}"
                       onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                  <div class="text-danger small py-4 d-none">
                    <i class="bi bi-image-alt fs-4 d-block mb-1" aria-hidden="true"></i>
                    Unable to load receipt image. Verify the file exists in <code>uploads/receipts/</code>.
                  </div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                  <button type="button" class="btn btn-brand-outline btn-sm-touch receipt-preview-trigger"
                          data-receipt-url="${imgUrl}"
                          data-receipt-label="${esc(p.payment_stage || 'Payment')} — Ref: ${esc(p.reference_number || `#${p.id}`)}">
                    <i class="bi bi-zoom-in" aria-hidden="true"></i>
                    <span>Zoom Preview</span>
                  </button>
                  <a href="${imgUrl}" target="_blank" rel="noopener" class="btn btn-brand-outline btn-sm-touch">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <span>Open Full Size</span>
                  </a>
                  ${st === 'Pending' ? `
                    <button type="button" class="btn btn-brand-olive btn-sm-touch"
                            data-proof-verify="${p.id}"
                            data-proof-amount="${Number(p.amount_claimed || 0)}"
                            data-proof-stage="${esc(p.payment_stage || 'Payment')}">
                      Verify Payment
                    </button>
                    <button type="button" class="btn btn-brand-danger btn-sm-touch" data-proof-reject="${p.id}">
                      Reject
                    </button>
                  ` : ''}
                </div>
              </div>
            `;
          }).join('');
        }
      }
    } catch (_) {
      detailContent.classList.add('d-none');
      detailEmpty?.classList.remove('d-none');
    }

    try {
      const prep = await window.apiFetch(`/api/bookings/prep_sheet.php?booking_id=${bookingId}`);
      const prepEl = document.getElementById('bdPrepSheet');
      if (prepEl) {
        const items = Array.isArray(prep.items) ? prep.items : [];
        const reqs = Array.isArray(prep.required_consumables) ? prep.required_consumables : [];

        const headerHtml = `
          <div class="p-3 rounded border bg-white mb-3 small">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
              <strong class="fs-6">${esc(prep.reference_code || '')} — ${esc(prep.event_type || 'Event')}</strong>
              <span class="badge rounded-pill text-bg-secondary">${esc(prep.status || '')}</span>
            </div>
            <div><strong>Client:</strong> ${esc(prep.client_name || '')} (${esc(prep.phone_normalized || prep.phone_raw || '')})</div>
            <div><strong>Schedule:</strong> ${esc(prep.event_date || '')} ${prep.event_time ? `at ${esc(prep.event_time)}` : ''} &middot; <strong>Venue:</strong> ${esc(prep.event_location || '')}</div>
          </div>
          <div class="p-3 rounded border border-warning-subtle bg-light mb-3 small">
            <div class="fw-semibold text-chocolate mb-1">Pinned Customizations &amp; Dietary Notes</div>
            <div>${esc(prep.special_requests || 'None recorded.')}</div>
            ${prep.promo_notes ? `<div class="mt-1 text-muted-brand"><strong>Internal Notes:</strong> ${esc(prep.promo_notes)}</div>` : ''}
          </div>
        `;

        const inclusionsHtml = items.length === 0
          ? ''
          : `<div class="mb-3">
               <h4 class="h6 mb-2">Package &amp; Add-on Inclusions</h4>
               <div class="d-flex flex-column gap-2">
                 ${items.map((it) => `
                   <div class="p-2 px-3 rounded border bg-white small">
                     <div class="fw-semibold">${esc(it.label || '')} &times; ${Number(it.quantity || 1)}</div>
                     ${it.inclusions_text ? `<div class="text-muted-brand mt-1">${esc(it.inclusions_text)}</div>` : ''}
                   </div>
                 `).join('')}
               </div>
             </div>`;

        const consHtml = reqs.length === 0
          ? '<p class="small text-muted-brand mb-0">No mapped consumables for this booking.</p>'
          : `<h4 class="h6 mb-2">Required Consumables vs. Current Stock</h4>
             <div class="brand-table-wrap">
               <table class="table table-sm table-striped brand-table mb-0">
                 <thead>
                   <tr>
                     <th>Consumable</th>
                     <th>Required Qty</th>
                     <th>On Hand</th>
                     <th>Status</th>
                   </tr>
                 </thead>
                 <tbody>
                   ${reqs.map((c) => {
                     const reqQty = Number(c.total_required_qty || c.required_quantity || 0);
                     const onHand = Number(c.current_stock ?? 0);
                     const short = onHand < reqQty;
                     const unit = esc(c.unit_of_measure || '');
                     return `
                       <tr>
                         <td class="fw-semibold">${esc(c.item_name)}</td>
                         <td>${reqQty} ${unit}</td>
                         <td>${onHand} ${unit}</td>
                         <td>
                           <span class="badge rounded-pill ${short ? 'text-bg-danger' : 'text-bg-success'}">
                             ${short ? `Short ${(reqQty - onHand).toFixed(2).replace(/\.00$/, '')}` : 'Ready'}
                           </span>
                         </td>
                       </tr>
                     `;
                   }).join('')}
                 </tbody>
               </table>
             </div>`;

        prepEl.innerHTML = `${headerHtml}${inclusionsHtml}${consHtml}`;
      }
    } catch (_) {
      // Ignore prep sheet errors
    }
  }

  document.getElementById('btnPrintPrepSheet')?.addEventListener('click', () => {
    window.print();
  });

  async function runUpdate(payload, successMsg, triggerBtn = null) {
    if (isUpdating) return false;
    isUpdating = true;

    const actionButtons = Array.from(document.querySelectorAll('#bdActionButtons button'));
    const prevDisabledStates = actionButtons.map((btn) => btn.disabled);
    actionButtons.forEach((btn) => { btn.disabled = true; });

    let prevBtnHtml = null;
    let prevBtnDisabled = false;
    if (triggerBtn) {
      prevBtnDisabled = triggerBtn.disabled;
      prevBtnHtml = triggerBtn.innerHTML;
      triggerBtn.disabled = true;
      triggerBtn.textContent = 'Processing...';
    }

    try {
      const updated = await window.apiFetch('/api/bookings/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ booking_id: bookingId, ...payload }),
      });
      window.MardiUI?.showToast(successMsg, 'success');
      if (updated && updated.email_attempted && !updated.email_sent) {
        window.MardiUI?.showToast('Booking saved, but the customer email notification could not be sent.', 'warning');
      }
      await loadDetail();
      return true;
    } catch (err) {
      actionButtons.forEach((btn, i) => { btn.disabled = prevDisabledStates[i]; });
      window.MardiUI?.showToast(err.message || 'Action failed.', 'error');
      return false;
    } finally {
      if (triggerBtn) {
        if (prevBtnHtml !== null) triggerBtn.innerHTML = prevBtnHtml;
        if (!actionButtons.includes(triggerBtn)) {
          triggerBtn.disabled = prevBtnDisabled;
        }
      }
      isUpdating = false;
    }
  }

  document.addEventListener('click', (e) => {
    const previewTrigger = e.target.closest('.receipt-preview-trigger');
    if (previewTrigger) {
      const url = previewTrigger.getAttribute('data-receipt-url') || '';
      const label = previewTrigger.getAttribute('data-receipt-label') || 'Payment Receipt Preview';
      const modalEl = document.getElementById('receiptPreviewModal');
      const modalImg = document.getElementById('receiptPreviewModalImg');
      const modalLink = document.getElementById('receiptPreviewModalLink');
      const modalTitle = document.getElementById('receiptPreviewModalLabel');
      if (modalEl && modalImg && typeof bootstrap !== 'undefined') {
        modalImg.src = url;
        if (modalLink) modalLink.href = url;
        if (modalTitle) modalTitle.textContent = label;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
      return;
    }

    const actionBtn = e.target.closest('[data-booking-action]');
    if (actionBtn) {
      if (isUpdating || actionBtn.disabled) return;
      const action = actionBtn.getAttribute('data-booking-action');
      if (action === 'mark_dp_paid') {
        const dpNeeded = parseFloat(actionBtn.getAttribute('data-dp-needed') || '0');
        if (dpNeeded <= 0 || !window.confirm(`Record ${dpPct}% down payment of ${formatPeso(dpNeeded)} as paid and confirm this booking?`)) {
          return;
        }
        runUpdate({ action }, `${dpPct}% down payment (${formatPeso(dpNeeded)}) recorded.`, actionBtn);
        return;
      }
      if (action === 'mark_fully_paid') {
        const bal = parseFloat(actionBtn.getAttribute('data-balance-due') || '0');
        if (bal <= 0 || !window.confirm(`Record final balance payment of ${formatPeso(bal)} and mark this booking fully paid?`)) {
          return;
        }
        runUpdate({ action }, 'Booking marked as fully paid.', actionBtn);
        return;
      }
      if (action === 'complete') {
        if (!window.confirm('Mark this fully paid booking as Completed?')) {
          return;
        }
        runUpdate({ action }, 'Booking marked as completed.', actionBtn);
        return;
      }
      if (action === 'reject') {
        if (!window.confirm('Reject this booking request? This cannot be undone.')) {
          return;
        }
        runUpdate({ action }, 'Booking rejected.', actionBtn);
        return;
      }
      if (action === 'approve' && Number(currentBooking?.total_price || 0) <= 0) {
        window.MardiUI?.showToast('Set a custom quote price greater than zero before approving.', 'error');
        return;
      }
      runUpdate({ action }, `Booking updated (${action}).`, actionBtn);
      return;
    }

    const verifyBtn = e.target.closest('[data-proof-verify]');
    if (verifyBtn) {
      const proofId = verifyBtn.getAttribute('data-proof-verify') || '';
      const claimed = Number(verifyBtn.getAttribute('data-proof-amount') || 0);
      const stage = verifyBtn.getAttribute('data-proof-stage') || 'Payment';
      const proofEl = document.getElementById('verifyProofId');
      const stageEl = document.getElementById('verifyProofStageLabel');
      const amtEl = document.getElementById('verifyAmountInput');
      const balDue = Math.max(0, Number(currentBooking?.balance_due || 0));
      if (proofEl) proofEl.value = proofId;
      if (stageEl) stageEl.textContent = `Stage: ${stage.replace('_', ' ')} (Claimed: ${formatPeso(claimed)} · Remaining Balance: ${formatPeso(balDue)})`;
      if (amtEl) {
        amtEl.max = balDue > 0 ? balDue.toFixed(2) : '';
        const suggested = balDue > 0 && claimed > balDue ? balDue : claimed;
        amtEl.value = suggested > 0 ? suggested.toFixed(2) : '';
      }
      const modalEl = document.getElementById('verifyPaymentModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
      return;
    }

    const rejectBtn = e.target.closest('[data-proof-reject]');
    if (rejectBtn) {
      const proofEl = document.getElementById('rejectProofId');
      const reasonEl = document.getElementById('rejectReasonInput');
      if (proofEl) proofEl.value = rejectBtn.getAttribute('data-proof-reject') || '';
      if (reasonEl) reasonEl.value = '';
      const modalEl = document.getElementById('rejectPaymentModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    }
  });

  // Pre-fill Set Custom Quote Modal when opened
  document.getElementById('setQuoteModal')?.addEventListener('show.bs.modal', () => {
    const priceEl = document.getElementById('quoteTotalPrice');
    const notesEl = document.getElementById('quotePromoNotes');
    if (priceEl) {
      const curPrice = Number(currentBooking?.total_price || 0);
      priceEl.value = curPrice > 0 ? curPrice.toFixed(2) : '';
    }
    if (notesEl) {
      notesEl.value = currentBooking?.promo_notes || '';
    }
  });

  document.getElementById('setQuoteForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
    const price = parseFloat(document.getElementById('quoteTotalPrice')?.value || '0');
    const promoNotes = document.getElementById('quotePromoNotes')?.value.trim() || null;
    if (!Number.isFinite(price) || price <= 0) {
      window.MardiUI?.showToast('Total price must be greater than zero.', 'error');
      return;
    }
    const ok = await runUpdate(
      { action: 'set_quote', total_price: price, promo_notes: promoNotes },
      'Custom quote saved and status moved to Quote Sent.',
      submitBtn
    );
    if (!ok) return;
    const modalEl = document.getElementById('setQuoteModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  });

  document.getElementById('verifyPaymentForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
    const proofId = parseInt(document.getElementById('verifyProofId')?.value || '0', 10);
    const verifiedAmt = parseFloat(document.getElementById('verifyAmountInput')?.value || '0');
    const balDue = Math.max(0, Number(currentBooking?.balance_due || 0));
    if (!proofId || !Number.isFinite(verifiedAmt) || verifiedAmt <= 0) {
      window.MardiUI?.showToast('Verified amount must be greater than zero.', 'error');
      return;
    }
    if (balDue > 0 && verifiedAmt > balDue + 0.001) {
      window.MardiUI?.showToast(`Verified amount cannot exceed remaining balance (${formatPeso(balDue)}).`, 'error');
      return;
    }
    const ok = await runUpdate(
      { action: 'verify_payment', proof_id: proofId, verified_amount: verifiedAmt },
      'Payment proof verified.',
      submitBtn
    );
    if (!ok) return;
    const modalEl = document.getElementById('verifyPaymentModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  });

  document.getElementById('rejectPaymentForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
    const proofId = parseInt(document.getElementById('rejectProofId')?.value || '0', 10);
    const reason = document.getElementById('rejectReasonInput')?.value.trim() || '';
    if (!proofId || !reason) {
      window.MardiUI?.showToast('Please enter a rejection reason.', 'error');
      return;
    }
    const ok = await runUpdate(
      { action: 'reject_payment', proof_id: proofId, rejection_reason: reason },
      'Payment proof rejected.',
      submitBtn
    );
    if (!ok) return;
    const modalEl = document.getElementById('rejectPaymentModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  });

  document.getElementById('cancelBookingModal')?.addEventListener('show.bs.modal', () => {
    const refundEl = document.getElementById('cancelRefundAmount');
    const maxRefund = Math.max(0, Number(currentBooking?.amount_paid_total || 0));
    if (refundEl) {
      refundEl.value = '0';
      refundEl.max = maxRefund.toFixed(2);
      refundEl.disabled = maxRefund <= 0;
    }
  });

  document.getElementById('cancelBookingForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
    const maxRefund = Math.max(0, Number(currentBooking?.amount_paid_total || 0));
    const refundRaw = parseFloat(document.getElementById('cancelRefundAmount')?.value || '0');
    const refundAmt = Number.isFinite(refundRaw) && refundRaw >= 0 ? refundRaw : 0;
    if (!Number.isFinite(refundRaw) || refundRaw < 0) {
      window.MardiUI?.showToast('Refund amount cannot be negative.', 'error');
      return;
    }
    if (refundAmt > maxRefund + 0.001) {
      window.MardiUI?.showToast(`Refund amount cannot exceed total paid (${formatPeso(maxRefund)}).`, 'error');
      return;
    }
    const ok = await runUpdate(
      { action: 'cancel', refund_amount: refundAmt },
      refundAmt > 0 ? `Booking cancelled and ${formatPeso(refundAmt)} refund logged.` : 'Booking cancelled.',
      submitBtn
    );
    if (!ok) return;
    const modalEl = document.getElementById('cancelBookingModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  });

  document.getElementById('rescheduleBookingModal')?.addEventListener('show.bs.modal', () => {
    const dateEl = document.getElementById('rescheduleDate');
    const timeEl = document.getElementById('rescheduleTime');
    if (dateEl) {
      dateEl.min = toLocalIsoBookingDate(0);
      dateEl.value = currentBooking?.event_date || '';
    }
    if (timeEl) {
      timeEl.value = currentBooking?.event_time ? String(currentBooking.event_time).slice(0, 5) : '';
    }
  });

  const reschedForm = document.getElementById('rescheduleBookingForm');
  if (reschedForm) {
    reschedForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
      const newDate = document.getElementById('rescheduleDate')?.value || '';
      const newTime = document.getElementById('rescheduleTime')?.value || '';
      if (!newDate) {
        window.MardiUI?.showToast('Please select a new date.', 'error');
        return;
      }
      if (newDate < toLocalIsoBookingDate(0)) {
        window.MardiUI?.showToast('Reschedule date cannot be in the past.', 'error');
        return;
      }
      const ok = await runUpdate(
        { action: 'reschedule', new_event_date: newDate, new_event_time: newTime },
        'Booking rescheduled.',
        submitBtn
      );
      if (!ok) return;
      const modalEl = document.getElementById('rescheduleBookingModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
    });
  }

  loadDetail();
}
