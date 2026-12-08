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

  return { showToast };
})();
