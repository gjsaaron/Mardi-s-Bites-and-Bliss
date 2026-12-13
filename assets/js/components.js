/**
 * Shared UI component scripts:
 * - Toast notifications (success / error)
 * - Reusable confirmation modal for cancel/delete actions
 * - Style guide interactive demo triggers
 */

window.MardiUI = (function () {
  function showToast(message, variant = 'success') {
    const container = document.getElementById('brandToastContainer');
    if (!container || typeof bootstrap === 'undefined') return;

    const isError = variant === 'error';
    const iconClass = isError ? 'bi-exclamation-circle text-danger' : 'bi-check-circle text-success';
    const titleText = isError ? 'Action Failed' : 'Saved';

    const toastEl = document.createElement('div');
    toastEl.className = `toast brand-toast ${isError ? 'brand-toast--error' : 'brand-toast--success'}`;
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');

    toastEl.innerHTML = `
      <div class="toast-header bg-transparent border-0 pb-1">
        <i class="bi ${iconClass} me-2" aria-hidden="true"></i>
        <strong class="me-auto">${titleText}</strong>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body pt-0"></div>
    `;
    toastEl.querySelector('.toast-body').textContent = message;

    container.appendChild(toastEl);
    const toastInstance = new bootstrap.Toast(toastEl, { delay: 3500 });
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    toastInstance.show();
  }

  function showCelebration({
    title = 'Booking Request Received!',
    message = 'Thank you for booking with us.',
    referenceCode = '',
    ctaLabel = 'Track Your Booking',
    ctaHref = '',
    closeLabel = 'View Details',
  } = {}) {
    const existing = document.getElementById('mbbCelebrationOverlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'mbbCelebrationOverlay';
    overlay.className = 'mbb-celebrate-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'mbbCelebrateTitle');

    const confettiSpecs = [
      { tx: '-110px', ty: '-40px', color: '#737744' },
      { tx: '-85px', ty: '-85px', color: '#C48A3A' },
      { tx: '-35px', ty: '-105px', color: '#70401F' },
      { tx: '35px', ty: '-105px', color: '#C48A3A' },
      { tx: '85px', ty: '-85px', color: '#737744' },
      { tx: '110px', ty: '-40px', color: '#70401F' },
      { tx: '-95px', ty: '25px', color: '#C48A3A' },
      { tx: '95px', ty: '25px', color: '#737744' },
    ];
    const confettiHtml = confettiSpecs.map((c) => (
      `<span class="mbb-confetti-piece" style="--tx:${c.tx};--ty:${c.ty};background-color:${c.color};" aria-hidden="true"></span>`
    )).join('');

    overlay.innerHTML = `
      <div class="mbb-celebrate-card">
        ${confettiHtml}
        <div class="mbb-celebrate-badge" aria-hidden="true">
          <i class="bi bi-check-lg"></i>
        </div>
        <h2 id="mbbCelebrateTitle" class="h4 font-heading mb-2"></h2>
        ${referenceCode ? '<div class="mbb-celebrate-ref" id="mbbCelebrateRef"></div>' : ''}
        <p class="small text-muted-brand mb-4" id="mbbCelebrateMsg"></p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
          ${ctaHref ? '<a class="btn btn-brand" id="mbbCelebrateCta"></a>' : ''}
          <button type="button" class="btn ${ctaHref ? 'btn-brand-outline' : 'btn-brand'}" id="mbbCelebrateClose"></button>
        </div>
      </div>
    `;

    overlay.querySelector('#mbbCelebrateTitle').textContent = title;
    overlay.querySelector('#mbbCelebrateMsg').textContent = message;
    if (referenceCode) {
      overlay.querySelector('#mbbCelebrateRef').textContent = `Ref: ${referenceCode}`;
    }
    const ctaEl = overlay.querySelector('#mbbCelebrateCta');
    if (ctaEl && ctaHref) {
      ctaEl.textContent = ctaLabel;
      ctaEl.href = ctaHref;
    }
    const closeBtn = overlay.querySelector('#mbbCelebrateClose');
    closeBtn.textContent = closeLabel;

    function closeOverlay() {
      overlay.classList.remove('is-active');
      document.removeEventListener('keydown', onKeyDown);
      setTimeout(() => overlay.remove(), 220);
    }

    function onKeyDown(e) {
      if (e.key === 'Escape') closeOverlay();
    }

    closeBtn.addEventListener('click', closeOverlay);
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeOverlay();
    });
    document.addEventListener('keydown', onKeyDown);

    document.body.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('is-active'));
  }

  function initConfirmModal() {
    const modalEl = document.getElementById('confirmActionModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const modal = new bootstrap.Modal(modalEl);
    const messageEl = document.getElementById('confirmActionMessage');
    const targetEl = document.getElementById('confirmActionTarget');
    const proceedBtn = document.getElementById('confirmActionProceedBtn');
    let pendingCallback = null;

    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-confirm-record]');
      if (!trigger) return;

      event.preventDefault();
      const recordName = trigger.getAttribute('data-confirm-record') || 'this record';
      const customMessage = trigger.getAttribute('data-confirm-message') || 'Are you sure you want to cancel or delete this item?';
      const successToast = trigger.getAttribute('data-confirm-toast') || `${recordName} has been updated.`;

      messageEl.textContent = customMessage;
      targetEl.textContent = `Affected record: ${recordName}`;

      pendingCallback = () => {
        showToast(successToast, 'success');
      };
      modal.show();
    });

    if (proceedBtn) {
      proceedBtn.addEventListener('click', () => {
        modal.hide();
        if (typeof pendingCallback === 'function') {
          pendingCallback();
          pendingCallback = null;
        }
      });
    }
  }

  function initStyleGuideDemos() {
    document.querySelectorAll('[data-demo-toast]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const variant = btn.getAttribute('data-demo-toast') || 'success';
        const msg = btn.getAttribute('data-demo-message') || 'Changes saved successfully.';
        showToast(msg, variant);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initConfirmModal();
    initStyleGuideDemos();
  });

  return { showToast, showCelebration };
})();
