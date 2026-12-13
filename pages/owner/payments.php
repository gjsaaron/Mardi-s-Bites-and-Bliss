<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';

$pageTitle = 'Payments & Expenses';
$ownerPageHeading = 'Payments & Expenses';
$currentPage = 'payments';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Summary Cards -->
<section class="row g-3 mb-4" aria-label="Financial summary">
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Money In (Collected)</div>
            <div class="fs-4 fw-bold text-olive" id="payCollected">₱0.00</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Collectibles Due</div>
            <div class="fs-4 fw-bold text-chocolate" id="payBalances">₱0.00</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Money Out (Expenses)</div>
            <div class="fs-4 fw-bold" id="payExpenses">₱0.00</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Net Cashflow</div>
            <div class="fs-4 fw-bold text-olive" id="payNet">₱0.00</div>
        </div>
    </div>
</section>

<!-- Client Balances -->
<section class="mb-4" aria-labelledby="pay-balances-heading">
    <h2 id="pay-balances-heading" class="h4 mb-3">Booking Payments &amp; Balances</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Event &amp; Client</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="payBalancesBody">
                <tr>
                    <td colspan="6" class="text-center text-muted-brand py-4">Loading booking balances...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Expenses Log + Add Expense Button -->
<section aria-labelledby="pay-expenses-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="pay-expenses-heading" class="h4 mb-0">Recent Expenses</h2>
        <button type="button" class="btn btn-brand btn-sm-touch" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Expense</span>
        </button>
    </div>

    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody id="payExpensesBody">
                <tr>
                    <td colspan="4" class="text-center text-muted-brand py-4">Loading expenses...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Add Expense Modal -->
<div class="modal fade brand-modal" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addExpenseForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="addExpenseModalLabel">Record Expense</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="expCategory" class="form-label">Category</label>
                        <select id="expCategory" class="form-select" required>
                            <option value="Ingredients">Ingredients</option>
                            <option value="Packaging">Packaging</option>
                            <option value="Florals">Florals</option>
                            <option value="Transport">Transport</option>
                            <option value="Equipment">Equipment</option>
                        </select>
                    </div>
                    <div>
                        <label for="expAmount" class="form-label">Amount (₱)</label>
                        <input type="number" id="expAmount" class="form-control" min="1" step="0.01" placeholder="1500" required>
                    </div>
                    <div>
                        <label for="expDesc" class="form-label">Description</label>
                        <input type="text" id="expDesc" class="form-control" placeholder="e.g. Fresh strawberries &amp; crackers" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
