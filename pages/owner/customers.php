<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';

$pageTitle = 'Customers';
$ownerPageHeading = 'Customers';
$currentPage = 'customers';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted-brand mb-0">Customer directory with booking counts and repeat-customer recognition.</p>
    <button type="button" class="btn btn-brand-outline btn-sm-touch d-md-none" data-filter-popup-open="customersFilterPanel">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span>Search &amp; Filters</span>
        <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
    </button>
</div>

<section class="owner-filter-panel mb-md-4" id="customersFilterPanel" aria-label="Search and filter customers">
    <div class="owner-filter-dialog owner-section-card p-3 p-md-4 w-100">
        <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Search Customers</h2>
            <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
        </div>
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-8">
                <label for="customersSearchInput" class="form-label">Search Customers</label>
                <input type="search"
                       id="customersSearchInput"
                       class="form-control"
                       placeholder="Search by customer name, phone, or email...">
            </div>
            <div class="col-12 col-md-4">
                <label for="customersRepeatFilter" class="form-label">Customer Type</label>
                <select id="customersRepeatFilter" class="form-select">
                    <option value="0">All Customers</option>
                    <option value="1">Repeat Customers Only (2+ bookings)</option>
                </select>
            </div>
        </div>
        <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
            <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply</button>
        </div>
    </div>
</section>

<div class="row g-4" id="customersGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading customers...</p>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4" id="customersPaginationBar">
    <span class="small text-muted-brand" id="customersPaginationInfo">Showing 0 of 0</span>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-brand-outline btn-sm" id="customersPrevPage" disabled>Previous</button>
        <button type="button" class="btn btn-brand-outline btn-sm" id="customersNextPage" disabled>Next</button>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
