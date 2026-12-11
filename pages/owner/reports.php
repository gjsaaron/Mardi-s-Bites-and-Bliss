<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once MODULES_PATH . '/owner/data.php';
require_once MODULES_PATH . '/owner/operations-data.php';

$pageTitle = 'Reports';
$ownerPageHeading = 'Sales & Operations Reports';
$currentPage = 'reports';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$includeChartJs = true;
$extraJs = ['owner-reports.js'];

$reports = get_reports_summary();
$bookings = get_owner_bookings();

$chartPayload = [
    'labels' => array_column($reports['monthly'], 'period'),
    'revenue' => array_column($reports['monthly'], 'revenue'),
    'expenses' => array_column($reports['monthly'], 'expenses'),
];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Date Filter & Period Switcher -->
<section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Report filters">
    <div class="row g-3 align-items-end">
        <div class="col-md-5">
            <span class="form-label d-block">Summary View</span>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-brand btn-sm-touch" data-report-view="weekly">Weekly</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="monthly">Monthly</button>
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-report-view="per-event">Per-Event</button>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label for="reportStartDate" class="form-label">From</label>
            <input type="date" id="reportStartDate" class="form-control" value="<?= e(date('Y-m-01')) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label for="reportEndDate" class="form-label">To</label>
            <input type="date" id="reportEndDate" class="form-control" value="<?= e(date('Y-m-t')) ?>">
        </div>
    </div>
</section>

<!-- Revenue vs Expenses Chart -->
<section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Revenue vs Expenses Chart">
    <h2 class="h4 mb-3">Revenue vs. Expenses</h2>
    <div class="sales-chart-wrap">
        <canvas id="ownerReportsChart"
                role="img"
                aria-label="Bar chart comparing monthly revenue and expenses"
                data-chart="<?= e(json_encode($chartPayload, JSON_THROW_ON_ERROR)) ?>"></canvas>
    </div>
</section>

<!-- Weekly Table -->
<section data-report-panel="weekly" aria-label="Weekly summary">
    <h2 class="h4 mb-3">Weekly Summary</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Period</th>
                    <th>Events</th>
                    <th>Revenue</th>
                    <th>Expenses</th>
                    <th>Net</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports['weekly'] as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['period']) ?></td>
                        <td><?= e((string) $row['events']) ?></td>
                        <td><?= e(format_peso($row['revenue'])) ?></td>
                        <td><?= e(format_peso($row['expenses'])) ?></td>
                        <td class="fw-bold text-olive"><?= e(format_peso($row['revenue'] - $row['expenses'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Monthly Table -->
<section class="d-none" data-report-panel="monthly" aria-label="Monthly summary">
    <h2 class="h4 mb-3">Monthly Summary</h2>
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Events</th>
                    <th>Revenue</th>
                    <th>Expenses</th>
                    <th>Net</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports['monthly'] as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['period']) ?></td>
                        <td><?= e((string) $row['events']) ?></td>
                        <td><?= e(format_peso($row['revenue'])) ?></td>
                        <td><?= e(format_peso($row['expenses'])) ?></td>
                        <td class="fw-bold text-olive"><?= e(format_peso($row['revenue'] - $row['expenses'])) ?></td>
                    </tr>
                <?php endforeach; ?>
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
                    <th>Guests</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-semibold">#<?= e($b['id']) ?></td>
                        <td><?= e($b['event_name']) ?></td>
                        <td><?= e((string) $b['guests']) ?></td>
                        <td><?= e(format_peso($b['total_amount'])) ?></td>
                        <td><?= e(format_peso($b['paid_amount'])) ?></td>
                        <td><?= render_status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
