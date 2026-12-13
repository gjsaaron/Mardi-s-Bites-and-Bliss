<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}

$pageTitle = 'Settings';
$ownerPageHeading = 'Settings';
$currentPage = 'settings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<form id="ownerSettingsForm" class="row g-4" novalidate>
    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100">
            <h2 class="h4 mb-3">Business Profile</h2>
            <div class="d-flex flex-column gap-3">
                <div>
                    <label for="setBizName" class="form-label">Business Name</label>
                    <input type="text" id="setBizName" class="form-control" maxlength="160" value="<?= e(APP_NAME) ?>" required>
                </div>
                <div>
                    <label for="setBizPhone" class="form-label">Contact Mobile</label>
                    <input type="tel" id="setBizPhone" class="form-control" maxlength="40" value="+63 917 555 0148" required>
                </div>
                <div>
                    <label for="setBizEmail" class="form-label">Contact Email</label>
                    <input type="email" id="setBizEmail" class="form-control" maxlength="160" value="hello@mardisbites.ph" required>
                </div>
                <div>
                    <label for="setGcash" class="form-label">GCash / Maya Number</label>
                    <input type="text" id="setGcash" class="form-control" maxlength="80" value="0917 555 0148" required>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100">
            <h2 class="h4 mb-3">Operations &amp; Booking Rules</h2>
            <div class="d-flex flex-column gap-3">
                <div>
                    <label for="setDownPayment" class="form-label">Down Payment Percentage (%)</label>
                    <input type="number" id="setDownPayment" class="form-control" value="50" min="10" max="100" required>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label for="setPrepDays" class="form-label">Prep Lead Days</label>
                        <input type="number" id="setPrepDays" class="form-control" value="3" min="1" max="14" required>
                    </div>
                    <div class="col-6">
                        <label for="setReminderDays" class="form-label">Reminder Lead Days</label>
                        <input type="number" id="setReminderDays" class="form-control" value="2" min="1" max="14" required>
                    </div>
                </div>
                <div>
                    <label for="setDefaultCapacity" class="form-label">Default Daily Event Capacity</label>
                    <input type="number" id="setDefaultCapacity" class="form-control" value="3" min="1" max="20" required>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h4 mb-1">Payment Channels &amp; QR Codes</h2>
                    <p class="small text-muted-brand mb-0">Manage bank/e-wallet accounts and upload QR code images shown to customers on Booking and Track pages.</p>
                </div>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" id="addPaymentChannelBtn">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add Channel</span>
                </button>
            </div>
            <div id="settingsPaymentChannelsList" class="d-flex flex-column gap-3">
                <p class="small text-muted-brand mb-0">Loading payment channels...</p>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4">
            <h2 class="h4 mb-2">System &amp; Database Node Health</h2>
            <div id="settingsDbHealth" class="small text-muted-brand">Checking PostgreSQL node status...</div>
        </section>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-brand" id="saveSettingsBtn">
            <i class="bi bi-check2-circle" aria-hidden="true"></i>
            <span>Save Settings</span>
        </button>
    </div>
</form>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
