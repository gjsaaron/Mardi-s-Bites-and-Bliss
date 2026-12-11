<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/owner/data.php';

$pageTitle = 'Bookings';
$ownerPageHeading = 'Bookings';
$currentPage = 'bookings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-bookings.js'];

$bookings = get_owner_bookings();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Search & Filter Bar -->
<section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Search and filter bookings">
    <div class="row g-3 align-items-end">
        <div class="col-md-7">
            <label for="bookingsSearchInput" class="form-label">Search Bookings</label>
            <input type="search"
                   id="bookingsSearchInput"
                   class="form-control"
                   placeholder="Search by reference #, event name, customer, or venue...">
        </div>
        <div class="col-md-5">
            <label for="bookingsStatusFilter" class="form-label">Filter by Status</label>
            <select id="bookingsStatusFilter" class="form-select">
                <option value="all">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="awaiting-payment">Awaiting Payment</option>
                <option value="confirmed">Confirmed</option>
                <option value="for-follow-up">For Follow-up</option>
                <option value="rescheduled">Rescheduled</option>
                <option value="cancelled">Cancelled</option>
                <option value="completed">Completed</option>
            </select>
        </div>
    </div>
</section>

<!-- Bookings Table -->
<div class="brand-table-wrap" id="bookingsTableWrap">
    <table class="table table-striped brand-table">
        <thead>
            <tr>
                <th>Reference</th>
                <th>Event &amp; Customer</th>
                <th>Event Date &amp; Prep</th>
                <th>Guests</th>
                <th>Total / Balance</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
                <?php
                $balance = $booking['total_amount'] - $booking['paid_amount'];
                $prepStart = date('M j', strtotime($booking['event_date'] . ' -3 days'));
                $searchHaystack = implode(' ', [
                    $booking['id'],
                    $booking['event_name'],
                    $booking['customer_name'],
                    $booking['venue'],
                    $booking['package_name'],
                ]);
                ?>
                <tr class="booking-table-row"
                    data-status="<?= e($booking['status']) ?>"
                    data-search="<?= e($searchHaystack) ?>">
                    <td class="fw-semibold text-nowrap">#<?= e($booking['id']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($booking['event_name']) ?></div>
                        <div class="small text-muted-brand"><?= e($booking['customer_name']) ?> &middot; <?= e($booking['venue']) ?></div>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= e(format_date($booking['event_date'])) ?> (<?= e($booking['event_time']) ?>)</div>
                        <div class="small text-muted-brand">Prep starts <?= e($prepStart) ?></div>
                    </td>
                    <td><?= e((string) $booking['guests']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e(format_peso($booking['total_amount'])) ?></div>
                        <div class="small <?= $balance > 0 ? 'text-chocolate fw-semibold' : 'text-muted-brand' ?>">
                            <?= $balance > 0 ? e(format_peso($balance)) . ' balance' : 'Fully paid' ?>
                        </div>
                    </td>
                    <td><?= render_status_badge($booking['status']) ?></td>
                    <td>
                        <a class="btn btn-brand-outline btn-sm-touch"
                           href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($booking['id']) ?>">
                            View Details
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="bookingsEmptyState" class="d-none mt-4">
    <?= render_empty_state(
        'No Matching Bookings',
        'Try clearing your search text or choosing another status filter.',
        'bi-journal-x'
    ) ?>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
