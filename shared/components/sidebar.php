<?php
/**
 * Owner portal shell: Olive Green sidebar (becomes offcanvas on mobile) + Top bar.
 * Opens <div class="owner-shell"> and <main class="owner-content">; close with owner-footer.php.
 *
 * Optional variables:
 * - $currentPage (string): active sidebar key
 * - $ownerPageHeading (string): heading shown in the top bar
 */
$activeOwnerNav = $currentPage ?? 'dashboard';
$topHeading = $ownerPageHeading ?? ($pageTitle ?? 'Dashboard');

$ownerMenuItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'href' => BASE_URL . '/pages/owner/dashboard.php'],
    ['key' => 'bookings', 'label' => 'Bookings', 'icon' => 'bi-journal-check', 'href' => BASE_URL . '/pages/owner/bookings.php'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3', 'href' => BASE_URL . '/pages/owner/calendar.php'],
    ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'href' => BASE_URL . '/pages/owner/inventory.php'],
    ['key' => 'packages', 'label' => 'Packages & Add-ons', 'icon' => 'bi-basket2', 'href' => BASE_URL . '/pages/owner/packages.php'],
    ['key' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'href' => BASE_URL . '/pages/owner/customers.php'],
    ['key' => 'payments', 'label' => 'Payments & Expenses', 'icon' => 'bi-cash-stack', 'href' => BASE_URL . '/pages/owner/payments.php'],
    ['key' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart-line', 'href' => BASE_URL . '/pages/owner/reports.php'],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'bi-gear', 'href' => BASE_URL . '/pages/owner/settings.php'],
];
?>
<a class="skip-link" href="#owner-main-content">Skip to main content</a>
<div class="owner-shell">
    <!-- Olive Green Sidebar (static >= lg, offcanvas < lg) -->
    <aside class="owner-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="ownerSidebar" aria-label="Owner navigation">
        <div class="offcanvas-header d-lg-none">
            <span class="font-heading fs-5 text-white"><?= e(APP_NAME) ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#ownerSidebar" aria-label="Close menu"></button>
        </div>

        <div class="p-3 d-flex flex-column h-100">
            <div class="mb-4 d-none d-lg-block">
                <a class="brand-logo-link" href="<?= BASE_URL ?>/pages/owner/dashboard.php" aria-label="<?= e(APP_NAME) ?> Owner Dashboard">
                    <img src="<?= ASSETS_URL ?>/images/logo.png" alt="<?= e(APP_NAME) ?>" class="brand-logo-img brand-logo-img--sidebar">
                </a>
            </div>

            <nav class="d-flex flex-column gap-1 flex-grow-1" aria-label="Owner sections">
                <?php foreach ($ownerMenuItems as $item): ?>
                    <a class="owner-nav-link <?= nav_active($activeOwnerNav, $item['key']) ?>"
                       <?= nav_aria_current($activeOwnerNav, $item['key']) ?>
                       href="<?= e($item['href']) ?>">
                        <i class="bi <?= e($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <hr class="border-light opacity-25 my-3">
            <a class="owner-nav-link" href="<?= BASE_URL ?>/pages/owner/login.php" data-owner-logout>
                <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                <span>Log Out</span>
            </a>
        </div>
    </aside>

    <!-- Main Owner Column -->
    <div class="owner-main">
        <header class="owner-topbar">
            <div class="d-flex align-items-center gap-2 flex-grow-1 owner-topbar-title">
                <button class="btn owner-floating-hamburger d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#ownerSidebar" aria-controls="ownerSidebar"
                        aria-label="Open owner menu">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
                <h1 class="h4 mb-0"><?= e($topHeading) ?></h1>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto owner-topbar-actions">
                <div class="dropdown">
                    <button class="btn btn-brand-outline btn-sm-touch position-relative" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        <span class="badge rounded-pill bg-danger ms-1 d-none" id="ownerNotifBadge">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg owner-notif-menu" id="ownerNotifMenu">
                        <li class="owner-notif-header"><span>Reminders &amp; Alerts</span></li>
                        <li><span class="dropdown-item-text small text-muted-brand px-3 py-2">Loading notifications...</span></li>
                    </ul>
                </div>

                <div class="dropdown">
                    <button class="btn btn-brand-outline btn-sm-touch dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline" id="ownerAdminName">Admin</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/pages/owner/settings.php">Settings</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/index.php">View Customer Site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/pages/owner/login.php" data-owner-logout>Log Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main id="owner-main-content" class="owner-content">
