/**
 * 3-Step Booking Flow Controller:
 * - Preserves form state across steps
 * - Renders interactive date picker with visibly disabled unavailable dates
 * - Validates fields inline before step transitions
 * - Computes live running total (Package + Add-ons, 50% down payment, 50% balance)
 * - Displays booking confirmation screen with reference number & payment instructions
 */

document.addEventListener('DOMContentLoaded', () => {
  const wizard = document.getElementById('bookingWizard');
  if (!wizard) return;

  const unavailableMap = JSON.parse(wizard.getAttribute('data-unavailable-dates') || '{}');
  const downPaymentRate = parseFloat(wizard.getAttribute('data-down-payment-rate') || '0.5');

  let currentStep = 1;
  const totalSteps = 3;
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  let calendarViewDate = new Date(today.getFullYear(), today.getMonth(), 1);
  let selectedDateIso = '';

  const stepPanels = wizard.querySelectorAll('[data-step-panel]');
  const stepperItems = wizard.querySelectorAll('[data-stepper-item]');
  const prevBtn = document.getElementById('bookingPrevBtn');
  const nextBtn = document.getElementById('bookingNextBtn');
  const submitBtn = document.getElementById('bookingSubmitBtn');

  const eventDateInput = document.getElementById('eventDate');
  const eventDateDisplay = document.getElementById('selectedDateDisplay');
  const calendarGrid = document.getElementById('bookingCalendarGrid');
  const calendarMonthLabel = document.getElementById('calendarMonthLabel');
  const calendarPrevMonthBtn = document.getElementById('calendarPrevMonth');
  const calendarNextMonthBtn = document.getElementById('calendarNextMonth');

  function formatPeso(amount) {
    return '₱' + Math.round(amount).toLocaleString('en-PH');
  }

  function formatDisplayDate(iso) {
    if (!iso) return 'Not selected';
    const [y, m, d] = iso.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  }

  function toIsoDate(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function renderCalendar() {
    if (!calendarGrid || !calendarMonthLabel) return;
    const year = calendarViewDate.getFullYear();
    const month = calendarViewDate.getMonth();

    calendarMonthLabel.textContent = calendarViewDate.toLocaleDateString('en-US', {
      month: 'long',
      year: 'numeric',
    });

    const firstDayIndex = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    calendarGrid.innerHTML = '';

    for (let i = 0; i < firstDayIndex; i += 1) {
      const spacer = document.createElement('div');
      calendarGrid.appendChild(spacer);
    }

    for (let day = 1; day <= daysInMonth; day += 1) {
      const cellDate = new Date(year, month, day);
      const iso = toIsoDate(cellDate);
      const isPast = cellDate < today;
      const unavailableReason = unavailableMap[iso] || '';
      const isDisabled = isPast || unavailableReason !== '';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'calendar-day-btn';
      btn.textContent = String(day);
      btn.setAttribute('data-date', iso);

      if (isDisabled) {
        btn.disabled = true;
        btn.classList.add('is-unavailable');
        btn.title = isPast ? 'Past date' : unavailableReason;
        btn.setAttribute('aria-label', `${formatDisplayDate(iso)} — Unavailable`);
      } else {
        btn.setAttribute('aria-label', `Select ${formatDisplayDate(iso)}`);
        if (iso === selectedDateIso) {
          btn.classList.add('is-selected');
          btn.setAttribute('aria-pressed', 'true');
        }
        btn.addEventListener('click', () => {
          selectedDateIso = iso;
          eventDateInput.value = iso;
          eventDateInput.classList.remove('is-invalid');
          if (eventDateDisplay) {
            eventDateDisplay.textContent = formatDisplayDate(iso);
          }
          renderCalendar();
          updateSummary();
        });
      }

      calendarGrid.appendChild(btn);
    }
  }

  if (calendarPrevMonthBtn) {
    calendarPrevMonthBtn.addEventListener('click', () => {
      calendarViewDate = new Date(calendarViewDate.getFullYear(), calendarViewDate.getMonth() - 1, 1);
      renderCalendar();
    });
  }

  if (calendarNextMonthBtn) {
    calendarNextMonthBtn.addEventListener('click', () => {
      calendarViewDate = new Date(calendarViewDate.getFullYear(), calendarViewDate.getMonth() + 1, 1);
      renderCalendar();
    });
  }

  function getSelectedPackage() {
    const checked = wizard.querySelector('input[name="package_id"]:checked');
    if (!checked) return null;
    return {
      id: checked.value,
      name: checked.getAttribute('data-package-name') || '',
      price: parseFloat(checked.getAttribute('data-package-price') || '0'),
    };
  }

  function getSelectedAddons() {
    const addons = [];
    wizard.querySelectorAll('input[name="addons[]"]:checked').forEach((checkbox) => {
      addons.push({
        id: checkbox.value,
        name: checkbox.getAttribute('data-addon-name') || '',
        price: parseFloat(checkbox.getAttribute('data-addon-price') || '0'),
      });
    });
    return addons;
  }

  function updateSummary() {
    const pkg = getSelectedPackage();
    const addons = getSelectedAddons();

    // Highlight selected package cards
    wizard.querySelectorAll('.package-select-card').forEach((card) => {
      const radio = card.querySelector('input[type="radio"]');
      card.classList.toggle('is-selected', Boolean(radio && radio.checked));
    });

    const pkgPrice = pkg ? pkg.price : 0;
    const addonsTotal = addons.reduce((sum, item) => sum + item.price, 0);
    const grandTotal = pkgPrice + addonsTotal;
    const downPayment = grandTotal * downPaymentRate;
    const balance = grandTotal - downPayment;

    // Toggle "Other" event type input
    const eventTypeSelect = document.getElementById('eventType');
    const eventTypeOtherWrap = document.getElementById('eventTypeOtherWrap');
    const eventTypeOtherInput = document.getElementById('eventTypeOther');
    const isOtherType = eventTypeSelect?.value === 'Other';
    if (eventTypeOtherWrap) {
      eventTypeOtherWrap.classList.toggle('d-none', !isOtherType);
    }
    if (!isOtherType && eventTypeOtherInput) {
      eventTypeOtherInput.classList.remove('is-invalid');
    }

    // Update event details in summary
    const rawEventType = eventTypeSelect?.value || '';
    const customEventType = eventTypeOtherInput?.value.trim() || '';
    const eventTypeVal = rawEventType === 'Other'
      ? (customEventType ? `Other: ${customEventType}` : 'Other')
      : (rawEventType || 'Not selected');
    const eventTimeVal = document.getElementById('eventTime')?.value || 'Not selected';
    const guestCountVal = document.getElementById('guestCount')?.value || '—';
    const venueVal = document.getElementById('eventVenue')?.value.trim() || 'Not specified';

    document.getElementById('summaryEventType').textContent = eventTypeVal;
    document.getElementById('summaryEventDate').textContent = formatDisplayDate(selectedDateIso);
    document.getElementById('summaryEventTime').textContent = eventTimeVal || 'Not selected';
    document.getElementById('summaryGuests').textContent = guestCountVal ? `${guestCountVal} guests` : '—';

    document.getElementById('summaryPackageName').textContent = pkg ? pkg.name : 'Select a package';
    document.getElementById('summaryPackagePrice').textContent = formatPeso(pkgPrice);
    document.getElementById('summaryAddonsPrice').textContent = formatPeso(addonsTotal);
    document.getElementById('summaryTotal').textContent = formatPeso(grandTotal);
    document.getElementById('summaryDownPayment').textContent = formatPeso(downPayment);
    document.getElementById('summaryBalance').textContent = formatPeso(balance);

    // Mobile bar
    const mobileTotal = document.getElementById('mobileRunningTotal');
    const mobileDown = document.getElementById('mobileDownPayment');
    if (mobileTotal) mobileTotal.textContent = formatPeso(grandTotal);
    if (mobileDown) mobileDown.textContent = formatPeso(downPayment);

    // Step 3 Review breakdown
    document.getElementById('reviewEventSummary').textContent =
      `${eventTypeVal || 'Event'} · ${formatDisplayDate(selectedDateIso)} at ${eventTimeVal || 'TBD'} · ${guestCountVal || '0'} guests`;
    document.getElementById('reviewVenueSummary').textContent = venueVal;
    document.getElementById('reviewPackageLine').textContent = pkg ? `${pkg.name} (${formatPeso(pkgPrice)})` : 'No package selected';

    const reviewAddonsEl = document.getElementById('reviewAddonsLine');
    reviewAddonsEl.textContent = addons.length > 0
      ? addons.map((a) => `${a.name} (${formatPeso(a.price)})`).join(', ')
      : 'None';

    document.getElementById('reviewTotal').textContent = formatPeso(grandTotal);
    document.getElementById('reviewDownPayment').textContent = formatPeso(downPayment);
    document.getElementById('reviewBalance').textContent = formatPeso(balance);
  }

  function validateStep(stepNumber) {
    let valid = true;
    const panel = wizard.querySelector(`[data-step-panel="${stepNumber}"]`);
    if (!panel) return true;

    if (stepNumber === 1) {
      const requiredIds = ['eventType', 'eventDate', 'eventTime', 'guestCount', 'eventVenue'];
      if (document.getElementById('eventType')?.value === 'Other') {
        requiredIds.push('eventTypeOther');
      }
      requiredIds.forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        let fieldValid = el.value.trim() !== '';
        if (id === 'guestCount' && fieldValid) {
          fieldValid = parseInt(el.value, 10) >= 15;
        }
        el.classList.toggle('is-invalid', !fieldValid);
        if (!fieldValid) valid = false;
      });
    }

    if (stepNumber === 2) {
      const pkg = getSelectedPackage();
      const pkgFeedback = document.getElementById('packageSelectionFeedback');
      if (!pkg) {
        valid = false;
        if (pkgFeedback) pkgFeedback.classList.remove('d-none');
      } else if (pkgFeedback) {
        pkgFeedback.classList.add('d-none');
      }
    }

    if (stepNumber === 3) {
      const requiredIds = ['contactName', 'contactPhone', 'contactEmail'];
      requiredIds.forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        let fieldValid = el.value.trim() !== '';
        if (fieldValid && el.type === 'email') {
          fieldValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim());
        }
        el.classList.toggle('is-invalid', !fieldValid);
        if (!fieldValid) valid = false;
      });

      const termsCheck = document.getElementById('termsConsent');
      if (termsCheck) {
        const checked = termsCheck.checked;
        termsCheck.classList.toggle('is-invalid', !checked);
        if (!checked) valid = false;
      }
    }

    if (!valid) {
      const firstInvalid = panel.querySelector('.is-invalid');
      if (firstInvalid) firstInvalid.focus();
      if (window.MardiUI) {
        window.MardiUI.showToast('Please check the highlighted fields before continuing.', 'error');
      }
    }

    return valid;
  }

  function showStep(stepNumber) {
    currentStep = stepNumber;
    stepPanels.forEach((panel) => {
      const panelStep = parseInt(panel.getAttribute('data-step-panel'), 10);
      panel.classList.toggle('d-none', panelStep !== currentStep);
    });

    stepperItems.forEach((item) => {
      const itemStep = parseInt(item.getAttribute('data-stepper-item'), 10);
      item.classList.toggle('is-active', itemStep === currentStep);
      item.classList.toggle('is-complete', itemStep < currentStep);
    });

    prevBtn.classList.toggle('d-none', currentStep === 1);
    nextBtn.classList.toggle('d-none', currentStep === totalSteps);
    submitBtn.classList.toggle('d-none', currentStep !== totalSteps);

    updateSummary();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  prevBtn.addEventListener('click', () => {
    if (currentStep > 1) {
      showStep(currentStep - 1);
    }
  });

  nextBtn.addEventListener('click', () => {
    if (validateStep(currentStep) && currentStep < totalSteps) {
      showStep(currentStep + 1);
    }
  });

  wizard.addEventListener('change', updateSummary);
  wizard.addEventListener('input', (event) => {
    if (event.target.classList.contains('is-invalid')) {
      event.target.classList.remove('is-invalid');
    }
    updateSummary();
  });

  wizard.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!validateStep(3)) return;

    const pkg = getSelectedPackage();
    const addons = getSelectedAddons();
    const total = (pkg ? pkg.price : 0) + addons.reduce((s, a) => s + a.price, 0);
    const downPayment = total * downPaymentRate;
    const refNumber = `MB-${new Date().getFullYear()}-${Math.floor(1000 + Math.random() * 9000)}`;

    const rawType = document.getElementById('eventType').value;
    const otherType = document.getElementById('eventTypeOther')?.value.trim() || '';
    const displayType = rawType === 'Other' && otherType ? `Other: ${otherType}` : rawType;

    document.getElementById('confirmRefNumber').textContent = `#${refNumber}`;
    document.getElementById('confirmEventSummary').textContent =
      `${displayType} on ${formatDisplayDate(selectedDateIso)}`;
    document.getElementById('confirmDownPayment').textContent = formatPeso(downPayment);
    document.getElementById('confirmCustomerEmail').textContent = document.getElementById('contactEmail').value.trim();

    wizard.classList.add('d-none');
    document.getElementById('mobileTotalBar')?.classList.add('d-none');
    document.getElementById('bookingConfirmation')?.classList.remove('d-none');
    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (window.MardiUI) {
      window.MardiUI.showToast(`Booking request #${refNumber} submitted!`, 'success');
    }
  });

  renderCalendar();
  showStep(1);
});
