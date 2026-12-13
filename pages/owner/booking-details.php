<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';

$pageTitle = 'Booking Details';
$ownerPageHeading = 'Event Details';
$currentPage = 'bookings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-bookings.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<div class="mb-3">
    <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/bookings.php">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Back to Bookings</span>
    </a>
</div>

<div id="bookingDetailEmpty" class="d-none">
    <?= render_empty_state(
        'Booking Not Found',
        'We could not find the requested booking record.',
        'bi-journal-x',
        'Return to Bookings',
        BASE_URL . '/pages/owner/bookings.php'
    ) ?>
</div>

<div id="bookingDetailContent" class="row g-4 align-items-start">
    <!-- Left Column: Event Summary + Actions -->
    <div class="col-lg-4">
        <section class="owner-section-card p-3 p-md-4" aria-label="Event summary">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="small text-muted-brand fw-semibold" id="bdRefCode">Loading...</span>
                <span class="badge rounded-pill text-bg-secondary" id="bdStatusBadge">—</span>
            </div>
            <h2 class="h4 mb-3" id="bdEventTitle">Booking Details</h2>

            <ul class="list-unstyled small d-flex flex-column gap-2 mb-4">
                <li><i class="bi bi-person me-2 text-golden" aria-hidden="true"></i><strong>Client:</strong> <span id="bdClient">—</span></li>
                <li><i class="bi bi-calendar-event me-2 text-golden" aria-hidden="true"></i><strong>Date &amp; Time:</strong> <span id="bdDateTime">—</span></li>
                <li><i class="bi bi-geo-alt me-2 text-golden" aria-hidden="true"></i><strong>Venue:</strong> <span id="bdVenue">—</span></li>
                <li><i class="bi bi-cash-stack me-2 text-olive" aria-hidden="true"></i><strong>Total / Paid:</strong> <span id="bdFinancials">—</span></li>
                <li><i class="bi bi-exclamation-circle me-2 text-chocolate" aria-hidden="true"></i><strong>Balance Due:</strong> <span id="bdBalance" class="fw-bold">—</span></li>
            </ul>

            <div class="d-grid gap-2" id="bdActionButtons">
                <button type="button" class="btn btn-brand-olive btn-sm-touch" data-booking-action="approve">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Approve / Confirm</span>
                </button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-toggle="modal" data-bs-target="#rescheduleBookingModal">
                    <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                    <span>Reschedule</span>
                </button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" id="btnMarkDpPaid" data-booking-action="mark_dp_paid">
                    <i class="bi bi-wallet2" aria-hidden="true"></i>
                    <span>Mark DP Paid (50%)</span>
                </button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-booking-action="mark_fully_paid">
                    <i class="bi bi-cash-coin" aria-hidden="true"></i>
                    <span>Mark Fully Paid</span>
                </button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-booking-action="complete">
                    <i class="bi bi-flag" aria-hidden="true"></i>
                    <span>Mark Completed</span>
                </button>
                <button type="button" class="btn btn-brand-danger btn-sm-touch" data-booking-action="cancel">
                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                    <span>Cancel Booking</span>
                </button>
            </div>
        </section>
    </div>

    <!-- Right Column: Tabs (Items, Notes, Payments, Prep Sheet) -->
    <div class="col-lg-8">
        <section class="owner-section-card p-3 p-md-4" aria-label="Booking details tabs">
            <ul class="nav nav-tabs brand-tabs mb-4" id="bookingDetailTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-menu-btn" data-bs-toggle="tab" data-bs-target="#tab-menu" type="button" role="tab">Packages &amp; Add-ons</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-notes-btn" data-bs-toggle="tab" data-bs-target="#tab-notes" type="button" role="tab">Requests &amp; Notes</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-payments-btn" data-bs-toggle="tab" data-bs-target="#tab-payments" type="button" role="tab">Payment Proofs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-prep-btn" data-bs-toggle="tab" data-bs-target="#tab-prep" type="button" role="tab">Prep Sheet</button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-menu" role="tabpanel">
                    <div id="bdItemsList" class="d-flex flex-column gap-2">
                        <p class="small text-muted-brand mb-0">Loading booking items...</p>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-notes" role="tabpanel">
                    <div class="p-3 rounded border bg-white mb-3">
                        <div class="small text-muted-brand mb-1">Special Requests</div>
                        <div id="bdSpecialRequests">—</div>
                    </div>
                    <div class="p-3 rounded border bg-white">
                        <div class="small text-muted-brand mb-1">Promo / Internal Notes</div>
                        <div id="bdPromoNotes">—</div>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-payments" role="tabpanel">
                    <div id="bdProofsList">
                        <p class="small text-muted-brand mb-0">No payment proofs uploaded yet.</p>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-prep" role="tabpanel">
                    <div id="bdPrepSheet">
                        <p class="small text-muted-brand mb-0">Loading prep sheet...</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- Reschedule Modal -->
<div class="modal fade brand-modal" id="rescheduleBookingModal" tabindex="-1" aria-labelledby="rescheduleBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="rescheduleBookingForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="rescheduleBookingModalLabel">Reschedule Event</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="rescheduleDate" class="form-label">New Event Date</label>
                        <input type="date" id="rescheduleDate" class="form-control" required>
                    </div>
                    <div>
                        <label for="rescheduleTime" class="form-label">New Event Time (HH:MM)</label>
                        <input type="time" id="rescheduleTime" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Receipt Full-Size Preview Modal -->
<div class="modal fade brand-modal" id="receiptPreviewModal" tabindex="-1" aria-labelledby="receiptPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="receiptPreviewModalLabel">Payment Receipt Preview</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="receiptPreviewModalImg" src="" alt="Full-size payment receipt" class="img-fluid rounded border" style="max-height: 75vh; object-fit: contain;">
            </div>
            <div class="modal-footer">
                <a id="receiptPreviewModalLink" href="#" target="_blank" rel="noopener" class="btn btn-brand-outline btn-sm-touch">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <span>Open in New Tab</span>
                </a>
                <button type="button" class="btn btn-brand btn-sm-touch" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
