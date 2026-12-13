<?php
require_once __DIR__ . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';
require_once MODULES_PATH . '/packages/data.php';
require_once MODULES_PATH . '/gallery/data.php';

$pageTitle = 'Home';
$currentPage = 'home';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$highlights = get_home_highlights();
$packages = array_filter(get_live_catalog_packages(), fn(array $pkg): bool => !empty($pkg['featured']));
$galleryPreview = get_gallery_items();
$testimonials = get_customer_testimonials();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content">
    <!-- Full-Bleed Photo Hero (Matches Reference) -->
    <section class="hero-banner" aria-labelledby="hero-heading">
        <div class="hero-bg-slideshow" aria-hidden="true">
            <div class="hero-bg-slide is-active" style="background-image: url('<?= ASSETS_URL ?>/images/810485538_122186980874857549_5039151431941602299_n.jpg');"></div>
            <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/784351570_122184498842857549_8262113574241140221_n.jpg');"></div>
            <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/785080722_122184498818857549_540331355982003667_n.jpg');"></div>
            <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/778972730_122184408254857549_8574675546209530012_n.jpg');"></div>
            <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/786898999_122184498866857549_3169844674580341687_n.jpg');"></div>
            <div class="hero-bg-overlay"></div>
        </div>
        <div class="hero-leaf-art" aria-hidden="true"></div>
        <div class="container">
            <div class="hero-banner-content">
                <h1 id="hero-heading" class="hero-banner-title">
                    Mardi&rsquo;s<br>Bites and Bliss
                </h1>
                <p class="hero-banner-subtitle">
                    Elevate your celebration with a custom grazing table &mdash; perfect for weddings, birthdays, corporate events, or intimate gatherings.
                </p>
                <a class="btn btn-hero" href="<?= BASE_URL ?>/pages/book.php">
                    <span>Book a Grazing Table</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Four Highlights Strip -->
    <section class="highlights-strip py-4 mb-5" aria-labelledby="highlights-heading">
        <h2 id="highlights-heading" class="visually-hidden">Why Choose Us</h2>
        <div class="container">
            <div class="row g-3 text-center">
                <?php foreach ($highlights as $highlight): ?>
                    <div class="col-6 col-lg-3 highlight-strip-item py-2">
                        <i class="bi <?= e($highlight['icon']) ?> fs-3 text-olive d-block mb-2" aria-hidden="true"></i>
                        <h3 class="h6 fw-semibold mb-1"><?= e($highlight['title']) ?></h3>
                        <p class="small text-muted-brand mb-0 px-lg-2"><?= e($highlight['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div class="container">

        <!-- Featured Packages -->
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

        <!-- Gallery Preview -->
        <section class="mb-3" aria-labelledby="gallery-preview-heading">
            <div class="text-center mb-0">
                <h2 id="gallery-preview-heading" class="h2 section-heading-rule mb-2">Recent Celebrations</h2>
                <p class="text-muted-brand mb-0">A glimpse of tables styled across Metro Manila &amp; nearby provinces.</p>
            </div>
        </section>
    </div>

    <div class="celebrations-marquee mb-4" role="region" aria-roledescription="carousel" aria-label="Recent Celebrations">
        <div class="celebrations-marquee-track">
            <?php foreach ($galleryPreview as $item): ?>
                <div class="celebrations-marquee-item">
                    <?= render_overlay_gallery_card($item, true) ?>
                </div>
            <?php endforeach; ?>
            <?php foreach ($galleryPreview as $item): ?>
                <div class="celebrations-marquee-item" aria-hidden="true">
                    <?= render_overlay_gallery_card($item, true) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="container pb-5">
        <div class="text-center mb-5">
            <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/gallery.php">
                <span>Open Full Gallery</span>
                <i class="bi bi-images" aria-hidden="true"></i>
            </a>
        </div>

        <!-- Testimonials -->
        <section class="mb-0" aria-labelledby="testimonials-heading">
            <div class="text-center mb-4">
                <h2 id="testimonials-heading" class="h2 section-heading-rule mb-2">Loved by Hosts</h2>
                <p class="text-muted-brand mb-0">Warm words from couples, families, and event organizers.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($testimonials as $testimonial): ?>
                    <div class="col-md-4">
                        <article class="card brand-card leaf-frame rounded-4 shadow-sm p-4 h-100 d-flex flex-column">
                            <span class="testimonial-quote-icon mb-2" aria-hidden="true">&ldquo;</span>
                            <p class="text-muted-brand flex-grow-1 mb-3"><?= e($testimonial['quote']) ?></p>
                            <div>
                                <div class="fw-semibold"><?= e($testimonial['name']) ?></div>
                                <div class="small text-muted-brand"><?= e($testimonial['event']) ?></div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
