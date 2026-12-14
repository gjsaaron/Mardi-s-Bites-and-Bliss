<?php
/**
 * Customer footer + shared scripts.
 *
 * Optional variable:
 * - $extraJs (array<string>): Additional script paths relative to ASSETS_URL . '/js/'
 */
$additionalJs = isset($extraJs) && is_array($extraJs) ? $extraJs : [];
$footerSettings = class_exists('SettingsService') ? SettingsService::getSettings() : [
    'business_name'  => APP_NAME,
    'tagline'        => APP_TAGLINE,
    'contact_mobile' => '+63 917 555 0148',
    'contact_email'  => 'hello@mardisbites.ph',
];
$footerBrandName = (string) ($footerSettings['business_name'] ?? APP_NAME);
$footerTagline = trim((string) ($footerSettings['tagline'] ?? '')) ?: APP_TAGLINE;
$footerPhone = (string) ($footerSettings['contact_mobile'] ?? '+63 917 555 0148');
$footerEmail = (string) ($footerSettings['contact_email'] ?? 'hello@mardisbites.ph');
?>
<footer class="customer-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="brand-logo-link mb-3" href="<?= BASE_URL ?>/index.php" aria-label="<?= e($footerBrandName) ?> Home">
                    <img src="<?= ASSETS_URL ?>/images/logo.png" alt="<?= e($footerBrandName) ?>" class="brand-logo-img">
                </a>
                <p class="text-muted-brand mb-0">
                    <?= e($footerTagline) ?> &mdash; handcrafted grazing tables and artisanal platters across Metro Manila &amp; nearby provinces.
                </p>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="h6 mb-3">Explore</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/grazing-tables.php">Our Grazing Tables</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/gallery.php">Gallery</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/about.php">About</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="h6 mb-3">Booking &amp; Support</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="<?= BASE_URL ?>/pages/book.php">Book a Grazing Table</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/contact.php">Contact &amp; FAQs</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/style-guide.php">UI Style Guide</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/owner/login.php">Owner Portal</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h2 class="h6 mb-3">Get in Touch</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 text-muted-brand mb-0">
                    <li><i class="bi bi-telephone me-2" aria-hidden="true"></i><?= e($footerPhone) ?></li>
                    <li><i class="bi bi-envelope me-2" aria-hidden="true"></i><?= e($footerEmail) ?></li>
                    <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>Quezon City, Metro Manila</li>
                </ul>
            </div>
        </div>

        <hr class="brand-divider">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted-brand">
            <span>&copy; <?= date('Y') ?> <?= e($footerBrandName) ?>. All rights reserved.</span>
            <span>Prices in Philippine Pesos (₱)</span>
        </div>
    </div>
</footer>

<?php require SHARED_PATH . '/components/modals.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="<?= ASSETS_URL ?>/js/components.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/components.js') ?: 1 ?>"></script>
<script src="<?= ASSETS_URL ?>/js/main.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/main.js') ?: 1 ?>"></script>
<?php foreach ($additionalJs as $jsFile): ?>
    <script src="<?= ASSETS_URL ?>/js/<?= e($jsFile) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/' . $jsFile) ?: 1 ?>"></script>
<?php endforeach; ?>
</body>

</html>
