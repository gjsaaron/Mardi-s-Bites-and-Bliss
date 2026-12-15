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
  const availabilityCache = {};
  const downPaymentRate = parseFloat(wizard.getAttribute('data-down-payment-rate') || '0.5');
  const prepLeadDays = Math.max(0, parseInt(wizard.getAttribute('data-prep-lead-days') || '3', 10) || 0);
  const prepOffsetDays = prepLeadDays > 0 ? prepLeadDays + 1 : 0;
  let maxStandardPax = Math.max(15, parseInt(wizard.getAttribute('data-max-standard-pax') || '200', 10) || 200);

  let currentStep = 1;
  const totalSteps = 3;
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const minBookableDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + prepOffsetDays);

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

  function to24HourTime(timeLabel) {
    const trimmed = String(timeLabel || '').trim();
    if (!trimmed) return '';
    if (/^\d{2}:\d{2}(:\d{2})?$/.test(trimmed)) return trimmed.slice(0, 5);
    const match = trimmed.match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
    if (!match) return '';
    let hour = parseInt(match[1], 10);
    const minute = match[2];
    const period = match[3].toUpperCase();
    if (period === 'PM' && hour < 12) hour += 12;
    if (period === 'AM' && hour === 12) hour = 0;
    return `${String(hour).padStart(2, '0')}:${minute}`;
  }

  async function loadCatalogFromApi() {
    const packagesContainer = document.getElementById('bookingPackagesContainer');
    const addonsContainer = document.getElementById('bookingAddonsContainer');
    if (!window.apiFetch || (!packagesContainer && !addonsContainer)) return;

    try {
      const catalog = await window.apiFetch('/api/catalog/packages.php');
      const escapeHtml = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');

      if (packagesContainer && Array.isArray(catalog.packages) && catalog.packages.length > 0) {
        const preselectPkgId = new URLSearchParams(window.location.search).get('package') || '';
        const slugify = (name) => String(name || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const matchesPreselect = (pkg) => preselectPkgId !== '' && (String(pkg.id) === preselectPkgId || slugify(pkg.name) === preselectPkgId);
        const hasMatchingPkg = catalog.packages.some(matchesPreselect);
        const cards = [];
        let firstChecked = false;
        catalog.packages.forEach((pkg) => {
          const tiers = Array.isArray(pkg.tiers) ? pkg.tiers : [];
          if (tiers.length === 0) return;

          const firstTier = tiers[0];
          const shouldCheck = hasMatchingPkg ? matchesPreselect(pkg) : !firstChecked;
          const checkedAttr = shouldCheck ? 'checked' : '';
          const selectedClass = shouldCheck ? 'is-selected' : '';
          if (shouldCheck) firstChecked = true;

          const optionsHtml = tiers.map((tier) => `
            <option value="${tier.id}"
                    data-pax-count="${tier.pax_count}"
                    data-tier-price="${tier.price}">
              ${tier.pax_count} pax &mdash; ${formatPeso(tier.price)}
            </option>
          `).join('');

          cards.push(`
            <div class="col-md-6">
              <div class="package-select-card d-flex flex-column h-100 ${selectedClass}">
                <label class="d-flex justify-content-between align-items-start gap-2 mb-1" style="cursor:pointer;">
                  <div class="form-check mb-0">
                    <input class="form-check-input"
                           type="radio"
                           name="package_id"
                           value="${pkg.id}"
                           data-package-name="${escapeHtml(pkg.name)}"
                           ${checkedAttr}>
                    <span class="fw-semibold ms-1">${escapeHtml(pkg.name)}</span>
                  </div>
                  <span class="fw-bold text-chocolate" data-pkg-price-display>${formatPeso(firstTier.price)}</span>
                </label>
                <p class="small text-muted-brand ps-4 mb-2 flex-grow-1">${escapeHtml(pkg.description || '')}</p>
                <div class="ps-4">
                  <select class="form-select form-select-sm package-pax-select" aria-label="Select pax for ${escapeHtml(pkg.name)}">
                    ${optionsHtml}
                  </select>
                </div>
              </div>
            </div>
          `);
        });
        if (cards.length > 0) {
          packagesContainer.innerHTML = cards.join('');
          let apiMaxPax = 0;
          catalog.packages.forEach((pkg) => {
            (Array.isArray(pkg.tiers) ? pkg.tiers : []).forEach((tier) => {
              const p = parseInt(tier.pax_count, 10) || 0;
              if (p > apiMaxPax) apiMaxPax = p;
            });
          });
          if (apiMaxPax >= 15) {
            maxStandardPax = apiMaxPax;
            const guestEl = document.getElementById('guestCount');
            if (guestEl) guestEl.max = String(maxStandardPax);
          }
        }
      }

      if (addonsContainer && Array.isArray(catalog.addons) && catalog.addons.length > 0) {
        const rows = [];
        catalog.addons.forEach((addon) => {
          const tiers = Array.isArray(addon.tiers) ? addon.tiers : [];
          tiers.forEach((tier) => {
            const label = `${addon.name} (${tier.pax_label})`;
            rows.push(`
              <label class="addon-toggle-row d-flex justify-content-between align-items-center gap-3">
                <div class="form-check mb-0">
                  <input class="form-check-input"
                         type="checkbox"
                         name="addons[]"
                         value="${tier.id}"
                         data-addon-tier-id="${tier.id}"
                         data-addon-name="${escapeHtml(label)}"
                         data-addon-price="${tier.price}">
                  <span class="form-check-label">
                    <span class="fw-semibold d-block">${escapeHtml(label)}</span>
                    <span class="small text-muted-brand">${escapeHtml(addon.description || '')}</span>
                  </span>
                </div>
                <span class="fw-semibold text-chocolate text-nowrap">+${formatPeso(tier.price)}</span>
              </label>
            `);
          });
        });
        if (rows.length > 0) {
          addonsContainer.innerHTML = rows.join('');
        }
      }

      syncPackageTiersToGuestCount();
      updateSummary();
    } catch (_) {
      // Keep PHP-rendered fallback if catalog endpoint is unreachable
    }
  }

  async function ensureMonthAvailability(year, monthOneBased) {
    const key = `${year}-${String(monthOneBased).padStart(2, '0')}`;
    if (availabilityCache[key] || !window.apiFetch) return;
    availabilityCache[key] = true;
    try {
      const days = await window.apiFetch(`/api/catalog/availability.php?year=${year}&month=${monthOneBased}`);
      if (Array.isArray(days)) {
        days.forEach((d) => {
          if (!d.date) return;
          if (!d.is_available) {
            unavailableMap[d.date] = d.max_events === 0 ? 'Blocked date' : 'Fully booked';
          } else {
            delete unavailableMap[d.date];
          }
        });
        renderCalendar();
      }
    } catch (_) {
      // Ignore transient errors and keep existing map
    }
  }

  function renderCalendar() {
    if (!calendarGrid || !calendarMonthLabel) return;
    const year = calendarViewDate.getFullYear();
    const month = calendarViewDate.getMonth();
    ensureMonthAvailability(year, month + 1);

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
      const isPrepBlocked = !isPast && cellDate < minBookableDate;
      const unavailableReason = unavailableMap[iso] || '';
      const isDisabled = isPast || isPrepBlocked || unavailableReason !== '';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'calendar-day-btn';
      btn.textContent = String(day);
      btn.setAttribute('data-date', iso);

      if (isDisabled) {
        btn.disabled = true;
        btn.classList.add('is-unavailable');
        btn.title = isPast
          ? 'Past date'
          : (isPrepBlocked ? `Prep lead time (${prepLeadDays} days required)` : unavailableReason);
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

  function getGuestCountInt() {
    const raw = document.getElementById('guestCount')?.value.trim() || '';
    if (!/^\d+$/.test(raw)) return NaN;
    return parseInt(raw, 10);
  }

  function syncPackageTiersToGuestCount() {
    const guestCount = getGuestCountInt();
    if (!Number.isFinite(guestCount) || guestCount <= 0) return;

    wizard.querySelectorAll('.package-select-card').forEach((card) => {
      const paxSelect = card.querySelector('.package-pax-select');
      if (!paxSelect || !paxSelect.options || paxSelect.options.length === 0) return;

      const sortedOptions = Array.from(paxSelect.options)
        .map((opt) => ({ opt, pax: parseInt(opt.getAttribute('data-pax-count') || '0', 10) || 0 }))
        .sort((a, b) => a.pax - b.pax);

      const best = sortedOptions.find((entry) => entry.pax >= guestCount) || sortedOptions[sortedOptions.length - 1];
      if (best) {
        paxSelect.value = best.opt.value;
        const priceEl = card.querySelector('[data-pkg-price-display]');
        if (priceEl) {
          priceEl.textContent = formatPeso(parseFloat(best.opt.getAttribute('data-tier-price') || '0'));
        }
      }
    });
  }

  function updatePackagePaxWarning() {
    const warnEl = document.getElementById('packagePaxWarning');
    if (!warnEl) return true;
    const pkg = getSelectedPackage();
    const guestCount = getGuestCountInt();
    if (pkg && pkg.paxCount > 0 && Number.isFinite(guestCount) && guestCount > pkg.paxCount) {
      warnEl.textContent = `Selected tier (${pkg.paxCount} pax) is smaller than your estimated guest count (${guestCount} guests). Please select a tier with at least ${guestCount} pax or adjust your guest count.`;
      warnEl.classList.remove('d-none');
      return false;
    }
    warnEl.textContent = '';
    warnEl.classList.add('d-none');
    return true;
  }

  function getSelectedPackage() {
    const checked = wizard.querySelector('input[name="package_id"]:checked');
    if (!checked) return null;
    const card = checked.closest('.package-select-card');
    const paxSelect = card ? card.querySelector('.package-pax-select') : null;
    const baseName = checked.getAttribute('data-package-name') || '';

    if (paxSelect && paxSelect.selectedOptions && paxSelect.selectedOptions[0]) {
      const opt = paxSelect.selectedOptions[0];
      const paxCount = parseInt(opt.getAttribute('data-pax-count') || '0', 10) || 0;
      const tierPrice = parseFloat(opt.getAttribute('data-tier-price') || '0');
      return {
        id: checked.value,
        tierId: parseInt(opt.value, 10) || 0,
        paxCount,
        name: paxCount ? `${baseName} (${paxCount} pax)` : baseName,
        price: tierPrice,
      };
    }

    return {
      id: checked.value,
      tierId: parseInt(checked.getAttribute('data-package-tier-id') || checked.value, 10) || 0,
      paxCount: 0,
      name: baseName,
      price: parseFloat(checked.getAttribute('data-package-price') || '0'),
    };
  }

  function getSelectedAddons() {
    const addons = [];
    wizard.querySelectorAll('input[name="addons[]"]:checked').forEach((checkbox) => {
      addons.push({
        id: checkbox.value,
        tierId: parseInt(checkbox.getAttribute('data-addon-tier-id') || checkbox.value, 10) || 0,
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
    updatePackagePaxWarning();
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
      let guestRangeError = '';
      requiredIds.forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        let fieldValid = el.value.trim() !== '';
        if (id === 'guestCount' && fieldValid) {
          const parsedGuests = getGuestCountInt();
          const feedbackEl = document.getElementById('guestCountFeedback');
          if (!Number.isFinite(parsedGuests) || parsedGuests < 15) {
            fieldValid = false;
            guestRangeError = 'Minimum guest count for standard packages is 15 guests.';
            if (feedbackEl) feedbackEl.textContent = guestRangeError;
          } else if (parsedGuests > maxStandardPax) {
            fieldValid = false;
            guestRangeError = `Standard packages support up to ${maxStandardPax} guests. For ${parsedGuests} guests, please submit a Custom Quote on our Contact page.`;
            if (feedbackEl) feedbackEl.textContent = guestRangeError;
          }
        }
        el.classList.toggle('is-invalid', !fieldValid);
        if (!fieldValid) valid = false;
      });
      if (!valid && guestRangeError && window.MardiUI) {
        const firstInvalid = panel.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.focus();
        window.MardiUI.showToast(guestRangeError, 'error');
        return false;
      }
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
      if (pkg && !updatePackagePaxWarning()) {
        valid = false;
        if (window.MardiUI) {
          window.MardiUI.showToast(
            `Selected tier (${pkg.paxCount} pax) is smaller than your guest count (${getGuestCountInt()} guests). Please pick a larger pax tier.`,
            'error'
          );
        }
        return false;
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

      const channelCheckboxes = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]'));
      const channelFeedback = document.getElementById('preferredChannelFeedback');
      if (channelCheckboxes.length > 0) {
        const anyChannelChecked = channelCheckboxes.some((cb) => cb.checked);
        channelCheckboxes.forEach((cb) => cb.classList.toggle('is-invalid', !anyChannelChecked));
        if (channelFeedback) {
          channelFeedback.classList.toggle('d-none', anyChannelChecked);
          channelFeedback.classList.toggle('d-block', !anyChannelChecked);
        }
        if (!anyChannelChecked) valid = false;
      }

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
      if (currentStep === 1) {
        syncPackageTiersToGuestCount();
      }
      showStep(currentStep + 1);
    }
  });

  wizard.addEventListener('change', (event) => {
    if (event.target && event.target.name === 'preferred_channels[]') {
      const channelCheckboxes = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]'));
      const anyChecked = channelCheckboxes.some((cb) => cb.checked);
      if (anyChecked) {
        channelCheckboxes.forEach((cb) => cb.classList.remove('is-invalid'));
        const channelFeedback = document.getElementById('preferredChannelFeedback');
        if (channelFeedback) {
          channelFeedback.classList.add('d-none');
          channelFeedback.classList.remove('d-block');
        }
      }
    }
    const paxSelect = event.target.closest('.package-pax-select');
    if (paxSelect) {
      const card = paxSelect.closest('.package-select-card');
      const radio = card ? card.querySelector('input[name="package_id"]') : null;
      const priceEl = card ? card.querySelector('[data-pkg-price-display]') : null;
      const opt = paxSelect.selectedOptions && paxSelect.selectedOptions[0];
      if (radio) radio.checked = true;
      if (priceEl && opt) {
        priceEl.textContent = formatPeso(parseFloat(opt.getAttribute('data-tier-price') || '0'));
      }
    }
    if (event.target && event.target.id === 'guestCount') {
      syncPackageTiersToGuestCount();
    }
    updateSummary();
  });
  wizard.addEventListener('input', (event) => {
    if (event.target.classList.contains('is-invalid')) {
      event.target.classList.remove('is-invalid');
    }
    if (event.target && event.target.id === 'guestCount') {
      syncPackageTiersToGuestCount();
    }
    updateSummary();
  });

  wizard.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!validateStep(1)) {
      showStep(1);
      return;
    }
    if (!validateStep(2)) {
      showStep(2);
      return;
    }
    if (!validateStep(3)) return;

    const pkg = getSelectedPackage();
    const addons = getSelectedAddons();
    const rawType = document.getElementById('eventType').value;
    const otherType = document.getElementById('eventTypeOther')?.value.trim() || '';
    const displayType = rawType === 'Other' && otherType ? `Other: ${otherType}` : rawType;

    const allergies = Array.from(wizard.querySelectorAll('input[name="allergies[]"]:checked'))
      .map((el) => el.value);
    const notesText = document.getElementById('specialRequests')?.value.trim() || '';
    const guestCountInt = getGuestCountInt();
    const channels = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]:checked'))
      .map((el) => el.value);
    const combinedRequests = [
      Number.isFinite(guestCountInt) ? `Guests: ${guestCountInt}` : '',
      channels.length ? `Preferred channel: ${channels.join(', ')}` : '',
      allergies.length ? `Dietary: ${allergies.join(', ')}` : '',
      notesText,
    ].filter(Boolean).join(' | ');

    const items = [];
    if (pkg && pkg.tierId > 0) {
      items.push({ item_type: 'Package', package_tier_id: pkg.tierId, quantity: 1 });
    }
    addons.forEach((a) => {
      if (a.tierId > 0) {
        items.push({ item_type: 'Addon', addon_tier_id: a.tierId, quantity: 1 });
      }
    });

    const payload = {
      full_name: document.getElementById('contactName').value.trim(),
      phone: document.getElementById('contactPhone').value.trim(),
      email: document.getElementById('contactEmail').value.trim(),
      event_type: displayType,
      event_date: selectedDateIso,
      event_time: to24HourTime(document.getElementById('eventTime')?.value || ''),
      event_location: document.getElementById('eventVenue').value.trim(),
      guest_count: guestCountInt,
      special_requests: combinedRequests,
      items,
    };

    submitBtn.disabled = true;
    try {
      const created = await window.apiFetch('/api/bookings/create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const refNumber = created.reference_code || 'MBB-PENDING';
      const total = Number(created.total_price || ((pkg ? pkg.price : 0) + addons.reduce((s, a) => s + a.price, 0)));
      const downPayment = total * downPaymentRate;

      const customerEmail = document.getElementById('contactEmail').value.trim();
      document.getElementById('confirmRefNumber').textContent = refNumber;
      document.getElementById('confirmEventSummary').textContent =
        `${displayType} on ${formatDisplayDate(selectedDateIso)}`;
      document.getElementById('confirmDownPayment').textContent = formatPeso(downPayment);
      document.getElementById('confirmCustomerEmail').textContent = customerEmail;

      wizard.classList.add('d-none');
      document.getElementById('mobileTotalBar')?.classList.add('d-none');
      document.getElementById('bookingConfirmation')?.classList.remove('d-none');
      window.scrollTo({ top: 0, behavior: 'smooth' });

      if (window.MardiUI && window.MardiUI.showCelebration) {
        const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
        const trackQs = new URLSearchParams({ ref: refNumber, contact: customerEmail }).toString();
        window.MardiUI.showCelebration({
          title: 'Booking Request Received!',
          referenceCode: refNumber,
          message: `We sent your booking summary to ${customerEmail}. Send your 50% down payment (${formatPeso(downPayment)}) to confirm your date.`,
          ctaLabel: 'Track Your Booking',
          ctaHref: `${baseUrl}/pages/track.php?${trackQs}`,
          closeLabel: 'View Payment Instructions',
        });
      } else if (window.MardiUI) {
        window.MardiUI.showToast(`Booking request ${refNumber} submitted!`, 'success');
      }
    } catch (err) {
      if (window.MardiUI) {
        window.MardiUI.showToast(err.message || 'Unable to submit booking request.', 'error');
      }
    } finally {
      submitBtn.disabled = false;
    }
  });

  loadCatalogFromApi();
  renderCalendar();
  showStep(1);
});
