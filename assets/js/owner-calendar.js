/**
 * Owner Calendar view switcher (Month / Week / Day) + live API hydration.
 */

document.addEventListener('DOMContentLoaded', () => {
  const buttons = document.querySelectorAll('[data-cal-view]');
  const panels = document.querySelectorAll('[data-cal-panel]');
  if (buttons.length === 0) return;

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-cal-view');
      buttons.forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('btn-brand', isActive);
        b.classList.toggle('btn-brand-outline', !isActive);
        b.setAttribute('aria-pressed', String(isActive));
      });
      panels.forEach((panel) => {
        panel.classList.toggle('d-none', panel.getAttribute('data-cal-panel') !== target);
      });
    });
  });

  const now = new Date();
  let viewYear = now.getFullYear();
  let viewMonth = now.getMonth() + 1;

  const monthSelectEl = document.getElementById('calMonthSelect');
  const yearSelectEl = document.getElementById('calYearSelect');

  function syncMonthYearDropdowns() {
    if (monthSelectEl) monthSelectEl.value = String(viewMonth);
    if (yearSelectEl) {
      const hasOption = Array.from(yearSelectEl.options).some((opt) => Number(opt.value) === viewYear);
      if (!hasOption) {
        const opt = document.createElement('option');
        opt.value = String(viewYear);
        opt.textContent = String(viewYear);
        yearSelectEl.appendChild(opt);
      }
      yearSelectEl.value = String(viewYear);
    }
  }

  function jumpToMonthYear(y, m) {
    viewYear = y;
    viewMonth = m;
    syncMonthYearDropdowns();
    loadLiveCalendar(viewYear, viewMonth);
  }

  document.getElementById('calPrevMonth')?.addEventListener('click', () => {
    let m = viewMonth - 1;
    let y = viewYear;
    if (m < 1) {
      m = 12;
      y -= 1;
    }
    jumpToMonthYear(y, m);
  });

  document.getElementById('calNextMonth')?.addEventListener('click', () => {
    let m = viewMonth + 1;
    let y = viewYear;
    if (m > 12) {
      m = 1;
      y += 1;
    }
    jumpToMonthYear(y, m);
  });

  document.getElementById('calTodayBtn')?.addEventListener('click', () => {
    const today = new Date();
    jumpToMonthYear(today.getFullYear(), today.getMonth() + 1);
  });

  monthSelectEl?.addEventListener('change', () => {
    const m = parseInt(monthSelectEl.value, 10);
    if (m >= 1 && m <= 12) jumpToMonthYear(viewYear, m);
  });

  yearSelectEl?.addEventListener('change', () => {
    const y = parseInt(yearSelectEl.value, 10);
    if (y >= 2000 && y <= 2100) jumpToMonthYear(y, viewMonth);
  });

  syncMonthYearDropdowns();

  document.getElementById('calStatusFilter')?.addEventListener('change', () => {
    loadLiveCalendar(viewYear, viewMonth);
  });

  loadLiveCalendar(viewYear, viewMonth);

  // Override Daily Capacity / Block Date Modal (P0-7 / FR-07)
  const capModalEl = document.getElementById('setCapacityModal');
  const capForm = document.getElementById('setCapacityForm');
  const capDateEl = document.getElementById('capDate');
  const capMaxEl = document.getElementById('capMaxEvents');
  const capNoteEl = document.getElementById('capNote');

  document.getElementById('openCapacityModalBtn')?.addEventListener('click', () => {
    if (capDateEl && !capDateEl.value) capDateEl.value = toLocalIso(new Date());
    if (capMaxEl) capMaxEl.value = '3';
    if (capNoteEl) capNoteEl.value = '';
  });

  document.addEventListener('click', (e) => {
    const capBtn = e.target.closest('[data-edit-capacity-date]');
    if (capBtn) {
      const dayModalEl = document.getElementById('calDayDetailsModal');
      if (dayModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getInstance(dayModalEl)?.hide();
      }
      if (capDateEl) capDateEl.value = capBtn.getAttribute('data-edit-capacity-date') || toLocalIso(new Date());
      if (capMaxEl) capMaxEl.value = capBtn.getAttribute('data-cap-max') ?? '3';
      if (capNoteEl) capNoteEl.value = capBtn.getAttribute('data-cap-note') || '';
      if (capModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(capModalEl).show();
      }
      return;
    }

    const dayCell = e.target.closest('.owner-calendar-cell[data-cal-date]');
    if (dayCell && !e.target.closest('a, button')) {
      const iso = dayCell.getAttribute('data-cal-date');
      if (iso) openCalendarDayDetails(iso);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const dayCell = e.target.closest?.('.owner-calendar-cell[data-cal-date]');
    if (!dayCell || e.target.closest('a, button')) return;
    e.preventDefault();
    const iso = dayCell.getAttribute('data-cal-date');
    if (iso) openCalendarDayDetails(iso);
  });

  capForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!capForm.checkValidity()) {
      capForm.classList.add('was-validated');
      window.MardiUI?.showToast('Select a valid date and max events (>= 0).', 'error');
      return;
    }

    const calendarDate = capDateEl?.value || '';
    const maxEvents = parseInt(capMaxEl?.value ?? '3', 10);
    const note = capNoteEl?.value.trim() || null;

    if (!calendarDate || Number.isNaN(maxEvents) || maxEvents < 0) {
      window.MardiUI?.showToast('max_events must be 0 or greater.', 'error');
      return;
    }

    const saveBtn = document.getElementById('saveCapacityBtn');
    if (saveBtn) saveBtn.disabled = true;
    try {
      await window.apiFetch('/api/catalog/set_capacity.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ calendar_date: calendarDate, max_events: maxEvents, note }),
      });
      if (capModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(capModalEl).hide();
      }
      capForm.classList.remove('was-validated');
      window.MardiUI?.showToast(
        maxEvents === 0 ? `${calendarDate} blocked.` : `Capacity for ${calendarDate} updated to ${maxEvents}.`,
        'success'
      );
      await loadLiveCalendar(viewYear, viewMonth);
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Unable to update daily capacity.', 'error');
    } finally {
      if (saveBtn) saveBtn.disabled = false;
    }
  });
});

function toLocalIso(dateObj) {
  const y = dateObj.getFullYear();
  const m = String(dateObj.getMonth() + 1).padStart(2, '0');
  const d = String(dateObj.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function addDaysIso(iso, delta) {
  const [y, m, d] = iso.split('-').map(Number);
  const dt = new Date(y, m - 1, d + delta);
  return toLocalIso(dt);
}

async function loadLiveCalendar(year, month) {
  if (!window.apiFetch) return;
  const monthGrid = document.getElementById('calMonthGrid');
  const monthTitle = document.getElementById('calMonthTitle');
  const weekGrid = document.getElementById('calWeekGrid');
  const dayBody = document.getElementById('calDayBody');
  const conflictAlert = document.getElementById('calConflictAlert');
  const conflictList = document.getElementById('calConflictList');

  if (monthTitle) {
    const labelDate = new Date(year, month - 1, 1);
    monthTitle.textContent = labelDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
  }

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const todayIso = toLocalIso(new Date());

  try {
    const data = await window.apiFetch(`/api/bookings/calendar.php?year=${year}&month=${month}`);
    const statusFilter = document.getElementById('calStatusFilter')?.value || 'all';
    const rawDays = Array.isArray(data.days) ? data.days : [];
    const days = rawDays.map((d) => {
      const rawEvents = Array.isArray(d.events) ? d.events : [];
      const filtered = statusFilter === 'all'
        ? rawEvents
        : rawEvents.filter((ev) => String(ev.status || '') === statusFilter);
      return { ...d, events: filtered };
    });

    // Build lookup map for real scheduled events and capacity conflicts
    const dayMap = {};
    const conflicts = [];

    days.forEach((d) => {
      dayMap[d.date] = d;
      const maxEv = Number(d.max_events ?? 3);
      const confCount = Number(d.confirmed_count || 0);
      if (maxEv === 0 || confCount >= maxEv) {
        conflicts.push({
          date: d.date,
          message: maxEv === 0 ? (d.capacity_note || 'Blocked date') : `${confCount}/${maxEv} confirmed events (full capacity)`,
        });
      }
    });

    if (conflictAlert && conflictList) {
      if (conflicts.length > 0) {
        conflictList.innerHTML = conflicts.map((c) => `<div>${esc(c.date)}: ${esc(c.message)}</div>`).join('');
        conflictAlert.classList.remove('d-none');
        conflictAlert.classList.add('d-flex');
      } else {
        conflictAlert.classList.add('d-none');
        conflictAlert.classList.remove('d-flex');
      }
    }

    if (monthGrid) {
      window.__ownerCalendarDayCache = { dayMap };
      const firstDayOffset = new Date(year, month - 1, 1).getDay();
      const spacerCells = Array.from({ length: firstDayOffset }, () =>
        '<div class="owner-calendar-cell d-flex bg-transparent border-0 opacity-25" aria-hidden="true"></div>'
      ).join('');

      monthGrid.innerHTML = spacerCells + days.map((d) => {
        const dayNum = parseInt(String(d.date || '').split('-')[2] || '0', 10);
        const isToday = d.date === todayIso;
        const events = Array.isArray(d.events) ? d.events : [];
        const maxEv = Number(d.max_events ?? 3);
        const confCount = Number(d.confirmed_count || 0);
        const pendCount = Number(d.pending_count || 0);
        const isFullOrBlocked = maxEv === 0 || confCount >= maxEv;

        const eventPills = events.map((ev) => {
          const bid = ev.booking_id || ev.id || '';
          const label = (ev.client_name || ev.customer_name) || ev.event_type || ev.reference_code || 'Booking';
          const isConfirmed = ['Confirmed', 'Completed'].includes(String(ev.status || ''));
          const pillCls = isConfirmed ? 'cal-pill--event' : 'cal-pill--pending';
          return `
            <a class="cal-pill ${pillCls}"
               href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(bid)}"
               title="${esc(ev.reference_code || label)} (${esc(ev.status || '')})">
              ${esc(label)}
            </a>
          `;
        }).join('');

        const slotLabel = maxEv === 0
          ? 'Blocked'
          : (pendCount > 0 ? `${confCount}/${maxEv} conf · ${pendCount} pend` : `${confCount}/${maxEv} booked`);
        const mobileDots = [
          ...events.slice(0, 3).map(() => '<span class="cal-mobile-dot cal-mobile-dot--event" title="Event"></span>'),
          ...(isFullOrBlocked ? ['<span class="cal-mobile-dot cal-mobile-dot--conflict" title="Full or Blocked"></span>'] : []),
        ].join('');

        return `
          <div class="owner-calendar-cell ${isToday ? 'is-today' : ''} ${isFullOrBlocked ? 'has-conflict' : ''}"
               data-cal-date="${esc(d.date)}"
               role="button"
               tabindex="0"
               aria-label="${esc(d.date)}: ${events.length} event(s)">
            <div class="d-flex justify-content-between align-items-center w-100 small fw-bold gap-1">
              <span class="mx-auto mx-md-0">${dayNum}</span>
              <button type="button"
                      class="btn btn-link btn-sm p-0 text-decoration-none text-muted-brand fw-normal cal-slot-btn"
                      style="font-size:0.7rem;"
                      data-edit-capacity-date="${esc(d.date)}"
                      data-cap-max="${maxEv}"
                      data-cap-note="${esc(d.capacity_note || '')}"
                      title="Override capacity or block ${esc(d.date)}">
                ${isToday ? '<span class="badge rounded-pill text-bg-success">Today</span>' : esc(slotLabel)}
              </button>
            </div>
            <div class="cal-mobile-dots">${mobileDots}</div>
            ${eventPills}
          </div>
        `;
      }).join('');
    }

    // Populate Week & Day views for today's 7-day window
    if (weekGrid) {
      const weekCards = [];
      for (let offset = 0; offset < 7; offset += 1) {
        const iso = addDaysIso(todayIso, offset);
        const dObj = dayMap[iso];
        const evs = dObj && Array.isArray(dObj.events) ? dObj.events : [];
        const [y, m, d] = iso.split('-').map(Number);
        const heading = new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });

        let bodyHtml = '<p class="small text-muted-brand mb-0">No events scheduled.</p>';
        if (evs.length > 0) {
          const evLinks = evs.map((ev) => `
            <a class="cal-pill cal-pill--event p-2"
               href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(ev.booking_id || ev.id)}">
              Event: ${esc((ev.client_name || ev.customer_name) || ev.reference_code || 'Booking')} (${esc(ev.event_time || 'TBD')})
            </a>
          `).join('');
          bodyHtml = `<div class="d-flex flex-column gap-2">${evLinks}</div>`;
        }

        weekCards.push(`
          <div class="col-md-6 col-lg-4">
            <div class="owner-section-card p-3 h-100">
              <div class="fw-bold mb-2">${esc(heading)}</div>
              ${bodyHtml}
            </div>
          </div>
        `);
      }
      weekGrid.innerHTML = weekCards.join('');
    }

    if (dayBody) {
      const todayData = dayMap[todayIso];
      const todayEvents = todayData && Array.isArray(todayData.events) ? todayData.events : [];
      if (todayEvents.length === 0) {
        dayBody.innerHTML = '<p class="text-muted-brand mb-0">No events scheduled for today. Check the Week view for upcoming events.</p>';
      } else {
        const evHtml = todayEvents.map((ev) => `
          <div class="p-3 rounded border bg-white d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold">${esc((ev.client_name || ev.customer_name) || ev.reference_code || 'Booking')}</div>
              <div class="small text-muted-brand">${esc(ev.event_time || 'TBD')} &middot; ${esc(ev.event_type || '')}</div>
            </div>
            <span class="badge rounded-pill text-bg-secondary">${esc(ev.status || '')}</span>
          </div>
        `).join('');
        dayBody.innerHTML = `<div class="d-flex flex-column gap-2">${evHtml}</div>`;
      }
    }
  } catch (err) {
    window.MardiUI?.showToast(err.message || 'Unable to load calendar.', 'error');
  }
}

function openCalendarDayDetails(iso) {
  const modalEl = document.getElementById('calDayDetailsModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  const cache = window.__ownerCalendarDayCache || { dayMap: {} };
  const dObj = cache.dayMap[iso] || {};
  const events = Array.isArray(dObj.events) ? dObj.events : [];
  const maxEv = Number(dObj.max_events ?? 3);
  const confCount = Number(dObj.confirmed_count || 0);
  const pendCount = Number(dObj.pending_count || 0);
  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';

  const [y, m, d] = iso.split('-').map(Number);
  const formatted = new Date(y, m - 1, d).toLocaleDateString('en-US', {
    weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
  });

  const titleEl = document.getElementById('calDayDetailsTitle');
  const capEl = document.getElementById('calDayDetailsCapacity');
  const bodyEl = document.getElementById('calDayDetailsBody');
  const overrideBtn = document.getElementById('calDayDetailsOverrideBtn');

  if (titleEl) titleEl.textContent = formatted;
  if (capEl) {
    const pendText = pendCount > 0 ? ` · ${pendCount} pending` : '';
    capEl.textContent = maxEv === 0
      ? `Blocked${dObj.capacity_note ? ` — ${dObj.capacity_note}` : ''}`
      : `${confCount} / ${maxEv} confirmed events${pendText}${dObj.capacity_note ? ` — ${dObj.capacity_note}` : ''}`;
  }
  if (overrideBtn) {
    overrideBtn.setAttribute('data-edit-capacity-date', iso);
    overrideBtn.setAttribute('data-cap-max', String(maxEv));
    overrideBtn.setAttribute('data-cap-note', dObj.capacity_note || '');
  }

  if (bodyEl) {
    if (events.length === 0) {
      bodyEl.innerHTML = '<p class="small text-muted-brand mb-0">No events scheduled for this date.</p>';
    } else {
      const evHtml = events.map((ev) => `
        <a href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(ev.booking_id || ev.id)}"
           class="d-flex justify-content-between align-items-center p-2 rounded border text-decoration-none text-dark bg-white">
          <div>
            <div class="fw-semibold">${esc((ev.client_name || ev.customer_name) || ev.reference_code || 'Booking')}</div>
            <div class="small text-muted-brand">${esc(ev.event_time || 'TBD')} &middot; ${esc(ev.event_type || '')}</div>
          </div>
          <span class="badge rounded-pill text-bg-success">${esc(ev.status || '')}</span>
        </a>
      `).join('');
      bodyEl.innerHTML = `<div class="d-flex flex-column gap-2">${evHtml}</div>`;
    }
  }

  bootstrap.Modal.getOrCreateInstance(modalEl).show();
}
