<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once MODULES_PATH . '/settings/SettingsService.php';

$pageTitle = 'Settings';
$ownerPageHeading = 'Settings';
$currentPage = 'settings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

$settings = SettingsService::getSettings(true);

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<form id="ownerSettingsForm" class="row g-4" novalidate>
    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100" aria-labelledby="settings-profile-heading">
            <h2 id="settings-profile-heading" class="h4 mb-3">Business Profile</h2>
            <div class="d-flex flex-column gap-3">
                <div>
                    <label for="setBizName" class="form-label">Business Name</label>
                    <input type="text" id="setBizName" class="form-control" maxlength="160" value="<?= e((string) $settings['business_name']) ?>" required>
                </div>
                <div>
                    <label for="setBizTagline" class="form-label">Tagline</label>
                    <input type="text" id="setBizTagline" class="form-control" maxlength="255" value="<?= e((string) $settings['tagline']) ?>">
                </div>
                <div>
                    <label for="setBizPhone" class="form-label">Contact Mobile</label>
                    <input type="tel" id="setBizPhone" class="form-control" maxlength="40" value="<?= e((string) $settings['contact_mobile']) ?>" required>
                </div>
                <div>
                    <label for="setBizEmail" class="form-label">Contact Email</label>
                    <input type="email" id="setBizEmail" class="form-control" maxlength="160" value="<?= e((string) $settings['contact_email']) ?>" required>
                </div>
                <div>
                    <label for="setGcash" class="form-label">GCash / Maya Payment Number</label>
                    <input type="text" id="setGcash" class="form-control" maxlength="60" value="<?= e((string) $settings['payment_number']) ?>" required>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100" aria-labelledby="settings-rules-heading">
            <h2 id="settings-rules-heading" class="h4 mb-3">Platform Operations &amp; Booking Rules</h2>
            <div class="d-flex flex-column gap-3">
                <div>
                    <label for="setDownPayment" class="form-label">Down Payment Percentage (%)</label>
                    <input type="number" id="setDownPayment" class="form-control" min="10" max="100" step="1" value="<?= e((string) $settings['down_payment_percent']) ?>" required>
                    <div class="form-text">Stored as decimal rate (e.g. 50% &rarr; 0.50) across booking &amp; tracker calculators.</div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label for="setPrepDays" class="form-label">Prep Lead Notice (Days)</label>
                        <input type="number" id="setPrepDays" class="form-control" min="0" max="30" step="1" value="<?= e((string) $settings['prep_lead_days']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label for="setDefaultCap" class="form-label">Default Daily Capacity</label>
                        <input type="number" id="setDefaultCap" class="form-control" min="1" max="20" step="1" value="<?= e((string) $settings['default_daily_capacity']) ?>" required>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label for="setStockMinDays" class="form-label">Stock Alert Min (Days)</label>
                        <input type="number" id="setStockMinDays" class="form-control" min="1" max="14" step="1" value="<?= e((string) $settings['stock_alert_min_days']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label for="setStockMaxDays" class="form-label">Stock Alert Max (Days)</label>
                        <input type="number" id="setStockMaxDays" class="form-control" min="1" max="30" step="1" value="<?= e((string) $settings['stock_alert_max_days']) ?>" required>
                    </div>
                </div>
                <div class="pt-1">
                    <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/calendar.php">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        <span>Manage Per-Date Capacity Overrides</span>
                    </a>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4" aria-labelledby="settings-channels-heading">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 id="settings-channels-heading" class="h4 mb-1">Payment Channels &amp; QR Codes</h2>
                    <p class="small text-muted-brand mb-0">Customers see these channels and QR codes on the Track Booking payment section.</p>
                </div>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" id="addPaymentChannelBtn">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add Channel</span>
                </button>
            </div>
            <div id="settingsPaymentChannelsList" class="d-flex flex-column gap-3"></div>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4" aria-labelledby="settings-health-heading">
            <h2 id="settings-health-heading" class="h4 mb-2">System &amp; Database Node Health</h2>
            <div id="settingsDbHealth" class="small text-muted-brand">Checking PostgreSQL node status...</div>
        </section>
    </div>

    <div class="col-12 d-flex flex-wrap align-items-center gap-3">
        <button type="submit" class="btn btn-brand" id="saveSettingsBtn">
            <i class="bi bi-check2-circle" aria-hidden="true"></i>
            <span>Save Settings</span>
        </button>
        <span class="small text-muted-brand" id="settingsUpdatedAt"></span>
    </div>
</form>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
