<?php
/**
 * Customer navigation bar:
 * Logo placeholder + Home, Our Grazing Tables, Gallery, About, Contact + Book Now pill button.
 * Collapses cleanly on mobile with >= 44px touch targets.
 *
 * Optional variable: $currentPage (string) e.g. 'home', 'tables', 'gallery', 'about', 'contact', 'book', 'style-guide'
 */
$activeNav = $currentPage ?? '';
$navSiteSettings = class_exists('SettingsService') ? SettingsService::getSettings() : ['business_name' => APP_NAME];
$navBrandName = (string) ($navSiteSettings['business_name'] ?? APP_NAME);
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<nav class="navbar navbar-expand-lg customer-navbar sticky-top" aria-label="Customer navigation">
    <div class="container position-relative">
        <a class="brand-logo-link brand-logo-curve" href="<?= BASE_URL ?>/index.php" aria-label="<?= e($navBrandName) ?> Home">
            <img src="<?= ASSETS_URL ?>/images/logo.png" alt="<?= e($navBrandName) ?>" class="brand-logo-img">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#customerNavbar"
            aria-controls="customerNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="customerNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= nav_active($activeNav, 'home') ?>" <?= nav_aria_current($activeNav, 'home') ?>
                       href="<?= BASE_URL ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active($activeNav, 'tables') ?>" <?= nav_aria_current($activeNav, 'tables') ?>
                       href="<?= BASE_URL ?>/pages/grazing-tables.php">Our Packages</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active($activeNav, 'gallery') ?>" <?= nav_aria_current($activeNav, 'gallery') ?>
                       href="<?= BASE_URL ?>/pages/gallery.php">Gallery</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active($activeNav, 'about') ?>" <?= nav_aria_current($activeNav, 'about') ?>
                       href="<?= BASE_URL ?>/pages/about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active($activeNav, 'contact') ?>" <?= nav_aria_current($activeNav, 'contact') ?>
                       href="<?= BASE_URL ?>/pages/contact.php">Contact</a>
                </li>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2 ms-lg-auto">
                <a class="btn btn-brand-outline btn-nav-track" href="<?= BASE_URL ?>/pages/track.php">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Track Your Booking</span>
                </a>
                <a class="btn btn-brand btn-nav-book" href="<?= BASE_URL ?>/pages/book.php">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Book Now</span>
                </a>
            </div>
        </div>
    </div>
</nav>
