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
        <section class="owner-section-card p-3 p-md-4 h-100">
            <h2 class="h4 mb-3">Business Profile</h2>
            <dl class="row small mb-0 g-2">
                <dt class="col-sm-5 text-muted-brand">Business Name</dt>
                <dd class="col-sm-7 fw-semibold"><?= e(APP_NAME) ?></dd>
                <dt class="col-sm-5 text-muted-brand">Contact Mobile</dt>
                <dd class="col-sm-7">+63 917 555 0148</dd>
                <dt class="col-sm-5 text-muted-brand">Contact Email</dt>
                <dd class="col-sm-7">hello@mardisbites.ph</dd>
                <dt class="col-sm-5 text-muted-brand">GCash / Maya</dt>
                <dd class="col-sm-7">0917 555 0148</dd>
            </dl>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="owner-section-card p-3 p-md-4 h-100">
            <h2 class="h4 mb-3">Configured Platform Rules</h2>
            <dl class="row small mb-0 g-2">
                <dt class="col-sm-6 text-muted-brand">Required Down Payment</dt>
                <dd class="col-sm-6 fw-semibold"><?= e((string) (DOWN_PAYMENT_RATE * 100)) ?>%</dd>
                <dt class="col-sm-6 text-muted-brand">Prep Lead Time</dt>
                <dd class="col-sm-6">3 days before event</dd>
                <dt class="col-sm-6 text-muted-brand">Reminder Lead Time</dt>
                <dd class="col-sm-6">2 days before event</dd>
                <dt class="col-sm-6 text-muted-brand">Default Daily Capacity</dt>
                <dd class="col-sm-6">3 confirmed events / day</dd>
            </dl>
            <p class="small text-muted-brand mt-3 mb-0">
                To override capacity or block specific dates, use the <a href="<?= BASE_URL ?>/pages/owner/calendar.php">Calendar</a> page.
            </p>
        </section>
    </div>

    <div class="col-12">
        <section class="owner-section-card p-3 p-md-4">
            <h2 class="h4 mb-2">System &amp; Database Node Health</h2>
            <div id="settingsDbHealth" class="small text-muted-brand">Checking PostgreSQL node status...</div>
        </section>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
