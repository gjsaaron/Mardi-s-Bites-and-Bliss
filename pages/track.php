<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once MODULES_PATH . '/bookings/availability.php';

$pageTitle = 'Track Your Booking';
$currentPage = 'track';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$paymentChannels = get_payment_channels();
$trackSettings = class_exists('SettingsService') ? SettingsService::getSettings() : ['down_payment_percent' => 50];
$trackDpPct = (int) ($trackSettings['down_payment_percent'] ?? 50);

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

                    <div id="trackerPaymentChannelsCard" class="card brand-card-warm rounded-4 p-3 mt-4 d-none">
                        <div class="fw-semibold small mb-2">Payment Channels</div>
                        <?php if (empty($paymentChannels)): ?>
                            <p class="small text-muted-brand mb-0">
                                No payment channels are currently listed. Please contact us directly for payment instructions.
                            </p>
                        <?php else: ?>
                            <ul class="list-unstyled small d-flex flex-column gap-2 mb-3">
                                <?php foreach ($paymentChannels as $channel): ?>
                                    <?php
                                    $qrPath = trim((string) ($channel['qr_image'] ?? ''));
                                    $qrSrc = $qrPath !== ''
                                        ? BASE_URL . '/' . ltrim($qrPath, '/')
                                        : ASSETS_URL . '/images/payment-qr-placeholder.svg';
                                    ?>
                                    <li class="p-2 rounded bg-white border d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold"><?= e($channel['method']) ?></div>
                                            <div class="text-muted-brand"><?= e($channel['account_name']) ?> &middot; <?= e($channel['account_number']) ?></div>
                                        </div>
                                        <button type="button"
                                                class="btn btn-brand-outline btn-sm show-qr-btn flex-shrink-0"
                                                data-qr-method="<?= e($channel['method']) ?>"
                                                data-qr-account="<?= e($channel['account_name'] . ' · ' . $channel['account_number']) ?>"
                                                data-qr-src="<?= e($qrSrc) ?>">
                                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                                            <span>Show QR</span>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php
                            $primaryQr = !empty($paymentChannels[0]['qr_image'])
                                ? BASE_URL . '/' . ltrim((string) $paymentChannels[0]['qr_image'], '/')
                                : ASSETS_URL . '/images/payment-qr-placeholder.svg';
                            ?>
                            <div class="text-center p-2 rounded bg-white border">
                                <img id="trackerPrimaryQrImg"
                                     src="<?= e($primaryQr) ?>"
                                     alt="Payment QR Code"
                                     class="img-fluid rounded"
                                     style="max-width: 145px;">
                                <div id="trackerPrimaryQrLabel" class="small fw-semibold text-chocolate mt-1">Scan to Pay via <?= e($paymentChannels[0]['method'] ?? 'GCash / Maya') ?></div>
                            </div>
                        <?php endif; ?>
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
                        <div id="trackerProofsSection" class="mb-3 d-none">
                            <h3 class="h6 mb-2">Submitted Receipts</h3>
                            <div id="trackerProofsList" class="d-flex flex-column gap-2"></div>
                        </div>

                        <div id="trackerFullyPaidCard" class="p-3 rounded-3 bg-white border border-success-subtle d-none">
                            <div class="d-flex align-items-center gap-2 text-success fw-semibold mb-2">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>This booking is fully paid!</span>
                            </div>
                            <p class="small text-muted-brand mb-3">No further payment uploads are needed. You can send yourself a digital copy of your official receipt anytime.</p>
                            <button type="button" class="btn btn-brand btn-sm-touch" id="sendReceiptEmailBtn">
                                <i class="bi bi-envelope-check" aria-hidden="true"></i>
                                <span>Send Receipt to Email</span>
                            </button>
                        </div>

                        <div id="trackerClosedNotice" class="p-3 rounded-3 bg-white border border-secondary-subtle small text-muted-brand d-none">
                            Receipt uploads are closed for this booking.
                        </div>

                        <div id="trackerPendingApprovalNotice" class="alert alert-info py-2 px-3 small mb-0 d-none" role="status">
                            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Your booking is currently pending admin review. Payment instructions and receipt upload will unlock once approved.
                        </div>

                        <div id="trackerUploadWrap" class="d-none">
                            <div id="trackerDpNotice" class="alert alert-success py-2 px-3 small d-none">
                                Down payment verified! Please upload your receipt for the remaining balance below.
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h3 class="h6 mb-0">Upload Payment Receipt</h3>
                                <button type="button" class="btn btn-brand-outline btn-sm d-none" id="sendPartialReceiptBtn">
                                    <i class="bi bi-envelope" aria-hidden="true"></i>
                                    <span>Email Current Receipt</span>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 p-2 rounded-3 bg-white border mb-3">
                                <img src="<?= e($primaryQr) ?>"
                                     alt="Payment QR Code"
                                     class="rounded border flex-shrink-0"
                                     style="max-width: 72px;">
                                <div class="small">
                                    <div class="fw-semibold text-chocolate">Scan to Pay via GCash / Maya</div>
                                    <?php if (!empty($paymentChannels)): ?>
                                        <div class="text-muted-brand">
                                            <?= e($paymentChannels[0]['account_name']) ?> &middot; <?= e($paymentChannels[0]['account_number']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <form id="uploadReceiptForm" class="row g-2" novalidate>
                                <div class="col-md-6">
                                    <label for="receiptStage" class="form-label small">Payment Stage</label>
                                    <select id="receiptStage" class="form-select form-select-sm" required>
                                        <option value="Down_Payment"><?= e((string) $trackDpPct) ?>% Down Payment</option>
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
            </div>
        </section>
    </div>
</main>

<!-- Payment Channel QR Preview Modal -->
<div class="modal fade brand-modal" id="trackerQrModal" tabindex="-1" aria-labelledby="trackerQrModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5 mb-0" id="trackerQrModalTitle">Scan to Pay</h2>
                    <div class="small text-muted-brand mt-1" id="trackerQrModalAccount"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="trackerQrModalImg"
                     src="<?= e($primaryQr) ?>"
                     alt="Payment Channel QR Code"
                     class="img-fluid rounded border bg-white p-2"
                     style="max-height: 360px;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand btn-sm-touch" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/footer.php'; ?>
