<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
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
    Welcome back, Mardi. Here is your weekly schedule, prep reminders, stock alerts, and balances.
</p>

<!-- 1. Weekly Schedule -->
<section class="mb-4" aria-labelledby="dash-weekly-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="dash-weekly-heading" class="h4 mb-0">This Week&rsquo;s Schedule</h2>
        <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/owner/calendar.php">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span>Open Calendar</span>
        </a>
    </div>

    <?php if (empty($weeklyEvents)): ?>
        <?= render_empty_state('No Events This Week', 'Your upcoming events for the next 7 days will appear here.', 'bi-calendar-check') ?>
    <?php else: ?>
        <div class="brand-table-wrap">
            <table class="table table-striped brand-table">
                <thead>
                    <tr>
                        <th>Event Date &amp; Time</th>
                        <th>Event &amp; Venue</th>
                        <th>Guests</th>
                        <th>Prep Starts (-3d)</th>
                        <th>Reminder (-2d)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($weeklyEvents as $event): ?>
                        <?php
                        $prepStart = date('M j', strtotime($event['event_date'] . ' -3 days'));
                        $reminderDate = date('M j', strtotime($event['event_date'] . ' -2 days'));
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e(format_date($event['event_date'])) ?></div>
                                <div class="small text-muted-brand"><?= e($event['event_time']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($event['event_name']) ?></div>
                                <div class="small text-muted-brand"><?= e($event['venue']) ?></div>
                            </td>
                            <td><?= e((string) $event['guests']) ?></td>
                            <td class="small"><?= e($prepStart) ?></td>
                            <td class="small"><?= e($reminderDate) ?></td>
                            <td><?= render_status_badge($event['status']) ?></td>
                            <td>
                                <a class="btn btn-brand-outline btn-sm-touch"
                                   href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($event['id']) ?>">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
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

        <div class="d-flex flex-column gap-2">
            <?php foreach ($prepTasks as $task): ?>
                <label class="prep-task-row d-flex flex-wrap justify-content-between align-items-center gap-2 <?= $task['done'] ? 'is-done' : '' ?>">
                    <div class="form-check mb-0">
                        <input class="form-check-input prep-task-checkbox"
                               type="checkbox"
                               data-task-title="<?= e($task['title']) ?>"
                               <?= $task['done'] ? 'checked' : '' ?>>
                        <span class="form-check-label">
                            <span class="fw-semibold prep-task-title d-block"><?= e($task['title']) ?></span>
                            <span class="small text-muted-brand"><?= e($task['event_name']) ?> (#<?= e($task['booking_ref']) ?>)</span>
                        </span>
                    </div>
                    <span class="badge rounded-pill <?= $task['urgent'] ? 'text-bg-warning text-dark' : 'text-bg-light border text-dark' ?>">
                        <?= e($task['due_label']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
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

        <div class="row g-3">
            <?php foreach ($lowStockAlerts as $stock): ?>
                <div class="col-md-4">
                    <div class="card brand-card-warm rounded-4 p-3 h-100 d-flex flex-column justify-content-between gap-2">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h3 class="h6 mb-0"><?= e($stock['item']) ?></h3>
                            <?= render_status_badge($stock['status']) ?>
                        </div>
                        <div class="small text-muted-brand">
                            Current: <strong><?= e((string) $stock['qty']) ?> <?= e($stock['unit']) ?></strong>
                            (Reorder at <?= e((string) $stock['reorder']) ?>)
                        </div>
                        <a class="btn btn-brand btn-sm-touch w-100" href="<?= BASE_URL ?>/pages/owner/inventory.php">
                            Restock Item
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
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
                <?php if (empty($pendingRequests)): ?>
                    <?= render_empty_state('No Pending Requests', 'All booking requests have been reviewed.', 'bi-check2-all') ?>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($pendingRequests as $req): ?>
                            <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold"><?= e($req['event_name']) ?></div>
                                    <div class="small text-muted-brand">
                                        <?= e($req['customer_name']) ?> &middot; <?= e(format_date($req['event_date'])) ?> &middot; <?= e(format_peso($req['total_amount'])) ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= render_status_badge($req['status']) ?>
                                    <a class="btn btn-brand-outline btn-sm-touch"
                                       href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($req['id']) ?>">
                                        Review
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Unpaid Balances -->
        <div class="col-lg-6">
            <div class="owner-section-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h5 mb-0">Unpaid Balances</h3>
                    <a class="small fw-semibold" href="<?= BASE_URL ?>/pages/owner/payments.php">Payments</a>
                </div>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($unpaidBookings as $unpaid): ?>
                        <?php $balance = $unpaid['total_amount'] - $unpaid['paid_amount']; ?>
                        <div class="p-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold"><?= e($unpaid['event_name']) ?></div>
                                <div class="small text-muted-brand">
                                    Paid <?= e(format_peso($unpaid['paid_amount'])) ?> of <?= e(format_peso($unpaid['total_amount'])) ?>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-chocolate"><?= e(format_peso($balance)) ?> due</span>
                                <button type="button"
                                        class="btn btn-brand-outline btn-sm-touch"
                                        data-followup-target="<?= e($unpaid['customer_name']) ?>">
                                    Follow Up
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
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
