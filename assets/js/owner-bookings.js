/**
 * Owner Bookings list filtering & Booking Details full API integration.
 */

document.addEventListener('DOMContentLoaded', () => {
  initBookingsListApi();
  initBookingDetailApi();
});

function initBookingsListApi() {
  const searchInput = document.getElementById('bookingsSearchInput');
  const statusSelect = document.getElementById('bookingsStatusFilter');
  const dateFromInput = document.getElementById('bookingsDateFrom');
  const dateToInput = document.getElementById('bookingsDateTo');
  const prevBtn = document.getElementById('bookingsPrevPage');
  const nextBtn = document.getElementById('bookingsNextPage');
  const pageInfo = document.getElementById('bookingsPaginationInfo');
  const tableBody = document.getElementById('bookingsTableBody');
  const emptyState = document.getElementById('bookingsEmptyState');
  const tableWrap = document.getElementById('bookingsTableWrap');

  if (!searchInput || !statusSelect || !tableBody) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const getPageLimit = () => (window.MardiMobilePager?.isMobile() ? 5 : 20);
  let currentOffset = 0;
  let totalRows = 0;
  let debounceTimer = null;

  async function loadBookings() {
    if (!window.apiFetch) return;
    const pageLimit = getPageLimit();
    const query = searchInput.value.trim();
    const rawStatus = statusSelect.value;
    const apiStatus = rawStatus === 'all' ? '' : rawStatus;

    const qs = new URLSearchParams({
      search: query,
      status: apiStatus,
      date_from: dateFromInput?.value || '',
      date_to: dateToInput?.value || '',
      limit: String(pageLimit),
      offset: String(currentOffset),
    });

    try {
      const data = await window.apiFetch(`/api/bookings/admin_list.php?${qs.toString()}`);
      const rows = Array.isArray(data.rows) ? data.rows : [];
      totalRows = Number(data.total || 0);

      if (pageInfo) {
        if (totalRows === 0) {
          pageInfo.textContent = 'Showing 0 of 0';
        } else {
          pageInfo.textContent = `Showing ${currentOffset + 1}–${Math.min(currentOffset + rows.length, totalRows)} of ${totalRows}`;
        }
      }
      if (prevBtn) prevBtn.disabled = currentOffset <= 0;
      if (nextBtn) nextBtn.disabled = currentOffset + getPageLimit() >= totalRows;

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
      tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(err.message || 'Unable to load bookings.')}</td></tr>`;
    }
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    currentOffset = 0;
    debounceTimer = setTimeout(loadBookings, 250);
  });
  statusSelect.addEventListener('change', () => { currentOffset = 0; loadBookings(); });
  dateFromInput?.addEventListener('change', () => { currentOffset = 0; loadBookings(); });
  dateToInput?.addEventListener('change', () => { currentOffset = 0; loadBookings(); });
  prevBtn?.addEventListener('click', () => { const lim = getPageLimit(); currentOffset = Math.max(0, currentOffset - lim); loadBookings(); });
  nextBtn?.addEventListener('click', () => { const lim = getPageLimit(); if (currentOffset + lim < totalRows) { currentOffset += lim; loadBookings(); } });

  // Populate manual booking package tiers
  const mbTierSelect = document.getElementById('mbPackageTier');
  const mbTotalInput = document.getElementById('mbTotalPrice');
  if (mbTierSelect && window.apiFetch) {
    window.apiFetch('/api/catalog/packages.php').then((catalog) => {
      const pkgs = Array.isArray(catalog.packages) ? catalog.packages : [];
      const opts = ['<option value="">Select a package tier...</option>'];
      pkgs.forEach((p) => {
        (p.tiers || []).forEach((t) => {
          opts.push(`<option value="${t.id}" data-tier-price="${t.price}">${esc(p.name)} — ${t.pax_count} pax (${formatPeso(t.price)})</option>`);
        });
      });
      mbTierSelect.innerHTML = opts.join('');
    }).catch(() => {});

    mbTierSelect.addEventListener('change', () => {
      const opt = mbTierSelect.selectedOptions && mbTierSelect.selectedOptions[0];
      if (opt && opt.getAttribute('data-tier-price') && mbTotalInput) {
        mbTotalInput.value = Number(opt.getAttribute('data-tier-price')).toFixed(2);
      }
    });
  }

  document.getElementById('manualBookingForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const tierId = parseInt(document.getElementById('mbPackageTier')?.value || '0', 10);
    if (!tierId) {
      window.MardiUI?.showToast('Please select a package tier.', 'error');
      return;
    }

    const payload = {
      full_name: document.getElementById('mbFullName').value.trim(),
      phone: document.getElementById('mbPhone').value.trim(),
      email: document.getElementById('mbEmail').value.trim() || null,
      event_type: document.getElementById('mbEventType').value.trim(),
      event_date: document.getElementById('mbEventDate').value,
      event_time: document.getElementById('mbEventTime').value || null,
      event_location: document.getElementById('mbEventLocation').value.trim(),
      items: [{ item_type: 'Package', package_tier_id: tierId, quantity: 1 }],
      special_requests: document.getElementById('mbSpecialRequests').value.trim() || null,
      promo_notes: document.getElementById('mbPromoNotes').value.trim() || null,
      total_price: parseFloat(document.getElementById('mbTotalPrice').value || '0'),
      down_payment_verified: parseFloat(document.getElementById('mbDpVerified').value || '0'),
      status: document.getElementById('mbStatus').value,
    };

    const btn = document.getElementById('mbSubmitBtn');
    if (btn) btn.disabled = true;
    try {
      const created = await window.apiFetch('/api/bookings/manual_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      form.reset();
      const modalEl = document.getElementById('manualBookingModal');
      if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      window.MardiUI?.showToast(`Manual booking ${created.reference_code} created!`, 'success');
      currentOffset = 0;
      await loadBookings();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to create manual booking.', 'error');
    } finally {
      if (btn) btn.disabled = false;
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

  async function loadDetail() {
    try {
      const detail = await window.apiFetch(`/api/bookings/detail.php?booking_id=${bookingId}`);
      const b = detail.booking || detail;
      const cust = detail.customer || {};
      const clientName = cust.full_name || b.client_name || b.customer_name || '';
      const clientPhone = cust.phone_normalized || cust.phone_raw || b.phone_normalized || '';
      const clientEmail = cust.email || b.email || '';

      document.getElementById('bdRefCode').textContent = b.reference_code || `#${bookingId}`;
      document.getElementById('bdStatusBadge').textContent = b.status || '—';
      document.getElementById('bdEventTitle').textContent = b.event_type || 'Booking Details';
      document.getElementById('bdClient').textContent = [clientName, clientPhone, clientEmail].filter(Boolean).join(' · ') || '—';
      document.getElementById('bdDateTime').textContent = `${b.event_date || ''} ${b.event_time ? `· ${b.event_time}` : ''}`;
      document.getElementById('bdVenue').textContent = b.event_location || '—';
      document.getElementById('bdFinancials').textContent = `${formatPeso(b.total_price)} / Paid ${formatPeso(b.amount_paid_total)}`;
      document.getElementById('bdBalance').textContent = formatPeso(b.balance_due);
      document.getElementById('bdSpecialRequests').textContent = b.special_requests || 'None';
      document.getElementById('bdPromoNotes').textContent = b.promo_notes || 'None';

      const dpBtn = document.getElementById('btnMarkDpPaid');
      if (dpBtn) {
        const total = Number(b.total_price || 0);
        const paid = Number(b.amount_paid_total || 0);
        const dpTarget = Math.round(total * 50) / 100;
        const dpNeeded = Math.max(0, dpTarget - paid);
        const closed = ['Completed', 'Cancelled', 'Rejected'].includes(String(b.status || ''));
        const hideDp = total <= 0 || dpNeeded <= 0 || closed;
        dpBtn.classList.toggle('d-none', hideDp);
        dpBtn.disabled = hideDp;
        dpBtn.setAttribute('data-dp-needed', dpNeeded.toFixed(2));
      }

      const btnApprove = document.getElementById('btnApproveBooking');
      const btnSetQuote = document.getElementById('btnSetQuote');
      const btnResched = document.getElementById('btnRescheduleBooking');
      const btnFullyPaid = document.getElementById('btnMarkFullyPaid');
      const btnComplete = document.getElementById('btnCompleteBooking');
      const btnReject = document.getElementById('btnRejectBooking');
      const btnCancel = document.getElementById('btnCancelBooking');
      const curStatus = String(b.status || '');
      const isClosed = ['Completed', 'Cancelled', 'Rejected'].includes(curStatus);
      const balanceDue = Number(b.balance_due || 0);
      const totalPrice = Number(b.total_price || 0);

      if (btnApprove) btnApprove.classList.toggle('d-none', curStatus !== 'Pending Review');
      if (btnSetQuote) btnSetQuote.classList.toggle('d-none', !['Pending Review', 'Quote Sent'].includes(curStatus));
      if (btnResched) btnResched.classList.toggle('d-none', isClosed);
      if (btnFullyPaid) {
        btnFullyPaid.classList.toggle('d-none', isClosed || Boolean(b.is_fully_paid) || balanceDue <= 0 || totalPrice <= 0);
        btnFullyPaid.setAttribute('data-balance-due', String(balanceDue));
      }
      if (btnComplete) btnComplete.classList.toggle('d-none', curStatus !== 'Confirmed');
      if (btnReject) btnReject.classList.toggle('d-none', isClosed);
      if (btnCancel) btnCancel.classList.toggle('d-none', isClosed);

      const qPrice = document.getElementById('quoteTotalPrice');
      const qNotes = document.getElementById('quotePromoNotes');
      if (qPrice) qPrice.value = totalPrice > 0 ? totalPrice.toFixed(2) : '';
      if (qNotes) qNotes.value = b.promo_notes || '';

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
                    <button type="button" class="btn btn-brand-olive btn-sm-touch" data-proof-verify="${p.id}" data-proof-amount="${Number(p.amount_claimed || 0)}">Verify Payment</button>
                    <button type="button" class="btn btn-brand-danger btn-sm-touch" data-proof-reject="${p.id}">Reject</button>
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
        const reqs = Array.isArray(prep.required_consumables) ? prep.required_consumables : [];
        prepEl.innerHTML = reqs.length === 0
          ? '<p class="small text-muted-brand mb-0">No mapped consumables for this booking.</p>'
          : reqs.map((c) => `
              <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="fw-semibold">${esc(c.item_name)}</span>
                <span>${Number(c.total_required_qty || c.required_quantity || 0)} ${esc(c.unit_of_measure || '')}</span>
              </div>
            `).join('');
      }
    } catch (_) {
      // Ignore prep sheet errors
    }
  }

  async function runUpdate(payload, successMsg) {
    try {
      await window.apiFetch('/api/bookings/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ booking_id: bookingId, ...payload }),
      });
      window.MardiUI?.showToast(successMsg, 'success');
      await loadDetail();
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Action failed.', 'error');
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
      const action = actionBtn.getAttribute('data-booking-action');
      if (action === 'mark_dp_paid') {
        const dpNeeded = parseFloat(actionBtn.getAttribute('data-dp-needed') || '0');
        if (dpNeeded <= 0 || !window.confirm(`Record 50% down payment of ${formatPeso(dpNeeded)} as paid and confirm this booking?`)) {
          return;
        }
        runUpdate({ action }, `50% down payment (${formatPeso(dpNeeded)}) recorded.`);
        return;
      }
      if (action === 'mark_fully_paid') {
        const balDue = parseFloat(actionBtn.getAttribute('data-balance-due') || '0');
        if (!window.confirm(`Mark remaining balance of ${formatPeso(balDue)} as fully paid?`)) {
          return;
        }
        runUpdate({ action }, 'Booking marked fully paid.');
        return;
      }
      if (action === 'reject') {
        if (!window.confirm('Are you sure you want to reject this booking request?')) {
          return;
        }
        runUpdate({ action }, 'Booking rejected.');
        return;
      }
      runUpdate({ action }, `Booking updated (${action}).`);
      return;
    }

    const verifyBtn = e.target.closest('[data-proof-verify]');
    if (verifyBtn) {
      const pid = verifyBtn.getAttribute('data-proof-verify') || '';
      const amt = parseFloat(verifyBtn.getAttribute('data-proof-amount') || '0');
      const modalEl = document.getElementById('verifyPaymentModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        document.getElementById('verifyProofId').value = pid;
        document.getElementById('verifyAmountInput').value = amt > 0 ? amt.toFixed(2) : '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
      return;
    }

    const rejectBtn = e.target.closest('[data-proof-reject]');
    if (rejectBtn) {
      const pid = rejectBtn.getAttribute('data-proof-reject') || '';
      const modalEl = document.getElementById('rejectProofModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        document.getElementById('rejectProofId').value = pid;
        document.getElementById('rejectProofReason').value = '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    }
  });

  document.getElementById('setQuoteForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const totalPrice = parseFloat(document.getElementById('quoteTotalPrice')?.value || '0');
    const promoNotes = document.getElementById('quotePromoNotes')?.value.trim() || '';
    if (!(totalPrice > 0)) {
      window.MardiUI?.showToast('Total quote price must be greater than zero.', 'error');
      return;
    }
    await runUpdate({ action: 'set_quote', total_price: totalPrice, promo_notes: promoNotes }, 'Custom quote saved and sent.');
    const modalEl = document.getElementById('setQuoteModal');
    if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  document.getElementById('verifyPaymentForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const proofId = parseInt(document.getElementById('verifyProofId')?.value || '0', 10);
    const verifiedAmount = parseFloat(document.getElementById('verifyAmountInput')?.value || '0');
    if (!proofId || !(verifiedAmount > 0)) {
      window.MardiUI?.showToast('Verified amount must be greater than zero.', 'error');
      return;
    }
    await runUpdate({ action: 'verify_payment', proof_id: proofId, verified_amount: verifiedAmount }, 'Payment proof verified.');
    const modalEl = document.getElementById('verifyPaymentModal');
    if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  document.getElementById('rejectProofForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const proofId = parseInt(document.getElementById('rejectProofId')?.value || '0', 10);
    const reason = document.getElementById('rejectProofReason')?.value.trim() || '';
    if (!proofId) return;
    await runUpdate({ action: 'reject_payment', proof_id: proofId, rejection_reason: reason }, 'Payment proof rejected.');
    const modalEl = document.getElementById('rejectProofModal');
    if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  document.getElementById('cancelBookingForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const refundAmount = parseFloat(document.getElementById('cancelRefundAmount')?.value || '0');
    await runUpdate({ action: 'cancel', refund_amount: refundAmount > 0 ? refundAmount : 0 }, 'Booking cancelled.');
    const modalEl = document.getElementById('cancelBookingModal');
    if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  const reschedForm = document.getElementById('rescheduleBookingForm');
  if (reschedForm) {
    reschedForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const newDate = document.getElementById('rescheduleDate')?.value || '';
      const newTime = document.getElementById('rescheduleTime')?.value || '';
      if (!newDate) {
        window.MardiUI?.showToast('Please select a new date.', 'error');
        return;
      }
      await runUpdate({ action: 'reschedule', new_event_date: newDate, new_event_time: newTime }, 'Booking rescheduled.');
      const modalEl = document.getElementById('rescheduleBookingModal');
      if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
    });
  }

  loadDetail();
}
