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

<!-- Mobile Filter + Export Bar -->
<div class="d-flex d-md-none justify-content-between align-items-center gap-2 mb-3">
    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-filter-popup-open="reportsFilterPanel">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span>Filters</span>
        <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
    </button>
    <a class="btn btn-brand-outline btn-sm-touch"
       href="<?= BASE_URL ?>/api/finance/export_csv.php?report_type=cashflow&date_from=<?= e(date('Y-01-01')) ?>&date_to=<?= e(date('Y-12-31')) ?>"
       id="exportCsvLinkMobile">
        <i class="bi bi-download" aria-hidden="true"></i>
        <span>Export CSV</span>
    </a>
</div>

<!-- Date Filter & Period Switcher -->
<section class="owner-filter-panel mb-md-4" id="reportsFilterPanel" aria-label="Report filters">
    <div class="owner-filter-dialog owner-section-card p-3 p-md-4 w-100">
        <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Filter Reports</h2>
            <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
        </div>
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <span class="form-label d-block">Summary View</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-brand btn-sm-touch" data-report-view="monthly">Monthly</button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="by-package">By Package</button>
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="per-event">Per-Event</button>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label for="reportStartDate" class="form-label">From</label>
                <input type="date" id="reportStartDate" class="form-control" value="<?= e(date('Y-01-01')) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="reportEndDate" class="form-label">To</label>
                <input type="date" id="reportEndDate" class="form-control" value="<?= e(date('Y-12-31')) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="reportExportType" class="form-label">CSV Type</label>
                <select id="reportExportType" class="form-select">
                    <option value="cashflow">Cash Flow</option>
                    <option value="sales">Monthly Sales</option>
                    <option value="bookings">Bookings</option>
                    <option value="expenses">Expenses</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <a id="exportCsvLink"
                   class="btn btn-brand-outline btn-sm-touch w-100"
                   href="<?= BASE_URL ?>/api/finance/export_csv.php?report_type=cashflow&date_from=<?= e(date('Y-01-01')) ?>&date_to=<?= e(date('Y-12-31')) ?>"
                   title="Export CSV">
                    <i class="bi bi-download" aria-hidden="true"></i>
                    <span class="ms-1">Export CSV</span>
                </a>
            </div>
        </div>
        <div class="mt-3">
            <label for="reportEventsSearch" class="form-label small mb-1">Search Per-Event Bookings</label>
            <input type="search" id="reportEventsSearch" class="form-control form-control-sm" placeholder="Filter Per-Event table by reference #, customer, event type, or venue...">
        </div>
        <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
            <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply Filters</button>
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

<!-- Historical Excel (.xlsx) Importer (P0-5 / FR-21) -->
<section id="excelImporterSection" class="owner-section-card p-3 p-md-4 mt-4" aria-labelledby="excel-import-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <h2 id="excel-import-heading" class="h4 mb-1">Historical Excel Import (.xlsx)</h2>
            <p class="small text-muted-brand mb-0">
                Supports both the <code>Mardis.xlsx</code> GRAZING tab layout and standard 3-tab (Bookings, Stock, Expenses) workbooks (max 10 MB).
            </p>
        </div>
    </div>

    <form id="excelPreviewForm" class="row g-2 align-items-end mt-1" novalidate>
        <div class="col-md-8">
            <label for="excelImportFile" class="form-label small mb-1">Choose Excel Workbook (.xlsx)</label>
            <input type="file" id="excelImportFile" class="form-control" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
        </div>
        <div class="col-md-4 d-grid">
            <button type="submit" class="btn btn-brand" id="excelPreviewBtn">
                <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                <span>Upload &amp; Preview</span>
            </button>
        </div>
    </form>

    <div id="excelCommitResult" class="alert alert-success mt-3 mb-0 small d-none"></div>

    <div id="excelPreviewPanel" class="mt-4 d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div id="excelPreviewSummary" class="d-flex flex-wrap gap-2"></div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-brand-outline btn-sm-touch" id="excelResetBtn">Clear Preview</button>
                <button type="button" class="btn btn-brand-olive btn-sm-touch" id="excelCommitBtn">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Confirm &amp; Commit Import</span>
                </button>
            </div>
        </div>
        <div id="excelErrorsBox" class="alert alert-warning small d-none"></div>
        <div id="excelPreviewTables" class="d-flex flex-column gap-3"></div>
    </div>
</section>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
