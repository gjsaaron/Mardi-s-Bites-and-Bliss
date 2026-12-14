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

<div class="row g-4">
    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100" aria-labelledby="settings-profile-heading">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h2 id="settings-profile-heading" class="h4 mb-0">Business Profile</h2>
                <span class="badge rounded-pill text-bg-light border text-dark">Configured Default</span>
            </div>
            <dl class="row small mb-0 g-2">
                <dt class="col-sm-4 text-muted-brand">Business Name</dt>
                <dd class="col-sm-8 mb-1 fw-semibold"><?= e(APP_NAME) ?></dd>
                <dt class="col-sm-4 text-muted-brand">Tagline</dt>
                <dd class="col-sm-8 mb-1"><?= e(APP_TAGLINE) ?></dd>
                <dt class="col-sm-4 text-muted-brand">Contact Mobile</dt>
                <dd class="col-sm-8 mb-1">+63 917 555 0148</dd>
                <dt class="col-sm-4 text-muted-brand">Contact Email</dt>
                <dd class="col-sm-8 mb-1">hello@mardisbites.ph</dd>
                <dt class="col-sm-4 text-muted-brand">GCash / Maya</dt>
                <dd class="col-sm-8 mb-0">0917 555 0148</dd>
            </dl>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100" aria-labelledby="settings-rules-heading">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h2 id="settings-rules-heading" class="h4 mb-0">Configured Platform Rules</h2>
                <span class="badge rounded-pill text-bg-light border text-dark">Read-Only</span>
            </div>
            <dl class="row small mb-3 g-2">
                <dt class="col-sm-5 text-muted-brand">Down Payment Rate</dt>
                <dd class="col-sm-7 mb-1 fw-semibold"><?= e((string) ((int) round(DOWN_PAYMENT_RATE * 100))) ?>% of Total Price</dd>
                <dt class="col-sm-5 text-muted-brand">Prep Lead Notice</dt>
                <dd class="col-sm-7 mb-1">3 days minimum advance notice (+4 calendar days in Asia/Manila)</dd>
                <dt class="col-sm-5 text-muted-brand">Stock Alert Window</dt>
                <dd class="col-sm-7 mb-1">3&ndash;7 days ahead before event date</dd>
                <dt class="col-sm-5 text-muted-brand">Default Daily Capacity</dt>
                <dd class="col-sm-7 mb-0">3 confirmed events per day</dd>
            </dl>
            <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/calendar.php">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <span>Manage Per-Date Capacity Overrides</span>
            </a>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4" aria-labelledby="settings-health-heading">
            <h2 id="settings-health-heading" class="h4 mb-2">System &amp; Database Node Health</h2>
            <div id="settingsDbHealth" class="small text-muted-brand">Checking PostgreSQL node status...</div>
        </section>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
