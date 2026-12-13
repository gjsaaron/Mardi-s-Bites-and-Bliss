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

  // Load topbar unread notifications + live low-stock alerts
  const badgeEl = document.getElementById('ownerNotifBadge');
  const menuEl = document.getElementById('ownerNotifMenu');
  if (badgeEl && menuEl) {
    const esc = window.MardiHelpers.escapeHtml;

    async function refreshNotifications() {
      try {
        const [notifData, lowStockData] = await Promise.all([
          apiFetch('/api/notifications/list.php?unread_only=1&limit=15&offset=0'),
          apiFetch('/api/inventory/list.php?low_stock_only=1&limit=10&offset=0').catch(() => ({ rows: [] })),
        ]);

        const rows = Array.isArray(notifData.rows) ? notifData.rows : [];
        const lowItems = Array.isArray(lowStockData.rows) ? lowStockData.rows : [];
        const existingItemIds = new Set(rows.map((r) => String(r.related_inventory_item_id || '')));

        const syntheticLow = lowItems
          .filter((it) => !existingItemIds.has(String(it.id)))
          .map((it) => ({
            id: 0,
            notification_type: 'Low_Stock_Restock',
            title: `Low Stock: ${it.item_name}`,
            message: `${Number(it.current_stock || 0)} ${it.unit_of_measure || ''} left (reorder at ${Number(it.reorder_threshold || 0)})`,
            related_booking_id: null,
          }));

        const allAlerts = [...syntheticLow, ...rows];
        const totalBadge = Number(notifData.unread_count || 0) + syntheticLow.length;

        if (totalBadge > 0) {
          badgeEl.textContent = String(totalBadge);
          badgeEl.classList.remove('d-none');
        } else {
          badgeEl.classList.add('d-none');
        }

        const headerHtml = `
          <li class="owner-notif-header">
            <span>Reminders &amp; Alerts</span>
            ${rows.length > 0 ? '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-olive fw-semibold" id="markAllNotifsReadBtn">Mark all read</button>' : ''}
          </li>
        `;

        if (allAlerts.length === 0) {
          menuEl.innerHTML = `${headerHtml}<li class="p-3 text-center small text-muted-brand">No unread alerts.</li>`;
        } else {
          const itemsHtml = allAlerts.map((row) => {
            const isStock = String(row.notification_type || '').includes('Stock') || String(row.notification_type || '').includes('Shortage');
            const target = isStock
              ? window.MardiHelpers.baseUrl('/pages/owner/inventory.php')
              : (row.related_booking_id
                  ? window.MardiHelpers.baseUrl(`/pages/owner/booking-details.php?booking_id=${encodeURIComponent(row.related_booking_id)}`)
                  : window.MardiHelpers.baseUrl('/pages/owner/dashboard.php'));
            const iconCls = isStock ? 'owner-notif-icon--stock bi-exclamation-triangle' : 'owner-notif-icon--booking bi-bell';
            return `
              <li>
                <a class="owner-notif-item" href="${target}" data-notif-id="${row.id || 0}">
                  <span class="owner-notif-icon ${iconCls}" aria-hidden="true"><i class="bi ${isStock ? 'bi-exclamation-triangle' : 'bi-calendar-event'}"></i></span>
                  <span class="flex-grow-1 small">
                    <span class="fw-semibold d-block">${esc(row.title || 'Notification')}</span>
                    <span class="text-muted-brand d-block">${esc(row.message || '')}</span>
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
      const markAllBtn = e.target.closest('#markAllNotifsReadBtn');
      if (markAllBtn) {
        e.preventDefault();
        e.stopPropagation();
        try {
          await apiFetch('/api/notifications/mark_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mark_all: true }),
          });
          await refreshNotifications();
        } catch (_) {}
        return;
      }

      const itemLink = e.target.closest('.owner-notif-item');
      if (itemLink) {
        const nid = parseInt(itemLink.getAttribute('data-notif-id') || '0', 10);
        if (nid > 0) {
          e.preventDefault();
          const href = itemLink.getAttribute('href');
          try {
            await apiFetch('/api/notifications/mark_read.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ notification_id: nid }),
            });
          } catch (_) {}
          if (href) window.location.href = href;
        }
      }
    });

    await refreshNotifications();
  }
});

// Global Payment QR modal trigger
document.addEventListener('click', (e) => {
  const qrBtn = e.target.closest('.show-qr-btn');
  if (!qrBtn) return;
  const modalEl = document.getElementById('paymentQrModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;

  const method = qrBtn.getAttribute('data-qr-method') || 'Payment';
  const account = qrBtn.getAttribute('data-qr-account') || '';
  const src = qrBtn.getAttribute('data-qr-src') || '';

  const titleEl = document.getElementById('paymentQrModalLabel');
  const acctEl = document.getElementById('paymentQrAccount');
  const imgEl = document.getElementById('paymentQrImg');
  const fallbackEl = document.getElementById('paymentQrFallback');
  const hintEl = document.getElementById('paymentQrHint');

  if (titleEl) titleEl.textContent = `${method} QR Code`;
  if (acctEl) acctEl.textContent = account;
  if (hintEl && src) hintEl.textContent = src.split('/').pop();

  if (imgEl && fallbackEl) {
    imgEl.classList.add('d-none');
    fallbackEl.classList.remove('d-none');
    imgEl.onload = () => {
      imgEl.classList.remove('d-none');
      fallbackEl.classList.add('d-none');
    };
    imgEl.onerror = () => {
      imgEl.classList.add('d-none');
      fallbackEl.classList.remove('d-none');
    };
    imgEl.src = src;
  }

  bootstrap.Modal.getOrCreateInstance(modalEl).show();
});
