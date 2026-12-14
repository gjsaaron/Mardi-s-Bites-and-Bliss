<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';

$pageTitle = 'Calendar';
$ownerPageHeading = 'Event & Prep Calendar';
$currentPage = 'calendar';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-calendar.js'];

$daysInMonth = (int) date('t');

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Conflict Alerts (populated dynamically when capacity is reached) -->
<div id="calConflictAlert" class="alert alert-warning border-warning d-none align-items-start gap-2 mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-5 mt-1" aria-hidden="true"></i>
    <div>
        <strong>Schedule Capacity Alert</strong>
        <div id="calConflictList" class="small"></div>
    </div>
</div>

<!-- View Switcher & Legend -->
<div class="owner-section-card p-3 p-md-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Calendar view mode">
        <button type="button" class="btn btn-brand btn-sm-touch" data-cal-view="month" aria-pressed="true">Month</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-cal-view="week" aria-pressed="false">Week</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-cal-view="day" aria-pressed="false">Day</button>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-3 small">
        <span><span class="cal-pill cal-pill--event d-inline-block px-2">Event Day</span></span>
        <span><span class="cal-pill cal-pill--prep d-inline-block px-2">Prep Starts (-3d)</span></span>
        <span><span class="cal-pill cal-pill--conflict d-inline-block px-2">Full / Blocked</span></span>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="openCapacityModalBtn" data-bs-toggle="modal" data-bs-target="#setCapacityModal">
            <i class="bi bi-sliders2" aria-hidden="true"></i>
            <span>Override Capacity / Block Date</span>
        </button>
    </div>
</div>

<!-- Month View -->
<section data-cal-panel="month" aria-label="Month calendar view">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0" id="calMonthTitle"><?= e(date('F Y')) ?></h2>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calPrevMonth" aria-label="Previous month">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calNextMonth" aria-label="Next month">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div class="owner-calendar-grid d-none d-md-grid mb-2 small fw-semibold text-muted-brand text-center" aria-hidden="true">
        <div>Sun</div>
        <div>Mon</div>
        <div>Tue</div>
        <div>Wed</div>
        <div>Thu</div>
        <div>Fri</div>
        <div>Sat</div>
    </div>
    <div class="owner-calendar-grid" id="calMonthGrid">
        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
            <div class="owner-calendar-cell">
                <div class="d-flex justify-content-between align-items-center small fw-bold">
                    <span><?= e((string) $day) ?></span>
                </div>
            </div>
        <?php endfor; ?>
    </div>
</section>

<!-- Week View -->
<section class="d-none" data-cal-panel="week" aria-label="Week calendar view">
    <h2 class="h4 mb-3">Next 7 Days</h2>
    <div class="row g-3" id="calWeekGrid">
        <div class="col-12">
            <p class="small text-muted-brand mb-0">Loading next 7 days...</p>
        </div>
    </div>
</section>

<!-- Day View -->
<section class="d-none" data-cal-panel="day" aria-label="Day calendar view">
    <h2 class="h4 mb-3">Today &mdash; <?= e(date('l, F j, Y')) ?></h2>
    <div class="owner-section-card p-4" id="calDayBody">
        <p class="text-muted-brand mb-0">Loading today&rsquo;s schedule...</p>
    </div>
</section>

<!-- Override Daily Event Capacity / Block Date Modal (P0-7 / FR-07) -->
<div class="modal fade brand-modal" id="setCapacityModal" tabindex="-1" aria-labelledby="setCapacityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="setCapacityForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="setCapacityModalLabel">Daily Event Capacity / Block Date</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="capDate" class="form-label">Calendar Date</label>
                        <input type="date" id="capDate" class="form-control" required>
                    </div>
                    <div>
                        <label for="capMaxEvents" class="form-label">Max Confirmed Events</label>
                        <input type="number" id="capMaxEvents" class="form-control" min="0" max="50" value="3" required>
                        <div class="form-text">Set to <code>0</code> to block this date completely (default is 3/day).</div>
                    </div>
                    <div>
                        <label for="capNote" class="form-label">Reason / Note (Optional)</label>
                        <input type="text" id="capNote" class="form-control" maxlength="255" placeholder="e.g. Holiday Block / VIP Exclusive">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch" id="saveCapacityBtn">Save Capacity</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
