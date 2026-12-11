<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once MODULES_PATH . '/owner/data.php';
require_once MODULES_PATH . '/owner/operations-data.php';

$pageTitle = 'Payments & Expenses';
$ownerPageHeading = 'Payments & Expenses';
$currentPage = 'payments';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

$bookings = get_owner_bookings();
$expenses = get_owner_expenses();

$totalCollected = array_sum(array_column($bookings, 'paid_amount'));
$totalBilled = array_sum(array_column($bookings, 'total_amount'));
$totalBalances = max(0, $totalBilled - $totalCollected);
$totalExpenses = array_sum(array_column($expenses, 'amount'));
$netCashflow = $totalCollected - $totalExpenses;

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Summary Cards -->
<section class="row g-3 mb-4" aria-label="Financial summary">
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Collected Payments</div>
            <div class="fs-4 fw-bold text-olive"><?= e(format_peso($totalCollected)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Unpaid Balances</div>
            <div class="fs-4 fw-bold text-chocolate"><?= e(format_peso($totalBalances)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Logged Expenses</div>
            <div class="fs-4 fw-bold"><?= e(format_peso($totalExpenses)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Net Cashflow</div>
            <div class="fs-4 fw-bold text-olive"><?= e(format_peso($netCashflow)) ?></div>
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
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <?php $bal = max(0, $b['total_amount'] - $b['paid_amount']); ?>
                    <tr>
                        <td class="fw-semibold">#<?= e($b['id']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($b['event_name']) ?></div>
                            <div class="small text-muted-brand"><?= e($b['customer_name']) ?></div>
                        </td>
                        <td><?= e(format_peso($b['total_amount'])) ?></td>
                        <td><?= e(format_peso($b['paid_amount'])) ?></td>
                        <td class="fw-semibold <?= $bal > 0 ? 'text-chocolate' : '' ?>"><?= e(format_peso($bal)) ?></td>
                        <td><?= render_status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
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
            <tbody>
                <?php foreach ($expenses as $exp): ?>
                    <tr>
                        <td><?= e(format_date($exp['date'])) ?></td>
                        <td><span class="badge rounded-pill text-bg-light border text-dark"><?= e($exp['category']) ?></span></td>
                        <td><?= e($exp['description']) ?></td>
                        <td class="fw-semibold"><?= e(format_peso($exp['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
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
                        <input type="number" id="expAmount" class="form-control" min="1" placeholder="1500" required>
                    </div>
                    <div>
                        <label for="expDesc" class="form-label">Description</label>
                        <input type="text" id="expDesc" class="form-control" placeholder="e.g. Fresh strawberries & crackers" required>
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
