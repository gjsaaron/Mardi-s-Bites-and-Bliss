<?php
/**
 * Shared confirmation modal (for cancel/delete actions naming the affected record)
 * and live toast notification container.
 */
?>
<!-- Reusable Confirmation Modal -->
<div class="modal fade brand-modal" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="confirmActionModalLabel">Confirm Action</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="confirmActionMessage">Are you sure you want to continue?</p>
                <p class="mb-0 small fw-semibold text-danger" id="confirmActionTarget"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Keep Record</button>
                <button type="button" class="btn btn-brand-danger btn-sm-touch" id="confirmActionProceedBtn">Yes, Proceed</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="brandToastContainer" aria-live="polite" aria-atomic="true"></div>

<!-- Payment QR Preview Modal -->
<div class="modal fade brand-modal" id="paymentQrModal" tabindex="-1" aria-labelledby="paymentQrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="paymentQrModalLabel">Payment QR Code</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="small text-muted-brand mb-3" id="paymentQrAccount">—</div>
                <div class="p-3 bg-white rounded-4 border d-inline-block w-100">
                    <img id="paymentQrImg"
                         src=""
                         alt="Payment QR Code"
                         class="img-fluid rounded d-none mx-auto"
                         style="max-height: 260px; object-fit: contain;">
                    <div id="paymentQrFallback" class="py-4 text-muted-brand small">
                        <i class="bi bi-qr-code fs-1 d-block mb-2 text-chocolate" aria-hidden="true"></i>
                        <div class="fw-semibold">QR Code Placeholder</div>
                        <div class="mt-1">Scan using your banking/e-wallet app once QR image is uploaded (<code id="paymentQrHint">assets/images/qr-gcash.png</code>).</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand btn-sm-touch w-100" data-bs-dismiss="modal">Done</button>
            </div>
        </div>
    </div>
</div>
