<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';

$pageTitle = 'Reports';
$ownerPageHeading = 'Sales & Operations Reports';
$currentPage = 'reports';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$includeChartJs = true;
$extraJs = ['owner-reports.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Date Filter & Period Switcher -->
<section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Report filters">
    <div class="row g-3 align-items-end">
        <div class="col-md-5">
            <span class="form-label d-block">Summary View</span>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-brand btn-sm-touch" data-report-view="monthly">Monthly</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="by-package">By Package</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="per-event">Per-Event</button>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label for="reportStartDate" class="form-label">From</label>
            <input type="date" id="reportStartDate" class="form-control" value="<?= e(date('Y-01-01')) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label for="reportEndDate" class="form-label">To</label>
            <input type="date" id="reportEndDate" class="form-control" value="<?= e(date('Y-12-31')) ?>">
        </div>
        <div class="col-12 col-md-1 text-md-end">
            <a id="exportCsvLink"
               class="btn btn-brand-outline btn-sm-touch w-100"
               href="<?= BASE_URL ?>/api/finance/export_csv.php?report_type=cashflow&date_from=<?= e(date('Y-01-01')) ?>&date_to=<?= e(date('Y-12-31')) ?>"
               title="Export Cashflow CSV">
                <i class="bi bi-download" aria-hidden="true"></i>
                <span class="d-md-none ms-1">Export CSV</span>
            </a>
        </div>
    </div>
</section>

<!-- Revenue vs Expenses Chart -->
<section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Revenue Chart">
    <h2 class="h4 mb-3">Sales Overview</h2>
    <div class="sales-chart-wrap">
        <canvas id="ownerReportsChart"
                role="img"
                aria-label="Bar chart of monthly sales"></canvas>
    </div>
</section>

<!-- Monthly Table -->
<section data-report-panel="monthly" aria-label="Monthly summary">
    <h2 class="h4 mb-3">Monthly Summary</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Bookings</th>
                    <th>Sales</th>
                </tr>
            </thead>
            <tbody id="reportMonthlyBody">
                <tr><td colspan="3" class="text-center text-muted-brand py-4">Loading monthly summary...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- By Package Table -->
<section class="d-none" data-report-panel="by-package" aria-label="By package summary">
    <h2 class="h4 mb-3">Sales by Package</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Package</th>
                    <th>Bookings</th>
                    <th>Total Sales</th>
                </tr>
            </thead>
            <tbody id="reportPackageBody">
                <tr><td colspan="3" class="text-center text-muted-brand py-4">Loading package summary...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Per-Event Table -->
<section class="d-none" data-report-panel="per-event" aria-label="Per-event summary">
    <h2 class="h4 mb-3">Per-Event Summary</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="reportEventsBody">
                <tr><td colspan="6" class="text-center text-muted-brand py-4">Loading event summary...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Historical Excel (.xlsx) Importer -->
<section class="owner-section-card p-3 p-md-4 mt-4" aria-labelledby="excel-import-heading">
    <h2 id="excel-import-heading" class="h4 mb-1">Import Historical Records (.xlsx)</h2>
    <p class="small text-muted-brand mb-3">Upload a workbook (supports <code>Mardis.xlsx</code> format or 3-tab <code>Bookings</code> / <code>Stock</code> / <code>Expenses</code>). Preview valid rows before committing.</p>
    <form id="excelPreviewForm" class="row g-2 align-items-end mb-3" novalidate>
        <div class="col-md-8">
            <label for="excelImportFile" class="form-label small">Excel File (.xlsx, max 10 MB)</label>
            <input type="file" id="excelImportFile" class="form-control" accept=".xlsx" required>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-brand w-100" id="excelPreviewBtn">
                <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                <span>Preview Import</span>
            </button>
        </div>
    </form>

    <div id="excelPreviewResult" class="d-none">
        <div class="d-flex flex-wrap gap-2 mb-3" id="excelPreviewCounts"></div>
        <div id="excelPreviewErrors" class="alert alert-warning small py-2 px-3 d-none"></div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-brand-olive" id="excelCommitBtn">
                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                <span>Confirm &amp; Commit Import</span>
            </button>
            <button type="button" class="btn btn-brand-outline" id="excelCancelPreviewBtn">Clear Preview</button>
        </div>
    </div>
</section>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
