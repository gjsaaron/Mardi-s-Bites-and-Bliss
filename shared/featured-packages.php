<?php
/**
 * Featured Packages section for the Home page.
 */
require_once SHARED_PATH . '/components/cards.php';
require_once MODULES_PATH . '/packages/data.php';
$packages = $packages ?? array_filter(get_live_catalog_packages(), fn(array $pkg): bool => !empty($pkg['featured']));
?>
<div class="container">
    <section class="mb-5" aria-labelledby="packages-heading">
        <div class="text-center mb-4">
            <h2 id="packages-heading" class="h2 section-heading-rule mb-2">Our Grazing Tables</h2>
            <p class="text-muted-brand mb-0">
                Compare curated spreads by guest count and style, or customize with add-ons.
            </p>
        </div>
        <div class="row g-4">
            <?php foreach ($packages as $package): ?>
                <div class="col-md-6 col-lg-4">
                    <?= render_package_card(
                        $package,
                        BASE_URL . '/pages/package-details.php?id=' . urlencode($package['id']),
                        BASE_URL . '/pages/book.php?package=' . urlencode($package['id'])
                    ) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/grazing-tables.php">
                <span>See All Packages &amp; Filters</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </section>
</div>
