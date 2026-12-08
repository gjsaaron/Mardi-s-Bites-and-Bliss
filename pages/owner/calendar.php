<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once MODULES_PATH . '/owner/data.php';
require_once MODULES_PATH . '/owner/operations-data.php';

$pageTitle = 'Calendar';
$ownerPageHeading = 'Event & Prep Calendar';
$currentPage = 'calendar';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-calendar.js'];

$bookings = get_owner_bookings();
$conflicts = get_calendar_conflicts();

// Map events & prep dates by Y-m-d
$eventsByDate = [];
$prepByDate = [];
foreach ($bookings as $b) {
    if ($b['status'] === 'cancelled') {
        continue;
    }
    $eventsByDate[$b['event_date']][] = $b;
    $prepDate = date('Y-m-d', strtotime($b['event_date'] . ' -3 days'));
    $prepByDate[$prepDate][] = $b;
}

$conflictDates = array_column($conflicts, 'date');
$todayIso = date('Y-m-d');
$monthStart = date('Y-m-01');
$daysInMonth = (int) date('t');

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Conflict Alerts -->
<?php if (!empty($conflicts)): ?>
    <div class="alert alert-warning border-warning d-flex align-items-start gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1" aria-hidden="true"></i>
        <div>
            <strong>Schedule Conflict Alert</strong>
            <?php foreach ($conflicts as $conflict): ?>
                <div class="small"><?= e(format_date($conflict['date'])) ?>: <?= e($conflict['message']) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- View Switcher & Legend -->
<div class="owner-section-card p-3 p-md-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Calendar view mode">
        <button type="button" class="btn btn-brand btn-sm-touch" data-cal-view="month" aria-pressed="true">Month</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-cal-view="week" aria-pressed="false">Week</button>
        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-cal-view="day" aria-pressed="false">Day</button>
    </div>

    <div class="d-flex flex-wrap gap-3 small">
        <span><span class="cal-pill cal-pill--event d-inline-block px-2">Event Day</span></span>
        <span><span class="cal-pill cal-pill--prep d-inline-block px-2">Prep Starts (-3d)</span></span>
        <span><span class="cal-pill cal-pill--conflict d-inline-block px-2">Conflict</span></span>
    </div>
</div>

<!-- Month View -->
<section data-cal-panel="month" aria-label="Month calendar view">
    <h2 class="h4 mb-3"><?= e(date('F Y')) ?></h2>
    <div class="owner-calendar-grid">
        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
            <?php
            $iso = date('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $isToday = $iso === $todayIso;
            $hasConflict = in_array($iso, $conflictDates, true);
            $dayEvents = $eventsByDate[$iso] ?? [];
            $dayPreps = $prepByDate[$iso] ?? [];
            ?>
            <div class="owner-calendar-cell <?= $isToday ? 'is-today' : '' ?> <?= $hasConflict ? 'has-conflict' : '' ?>">
                <div class="d-flex justify-content-between align-items-center small fw-bold">
                    <span><?= e((string) $day) ?></span>
                    <?php if ($isToday): ?>
                        <span class="badge rounded-pill text-bg-success">Today</span>
                    <?php elseif ($hasConflict): ?>
                        <span class="cal-pill cal-pill--conflict">Conflict</span>
                    <?php endif; ?>
                </div>
                <?php foreach ($dayEvents as $ev): ?>
                    <a class="cal-pill cal-pill--event"
                       href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($ev['id']) ?>"
                       title="<?= e($ev['event_name']) ?>">
                        <?= e($ev['event_name']) ?>
                    </a>
                <?php endforeach; ?>
                <?php foreach ($dayPreps as $pr): ?>
                    <a class="cal-pill cal-pill--prep"
                       href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($pr['id']) ?>"
                       title="Prep: <?= e($pr['event_name']) ?>">
                        Prep: <?= e($pr['event_name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>

<!-- Week View -->
<section class="d-none" data-cal-panel="week" aria-label="Week calendar view">
    <h2 class="h4 mb-3">Next 7 Days</h2>
    <div class="row g-3">
        <?php for ($offset = 0; $offset < 7; $offset++): ?>
            <?php
            $iso = date('Y-m-d', strtotime("+{$offset} days"));
            $dayEvents = $eventsByDate[$iso] ?? [];
            $dayPreps = $prepByDate[$iso] ?? [];
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="owner-section-card p-3 h-100">
                    <div class="fw-bold mb-2"><?= e(date('D, M j', strtotime($iso))) ?></div>
                    <?php if (empty($dayEvents) && empty($dayPreps)): ?>
                        <p class="small text-muted-brand mb-0">No events or prep scheduled.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($dayEvents as $ev): ?>
                                <a class="cal-pill cal-pill--event p-2" href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($ev['id']) ?>">
                                    Event: <?= e($ev['event_name']) ?> (<?= e($ev['event_time']) ?>)
                                </a>
                            <?php endforeach; ?>
                            <?php foreach ($dayPreps as $pr): ?>
                                <a class="cal-pill cal-pill--prep p-2" href="<?= BASE_URL ?>/pages/owner/booking-details.php?id=<?= urlencode($pr['id']) ?>">
                                    Prep Starts: <?= e($pr['event_name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endfor; ?>
    </div>
</section>

<!-- Day View -->
<section class="d-none" data-cal-panel="day" aria-label="Day calendar view">
    <h2 class="h4 mb-3">Today &mdash; <?= e(date('l, F j, Y')) ?></h2>
    <div class="owner-section-card p-4">
        <?php
        $todayEvents = $eventsByDate[$todayIso] ?? [];
        $todayPreps = $prepByDate[$todayIso] ?? [];
        ?>
        <?php if (empty($todayEvents) && empty($todayPreps)): ?>
            <p class="text-muted-brand mb-0">No events or prep start milestones scheduled for today. Check the Week view for upcoming +2d and +3d events.</p>
        <?php else: ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($todayEvents as $ev): ?>
                    <div class="p-3 rounded border bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold"><?= e($ev['event_name']) ?></div>
                            <div class="small text-muted-brand"><?= e($ev['event_time']) ?> &middot; <?= e($ev['venue']) ?></div>
                        </div>
                        <?= render_status_badge($ev['status']) ?>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($todayPreps as $pr): ?>
                    <div class="p-3 rounded border bg-white">
                        <strong>Prep Starts Today:</strong> <?= e($pr['event_name']) ?> (Event on <?= e(format_date($pr['event_date'])) ?>)
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
