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

<!-- Cash Flow Summary Period & Cards (P1-2 / FR-20) -->
<section class="mb-4" aria-label="Financial summary">
    <div class="d-flex d-md-none justify-content-between align-items-center gap-2 mb-3">
        <span class="fw-semibold small text-muted-brand">Cash Flow Summary Period</span>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-filter-popup-open="cashflowFilterPanel">
            <i class="bi bi-funnel" aria-hidden="true"></i>
            <span>Summary Period</span>
            <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
        </button>
    </div>

    <div class="owner-filter-panel mb-md-3" id="cashflowFilterPanel">
        <div class="owner-filter-dialog owner-section-card p-3 w-100">
            <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h5 mb-0">Summary Period</h2>
                <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <span class="fw-semibold small d-block">Cash Flow Summary Period</span>
                    <span class="small text-muted-brand">Filters Money In, Collectibles, Money Out &amp; Net Cashflow cards</span>
                </div>
                <div class="col-6 col-md-2">
                    <label for="cfFilterFrom" class="form-label small mb-1">From</label>
                    <input type="date" id="cfFilterFrom" class="form-control form-control-sm" value="">
                </div>
                <div class="col-6 col-md-2">
                    <label for="cfFilterTo" class="form-label small mb-1">To</label>
                    <input type="date" id="cfFilterTo" class="form-control form-control-sm" value="">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="button" class="btn btn-brand btn-sm-touch flex-fill" id="cfAllTimeBtn" aria-pressed="true">All Time</button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch flex-fill" id="cfThisYearBtn" aria-pressed="false">This Year</button>
                </div>
            </div>
            <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
                <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply</button>
            </div>
        </div>
    </div>
    <div class="row g-3">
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" id="payBalancesPaginationBar">
        <div class="small text-muted-brand" id="payBalancesPaginationInfo">Showing 0 bookings</div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="payBalancesPrevBtn" disabled>Previous</button>
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="payBalancesNextBtn" disabled>Next</button>
        </div>
    </div>
</section>

<!-- Transactions Ledger (Revenues & Expenses) + Add Expense Button (P1-3 / FR-19) -->
<section aria-labelledby="pay-expenses-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="pay-expenses-heading" class="h4 mb-0">Transactions Ledger (Revenues &amp; Expenses)</h2>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-brand-outline btn-sm-touch d-md-none" data-filter-popup-open="expensesFilterPanel">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Filters</span>
                <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
            </button>
            <button type="button" class="btn btn-brand btn-sm-touch" id="openAddExpenseBtn" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add Expense</span>
            </button>
        </div>
    </div>

    <!-- Ledger Filters -->
    <div class="owner-filter-panel mb-md-3" id="expensesFilterPanel">
        <div class="owner-filter-dialog owner-section-card p-3 w-100">
            <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h3 class="h5 mb-0">Filter Ledger</h3>
                <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Ledger date presets">
                <button type="button" class="btn btn-brand btn-sm-touch" data-exp-preset="all">All</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-exp-preset="week">This Week</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-exp-preset="7d">Last 7 Days</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-exp-preset="month">This Month</button>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label for="expFilterType" class="form-label small mb-1">Type</label>
                    <select id="expFilterType" class="form-select form-select-sm">
                        <option value="">All (In &amp; Out)</option>
                        <option value="Money_Out" selected>Money Out (Expenses)</option>
                        <option value="Money_In">Money In (Revenues)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="expFilterFrom" class="form-label small mb-1">From</label>
                    <input type="date" id="expFilterFrom" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label for="expFilterTo" class="form-label small mb-1">To</label>
                    <input type="date" id="expFilterTo" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-3">
                    <label for="expFilterCategory" class="form-label small mb-1">Category</label>
                    <select id="expFilterCategory" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <option value="Down Payment">Down Payment</option>
                        <option value="Final Balance">Final Balance</option>
                        <option value="Ingredients">Ingredients</option>
                        <option value="Packaging">Packaging</option>
                        <option value="Florals">Florals</option>
                        <option value="Transport">Transport</option>
                        <option value="Equipment">Equipment</option>
                        <option value="Consumables">Consumables</option>
                        <option value="Labor">Labor</option>
                        <option value="Utilities">Utilities</option>
                        <option value="Equipment Maintenance">Equipment Maintenance</option>
                        <option value="Customer Refund">Customer Refund</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="expFilterSearch" class="form-label small mb-1">Search</label>
                    <input type="search" id="expFilterSearch" class="form-control form-control-sm" placeholder="Description, category, or ref #...">
                </div>
            </div>
            <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
                <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply Filters</button>
            </div>
        </div>
    </div>

    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Description / Reference</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="payExpensesBody">
                <tr>
                    <td colspan="6" class="text-center text-muted-brand py-4">Loading ledger...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="small text-muted-brand" id="expPaginationInfo">Showing 0 expenses</div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="expPrevBtn" disabled>Previous</button>
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="expNextBtn" disabled>Next</button>
        </div>
    </div>
</section>

<!-- Add / Edit Expense Modal -->
<div class="modal fade brand-modal" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addExpenseForm" novalidate>
                <input type="hidden" id="expEditId" value="">
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="addExpenseModalLabel">Record Expense</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="expDate" class="form-label">Transaction Date</label>
                        <input type="date" id="expDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <label for="expCategory" class="form-label">Category</label>
                        <select id="expCategory" class="form-select" required>
                            <option value="Ingredients">Ingredients</option>
                            <option value="Packaging">Packaging</option>
                            <option value="Florals">Florals</option>
                            <option value="Transport">Transport</option>
                            <option value="Equipment">Equipment</option>
                            <option value="Consumables">Consumables</option>
                            <option value="Labor">Labor</option>
                            <option value="Utilities">Utilities</option>
                            <option value="Equipment Maintenance">Equipment Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label for="expAmount" class="form-label">Amount (₱)</label>
                        <input type="number" id="expAmount" class="form-control" min="0.01" step="0.01" placeholder="1500" required>
                    </div>
                    <div>
                        <label for="expDesc" class="form-label">Description</label>
                        <input type="text" id="expDesc" class="form-control" maxlength="1000" placeholder="e.g. Fresh strawberries &amp; crackers" required>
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
