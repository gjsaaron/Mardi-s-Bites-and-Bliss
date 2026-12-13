<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';

$pageTitle = 'Bookings';
$ownerPageHeading = 'Bookings';
$currentPage = 'bookings';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-bookings.js'];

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
                   placeholder="Search by reference #, event type, customer, or venue...">
        </div>
        <div class="col-md-5">
            <label for="bookingsStatusFilter" class="form-label">Filter by Status</label>
            <select id="bookingsStatusFilter" class="form-select">
                <option value="all">All Statuses</option>
                <option value="Pending Review">Pending Review</option>
                <option value="Quote Sent">Quote Sent</option>
                <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                <option value="Confirmed">Confirmed</option>
                <option value="Rescheduled">Rescheduled</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
                <option value="Rejected">Rejected</option>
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
                <th>Event Date &amp; Package</th>
                <th>Total / Balance</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="bookingsTableBody">
            <tr>
                <td colspan="6" class="text-center text-muted-brand py-4">Loading bookings...</td>
            </tr>
        </tbody>
    </table>
</div>

<div id="bookingsEmptyState" class="d-none mt-4">
    <?= render_empty_state(
        'No Matching Bookings',
        'No bookings match your current search or status filter.',
        'bi-journal-x'
    ) ?>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
