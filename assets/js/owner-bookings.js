/**
 * Owner Bookings list filtering & Booking Details modal/tab interactions.
 */

document.addEventListener('DOMContentLoaded', () => {
  initBookingsTableFilter();
  initBookingDetailsForms();
});

function initBookingsTableFilter() {
  const searchInput = document.getElementById('bookingsSearchInput');
  const statusSelect = document.getElementById('bookingsStatusFilter');
  const rows = document.querySelectorAll('.booking-table-row');
  const emptyState = document.getElementById('bookingsEmptyState');
  const tableWrap = document.getElementById('bookingsTableWrap');

  if (!searchInput || !statusSelect || rows.length === 0) return;

  function applyFilter() {
    const query = searchInput.value.trim().toLowerCase();
    const status = statusSelect.value;
    let visibleCount = 0;

    rows.forEach((row) => {
      const haystack = (row.getAttribute('data-search') || '').toLowerCase();
      const rowStatus = row.getAttribute('data-status') || '';
      const matchesQuery = query === '' || haystack.includes(query);
      const matchesStatus = status === 'all' || rowStatus === status;
      const show = matchesQuery && matchesStatus;

      row.classList.toggle('d-none', !show);
      if (show) visibleCount += 1;
    });

    if (emptyState && tableWrap) {
      emptyState.classList.toggle('d-none', visibleCount > 0);
      tableWrap.classList.toggle('d-none', visibleCount === 0);
    }
  }

  searchInput.addEventListener('input', applyFilter);
  statusSelect.addEventListener('change', applyFilter);
}

function initBookingDetailsForms() {
  const formConfigs = [
    { id: 'editBookingForm', modalId: 'editBookingModal', toast: 'Booking details updated.' },
    { id: 'rescheduleBookingForm', modalId: 'rescheduleBookingModal', toast: 'Booking rescheduled and customer notified.' },
    { id: 'addNoteForm', modalId: null, toast: 'Internal note added to booking.' },
    { id: 'recordPaymentForm', modalId: 'recordPaymentModal', toast: 'Payment recorded successfully.' },
  ];

  formConfigs.forEach((cfg) => {
    const form = document.getElementById(cfg.id);
    if (!form) return;

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (!form.checkValidity()) {
        form.classList.add('was-validated');
        if (window.MardiUI) {
          window.MardiUI.showToast('Please fill in all required fields.', 'error');
        }
        return;
      }

      if (cfg.modalId && typeof bootstrap !== 'undefined') {
        const modalEl = document.getElementById(cfg.modalId);
        if (modalEl) {
          bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
      }

      if (cfg.id === 'addNoteForm') {
        form.reset();
      }
      form.classList.remove('was-validated');

      if (window.MardiUI) {
        window.MardiUI.showToast(cfg.toast, 'success');
      }
    });
  });
}
