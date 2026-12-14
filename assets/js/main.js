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
        const headerHtml = `
          <li class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <span class="dropdown-header p-0">Reminders &amp; Alerts</span>
            ${unreadCount > 0 ? '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="ownerNotifMarkAllBtn">Mark all read</button>' : ''}
          </li>
        `;

        if (rows.length === 0) {
          menuEl.innerHTML = `${headerHtml}<li><span class="dropdown-item-text small text-muted-brand">No unread alerts.</span></li>`;
        } else {
          const itemsHtml = rows.map((row) => {
            const msg = window.MardiHelpers.escapeHtml(row.message || row.title || row.notification_type || 'Notification');
            const isStock = String(row.notification_type || '').includes('Stock');
            let target = isStock
              ? window.MardiHelpers.baseUrl('/pages/owner/inventory.php')
              : window.MardiHelpers.baseUrl('/pages/owner/dashboard.php');
            if (!isStock && row.related_booking_id) {
              target = window.MardiHelpers.baseUrl(`/pages/owner/booking-details.php?booking_id=${encodeURIComponent(row.related_booking_id)}`);
            }
            return `
              <li>
                <a class="dropdown-item py-2 text-wrap small border-bottom"
                   href="${target}"
                   data-notif-id="${Number(row.id)}">
                  ${msg}
                </a>
              </li>
            `;
          }).join('');
          menuEl.innerHTML = `${headerHtml}${itemsHtml}`;
        }
      } catch (_) {
        menuEl.innerHTML = '<li><h6 class="dropdown-header">Reminders &amp; Alerts</h6></li><li><span class="dropdown-item-text small text-muted-brand">Unable to load alerts.</span></li>';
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
