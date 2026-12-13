<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once MODULES_PATH . '/bookings/availability.php';

$pageTitle = 'Track Your Booking';
$currentPage = 'track';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$paymentChannels = get_payment_channels();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <header class="text-center mb-4 mb-md-5">
            <h1 class="display-5 mb-2">Track Your Booking</h1>
            <p class="text-muted-brand mb-0">
                Enter your reference code and phone number or email to check your status, balance due, and upload payment receipts.
            </p>
        </header>

        <section id="booking-tracker" class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mb-4" aria-labelledby="tracker-heading">
            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <h2 id="tracker-heading" class="h4 mb-2">Booking Lookup</h2>
                    <p class="small text-muted-brand mb-3">
                        Use the reference code from your confirmation screen or email (e.g. <code>MBB-2026-0001</code>).
                    </p>
                    <form id="bookingTrackerForm" class="d-flex flex-column gap-3" novalidate>
                        <div>
                            <label for="trackRefCode" class="form-label">Reference Code</label>
                            <input type="text" id="trackRefCode" class="form-control" placeholder="e.g. MBB-2026-0001" required>
                        </div>
                        <div>
                            <label for="trackContact" class="form-label">Phone Number or Email</label>
                            <input type="text" id="trackContact" class="form-control" placeholder="09171234567 or email@example.com" required>
                        </div>
                        <button type="submit" class="btn btn-brand" id="trackBookingBtn">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span>Check Booking Status</span>
                        </button>
                    </form>

                    <div class="card brand-card-warm rounded-4 p-3 mt-4">
                        <div class="fw-semibold small mb-2">Payment Channels</div>
                        <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                            <?php foreach ($paymentChannels as $channel): ?>
                                <li class="p-2 rounded bg-white border">
                                    <div class="fw-semibold"><?= e($channel['method']) ?></div>
                                    <div class="text-muted-brand"><?= e($channel['account_name']) ?> &middot; <?= e($channel['account_number']) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div id="trackerEmptyState" class="card brand-card-warm rounded-4 p-4 p-md-5 text-center text-muted-brand">
                        <i class="bi bi-receipt fs-2 text-golden d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-semibold mb-1">No Booking Loaded Yet</div>
                        <p class="small mb-0">Your booking status, total price, balance due, and receipt upload form will appear here.</p>
                    </div>
                    <div id="trackerResultCard" class="card brand-card-warm rounded-4 p-4 d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <div class="small text-muted-brand">Reference Code</div>
                                <strong class="fs-5" id="trackerResRef">—</strong>
                            </div>
                            <span class="badge rounded-pill text-bg-secondary" id="trackerResStatus">—</span>
                        </div>
                        <dl class="row small mb-3 g-1">
                            <dt class="col-sm-4 text-muted-brand">Event</dt>
                            <dd class="col-sm-8 mb-1" id="trackerResEvent">—</dd>
                            <dt class="col-sm-4 text-muted-brand">Total Price</dt>
                            <dd class="col-sm-8 mb-1 fw-semibold" id="trackerResTotal">₱0.00</dd>
                            <dt class="col-sm-4 text-muted-brand">Amount Paid</dt>
                            <dd class="col-sm-8 mb-1" id="trackerResPaid">₱0.00</dd>
                            <dt class="col-sm-4 text-muted-brand">Balance Due</dt>
                            <dd class="col-sm-8 mb-1 fw-bold text-chocolate" id="trackerResBalance">₱0.00</dd>
                        </dl>
                        <hr class="brand-divider my-3">
                        <h3 class="h6 mb-3">Upload Payment Receipt</h3>
                        <form id="uploadReceiptForm" class="row g-2" novalidate>
                            <div class="col-md-6">
                                <label for="receiptStage" class="form-label small">Payment Stage</label>
                                <select id="receiptStage" class="form-select form-select-sm" required>
                                    <option value="Down_Payment">50% Down Payment</option>
                                    <option value="Full_Balance">Remaining / Full Balance</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptAmount" class="form-label small">Amount Claimed (₱)</label>
                                <input type="number" step="0.01" min="1" id="receiptAmount" class="form-control form-control-sm" placeholder="3000" required>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptRefNum" class="form-label small">Payment Reference #</label>
                                <input type="text" id="receiptRefNum" class="form-control form-control-sm" placeholder="e.g. GCASH-123456" required>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptFile" class="form-label small">Receipt Image (JPG/PNG/WEBP)</label>
                                <input type="file" id="receiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
                            </div>
                            <div class="col-12 mt-2">
                                <button type="submit" class="btn btn-brand btn-sm-touch" id="uploadReceiptBtn">
                                    <i class="bi bi-upload" aria-hidden="true"></i>
                                    <span>Submit Payment Receipt</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
