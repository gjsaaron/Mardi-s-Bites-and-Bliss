<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';

$pageTitle = 'Bookings';
$ownerPageHeading = 'Bookings';
$currentPage = 'bookings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-bookings.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Mobile Filter + Add Booking Bar -->
<div class="d-flex d-md-none justify-content-between align-items-center gap-2 mb-3">
    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-filter-popup-open="bookingsFilterPanel">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span>Filters</span>
        <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
    </button>
    <button type="button" class="btn btn-brand btn-sm-touch" data-open-manual-booking data-bs-toggle="modal" data-bs-target="#manualBookingModal">
        <i class="bi bi-plus-circle" aria-hidden="true"></i>
        <span>Add Booking</span>
    </button>
</div>

<!-- Search, Filter & Manual Booking Bar -->
<section class="owner-filter-panel mb-md-4" id="bookingsFilterPanel" aria-label="Search and filter bookings">
    <div class="owner-filter-dialog owner-section-card p-3 p-md-4 w-100">
        <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Filter Bookings</h2>
            <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
        </div>
        <div class="d-none d-md-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Filter &amp; Manage Bookings</h2>
            <button type="button" class="btn btn-brand btn-sm-touch" id="openManualBookingBtn" data-bs-toggle="modal" data-bs-target="#manualBookingModal">
                <i class="bi bi-plus-circle" aria-hidden="true"></i>
                <span>Add Manual Booking</span>
            </button>
        </div>
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="bookingsSearchInput" class="form-label">Search Bookings</label>
                <input type="search"
                       id="bookingsSearchInput"
                       class="form-control"
                       placeholder="Reference #, event type, customer, or venue...">
            </div>
            <div class="col-6 col-md-3">
                <label for="bookingsStatusFilter" class="form-label">Filter by Status</label>
                <select id="bookingsStatusFilter" class="form-select">
                    <option value="all">All Statuses</option>
                    <option value="Pending Review">Pending Review</option>
                    <option value="Quote Sent">Quote Sent</option>
                    <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsDateFrom" class="form-label">Event From</label>
                <input type="date" id="bookingsDateFrom" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsDateTo" class="form-label">Event To</label>
                <input type="date" id="bookingsDateTo" class="form-control">
            </div>
            <div class="col-6 col-md-1 d-grid">
                <button type="button" class="btn btn-brand-outline btn-sm-touch" id="bookingsResetFiltersBtn" title="Clear filters">
                    Reset
                </button>
            </div>
        </div>
        <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
            <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply Filters</button>
        </div>
    </div>
</section>

<!-- Bookings Table -->
<div class="brand-table-wrap" id="bookingsTableWrap">
    <table class="table table-striped brand-table">
        <thead>
            <tr>
                <th>Reference</th>
                <th>Event &amp; Customer</th>
                <th>Event Date &amp; Source</th>
                <th>Total / Balance</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="bookingsTableBody">
            <tr>
                <td colspan="6" class="text-center text-muted-brand py-4">Loading bookings...</td>
            </tr>
        </tbody>
    </table>
</div>

<div id="bookingsEmptyState" class="d-none mt-4">
    <?= render_empty_state(
        'No Matching Bookings',
        'No bookings match your current search or status filter.',
        'bi-journal-x'
    ) ?>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" id="bookingsPaginationBar">
    <div class="small text-muted-brand" id="bookingsPaginationInfo">Showing 0 bookings</div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="bookingsPrevBtn" disabled>Previous</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="bookingsNextBtn" disabled>Next</button>
    </div>
</div>

<!-- Manual Walk-In / Messenger Booking Modal -->
<div class="modal fade brand-modal" id="manualBookingModal" tabindex="-1" aria-labelledby="manualBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="manualBookingForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="manualBookingModalLabel">Add Manual Walk-In / Messenger Booking</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label for="mbFullName" class="form-label small mb-1">Client Full Name</label>
                            <input type="text" id="mbFullName" class="form-control form-control-sm" maxlength="160" placeholder="e.g. Maria Santos" required>
                        </div>
                        <div class="col-md-4">
                            <label for="mbPhone" class="form-label small mb-1">Mobile Number</label>
                            <input type="tel" id="mbPhone" class="form-control form-control-sm" maxlength="16" placeholder="09171234567" required>
                        </div>
                        <div class="col-md-4">
                            <label for="mbEmail" class="form-label small mb-1">Email (Optional)</label>
                            <input type="email" id="mbEmail" class="form-control form-control-sm" maxlength="160" placeholder="client@example.com">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <label for="mbEventType" class="form-label small mb-1">Event Type</label>
                            <input type="text" id="mbEventType" class="form-control form-control-sm" maxlength="100" placeholder="Birthday, Wedding..." required>
                        </div>
                        <div class="col-md-3">
                            <label for="mbEventDate" class="form-label small mb-1">Event Date</label>
                            <input type="date" id="mbEventDate" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label for="mbEventTime" class="form-label small mb-1">Time (Opt)</label>
                            <input type="time" id="mbEventTime" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label for="mbStatus" class="form-label small mb-1">Initial Status</label>
                            <select id="mbStatus" class="form-select form-select-sm" required>
                                <option value="Pending Review">Pending Review</option>
                                <option value="Quote Sent">Quote Sent</option>
                                <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                                <option value="Confirmed" selected>Confirmed</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="mbEventLocation" class="form-label small mb-1">Event Location / Venue</label>
                        <input type="text" id="mbEventLocation" class="form-control form-control-sm" maxlength="1000" placeholder="Venue name and city" required>
                    </div>

                    <div class="p-3 rounded border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-semibold small">Booking Line Items</span>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-brand-outline btn-sm" id="mbAddPackageBtn">+ Package</button>
                                <button type="button" class="btn btn-brand-outline btn-sm" id="mbAddAddonBtn">+ Add-on</button>
                                <button type="button" class="btn btn-brand-outline btn-sm" id="mbAddCustomBtn">+ Custom Item</button>
                            </div>
                        </div>
                        <div id="mbItemsContainer" class="d-flex flex-column gap-2"></div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label for="mbTotalPrice" class="form-label small mb-1">Total Price (₱)</label>
                            <input type="number" id="mbTotalPrice" class="form-control form-control-sm" min="0" step="0.01" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label for="mbDpVerified" class="form-label small mb-1">Down Payment Already Verified (₱)</label>
                            <input type="number" id="mbDpVerified" class="form-control form-control-sm" min="0" step="0.01" value="0">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label for="mbSpecialRequests" class="form-label small mb-1">Special Requests (Optional)</label>
                            <textarea id="mbSpecialRequests" class="form-control form-control-sm" rows="2" maxlength="2000" placeholder="Dietary restrictions, motif, setup notes..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="mbPromoNotes" class="form-label small mb-1">Promo / Internal Notes (Optional)</label>
                            <textarea id="mbPromoNotes" class="form-control form-control-sm" rows="2" maxlength="2000" placeholder="Walk-in discount, Messenger link, etc."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch" id="mbSubmitBtn">Save Manual Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
