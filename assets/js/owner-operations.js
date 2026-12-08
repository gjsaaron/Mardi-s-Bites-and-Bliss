/**
 * Owner operational scripts for Inventory, Packages & Add-ons, Payments, Settings, and Login.
 */

document.addEventListener('DOMContentLoaded', () => {
  initInventoryFilterAndRestock();
  initPackageVisibilityToggles();
  initStandardOwnerForms();
});

function initInventoryFilterAndRestock() {
  const filterSelect = document.getElementById('inventoryStatusFilter');
  const rows = document.querySelectorAll('.inventory-row');
  const emptyState = document.getElementById('inventoryEmptyState');
  const tableWrap = document.getElementById('inventoryTableWrap');

  if (filterSelect && rows.length > 0) {
    filterSelect.addEventListener('change', () => {
      const val = filterSelect.value;
      let count = 0;
      rows.forEach((row) => {
        const status = row.getAttribute('data-stock-status') || '';
        const show = val === 'all' || (val === 'low-only' && (status === 'low-stock' || status === 'out-of-stock'));
        row.classList.toggle('d-none', !show);
        if (show) count += 1;
      });
      if (emptyState && tableWrap) {
        emptyState.classList.toggle('d-none', count > 0);
        tableWrap.classList.toggle('d-none', count === 0);
      }
    });
  }

  const restockModalEl = document.getElementById('restockModal');
  if (restockModalEl) {
    const itemNameEl = document.getElementById('restockItemName');
    document.querySelectorAll('[data-restock-item]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (itemNameEl) {
          itemNameEl.value = btn.getAttribute('data-restock-item') || '';
        }
      });
    });
  }
}

function initPackageVisibilityToggles() {
  document.querySelectorAll('[data-toggle-visibility]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const card = btn.closest('.owner-package-card');
      const name = btn.getAttribute('data-package-name') || 'Package';
      const isHidden = card?.classList.toggle('opacity-50');
      btn.innerHTML = isHidden
        ? '<i class="bi bi-eye" aria-hidden="true"></i><span>Show</span>'
        : '<i class="bi bi-eye-slash" aria-hidden="true"></i><span>Hide</span>';
      if (window.MardiUI) {
        window.MardiUI.showToast(
          isHidden ? `${name} hidden from customer site.` : `${name} is now visible to customers.`,
          'success'
        );
      }
    });
  });
}

function initStandardOwnerForms() {
  const configs = [
    { id: 'restockForm', modalId: 'restockModal', toast: 'Inventory restock logged.' },
    { id: 'addPackageForm', modalId: 'addPackageModal', toast: 'Package saved.' },
    { id: 'addExpenseForm', modalId: 'addExpenseModal', toast: 'Expense recorded.' },
    { id: 'ownerSettingsForm', modalId: null, toast: 'Settings saved successfully.' },
  ];

  configs.forEach((cfg) => {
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
        form.reset();
      }
      form.classList.remove('was-validated');

      if (window.MardiUI) {
        window.MardiUI.showToast(cfg.toast, 'success');
      }
    });
  });
}
