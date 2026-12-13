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

  document.getElementById('calPrevMonth')?.addEventListener('click', () => {
    viewMonth -= 1;
    if (viewMonth < 1) {
      viewMonth = 12;
      viewYear -= 1;
    }
    loadLiveCalendar(viewYear, viewMonth);
  });

  document.getElementById('calNextMonth')?.addEventListener('click', () => {
    viewMonth += 1;
    if (viewMonth > 12) {
      viewMonth = 1;
      viewYear += 1;
    }
    loadLiveCalendar(viewYear, viewMonth);
  });

  document.addEventListener('click', (e) => {
    const editBtn = e.target.closest('[data-cap-date]');
    if (editBtn) {
      const dayModalEl = document.getElementById('calDayDetailsModal');
      if (dayModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getInstance(dayModalEl)?.hide();
      }
      const modalEl = document.getElementById('capacityModal');
      if (!modalEl || typeof bootstrap === 'undefined') return;
      document.getElementById('capDate').value = editBtn.getAttribute('data-cap-date') || '';
      document.getElementById('capMaxEvents').value = editBtn.getAttribute('data-cap-max') ?? '3';
      document.getElementById('capNote').value = editBtn.getAttribute('data-cap-note') || '';
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
      return;
    }

    const dayCell = e.target.closest('.owner-calendar-cell[data-cal-date]');
    if (dayCell && !e.target.closest('a, button')) {
      const iso = dayCell.getAttribute('data-cal-date');
      if (iso) openCalendarDayDetails(iso);
    }
  });

  document.getElementById('capacityForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const calendarDate = document.getElementById('capDate').value;
    const maxEvents = parseInt(document.getElementById('capMaxEvents').value, 10);
    const note = document.getElementById('capNote').value.trim();
    if (!calendarDate || Number.isNaN(maxEvents) || maxEvents < 0) {
      window.MardiUI?.showToast('Please enter a valid date and max events (>= 0).', 'error');
      return;
    }
    try {
      await window.apiFetch('/api/catalog/set_capacity.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ calendar_date: calendarDate, max_events: maxEvents, note }),
      });
      const modalEl = document.getElementById('capacityModal');
      if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      window.MardiUI?.showToast(maxEvents === 0 ? `${calendarDate} blocked.` : `Capacity updated for ${calendarDate}.`, 'success');
      await loadLiveCalendar(viewYear, viewMonth);
    } catch (err) {
      window.MardiUI?.showToast(err.message || 'Failed to update capacity.', 'error');
    }
  });

  loadLiveCalendar(viewYear, viewMonth);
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

let activeCalendarRequestId = 0;

async function loadLiveCalendar(year, month) {
  if (!window.apiFetch) return;
  const requestId = ++activeCalendarRequestId;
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
  if (monthGrid) {
    monthGrid.innerHTML = '<div class="owner-calendar-cell" style="grid-column: 1 / -1;"><p class="small text-muted-brand mb-0">Loading month...</p></div>';
  }

  const esc = window.MardiHelpers ? window.MardiHelpers.escapeHtml : (v) => String(v || '');
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  const todayIso = toLocalIso(new Date());

  try {
    const data = await window.apiFetch(`/api/bookings/calendar.php?year=${year}&month=${month}`);
    if (requestId !== activeCalendarRequestId) return;
    const days = Array.isArray(data.days) ? data.days : [];

    // Build lookup maps for events and -3d prep milestones
    const dayMap = {};
    const prepByDate = {};
    const conflicts = [];

    days.forEach((d) => {
      dayMap[d.date] = d;
      const events = Array.isArray(d.events) ? d.events : [];
      const maxEv = Number(d.max_events ?? 3);
      const confCount = Number(d.confirmed_count || 0);
      if (maxEv === 0 || confCount >= maxEv) {
        conflicts.push({
          date: d.date,
          message: maxEv === 0 ? (d.capacity_note || 'Blocked date') : `${confCount}/${maxEv} confirmed events (full capacity)`,
        });
      }
      events.forEach((ev) => {
        if (!['Cancelled', 'Rejected'].includes(String(ev.status || ''))) {
          const prepIso = addDaysIso(d.date, -3);
          if (!prepByDate[prepIso]) prepByDate[prepIso] = [];
          prepByDate[prepIso].push({ ...ev, event_date: d.date });
        }
      });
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
      window.__ownerCalendarDayCache = { dayMap, prepByDate };
      const firstDayIndex = new Date(year, month - 1, 1).getDay();
      const leadingSpacers = Array.from({ length: firstDayIndex }, () =>
        '<div class="owner-calendar-cell d-flex bg-transparent border-0 opacity-25" aria-hidden="true"></div>'
      ).join('');
      monthGrid.innerHTML = leadingSpacers + days.map((d) => {
        const dayNum = parseInt(String(d.date || '').split('-')[2] || '0', 10);
        const isToday = d.date === todayIso;
        const events = Array.isArray(d.events) ? d.events : [];
        const preps = prepByDate[d.date] || [];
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

        const prepPills = preps.map((pr) => {
          const bid = pr.booking_id || pr.id || '';
          const label = (pr.client_name || pr.customer_name) || pr.reference_code || 'Event';
          return `
            <a class="cal-pill cal-pill--prep"
               href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(bid)}"
               title="Prep starts for ${esc(pr.event_date)}">
              Prep: ${esc(label)}
            </a>
          `;
        }).join('');

        const slotLabel = maxEv === 0
          ? 'Blocked'
          : (pendCount > 0 ? `${confCount}/${maxEv} conf · ${pendCount} pend` : `${confCount}/${maxEv} booked`);
        const mobileDots = [
          ...events.slice(0, 3).map(() => '<span class="cal-mobile-dot cal-mobile-dot--event" title="Event"></span>'),
          ...preps.slice(0, 2).map(() => '<span class="cal-mobile-dot cal-mobile-dot--prep" title="Prep"></span>'),
          ...(isFullOrBlocked ? ['<span class="cal-mobile-dot cal-mobile-dot--conflict" title="Full or Blocked"></span>'] : []),
        ].join('');

        return `
          <div class="owner-calendar-cell ${isToday ? 'is-today' : ''} ${isFullOrBlocked ? 'has-conflict' : ''}"
               data-cal-date="${esc(d.date)}"
               role="button"
               tabindex="0"
               aria-label="${esc(d.date)}: ${events.length} events, ${preps.length} prep tasks">
            <div class="d-flex justify-content-between align-items-center w-100 small fw-bold">
              <span class="mx-auto mx-md-0">${dayNum}</span>
              <button type="button"
                      class="btn btn-link btn-sm p-0 text-decoration-none text-muted-brand fw-normal cal-slot-btn"
                      style="font-size:0.7rem;"
                      data-cap-date="${esc(d.date)}"
                      data-cap-max="${maxEv}"
                      data-cap-note="${esc(d.capacity_note || '')}"
                      title="Override capacity or block date">
                ${isToday ? '<span class="badge rounded-pill text-bg-success">Today</span>' : esc(slotLabel)}
              </button>
            </div>
            <div class="cal-mobile-dots">${mobileDots}</div>
            ${eventPills}
            ${prepPills}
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
        const preps = prepByDate[iso] || [];
        const [y, m, d] = iso.split('-').map(Number);
        const heading = new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });

        let bodyHtml = '<p class="small text-muted-brand mb-0">No events or prep scheduled.</p>';
        if (evs.length > 0 || preps.length > 0) {
          const evLinks = evs.map((ev) => `
            <a class="cal-pill cal-pill--event p-2"
               href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(ev.booking_id || ev.id)}">
              Event: ${esc((ev.client_name || ev.customer_name) || ev.reference_code || 'Booking')} (${esc(ev.event_time || 'TBD')})
            </a>
          `).join('');
          const prepLinks = preps.map((pr) => `
            <a class="cal-pill cal-pill--prep p-2"
               href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(pr.booking_id || pr.id)}">
              Prep Starts: ${esc((pr.client_name || pr.customer_name) || pr.reference_code || 'Event')}
            </a>
          `).join('');
          bodyHtml = `<div class="d-flex flex-column gap-2">${evLinks}${prepLinks}</div>`;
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
      const todayPreps = prepByDate[todayIso] || [];
      if (todayEvents.length === 0 && todayPreps.length === 0) {
        dayBody.innerHTML = '<p class="text-muted-brand mb-0">No events or prep start milestones scheduled for today. Check the Week view for upcoming events.</p>';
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
        const prepHtml = todayPreps.map((pr) => `
          <div class="p-3 rounded border bg-white">
            <strong>Prep Starts Today:</strong> ${esc((pr.client_name || pr.customer_name) || pr.reference_code || 'Event')} (Event on ${esc(pr.event_date)})
          </div>
        `).join('');
        dayBody.innerHTML = `<div class="d-flex flex-column gap-2">${evHtml}${prepHtml}</div>`;
      }
    }
  } catch (err) {
    window.MardiUI?.showToast(err.message || 'Unable to load calendar.', 'error');
  }
}

function openCalendarDayDetails(iso) {
  const modalEl = document.getElementById('calDayDetailsModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  const cache = window.__ownerCalendarDayCache || { dayMap: {}, prepByDate: {} };
  const dObj = cache.dayMap[iso] || {};
  const events = Array.isArray(dObj.events) ? dObj.events : [];
  const preps = cache.prepByDate[iso] || [];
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
    overrideBtn.setAttribute('data-cap-date', iso);
    overrideBtn.setAttribute('data-cap-max', String(maxEv));
    overrideBtn.setAttribute('data-cap-note', dObj.capacity_note || '');
  }

  if (bodyEl) {
    if (events.length === 0 && preps.length === 0) {
      bodyEl.innerHTML = '<p class="small text-muted-brand mb-0">No events or prep milestones scheduled for this date.</p>';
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
      const prepHtml = preps.map((pr) => `
        <a href="${baseUrl}/pages/owner/booking-details.php?booking_id=${encodeURIComponent(pr.booking_id || pr.id)}"
           class="d-block p-2 rounded border text-decoration-none text-dark" style="background-color: var(--color-warm-beige);">
          <div class="fw-semibold small">Prep Starts (-3d): ${esc((pr.client_name || pr.customer_name) || pr.reference_code || 'Event')}</div>
          <div class="small text-muted-brand">Event on ${esc(pr.event_date)}</div>
        </a>
      `).join('');
      bodyEl.innerHTML = `<div class="d-flex flex-column gap-2">${evHtml}${prepHtml}</div>`;
    }
  }

  bootstrap.Modal.getOrCreateInstance(modalEl).show();
}
