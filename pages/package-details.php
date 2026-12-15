<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/packages/data.php';

$requestedId = trim((string) ($_GET['id'] ?? ''));
$allPackages = get_live_catalog_packages();
$package = null;
foreach ($allPackages as $candidate) {
    if ((string) $candidate['id'] === $requestedId) {
        $package = $candidate;
        break;
    }
}
if ($package === null && $requestedId === '') {
    $package = $allPackages[0] ?? null;
}
$addons = get_live_catalog_addons();

$pageTitle = $package ? $package['name'] : 'Package Not Found';
$currentPage = 'tables';
$extraCss = ['customer.css'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <nav aria-label="Breadcrumb" class="mb-4">
            <ol class="breadcrumb customer-breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/grazing-tables.php">Our Grazing Tables</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($package ? $package['name'] : 'Not Found') ?></li>
            </ol>
        </nav>

        <?php if (!$package): ?>
            <?= render_empty_state(
                'Package Not Found',
                'We could not find the grazing table package you selected. Browse all packages to choose your spread.',
                'bi-basket2',
                'Browse Grazing Tables',
                BASE_URL . '/pages/grazing-tables.php'
            ) ?>
        <?php else: ?>
            <div class="row g-4 g-lg-5 align-items-start">
                <!-- Photo Column -->
                <div class="col-lg-6">
                    <div class="card brand-card rounded-4 shadow-sm p-3 mb-3 package-hero-photo" id="packageHeroPhotoWrap">
                        <?= render_photo_placeholder(
                            $package['name'] . ' — Main Photo',
                            'Package Hero Photo Placeholder',
                            'hero',
                            $package['image'] ?? null
                        ) ?>
                    </div>
                    <?php
                    $defaultBottomThumbs = [
                        ['label' => 'Cheese & Charcuterie', 'sub' => 'Detail 1', 'src' => ASSETS_URL . '/images/757665902_122180908688857549_5880551058234479526_n.jpg'],
                        ['label' => 'Table Styling', 'sub' => 'Detail 2', 'src' => ASSETS_URL . '/images/784351570_122184498842857549_8262113574241140221_n.jpg'],
                        ['label' => 'Dips & Pastries', 'sub' => 'Detail 3', 'src' => ASSETS_URL . '/images/785080722_122184498818857549_540331355982003667_n.jpg'],
                    ];
                    $customGallery = !empty($package['has_custom_images']) ? array_values((array) ($package['gallery'] ?? [])) : [];
                    ?>
                    <div class="row g-2" id="packageThumbsRow">
                        <?php foreach ($defaultBottomThumbs as $tIdx => $thumb): ?>
                            <div class="col-4 package-thumb-photo" role="button" tabindex="0" title="Click to view in main photo">
                                <?= render_photo_placeholder(
                                    $thumb['label'],
                                    $thumb['sub'],
                                    'thumb',
                                    $customGallery[$tIdx] ?? $thumb['src']
                                ) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Details Column -->
                <div class="col-lg-6">
                    <div class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5">
                        <span class="badge rounded-pill text-bg-light border text-dark mb-2">
                            <?= e($package['category']) ?>
                        </span>
                        <h1 class="h2 mb-2"><?= e($package['name']) ?></h1>
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                            <span class="fs-3 fw-bold text-chocolate">From <?= e(format_peso($package['price'])) ?></span>
                            <span class="text-muted-brand small">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>
                                <?= e(format_guest_range((int) $package['min_guests'], (int) $package['max_guests'])) ?>
                            </span>
                            <span class="text-muted-brand small">
                                <i class="bi bi-rulers me-1" aria-hidden="true"></i>
                                <?= e($package['setup_length']) ?>
                            </span>
                        </div>
                        <p class="text-muted-brand mb-4"><?= e($package['summary']) ?></p>

                        <?php if (!empty($package['tiers'])): ?>
                            <h2 class="h5 mb-2">Pax Pricing Tiers</h2>
                            <div class="row g-2 mb-4">
                                <?php foreach ($package['tiers'] as $tier): ?>
                                    <div class="col-6 col-sm-3">
                                        <div class="p-2 px-3 rounded-3 border bg-white text-center">
                                            <div class="small text-muted-brand"><?= e((string) $tier['pax_count']) ?> pax</div>
                                            <div class="fw-bold text-chocolate"><?= e(format_peso((float) $tier['price'])) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <h2 class="h5 mb-3">What&rsquo;s Included</h2>
                        <ul class="list-unstyled inclusion-list mb-4">
                            <?php foreach ($package['inclusions'] as $item): ?>
                                <li>
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    <span><?= e($item) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="d-flex flex-wrap gap-3">
                            <a class="btn btn-brand flex-grow-1" href="<?= BASE_URL ?>/pages/book.php?package=<?= urlencode($package['id']) ?>">
                                <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                                <span>Book This Package</span>
                            </a>
                            <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/contact.php">
                                Ask a Question
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Optional Add-ons Preview -->
            <section class="mt-5" aria-labelledby="addons-preview-heading">
                <h2 id="addons-preview-heading" class="h3 mb-3">Optional Add-ons</h2>
                <p class="text-muted-brand mb-4">Enhance your grazing table during Step 2 of booking.</p>
                <div class="row g-3">
                    <?php foreach ($addons as $addon): ?>
                        <div class="col-md-6">
                            <div class="card brand-card rounded-4 shadow-sm p-3 h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h6 mb-0"><?= e($addon['name']) ?></h3>
                                    <span class="fw-semibold text-chocolate small">From <?= e(format_peso($addon['price'])) ?></span>
                                </div>
                                <p class="small text-muted-brand mb-3"><?= e($addon['description']) ?></p>
                                <?php if (!empty($addon['tiers'])): ?>
                                    <div class="mt-auto d-flex flex-column gap-1 border-top pt-2">
                                        <?php foreach ($addon['tiers'] as $tier): ?>
                                            <div class="d-flex justify-content-between small">
                                                <span><?= e((string) $tier['pax_label']) ?></span>
                                                <strong class="text-chocolate"><?= e(format_peso((float) $tier['price'])) ?></strong>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
