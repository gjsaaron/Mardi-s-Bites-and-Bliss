<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/owner/data.php';

$requestedId = trim((string) ($_GET['id'] ?? ''));
$allBookings = get_owner_bookings();
$booking = $requestedId !== '' ? get_booking_by_id($requestedId) : ($allBookings[0] ?? null);

$pageTitle = $booking ? $booking['event_name'] : 'Booking Not Found';
$ownerPageHeading = $booking ? 'Event Details' : 'Booking Not Found';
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

<?php if (!$booking): ?>
    <?= render_empty_state(
        'Booking Not Found',
        'We could not find the requested booking record.',
        'bi-journal-x',
        'Return to Bookings',
        BASE_URL . '/pages/owner/bookings.php'
    ) ?>
<?php else: ?>
    <?php
    $balance = $booking['total_amount'] - $booking['paid_amount'];
    $prepStart = date('M j, Y', strtotime($booking['event_date'] . ' -3 days'));
    $reminderDate = date('M j, Y', strtotime($booking['event_date'] . ' -2 days'));
    ?>
    <div class="row g-4 align-items-start">
        <!-- Left Column: Event Summary + Actions -->
        <div class="col-lg-4">
            <section class="owner-section-card p-3 p-md-4" aria-label="Event summary">
                <?php if (!empty($booking['image'])): ?>
                    <img src="<?= e($booking['image']) ?>" alt="<?= e($booking['event_name']) ?>" class="booking-summary-photo mb-3">
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="small text-muted-brand fw-semibold">#<?= e($booking['id']) ?></span>
                    <?= render_status_badge($booking['status']) ?>
                </div>
                <h2 class="h4 mb-3"><?= e($booking['event_name']) ?></h2>

                <ul class="list-unstyled small d-flex flex-column gap-2 mb-4">
                    <li><i class="bi bi-person me-2 text-golden" aria-hidden="true"></i><strong>Client:</strong> <?= e($booking['customer_name']) ?> (<?= e($booking['customer_phone']) ?>)</li>
                    <li><i class="bi bi-calendar-event me-2 text-golden" aria-hidden="true"></i><strong>Date &amp; Time:</strong> <?= e(format_date($booking['event_date'])) ?> &middot; <?= e($booking['event_time']) ?></li>
                    <li><i class="bi bi-geo-alt me-2 text-golden" aria-hidden="true"></i><strong>Venue:</strong> <?= e($booking['venue']) ?></li>
                    <li><i class="bi bi-people me-2 text-golden" aria-hidden="true"></i><strong>Guests:</strong> <?= e((string) $booking['guests']) ?> people</li>
                    <li><i class="bi bi-clock-history me-2 text-olive" aria-hidden="true"></i><strong>Prep Starts (-3d):</strong> <?= e($prepStart) ?></li>
                    <li><i class="bi bi-bell me-2 text-olive" aria-hidden="true"></i><strong>Reminder (-2d):</strong> <?= e($reminderDate) ?></li>
                </ul>

                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-brand-olive btn-sm-touch" data-bs-toggle="modal" data-bs-target="#editBookingModal">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        <span>Edit Booking</span>
                    </button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-toggle="modal" data-bs-target="#rescheduleBookingModal">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        <span>Reschedule</span>
                    </button>
                    <button type="button"
                            class="btn btn-brand-danger btn-sm-touch"
                            data-confirm-record="<?= e($booking['event_name'] . ' (#' . $booking['id'] . ')') ?>"
                            data-confirm-message="Are you sure you want to cancel this booking?"
                            data-confirm-toast="Booking #<?= e($booking['id']) ?> marked as Cancelled.">
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                        <span>Cancel Booking</span>
                    </button>
                </div>
            </section>
        </div>

        <!-- Right Column: 5 Tabs (Menu, Add-ons, Notes, Payments, Activity) -->
        <div class="col-lg-8">
            <section class="owner-section-card p-3 p-md-4" aria-label="Booking details tabs">
                <ul class="nav nav-tabs brand-tabs mb-4" id="bookingDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-menu-btn" data-bs-toggle="tab" data-bs-target="#tab-menu" type="button" role="tab" aria-controls="tab-menu" aria-selected="true">Menu</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-addons-btn" data-bs-toggle="tab" data-bs-target="#tab-addons" type="button" role="tab" aria-controls="tab-addons" aria-selected="false">Add-ons</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-notes-btn" data-bs-toggle="tab" data-bs-target="#tab-notes" type="button" role="tab" aria-controls="tab-notes" aria-selected="false">Notes</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-payments-btn" data-bs-toggle="tab" data-bs-target="#tab-payments" type="button" role="tab" aria-controls="tab-payments" aria-selected="false">Payments</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-activity-btn" data-bs-toggle="tab" data-bs-target="#tab-activity" type="button" role="tab" aria-controls="tab-activity" aria-selected="false">Activity</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Menu -->
                    <div class="tab-pane fade show active" id="tab-menu" role="tabpanel" aria-labelledby="tab-menu-btn">
                        <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                            <div>
                                <div class="small text-muted-brand">Selected Package</div>
                                <h3 class="h5 mb-1"><?= e($booking['package_name']) ?></h3>
                                <div class="small text-muted-brand"><?= e((string) $booking['guests']) ?> guests</div>
                            </div>
                            <div class="fs-5 fw-bold text-chocolate"><?= e(format_peso($booking['package_price'])) ?></div>
                        </div>

                        <h4 class="h6 mb-2">Dietary &amp; Allergies</h4>
                        <?php if (empty($booking['allergies'])): ?>
                            <p class="small text-muted-brand mb-3">No dietary restrictions or allergies listed.</p>
                        <?php else: ?>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php foreach ($booking['allergies'] as $allergy): ?>
                                    <span class="badge rounded-pill text-bg-warning text-dark"><?= e($allergy) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <h4 class="h6 mb-1">Special Requests</h4>
                        <p class="small text-muted-brand mb-0"><?= e($booking['special_requests'] ?: 'None') ?></p>
                    </div>

                    <!-- Tab 2: Add-ons -->
                    <div class="tab-pane fade" id="tab-addons" role="tabpanel" aria-labelledby="tab-addons-btn">
                        <?php if (empty($booking['addons'])): ?>
                            <?= render_empty_state('No Add-ons Selected', 'This booking does not include any optional add-ons.', 'bi-plus-circle') ?>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($booking['addons'] as $addon): ?>
                                    <div class="p-3 rounded border bg-white d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold"><?= e($addon['name']) ?></span>
                                        <span class="fw-bold text-chocolate"><?= e(format_peso($addon['price'])) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tab 3: Notes -->
                    <div class="tab-pane fade" id="tab-notes" role="tabpanel" aria-labelledby="tab-notes-btn">
                        <div class="d-flex flex-column gap-2 mb-4">
                            <?php if (empty($booking['notes'])): ?>
                                <p class="small text-muted-brand mb-0">No internal notes yet.</p>
                            <?php else: ?>
                                <?php foreach ($booking['notes'] as $note): ?>
                                    <div class="p-3 rounded border bg-white">
                                        <div class="small text-muted-brand mb-1">
                                            <strong><?= e($note['author']) ?></strong> &middot; <?= e(format_date($note['date'])) ?>
                                        </div>
                                        <p class="small mb-0"><?= e($note['text']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <form id="addNoteForm" novalidate>
                            <label for="internalNoteInput" class="form-label">Add Internal Note</label>
                            <textarea id="internalNoteInput" class="form-control mb-2" rows="3" placeholder="Write prep instructions or coordinator updates..." required></textarea>
                            <button type="submit" class="btn btn-brand btn-sm-touch">Save Note</button>
                        </form>
                    </div>

                    <!-- Tab 4: Payments -->
                    <div class="tab-pane fade" id="tab-payments" role="tabpanel" aria-labelledby="tab-payments-btn">
                        <div class="row g-3 mb-4">
                            <div class="col-sm-4">
                                <div class="card brand-card-warm rounded-4 p-3">
                                    <div class="small text-muted-brand">Total Amount</div>
                                    <div class="fs-5 fw-bold"><?= e(format_peso($booking['total_amount'])) ?></div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="card brand-card-warm rounded-4 p-3">
                                    <div class="small text-muted-brand">Paid</div>
                                    <div class="fs-5 fw-bold text-olive"><?= e(format_peso($booking['paid_amount'])) ?></div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="card brand-card-warm rounded-4 p-3">
                                    <div class="small text-muted-brand">Balance Due</div>
                                    <div class="fs-5 fw-bold text-chocolate"><?= e(format_peso($balance)) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 mb-0">Payment History</h3>
                            <button type="button" class="btn btn-brand btn-sm-touch" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                <span>Record Payment</span>
                            </button>
                        </div>

                        <?php if (empty($booking['payments'])): ?>
                            <?= render_empty_state('No Payments Recorded', 'Record the 50% down payment once verified.', 'bi-wallet2') ?>
                        <?php else: ?>
                            <div class="brand-table-wrap">
                                <table class="table table-striped brand-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Method</th>
                                            <th>Note</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($booking['payments'] as $payment): ?>
                                            <tr>
                                                <td><?= e(format_date($payment['date'])) ?></td>
                                                <td><?= e($payment['method']) ?></td>
                                                <td><?= e($payment['note']) ?></td>
                                                <td class="fw-semibold"><?= e(format_peso($payment['amount'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tab 5: Activity -->
                    <div class="tab-pane fade" id="tab-activity" role="tabpanel" aria-labelledby="tab-activity-btn">
                        <div class="pt-1">
                            <?php foreach ($booking['activity'] as $act): ?>
                                <div class="activity-timeline-item">
                                    <div class="small fw-semibold"><?= e($act['time']) ?></div>
                                    <div class="small text-muted-brand"><?= e($act['text']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Edit Booking Modal -->
    <div class="modal fade brand-modal" id="editBookingModal" tabindex="-1" aria-labelledby="editBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="editBookingForm" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0" id="editBookingModalLabel">Edit Booking</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label for="editEventName" class="form-label">Event Name</label>
                            <input type="text" id="editEventName" class="form-control" value="<?= e($booking['event_name']) ?>" required>
                        </div>
                        <div>
                            <label for="editVenue" class="form-label">Venue</label>
                            <input type="text" id="editVenue" class="form-control" value="<?= e($booking['venue']) ?>" required>
                        </div>
                        <div>
                            <label for="editGuests" class="form-label">Guests</label>
                            <input type="number" id="editGuests" class="form-control" value="<?= e((string) $booking['guests']) ?>" min="15" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-brand btn-sm-touch">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reschedule Booking Modal -->
    <div class="modal fade brand-modal" id="rescheduleBookingModal" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="rescheduleBookingForm" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0" id="rescheduleModalLabel">Reschedule Event</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label for="rescheduleDate" class="form-label">New Event Date</label>
                            <input type="date" id="rescheduleDate" class="form-control" value="<?= e($booking['event_date']) ?>" required>
                        </div>
                        <div>
                            <label for="rescheduleTime" class="form-label">New Event Time</label>
                            <input type="text" id="rescheduleTime" class="form-control" value="<?= e($booking['event_time']) ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-brand btn-sm-touch">Confirm Reschedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Record Payment Modal -->
    <div class="modal fade brand-modal" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="recordPaymentForm" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0" id="recordPaymentModalLabel">Record Payment</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label for="paymentAmount" class="form-label">Amount (₱)</label>
                            <input type="number" id="paymentAmount" class="form-control" value="<?= e((string) max(0, $balance)) ?>" min="1" required>
                        </div>
                        <div>
                            <label for="paymentMethod" class="form-label">Method</label>
                            <select id="paymentMethod" class="form-select" required>
                                <option value="GCash">GCash</option>
                                <option value="Maya">Maya</option>
                                <option value="Bank Transfer (BPI)">Bank Transfer (BPI)</option>
                                <option value="Cash">Cash</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-brand btn-sm-touch">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
