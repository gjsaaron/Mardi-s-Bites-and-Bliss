<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/packages/data.php';

$pageTitle = 'Our Grazing Tables';
$currentPage = 'tables';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$packages = get_live_catalog_packages();
$categories = array_values(array_unique(array_column($packages, 'category')));

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <header class="text-center mb-4 mb-md-5">
            <h1 class="display-5 mb-2">Our Grazing Tables</h1>
            <p class="text-muted-brand mx-auto mb-4">
                Compare curated packages by occasion and guest capacity. Every table includes styling, serving utensils, and customizable menu touches.
            </p>

            <!-- Category Filter Pills -->
            <div class="d-flex flex-wrap justify-content-center gap-2"
                 role="group"
                 aria-label="Filter packages by category"
                 data-filter-group="packages"
                 data-filter-target=".package-filter-item"
                 data-filter-empty="#packagesEmptyState">
                <button type="button" class="filter-pill active" data-filter-value="all" aria-pressed="true">
                    All Packages
                </button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="filter-pill" data-filter-value="<?= e($category) ?>" aria-pressed="false">
                        <?= e($category) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </header>

        <!-- Package Grid -->
        <div class="row g-4" id="packagesGrid">
            <?php foreach ($packages as $package): ?>
                <div class="col-md-6 col-lg-4 package-filter-item" data-category="<?= e($package['category']) ?>">
                    <?= render_package_card(
                        $package,
                        BASE_URL . '/pages/package-details.php?id=' . urlencode($package['id']),
                        BASE_URL . '/pages/book.php?package=' . urlencode($package['id'])
                    ) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="packagesEmptyState" class="d-none mt-4">
            <?= render_empty_state(
                'No Packages Found',
                'Try choosing another category filter to view available grazing tables.',
                'bi-basket2'
            ) ?>
        </div>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
