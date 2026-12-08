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
