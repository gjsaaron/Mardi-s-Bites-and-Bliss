<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/owner/data.php';

$pageTitle = 'Owner Dashboard';
$ownerPageHeading = 'Dashboard';
$currentPage = 'dashboard';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$includeChartJs = true;
$extraJs = ['owner-dashboard.js'];

$allBookings = get_owner_bookings();
$prepTasks = get_preparation_tasks();
$lowStockAlerts = get_low_stock_alerts();
$salesChartData = get_sales_chart_data();

$todayTs = strtotime('today');
$weekEndTs = strtotime('+7 days');

$weeklyEvents = array_filter($allBookings, function (array $b) use ($todayTs, $weekEndTs): bool {
    $ts = strtotime($b['event_date']);
    return $ts !== false && $ts >= $todayTs && $ts <= $weekEndTs && $b['status'] !== 'cancelled';
});

$pendingRequests = array_filter($allBookings, fn(array $b): bool => in_array($b['status'], ['pending', 'for-follow-up'], true));
$unpaidBookings = array_filter($allBookings, fn(array $b): bool => ($b['total_amount'] - $b['paid_amount']) > 0 && $b['status'] !== 'cancelled');

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<p class="text-muted-brand mb-4">
    Welcome back, <span id="dashAdminName">Admin</span>. Here is your live weekly schedule, stock health, pending requests, and balances.
</p>

<!-- Live KPI Summary Cards -->
<section class="row g-3 mb-4" aria-label="Dashboard overview">
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Upcoming (7 Days)</div>
            <div class="fs-4 fw-bold text-olive" id="kpiUpcomingCount">0</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Pending Reviews &amp; Receipts</div>
            <div class="fs-4 fw-bold text-chocolate" id="kpiPendingCount">0</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Low-Stock Alerts</div>
            <div class="fs-4 fw-bold" id="kpiLowStockCount">0</div>
            <div class="small text-muted-brand" id="kpiInventoryTotal">0 tracked items</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="owner-section-card p-3 h-100">
            <div class="small text-muted-brand">Year-to-Date Sales</div>
            <div class="fs-4 fw-bold text-olive" id="kpiTotalSales">₱0.00</div>
        </div>
    </div>
</section>

<!-- 1. Weekly Schedule -->
<section class="mb-4" aria-labelledby="dash-weekly-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="dash-weekly-heading" class="h4 mb-0">This Week&rsquo;s Schedule</h2>
        <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/calendar.php">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span>Open Calendar</span>
        </a>
    </div>

    <div id="dashWeeklyEmpty">
        <?= render_empty_state('No Events This Week', 'Your upcoming events for the next 7 days will appear here.', 'bi-calendar-check') ?>
    </div>
    <div class="brand-table-wrap d-none" id="dashWeeklyTableWrap">
        <table class="table table-striped brand-table">
            <thead>
                <tr>
                    <th>Event Date &amp; Time</th>
                    <th>Event &amp; Venue</th>
                    <th>Client</th>
                    <th>Prep Starts (-3d)</th>
                    <th>Reminder (-2d)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="dashWeeklyBody"></tbody>
        </table>
    </div>
</section>

<!-- 2. Preparation Tasks -->
<section class="mb-4" aria-labelledby="dash-prep-heading">
    <div class="owner-section-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 id="dash-prep-heading" class="h4 mb-1">Preparation Tasks</h2>
                <p class="small text-muted-brand mb-0">Prep starts 3 days before each event; restock &amp; event reminders appear 2 days before.</p>
            </div>
        </div>

        <div class="d-flex flex-column gap-2" id="dashPrepList">
            <p class="small text-muted-brand mb-0">No preparation tasks due in the next 7 days.</p>
        </div>
    </div>
</section>

<!-- 3. Low-Stock Alerts -->
<section class="mb-4" aria-labelledby="dash-stock-heading">
    <div class="owner-section-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 id="dash-stock-heading" class="h4 mb-0">Low-Stock Alerts</h2>
            <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/inventory.php">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <span>Manage Inventory</span>
            </a>
        </div>

        <div class="row g-3" id="dashLowStockGrid">
            <div class="col-12">
                <p class="small text-muted-brand mb-0">All tracked inventory items are currently above reorder thresholds.</p>
            </div>
        </div>
    </div>
</section>

<!-- 4. Pending Requests & Unpaid Balances -->
<section class="mb-4" aria-labelledby="dash-requests-heading">
    <h2 id="dash-requests-heading" class="h4 mb-3">Pending Requests &amp; Unpaid Balances</h2>
    <div class="row g-4">
        <!-- Pending Requests -->
        <div class="col-lg-6">
            <div class="owner-section-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h5 mb-0">Pending Requests</h3>
                    <a class="small fw-semibold" href="<?= BASE_URL ?>/pages/owner/bookings.php">View All</a>
                </div>
                <div id="dashPendingList" class="d-flex flex-column gap-3">
                    <?= render_empty_state('No Pending Requests', 'All booking requests have been reviewed.', 'bi-check2-all') ?>
                </div>
            </div>
        </div>

        <!-- Unpaid Balances -->
        <div class="col-lg-6">
            <div class="owner-section-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h5 mb-0">Unpaid Balances</h3>
                    <a class="small fw-semibold" href="<?= BASE_URL ?>/pages/owner/payments.php">Payments</a>
                </div>
                <div id="dashUnpaidList" class="d-flex flex-column gap-3">
                    <?= render_empty_state('No Unpaid Balances', 'All active bookings are settled.', 'bi-cash-coin') ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4b. Recent Payment Receipts -->
<section class="mb-4" aria-labelledby="dash-receipts-heading">
    <div class="owner-section-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 id="dash-receipts-heading" class="h4 mb-0">Recent Payment Receipts</h2>
            <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/bookings.php">
                <i class="bi bi-journal-check" aria-hidden="true"></i>
                <span>All Bookings</span>
            </a>
        </div>
        <div class="row g-3" id="dashReceiptsGrid">
            <div class="col-12">
                <p class="small text-muted-brand mb-0">No payment receipts uploaded yet.</p>
            </div>
        </div>
    </div>
</section>

<!-- 5. Sales Chart -->
<section aria-labelledby="dash-sales-heading">
    <div class="owner-section-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 id="dash-sales-heading" class="h4 mb-1">Monthly Sales Overview</h2>
                <p class="small text-muted-brand mb-0">Gross grazing table bookings revenue (July &ndash; December)</p>
            </div>
            <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/reports.php">
                <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                <span>Full Reports</span>
            </a>
        </div>
        <div class="sales-chart-wrap">
            <canvas id="ownerSalesChart"
                    aria-label="Monthly sales chart in Philippine Pesos"
                    role="img"
                    data-chart="<?= e(json_encode($salesChartData, JSON_THROW_ON_ERROR)) ?>"></canvas>
        </div>
    </div>
</section>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
