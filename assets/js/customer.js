/**
 * Customer-facing interactions:
 * - Category filtering on Our Grazing Tables & Gallery
 * - Gallery Lightbox modal
 * - Contact Inquiry form validation + toast feedback
 */

document.addEventListener('DOMContentLoaded', () => {
  initFallingLeaves();
  initHeroSlideshow();
  initCategoryFilters();
  initGalleryLightbox();
  initContactInquiryForm();
  initBookingTracker();
});

function initHeroSlideshow() {
  const slides = document.querySelectorAll('.hero-bg-slideshow .hero-bg-slide');
  if (slides.length < 2) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  let currentIndex = 0;
  setInterval(() => {
    slides[currentIndex].classList.remove('is-active');
    currentIndex = (currentIndex + 1) % slides.length;
    slides[currentIndex].classList.add('is-active');
  }, 4000);
}

function initFallingLeaves() {
  if (document.body.classList.contains('owner-body')) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const layer = document.createElement('div');
  layer.className = 'falling-leaves-layer';
  layer.setAttribute('aria-hidden', 'true');

  const leafCount = 12;
  for (let i = 0; i < leafCount; i += 1) {
    const leaf = document.createElement('span');
    leaf.className = i % 3 === 0 ? 'falling-leaf falling-leaf--golden' : 'falling-leaf';
    const leftPct = Math.round(((i + 0.5) / leafCount) * 96) + (i % 2 === 0 ? 1 : -1);
    const duration = 14 + (i % 5) * 2.5;
    const delay = -((i * 1.9) % 14);
    const size = 20 + (i % 4) * 5;

    leaf.style.setProperty('--leaf-left', `${Math.max(2, Math.min(96, leftPct))}%`);
    leaf.style.setProperty('--leaf-duration', `${duration}s`);
    leaf.style.setProperty('--leaf-delay', `${delay}s`);
    leaf.style.setProperty('--leaf-size', `${size}px`);
    layer.appendChild(leaf);
  }

  document.body.prepend(layer);
}

function initCategoryFilters() {
  const filterGroups = document.querySelectorAll('[data-filter-group]');
  filterGroups.forEach((group) => {
    const targetSelector = group.getAttribute('data-filter-target');
    const emptyEl = document.querySelector(group.getAttribute('data-filter-empty') || '');
    const buttons = group.querySelectorAll('[data-filter-value]');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const selected = btn.getAttribute('data-filter-value');
        buttons.forEach((b) => {
          b.classList.remove('active');
          b.setAttribute('aria-pressed', 'false');
        });
        btn.classList.add('active');
        btn.setAttribute('aria-pressed', 'true');

        const items = document.querySelectorAll(targetSelector);
        let visibleCount = 0;

        items.forEach((item) => {
          const itemCategory = item.getAttribute('data-category');
          const matches = selected === 'all' || itemCategory === selected;
          item.classList.toggle('d-none', !matches);
          if (matches) visibleCount += 1;
        });

        if (emptyEl) {
          emptyEl.classList.toggle('d-none', visibleCount > 0);
        }
      });
    });
  });
}

function initGalleryLightbox() {
  const modalEl = document.getElementById('galleryLightboxModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;

  const modal = new bootstrap.Modal(modalEl);
  const titleEl = document.getElementById('lightboxTitle');
  const metaEl = document.getElementById('lightboxMeta');
  const captionEl = document.getElementById('lightboxCaption');
  const photoLabelEl = document.getElementById('lightboxPhotoLabel');
  const imageEl = document.getElementById('lightboxImage');
  const placeholderEl = document.getElementById('lightboxPlaceholder');

  document.querySelectorAll('[data-lightbox-title]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const title = trigger.getAttribute('data-lightbox-title') || '';
      const category = trigger.getAttribute('data-lightbox-category') || '';
      const guests = trigger.getAttribute('data-lightbox-guests') || '';
      const caption = trigger.getAttribute('data-lightbox-caption') || '';
      const imageUrl = trigger.getAttribute('data-lightbox-image') || '';

      titleEl.textContent = title;
      metaEl.textContent = `${category} · ${guests}`;
      captionEl.textContent = caption;
      if (photoLabelEl) {
        photoLabelEl.textContent = title;
      }

      if (imageEl && placeholderEl) {
        if (imageUrl) {
          imageEl.src = imageUrl;
          imageEl.alt = title;
          imageEl.classList.remove('d-none');
          placeholderEl.classList.add('d-none');
        } else {
          imageEl.classList.add('d-none');
          placeholderEl.classList.remove('d-none');
        }
      }

      modal.show();
    });
  });
}

function initContactInquiryForm() {
  const form = document.getElementById('contactInquiryForm');
  if (!form) return;

  const submitBtn = document.getElementById('contactInquirySubmitBtn');
  const resultEl = document.getElementById('quoteReferenceResult');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    let isValid = true;

    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach((field) => {
      const value = field.value.trim();
      let fieldValid = value !== '';

      if (fieldValid && field.type === 'email') {
        fieldValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      }

      field.classList.toggle('is-invalid', !fieldValid);
      field.classList.toggle('is-valid', fieldValid);
      if (!fieldValid) isValid = false;
    });

    if (!isValid) {
      if (window.MardiUI) {
        window.MardiUI.showToast('Please complete the highlighted fields before sending.', 'error');
      }
      return;
    }

    if (submitBtn) submitBtn.disabled = true;
    try {
      const payload = {
        full_name: document.getElementById('inqName').value.trim(),
        phone: document.getElementById('inqPhone').value.trim(),
        email: document.getElementById('inqEmail').value.trim(),
        event_type: document.getElementById('inqEventType')?.value.trim() || 'Custom Event',
        event_date: document.getElementById('inqEventDate')?.value || '',
        event_location: document.getElementById('inqLocation')?.value.trim() || 'Calamba, Laguna',
        custom_package_label: document.getElementById('inqPackageLabel')?.value.trim() || 'Custom Grazing Table',
        custom_pax_label: document.getElementById('inqPax')?.value.trim() || 'Custom pax',
        special_requests: document.getElementById('inqMessage').value.trim(),
      };

      const data = await window.apiFetch('/api/bookings/quote.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      form.reset();
      requiredFields.forEach((field) => field.classList.remove('is-valid', 'is-invalid'));

      if (resultEl) {
        resultEl.textContent = `Custom quote submitted! Reference Code: ${data.reference_code} (Status: ${data.status})`;
        resultEl.classList.remove('d-none');
      }
      if (window.MardiUI && window.MardiUI.showCelebration) {
        const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
        const trackQs = new URLSearchParams({ ref: data.reference_code, contact: payload.email }).toString();
        window.MardiUI.showCelebration({
          title: 'Quote Request Received!',
          referenceCode: data.reference_code,
          message: `We have received your custom quote request and emailed your reference to ${payload.email}.`,
          ctaLabel: 'Track Your Booking',
          ctaHref: `${baseUrl}/pages/track.php?${trackQs}`,
          closeLabel: 'Done',
        });
      } else if (window.MardiUI) {
        window.MardiUI.showToast(`Quote request ${data.reference_code} submitted!`, 'success');
      }
    } catch (err) {
      if (window.MardiUI) {
        window.MardiUI.showToast(err.message || 'Failed to submit custom quote.', 'error');
      }
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
}

function initBookingTracker() {
  const trackerForm = document.getElementById('bookingTrackerForm');
  const receiptForm = document.getElementById('uploadReceiptForm');
  if (!trackerForm) return;

  let activeRef = '';
  let activeContact = '';

  const emptyState = document.getElementById('trackerEmptyState');
  const resultCard = document.getElementById('trackerResultCard');
  const formatPeso = window.MardiHelpers
    ? window.MardiHelpers.formatPeso
    : (v) => `₱${Number(v || 0).toFixed(2)}`;

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

  async function refreshBooking() {
    const qs = new URLSearchParams({
      reference_code: activeRef,
      contact: activeContact,
    });
    const data = await window.apiFetch(`/api/bookings/lookup.php?${qs.toString()}`);

    document.getElementById('trackerResRef').textContent = data.reference_code || activeRef;
    document.getElementById('trackerResStatus').textContent = data.status || 'Unknown';
    document.getElementById('trackerResEvent').textContent =
      `${data.event_type || 'Event'} · ${data.event_date || ''} · ${data.event_location || ''}`;
    document.getElementById('trackerResTotal').textContent = formatPeso(data.total_price);
    document.getElementById('trackerResPaid').textContent = formatPeso(data.amount_paid_total);
    document.getElementById('trackerResBalance').textContent = formatPeso(data.balance_due);

    const totalPrice = Number(data.total_price || 0);
    const amountPaid = Number(data.amount_paid_total || 0);
    const dpVerified = Number(data.down_payment_verified || 0);
    const balanceDue = Number(data.balance_due || 0);
    const isFullyPaid = Boolean(data.is_fully_paid) || (totalPrice > 0 && balanceDue <= 0);
    const statusStr = String(data.status || '');
    const isPendingApproval = ['Pending Review', 'Quote Sent'].includes(statusStr);
    const isClosed = ['Cancelled', 'Rejected', 'Completed'].includes(statusStr);
    const canUploadPayment = ['Awaiting Down Payment', 'Confirmed'].includes(statusStr) && !isFullyPaid && balanceDue > 0;

    // Render submitted proofs history
    const proofsSection = document.getElementById('trackerProofsSection');
    const proofsList = document.getElementById('trackerProofsList');
    const proofs = Array.isArray(data.proofs) ? data.proofs : [];
    if (proofsSection && proofsList) {
      if (proofs.length === 0) {
        proofsSection.classList.add('d-none');
        proofsList.innerHTML = '';
      } else {
        proofsSection.classList.remove('d-none');
        proofsList.innerHTML = proofs.map((p) => {
          const st = String(p.verification_status || 'Pending');
          const badgeCls = st === 'Verified' ? 'text-bg-success' : (st === 'Rejected' ? 'text-bg-danger' : 'text-bg-warning text-dark');
          const stageLabel = p.payment_stage === 'Full_Balance' ? 'Full Balance' : 'Down Payment';
          return `
            <div class="p-2 px-3 rounded border bg-white small">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><strong>${esc(stageLabel)}</strong> &middot; ${formatPeso(p.verified_amount ?? p.amount_claimed)}</span>
                <span class="badge rounded-pill ${badgeCls}">${esc(st)}</span>
              </div>
              ${p.rejection_reason ? `<div class="text-danger mt-1">Reason: ${esc(p.rejection_reason)}</div>` : ''}
            </div>
          `;
        }).join('');
      }
    }

    const uploadWrap = document.getElementById('trackerUploadWrap');
    const paymentChannelsCard = document.getElementById('trackerPaymentChannelsCard');
    const pendingApprovalNotice = document.getElementById('trackerPendingApprovalNotice');
    const fullyPaidCard = document.getElementById('trackerFullyPaidCard');
    const closedNotice = document.getElementById('trackerClosedNotice');
    const dpNotice = document.getElementById('trackerDpNotice');
    const partialEmailBtn = document.getElementById('sendPartialReceiptBtn');
    const stageSelect = document.getElementById('receiptStage');
    const amountInput = document.getElementById('receiptAmount');

    const hasPendingProof = proofs.some((p) => String(p.verification_status || '') === 'Pending');
    let pendingProofNotice = document.getElementById('trackerPendingProofNotice');
    if (!pendingProofNotice && uploadWrap && uploadWrap.parentNode) {
      pendingProofNotice = document.createElement('div');
      pendingProofNotice.id = 'trackerPendingProofNotice';
      pendingProofNotice.className = 'alert alert-warning py-2 px-3 small mb-0 d-none';
      pendingProofNotice.setAttribute('role', 'status');
      pendingProofNotice.innerHTML = '<i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Payment proof submitted — awaiting admin verification. You will be notified once our team reviews it.';
      uploadWrap.parentNode.insertBefore(pendingProofNotice, uploadWrap);
    }

    if (paymentChannelsCard) {
      paymentChannelsCard.classList.toggle('d-none', !(canUploadPayment && !hasPendingProof));
    }

    if (isPendingApproval) {
      uploadWrap?.classList.add('d-none');
      fullyPaidCard?.classList.add('d-none');
      closedNotice?.classList.add('d-none');
      pendingProofNotice?.classList.add('d-none');
      pendingApprovalNotice?.classList.remove('d-none');
    } else if (isClosed) {
      uploadWrap?.classList.add('d-none');
      fullyPaidCard?.classList.add('d-none');
      pendingApprovalNotice?.classList.add('d-none');
      pendingProofNotice?.classList.add('d-none');
      closedNotice?.classList.remove('d-none');
    } else if (isFullyPaid) {
      uploadWrap?.classList.add('d-none');
      closedNotice?.classList.add('d-none');
      pendingApprovalNotice?.classList.add('d-none');
      pendingProofNotice?.classList.add('d-none');
      fullyPaidCard?.classList.remove('d-none');
    } else if (canUploadPayment && hasPendingProof) {
      uploadWrap?.classList.add('d-none');
      closedNotice?.classList.add('d-none');
      fullyPaidCard?.classList.add('d-none');
      pendingApprovalNotice?.classList.add('d-none');
      pendingProofNotice?.classList.remove('d-none');
    } else if (canUploadPayment) {
      closedNotice?.classList.add('d-none');
      fullyPaidCard?.classList.add('d-none');
      pendingApprovalNotice?.classList.add('d-none');
      pendingProofNotice?.classList.add('d-none');
      uploadWrap?.classList.remove('d-none');

      const dpAlreadyPaid = dpVerified > 0 || (totalPrice > 0 && amountPaid >= Math.round(totalPrice * 50) / 100);
      if (stageSelect) {
        const dpOption = stageSelect.querySelector('option[value="Down_Payment"]');
        if (dpOption) {
          dpOption.disabled = dpAlreadyPaid;
          dpOption.hidden = dpAlreadyPaid;
        }
        if (dpAlreadyPaid) {
          stageSelect.value = 'Full_Balance';
        }
      }
      if (dpNotice) {
        dpNotice.classList.toggle('d-none', !dpAlreadyPaid);
      }
      if (amountInput && balanceDue > 0) {
        amountInput.value = dpAlreadyPaid ? balanceDue.toFixed(2) : (totalPrice > 0 ? (totalPrice * 0.5).toFixed(2) : '');
      }
      if (partialEmailBtn) {
        partialEmailBtn.classList.toggle('d-none', amountPaid <= 0);
      }
    } else {
      uploadWrap?.classList.add('d-none');
      fullyPaidCard?.classList.add('d-none');
      pendingApprovalNotice?.classList.add('d-none');
      pendingProofNotice?.classList.add('d-none');
      closedNotice?.classList.remove('d-none');
    }

    emptyState?.classList.add('d-none');
    resultCard?.classList.remove('d-none');
  }

  async function requestReceiptEmail(triggerBtn) {
    if (!activeRef || !activeContact) {
      window.MardiUI?.showToast('Look up your booking first.', 'error');
      return;
    }
    if (triggerBtn) triggerBtn.disabled = true;
    try {
      await window.apiFetch('/api/bookings/send_receipt_email.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          reference_code: activeRef,
          contact: activeContact,
        }),
      });
      window.MardiUI?.showToast('Official receipt sent to your email!', 'success');
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Unable to send receipt email.', 'error');
    } finally {
      if (triggerBtn) triggerBtn.disabled = false;
    }
  }

  document.getElementById('sendReceiptEmailBtn')?.addEventListener('click', (e) => {
    requestReceiptEmail(e.currentTarget);
  });
  document.getElementById('sendPartialReceiptBtn')?.addEventListener('click', (e) => {
    requestReceiptEmail(e.currentTarget);
  });

  // Payment channel "Show QR" buttons
  document.getElementById('trackerPaymentChannelsCard')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.show-qr-btn');
    if (!btn) return;
    const method = btn.getAttribute('data-qr-method') || 'Payment Channel';
    const account = btn.getAttribute('data-qr-account') || '';
    const src = btn.getAttribute('data-qr-src') || '';
    if (!src) return;

    const inlineImg = document.getElementById('trackerPrimaryQrImg');
    const inlineLabel = document.getElementById('trackerPrimaryQrLabel');
    if (inlineImg) {
      inlineImg.src = src;
      inlineImg.alt = `${method} QR Code`;
    }
    if (inlineLabel) {
      inlineLabel.textContent = `Scan to Pay via ${method}`;
    }

    const qrModalEl = document.getElementById('trackerQrModal');
    if (qrModalEl && typeof bootstrap !== 'undefined') {
      const titleEl = document.getElementById('trackerQrModalTitle');
      const acctEl = document.getElementById('trackerQrModalAccount');
      const modalImg = document.getElementById('trackerQrModalImg');
      if (titleEl) titleEl.textContent = `${method} QR Code`;
      if (acctEl) acctEl.textContent = account;
      if (modalImg) {
        modalImg.src = src;
        modalImg.alt = `${method} QR Code`;
      }
      bootstrap.Modal.getOrCreateInstance(qrModalEl).show();
    }
  });

  trackerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    activeRef = document.getElementById('trackRefCode').value.trim();
    activeContact = document.getElementById('trackContact').value.trim();
    if (!activeRef || !activeContact) {
      window.MardiUI?.showToast('Please enter both reference code and phone/email.', 'error');
      return;
    }

    const btn = document.getElementById('trackBookingBtn');
    if (btn) btn.disabled = true;
    try {
      await refreshBooking();
    } catch (err) {
      emptyState?.classList.remove('d-none');
      resultCard?.classList.add('d-none');
      document.getElementById('trackerPaymentChannelsCard')?.classList.add('d-none');
      window.MardiUI?.showToast(err.message || 'Booking not found.', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  });

  // Auto-fill and lookup if ?ref=...&contact=... are passed (e.g. from email button)
  const urlParams = new URLSearchParams(window.location.search);
  const preRef = urlParams.get('ref') || '';
  const preContact = urlParams.get('contact') || '';
  if (preRef) document.getElementById('trackRefCode').value = preRef;
  if (preContact) document.getElementById('trackContact').value = preContact;
  if (preRef && preContact) {
    activeRef = preRef.trim();
    activeContact = preContact.trim();
    refreshBooking().catch(() => {});
  }

  if (receiptForm) {
    receiptForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!activeRef || !activeContact) {
        window.MardiUI?.showToast('Look up your booking first.', 'error');
        return;
      }

      const fileInput = document.getElementById('receiptFile');
      if (!fileInput || !fileInput.files || !fileInput.files[0]) {
        window.MardiUI?.showToast('Please choose a receipt image file.', 'error');
        return;
      }

      const fd = new FormData();
      fd.append('reference_code', activeRef);
      fd.append('contact', activeContact);
      fd.append('payment_stage', document.getElementById('receiptStage').value);
      fd.append('amount_claimed', document.getElementById('receiptAmount').value);
      fd.append('reference_number', document.getElementById('receiptRefNum').value.trim());
      fd.append('receipt_file', fileInput.files[0]);

      const btn = document.getElementById('uploadReceiptBtn');
      if (btn) btn.disabled = true;
      try {
        await window.apiFetch('/api/bookings/upload_receipt.php', {
          method: 'POST',
          body: fd,
        });
        receiptForm.reset();
        await refreshBooking();
        window.MardiUI?.showToast('Payment receipt uploaded and awaiting verification.', 'success');
      } catch (err) {
        window.MardiUI?.showToast(err.message || 'Failed to upload receipt.', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  }
}
