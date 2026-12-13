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
  let bar = document.getElementById('mbbGlobalLoaderBar');
  let pill = document.getElementById('mbbGlobalLoaderPill');

  if (!bar) {
    bar = document.createElement('div');
    bar.id = 'mbbGlobalLoaderBar';
    bar.className = 'mbb-loader-bar';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
  }

  if (!pill) {
    pill = document.createElement('div');
    pill.id = 'mbbGlobalLoaderPill';
    pill.className = 'mbb-loader-pill';
    pill.setAttribute('role', 'status');
    pill.setAttribute('aria-live', 'polite');
    pill.innerHTML = '<span class="spinner-border" aria-hidden="true"></span><span>Loading...</span>';
    document.body.appendChild(pill);
  }

  bar.classList.toggle('is-active', isLoading);
  pill.classList.toggle('is-active', isLoading);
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
      throw new Error(`Request failed (${res.status})`);
    }

    if (!res.ok || !payload || !payload.success) {
      throw new Error((payload && payload.error) || `Request failed (${res.status})`);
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

  // Load topbar unread notifications
  const badgeEl = document.getElementById('ownerNotifBadge');
  const menuEl = document.getElementById('ownerNotifMenu');
  if (badgeEl && menuEl) {
    try {
      const notifData = await apiFetch('/api/notifications/list.php?unread_only=1&limit=5&offset=0');
      const unreadCount = Number(notifData.unread_count || 0);
      if (unreadCount > 0) {
        badgeEl.textContent = String(unreadCount);
        badgeEl.classList.remove('d-none');
      } else {
        badgeEl.classList.add('d-none');
      }

      const rows = Array.isArray(notifData.rows) ? notifData.rows : [];
      if (rows.length === 0) {
        menuEl.innerHTML = '<li><h6 class="dropdown-header">Reminders &amp; Alerts</h6></li><li><span class="dropdown-item-text small text-muted-brand">No unread alerts.</span></li>';
      } else {
        const itemsHtml = rows.map((row) => {
          const msg = window.MardiHelpers.escapeHtml(row.message || row.title || row.notification_type || 'Notification');
          const target = String(row.notification_type || '').includes('Stock')
            ? window.MardiHelpers.baseUrl('/pages/owner/inventory.php')
            : window.MardiHelpers.baseUrl('/pages/owner/dashboard.php');
          return `<li><a class="dropdown-item py-2 text-wrap small" href="${target}">${msg}</a></li>`;
        }).join('');
        menuEl.innerHTML = `<li><h6 class="dropdown-header">Reminders &amp; Alerts</h6></li>${itemsHtml}`;
      }
    } catch (_) {
      menuEl.innerHTML = '<li><h6 class="dropdown-header">Reminders &amp; Alerts</h6></li><li><span class="dropdown-item-text small text-muted-brand">Unable to load alerts.</span></li>';
    }
  }
});
