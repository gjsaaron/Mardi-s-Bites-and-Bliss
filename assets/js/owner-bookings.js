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
  const tableBody = document.getElementById('bookingsTableBody');
  const emptyState = document.getElementById('bookingsEmptyState');
  const tableWrap = document.getElementById('bookingsTableWrap');

  if (!searchInput || !statusSelect || !tableBody) return;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const formatPeso = window.MardiHelpers ? window.MardiHelpers.formatPeso : (v) => `₱${Number(v || 0).toFixed(2)}`;
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  let debounceTimer = null;

  async function loadBookings() {
    if (!window.apiFetch) return;
    const query = searchInput.value.trim();
    const rawStatus = statusSelect.value;
    const apiStatus = rawStatus === 'all' ? '' : rawStatus;

    const qs = new URLSearchParams({
      search: query,
      status: apiStatus,
      limit: '50',
      offset: '0',
    });

    try {
      const data = await window.apiFetch(`/api/bookings/admin_list.php?${qs.toString()}`);
      const rows = Array.isArray(data.rows) ? data.rows : [];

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
    debounceTimer = setTimeout(loadBookings, 250);
  });
  statusSelect.addEventListener('change', loadBookings);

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
      if (proofsList) {
        if (proofs.length === 0) {
          proofsList.innerHTML = '<p class="small text-muted-brand mb-0">No payment proofs uploaded yet.</p>';
        } else {
          proofsList.innerHTML = proofs.map((p) => `
            <div class="card brand-card-warm rounded-3 p-3 mb-3">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <strong>${esc(p.payment_stage || 'Payment')} &mdash; ${esc(p.verification_status || '')}</strong>
                <span class="small text-muted-brand">Ref: ${esc(p.reference_number || '—')} &middot; Claimed: ${formatPeso(p.amount_claimed)}</span>
              </div>
              <img src="${baseUrl}/api/bookings/receipt_image.php?proof_id=${encodeURIComponent(p.id)}"
                   alt="Payment receipt #${esc(p.id)}"
                   class="img-fluid rounded border mb-2"
                   style="max-height: 260px; object-fit: contain;">
              ${p.verification_status === 'Pending' ? `
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-brand-olive btn-sm-touch" data-proof-verify="${p.id}" data-proof-amount="${Number(p.amount_claimed || 0)}">Verify Payment</button>
                  <button type="button" class="btn btn-brand-danger btn-sm-touch" data-proof-reject="${p.id}">Reject</button>
                </div>
              ` : ''}
            </div>
          `).join('');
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
    const actionBtn = e.target.closest('[data-booking-action]');
    if (actionBtn) {
      const action = actionBtn.getAttribute('data-booking-action');
      runUpdate({ action }, `Booking updated (${action}).`);
      return;
    }

    const verifyBtn = e.target.closest('[data-proof-verify]');
    if (verifyBtn) {
      runUpdate({
        action: 'verify_payment',
        proof_id: parseInt(verifyBtn.getAttribute('data-proof-verify'), 10),
        verified_amount: parseFloat(verifyBtn.getAttribute('data-proof-amount') || '0'),
      }, 'Payment proof verified.');
      return;
    }

    const rejectBtn = e.target.closest('[data-proof-reject]');
    if (rejectBtn) {
      runUpdate({
        action: 'reject_payment',
        proof_id: parseInt(rejectBtn.getAttribute('data-proof-reject'), 10),
      }, 'Payment proof rejected.');
    }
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
