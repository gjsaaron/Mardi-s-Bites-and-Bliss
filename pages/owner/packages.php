<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/cards.php';

$pageTitle = 'Packages & Add-ons';
$ownerPageHeading = 'Packages & Add-ons';
$currentPage = 'packages';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <p class="text-muted-brand mb-0">Live grazing table packages and add-ons loaded from the PostgreSQL catalog.</p>
    <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/grazing-tables.php" target="_blank">
        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
        <span>Preview Public Catalog</span>
    </a>
</div>

<!-- Packages Grid -->
<h2 class="h4 mb-3">Grazing Packages</h2>
<div class="row g-4 mb-5" id="ownerPackagesGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading packages...</p>
    </div>
</div>

<!-- Add-ons Grid -->
<h2 class="h4 mb-3">Optional Add-ons</h2>
<div class="row g-3" id="ownerAddonsGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading add-ons...</p>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
