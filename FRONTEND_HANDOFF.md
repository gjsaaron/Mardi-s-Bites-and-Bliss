# Frontend Integration Handoff — Mardi's Bites and Bliss

## 1. Folder Ownership Boundaries
- **Frontend Owned (Safe to build/edit):** `index.php`, `pages/`, `shared/components/`, `assets/`
- **Backend Owned (DO NOT modify):** `database/`, `modules/`, `api/`, `jobs/`, `uploads/`, `shared/config/`, `shared/helpers/`
- All backend endpoints live under `${BASE_URL}/api/...` (default `BASE_URL` is `/Mardi-s-Bites-and-Bliss`, loaded from `.env` in `shared/config/config.php`).

---

## 2. Standard JSON Envelope & Error Handling
Every JSON endpoint returns:
- **Success (`200` / `201`):** `{ "success": true, "data": <object|array>, "message": "<string>" }`
- **Error (`4xx` / `5xx`):** `{ "success": false, "error": "<clean error message>" }`

```javascript
async function apiFetch(path, options = {}) {
  const res = await fetch(`${window.BASE_URL || '/Mardi-s-Bites-and-Bliss'}${path}`, {
    credentials: 'same-origin', // Required so MBB_ADMIN_SESS cookie is sent on admin routes
    ...options,
  });
  const payload = await res.json();
  if (!res.ok || !payload.success) {
    throw new Error(payload.error || `Request failed (${res.status})`);
  }
  return payload.data;
}
```

---

## 3. Common `fetch()` Patterns

### A. Public JSON POST (e.g., Custom Quote)
```javascript
const quote = await apiFetch('/api/bookings/quote.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    full_name: 'Maria Clara',
    phone: '09171234567',
    email: 'maria@example.com',
    event_type: 'Birthday',
    event_date: '2026-12-20',
    event_location: 'Makati City',
    custom_package_label: 'Custom Grazing Table',
    custom_pax_label: '120 pax',
    special_requests: 'No peanuts',
  }),
});
```

### B. Multipart `FormData` Upload (Booking with Receipt / Receipt Upload / Excel Import)
*Do NOT manually set `Content-Type` when sending `FormData` — the browser sets the multipart boundary automatically.*
```javascript
const fd = new FormData();
fd.append('reference_code', 'MBB-2026-0001');
fd.append('contact', '09171234567');
fd.append('payment_stage', 'Down_Payment');
fd.append('amount_claimed', '3000');
fd.append('reference_number', 'GCASH-123456');
fd.append('receipt_file', fileInput.files[0]);

const proof = await apiFetch('/api/bookings/upload_receipt.php', {
  method: 'POST',
  body: fd,
});
```

### C. Admin Session Login & Protected Requests
- **Seeded Admin Credentials:** `admin@mardisbites.com` / `Admin@2026`
- Always pass `credentials: 'same-origin'` on `/api/auth/*`, `/api/dashboard/*`, `/api/bookings/*` (admin routes), `/api/customers/*`, `/api/inventory/*`, `/api/finance/*`, `/api/import/*`, and `/api/system/replication.php`.
- Receipt images are served securely as binary image streams at:
  `GET ${BASE_URL}/api/bookings/receipt_image.php?proof_id=<id>` (use directly in `<img src="...">` when logged in as Admin).
- CSV exports download directly via browser navigation or `<a href="${BASE_URL}/api/finance/export_csv.php?report_type=cashflow&date_from=2026-01-01&date_to=2026-12-31">`.

---

## 4. Quick PowerShell Smoke Test Reference
```powershell
# 1. Public Catalog
Invoke-RestMethod "http://localhost/Mardi-s-Bites-and-Bliss/api/catalog/packages.php"

# 2. Public HA Health Check
Invoke-RestMethod "http://localhost/Mardi-s-Bites-and-Bliss/api/system/health.php"

# 3. Admin Login + Session Cookie Reuse
$body = @{ email = "admin@mardisbites.com"; password = "Admin@2026" } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "http://localhost/Mardi-s-Bites-and-Bliss/api/auth/login.php" `
  -ContentType "application/json" -Body $body -SessionVariable adminSess

# 4. Admin Dashboard Summary (using $adminSess)
Invoke-RestMethod "http://localhost/Mardi-s-Bites-and-Bliss/api/dashboard/summary.php" -WebSession $adminSess
```
