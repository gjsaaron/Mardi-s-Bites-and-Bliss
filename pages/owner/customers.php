<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once MODULES_PATH . '/owner/operations-data.php';

$pageTitle = 'Customers';
$ownerPageHeading = 'Customers';
$currentPage = 'customers';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];

$customers = get_owner_customers();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<p class="text-muted-brand mb-4">Customer directory with booking counts, lifetime spend, and repeat-customer recognition.</p>

<div class="row g-4">
    <?php foreach ($customers as $cust): ?>
        <div class="col-md-6">
            <article class="owner-section-card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h5 mb-0"><?= e($cust['name']) ?></h2>
                            <div class="small text-muted-brand"><?= e($cust['id']) ?></div>
                        </div>
                        <?php if ($cust['repeat']): ?>
                            <span class="status-badge status-badge--confirmed">
                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                <span>Repeat Customer</span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <ul class="list-unstyled small d-flex flex-column gap-1 mb-3">
                        <li><i class="bi bi-telephone me-2 text-golden" aria-hidden="true"></i><?= e($cust['phone']) ?></li>
                        <li><i class="bi bi-envelope me-2 text-golden" aria-hidden="true"></i><?= e($cust['email']) ?></li>
                        <li><i class="bi bi-calendar-check me-2 text-olive" aria-hidden="true"></i>Latest Event: <strong><?= e($cust['last_event']) ?></strong></li>
                    </ul>
                </div>

                <div class="card brand-card-warm rounded-4 p-3 d-flex flex-row justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted-brand">Total Bookings</div>
                        <div class="fw-bold"><?= e((string) $cust['bookings_count']) ?> events</div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted-brand">Lifetime Spend</div>
                        <div class="fw-bold text-chocolate"><?= e(format_peso($cust['total_spent'])) ?></div>
                    </div>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
