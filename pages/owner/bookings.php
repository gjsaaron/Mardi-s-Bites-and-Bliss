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
    <button type="button" class="btn btn-brand btn-sm-touch" data-bs-toggle="modal" data-bs-target="#manualBookingModal">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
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
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label for="bookingsSearchInput" class="form-label">Search Bookings</label>
                <input type="search"
                       id="bookingsSearchInput"
                       class="form-control"
                       placeholder="Ref #, event, client, venue...">
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsStatusFilter" class="form-label">Status</label>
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
                <label for="bookingsDateFrom" class="form-label">From</label>
                <input type="date" id="bookingsDateFrom" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsDateTo" class="form-label">To</label>
                <input type="date" id="bookingsDateTo" class="form-control">
            </div>
            <div class="col-6 col-md-2 text-md-end d-none d-md-block">
                <button type="button" class="btn btn-brand w-100" data-bs-toggle="modal" data-bs-target="#manualBookingModal" id="openManualBookingBtn">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add Booking</span>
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

<!-- Pagination -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" id="bookingsPaginationBar">
    <span class="small text-muted-brand" id="bookingsPaginationInfo">Showing 0 of 0</span>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-brand-outline btn-sm" id="bookingsPrevPage" disabled>Previous</button>
        <button type="button" class="btn btn-brand-outline btn-sm" id="bookingsNextPage" disabled>Next</button>
    </div>
</div>

<div id="bookingsEmptyState" class="d-none mt-4">
    <?= render_empty_state(
        'No Matching Bookings',
        'No bookings match your current search or status filter.',
        'bi-journal-x'
    ) ?>
</div>

<!-- Manual Walk-In / Messenger Booking Modal -->
<div class="modal fade brand-modal" id="manualBookingModal" tabindex="-1" aria-labelledby="manualBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="manualBookingForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="manualBookingModalLabel">Add Manual / Walk-In Booking</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="mbFullName" class="form-label">Client Full Name</label>
                            <input type="text" id="mbFullName" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label for="mbPhone" class="form-label">Phone (PH)</label>
                            <input type="tel" id="mbPhone" class="form-control" placeholder="09171234567" required>
                        </div>
                        <div class="col-md-3">
                            <label for="mbEmail" class="form-label">Email (Optional)</label>
                            <input type="email" id="mbEmail" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label for="mbEventType" class="form-label">Event Type</label>
                            <input type="text" id="mbEventType" class="form-control" placeholder="Birthday, Wedding..." required>
                        </div>
                        <div class="col-md-4">
                            <label for="mbEventDate" class="form-label">Event Date</label>
                            <input type="date" id="mbEventDate" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="mbEventTime" class="form-label">Event Time (Optional)</label>
                            <input type="time" id="mbEventTime" class="form-control">
                        </div>
                        <div class="col-12">
                            <label for="mbEventLocation" class="form-label">Event Venue / Location</label>
                            <input type="text" id="mbEventLocation" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label for="mbPackageTier" class="form-label">Package Tier</label>
                            <select id="mbPackageTier" class="form-select" required>
                                <option value="">Loading packages...</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="mbStatus" class="form-label">Initial Status</label>
                            <select id="mbStatus" class="form-select">
                                <option value="Pending Review">Pending Review</option>
                                <option value="Quote Sent">Quote Sent</option>
                                <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                                <option value="Confirmed">Confirmed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="mbTotalPrice" class="form-label">Total Price (₱)</label>
                            <input type="number" step="0.01" min="0" id="mbTotalPrice" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="mbDpVerified" class="form-label">Verified DP Paid (₱)</label>
                            <input type="number" step="0.01" min="0" id="mbDpVerified" class="form-control" value="0">
                        </div>
                        <div class="col-md-4">
                            <label for="mbPromoNotes" class="form-label">Promo / Notes (Optional)</label>
                            <input type="text" id="mbPromoNotes" class="form-control">
                        </div>
                        <div class="col-12">
                            <label for="mbSpecialRequests" class="form-label">Special Requests (Optional)</label>
                            <textarea id="mbSpecialRequests" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch" id="mbSubmitBtn">Create Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
