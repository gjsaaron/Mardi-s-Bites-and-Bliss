// Global client-side scripts and API helpers for Mardi's Bites and Bliss

/**
 * Standard fetch wrapper matching frontend_handoff.md.
 * Automatically prefixes window.BASE_URL, sends same-origin session cookies,
 * and unwraps the { success, data, message | error } JSON envelope.
 *
 * @param {string} path
 * @param {RequestInit} [options]
 * @returns {Promise<any>}
 */
let mbbActiveRequests = 0;

function setBackgroundLoading(isLoading) {
  if (!document.body) return;
  let overlay = document.getElementById('mbbGlobalLoaderOverlay');

  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'mbbGlobalLoaderOverlay';
    overlay.className = 'mbb-loader-overlay';
    overlay.setAttribute('role', 'status');
    overlay.setAttribute('aria-live', 'polite');
    overlay.innerHTML = `
      <div class="mbb-loader-card">
        <div class="mbb-loader-spinner" aria-hidden="true"></div>
        <div class="mbb-loader-title">Please wait</div>
        <div class="mbb-loader-sub">Loading your request...</div>
      </div>
    `;
    document.body.appendChild(overlay);
  }

  overlay.classList.toggle('is-active', isLoading);
}

async function apiFetch(path, options = {}) {
  const baseUrl = window.BASE_URL || '/Mardi-s-Bites-and-Bliss';
  mbbActiveRequests += 1;
  setBackgroundLoading(true);

  try {
    const res = await fetch(`${baseUrl}${path}`, {
      credentials: 'same-origin',
      ...options,
    });

    let payload = null;
    try {
      payload = await res.json();
    } catch (err) {
      const parseErr = new Error(`Request failed (${res.status})`);
      parseErr.status = res.status;
      if (res.status === 401 && document.querySelector('.owner-shell') && !String(path).includes('/api/auth/login.php')) {
        window.location.href = `${baseUrl}/pages/owner/login.php`;
      }
      throw parseErr;
    }

    if (!res.ok || !payload || !payload.success) {
      const apiErr = new Error((payload && payload.error) || `Request failed (${res.status})`);
      apiErr.status = res.status;
      if (res.status === 401 && document.querySelector('.owner-shell') && !String(path).includes('/api/auth/login.php')) {
        window.location.href = `${baseUrl}/pages/owner/login.php`;
      }
      throw apiErr;
    }
    return payload.data;
  } finally {
    mbbActiveRequests = Math.max(0, mbbActiveRequests - 1);
    if (mbbActiveRequests === 0) {
      setBackgroundLoading(false);
    }
  }
}

window.apiFetch = apiFetch;

window.MardiHelpers = {
  escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
  },
  formatPeso(amount) {
    const num = Number(amount || 0);
    return '₱' + num.toLocaleString('en-PH', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  },
  baseUrl(path = '') {
    return `${window.BASE_URL || '/Mardi-s-Bites-and-Bliss'}${path}`;
  },
};

document.addEventListener('DOMContentLoaded', async () => {
  initOwnerFilterPopups();
  const ownerShell = document.querySelector('.owner-shell');
  if (!ownerShell) return;

  // Bind logout links
  document.querySelectorAll('[data-owner-logout]').forEach((link) => {
    link.addEventListener('click', async (e) => {
      e.preventDefault();
      try {
        await apiFetch('/api/auth/logout.php', { method: 'POST' });
      } catch (_) {
        // Proceed to login even if session already expired
      }
      window.location.href = window.MardiHelpers.baseUrl('/pages/owner/login.php');
    });
  });

  // Verify admin session
  try {
    const me = await apiFetch('/api/auth/me.php');
    const nameEl = document.getElementById('ownerAdminName');
    if (nameEl && me && me.admin && me.admin.name) {
      nameEl.textContent = me.admin.name;
    }
  } catch (_) {
    window.location.href = window.MardiHelpers.baseUrl('/pages/owner/login.php');
    return;
  }

  // Load topbar unread notifications (P1-1 / FR-18)
  const badgeEl = document.getElementById('ownerNotifBadge');
  const menuEl = document.getElementById('ownerNotifMenu');
  if (badgeEl && menuEl) {
    async function loadOwnerNotifications() {
      try {
        const notifData = await apiFetch('/api/notifications/list.php?unread_only=1&limit=15&offset=0');
        const unreadCount = Number(notifData.unread_count || 0);
        if (unreadCount > 0) {
          badgeEl.textContent = String(unreadCount);
          badgeEl.classList.remove('d-none');
        } else {
          badgeEl.classList.add('d-none');
        }

        const rows = Array.isArray(notifData.rows) ? notifData.rows : [];
        const esc = window.MardiHelpers.escapeHtml;
        const headerHtml = `
          <li class="owner-notif-header">
            <span>Reminders &amp; Alerts</span>
            ${unreadCount > 0 ? '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-olive fw-semibold" id="ownerNotifMarkAllBtn">Mark all read</button>' : ''}
          </li>
        `;

        if (rows.length === 0) {
          menuEl.innerHTML = `${headerHtml}<li class="p-3 text-center small text-muted-brand">No unread alerts.</li>`;
        } else {
          const itemsHtml = rows.map((row) => {
            const isStock = String(row.notification_type || '').includes('Stock')
              || String(row.notification_type || '').includes('Shortage');
            let target = isStock
              ? window.MardiHelpers.baseUrl('/pages/owner/inventory.php')
              : window.MardiHelpers.baseUrl('/pages/owner/dashboard.php');
            if (!isStock && row.related_booking_id) {
              target = window.MardiHelpers.baseUrl(`/pages/owner/booking-details.php?booking_id=${encodeURIComponent(row.related_booking_id)}`);
            }
            const iconCls = isStock ? 'owner-notif-icon--stock' : 'owner-notif-icon--booking';
            const iconGlyph = isStock ? 'bi-exclamation-triangle' : 'bi-calendar-event';
            return `
              <li>
                <a class="owner-notif-item"
                   href="${target}"
                   data-notif-id="${Number(row.id)}">
                  <span class="owner-notif-icon ${iconCls}" aria-hidden="true"><i class="bi ${iconGlyph}"></i></span>
                  <span class="flex-grow-1 small">
                    <span class="fw-semibold d-block">${esc(row.title || 'Notification')}</span>
                    <span class="text-muted-brand d-block">${esc(row.message || row.notification_type || 'Notification')}</span>
                  </span>
                </a>
              </li>
            `;
          }).join('');
          menuEl.innerHTML = `${headerHtml}${itemsHtml}`;
        }
      } catch (_) {
        menuEl.innerHTML = '<li class="owner-notif-header"><span>Reminders &amp; Alerts</span></li><li class="p-3 small text-muted-brand">Unable to load alerts.</li>';
      }
    }

    menuEl.addEventListener('click', async (e) => {
      const markAllBtn = e.target.closest('#ownerNotifMarkAllBtn');
      if (markAllBtn) {
        e.preventDefault();
        e.stopPropagation();
        markAllBtn.disabled = true;
        try {
          await apiFetch('/api/notifications/mark_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mark_all: true }),
          });
          await loadOwnerNotifications();
          window.MardiUI?.showToast('All notifications marked as read.', 'success');
        } catch (err) {
          window.MardiUI?.showToast(err.message || 'Unable to mark notifications read.', 'error');
        } finally {
          markAllBtn.disabled = false;
        }
        return;
      }

      const notifLink = e.target.closest('a[data-notif-id]');
      if (notifLink) {
        e.preventDefault();
        const notifId = parseInt(notifLink.getAttribute('data-notif-id') || '0', 10);
        const targetHref = notifLink.getAttribute('href') || window.MardiHelpers.baseUrl('/pages/owner/dashboard.php');
        if (notifId > 0) {
          try {
            await apiFetch('/api/notifications/mark_read.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ notification_id: notifId }),
            });
          } catch (_) {
            // Navigate even if mark_read fails silently
          }
        }
        window.location.href = targetHref;
      }
    });

    await loadOwnerNotifications();
  }
});

window.MardiMobilePager = {
  isMobile() {
    return window.matchMedia('(max-width: 767.98px)').matches;
  },
  apply(container, itemSelector, pagerId, perPage = 5) {
    if (!container) return;
    const items = Array.from(container.querySelectorAll(itemSelector));
    let pagerEl = document.getElementById(pagerId);

    if (items.length <= perPage) {
      items.forEach((el) => el.classList.remove('d-none'));
      if (pagerEl) pagerEl.classList.add('d-none');
      return;
    }

    if (!pagerEl) {
      pagerEl = document.createElement('div');
      pagerEl.id = pagerId;
      pagerEl.className = 'd-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 owner-mobile-pager';
      const anchor = container.closest('.brand-table-wrap') || container;
      anchor.insertAdjacentElement('afterend', pagerEl);
    }

    const total = items.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    let page = Number(container.dataset.mobilePage || '0');
    if (page >= totalPages) page = totalPages - 1;
    if (page < 0) page = 0;
    container.dataset.mobilePage = String(page);

    const start = page * perPage;
    const end = Math.min(start + perPage, total);

    items.forEach((el, idx) => {
      el.classList.toggle('d-none', idx < start || idx >= end);
    });

    pagerEl.classList.remove('d-none');
    pagerEl.innerHTML = `
      <span class="small text-muted-brand">Showing ${start + 1}–${end} of ${total}</span>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-brand-outline btn-sm" data-mp-prev ${page <= 0 ? 'disabled' : ''}>Previous</button>
        <button type="button" class="btn btn-brand-outline btn-sm" data-mp-next ${page >= totalPages - 1 ? 'disabled' : ''}>Next</button>
      </div>
    `;

    pagerEl.querySelector('[data-mp-prev]')?.addEventListener('click', () => {
      container.dataset.mobilePage = String(Math.max(0, page - 1));
      this.apply(container, itemSelector, pagerId, perPage);
    });
    pagerEl.querySelector('[data-mp-next]')?.addEventListener('click', () => {
      container.dataset.mobilePage = String(Math.min(totalPages - 1, page + 1));
      this.apply(container, itemSelector, pagerId, perPage);
    });
  },
};

function initOwnerFilterPopups() {
  const openBtns = document.querySelectorAll('[data-filter-popup-open]');
  if (openBtns.length === 0) return;

  function updateBadge(panel) {
    if (!panel || !panel.id) return;
    const trigger = document.querySelector(`[data-filter-popup-open="${panel.id}"]`);
    const badge = trigger?.querySelector('[data-filter-count]');
    if (!badge) return;
    let activeCount = 0;
    panel.querySelectorAll('input, select').forEach((el) => {
      if (el.type === 'checkbox' || el.type === 'radio') {
        if (el.checked) activeCount += 1;
      } else if (el.tagName === 'SELECT') {
        if (el.value && el.value !== 'all' && el.value !== '0') activeCount += 1;
      } else if (el.value && el.value.trim() !== '') {
        activeCount += 1;
      }
    });
    if (activeCount > 0) {
      badge.textContent = String(activeCount);
      badge.classList.remove('d-none');
    } else {
      badge.classList.add('d-none');
    }
  }

  openBtns.forEach((btn) => {
    const targetId = btn.getAttribute('data-filter-popup-open');
    const panel = targetId ? document.getElementById(targetId) : null;
    if (!panel) return;

    btn.addEventListener('click', () => {
      panel.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    });

    panel.querySelectorAll('[data-filter-popup-close]').forEach((closeBtn) => {
      closeBtn.addEventListener('click', () => {
        panel.classList.remove('is-open');
        document.body.style.overflow = '';
        updateBadge(panel);
      });
    });

    panel.addEventListener('click', (e) => {
      if (e.target === panel) {
        panel.classList.remove('is-open');
        document.body.style.overflow = '';
        updateBadge(panel);
      }
    });

    panel.querySelectorAll('input, select').forEach((el) => {
      el.addEventListener('change', () => updateBadge(panel));
      el.addEventListener('input', () => updateBadge(panel));
    });
    updateBadge(panel);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.owner-filter-panel.is-open').forEach((panel) => {
      panel.classList.remove('is-open');
      document.body.style.overflow = '';
      updateBadge(panel);
    });
  });
}

/* Package Details: click any of the 3 bottom thumbnails to swap it into the hero photo */
document.addEventListener('DOMContentLoaded', () => {
  const heroWrap = document.getElementById('packageHeroPhotoWrap');
  const thumbsRow = document.getElementById('packageThumbsRow');
  if (!heroWrap || !thumbsRow) return;

  function swapWithHero(thumbWrap) {
    const heroImg = heroWrap.querySelector('img');
    const thumbImg = thumbWrap.querySelector('img');
    if (!heroImg || !thumbImg) return;
    const prevHeroSrc = heroImg.getAttribute('src');
    const prevHeroAlt = heroImg.getAttribute('alt') || '';
    heroImg.setAttribute('src', thumbImg.getAttribute('src') || prevHeroSrc || '');
    heroImg.setAttribute('alt', thumbImg.getAttribute('alt') || prevHeroAlt);
    thumbImg.setAttribute('src', prevHeroSrc || '');
    thumbImg.setAttribute('alt', prevHeroAlt);
  }

  thumbsRow.addEventListener('click', (e) => {
    const thumbWrap = e.target.closest('.package-thumb-photo');
    if (thumbWrap) swapWithHero(thumbWrap);
  });

  thumbsRow.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const thumbWrap = e.target.closest('.package-thumb-photo');
    if (thumbWrap) {
      e.preventDefault();
      swapWithHero(thumbWrap);
    }
  });
});
