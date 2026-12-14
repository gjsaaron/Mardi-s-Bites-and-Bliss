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
    <p class="text-muted-brand mb-0">Customer directory with search, repeat-customer recognition, and booking history.</p>
    <button type="button" class="btn btn-brand-outline btn-sm-touch d-md-none" data-filter-popup-open="customersFilterPanel">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span>Search &amp; Filters</span>
        <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
    </button>
</div>

<!-- Customer Search & Filter (P1-4 / FR-12) -->
<section class="owner-filter-panel mb-md-4" id="customersFilterPanel" aria-label="Customer search and filter">
    <div class="owner-filter-dialog owner-section-card p-3 w-100">
        <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Search Customers</h2>
            <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
        </div>
        <div class="row g-2 align-items-center">
            <div class="col-md-7">
                <label for="custSearchInput" class="form-label small mb-1">Search Customers</label>
                <input type="search" id="custSearchInput" class="form-control" placeholder="Search by name, mobile number, or email...">
            </div>
            <div class="col-md-5 pt-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="custRepeatOnly">
                    <label class="form-check-label" for="custRepeatOnly">Repeat Customers Only (2+ bookings)</label>
                </div>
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

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4" id="custPaginationBar">
    <div class="small text-muted-brand" id="custPaginationInfo">Showing 0 customers</div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="custPrevBtn" disabled>Previous</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="custNextBtn" disabled>Next</button>
    </div>
</div>

<!-- Customer Booking History Modal -->
<div class="modal fade brand-modal" id="customerDetailModal" tabindex="-1" aria-labelledby="customerDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="customerDetailModalLabel">Customer History</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="customerDetailBody">
                <p class="small text-muted-brand mb-0">Loading customer history...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand btn-sm-touch" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
