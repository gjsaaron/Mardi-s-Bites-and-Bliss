<?php
/**
 * Gallery Preview + Celebrations Marquee section for the Home page.
 */
require_once SHARED_PATH . '/components/cards.php';
require_once MODULES_PATH . '/gallery/data.php';
$galleryPreview = $galleryPreview ?? get_gallery_items();
?>
<div class="container">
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

<div class="container pb-2">
    <div class="text-center mb-5">
        <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/gallery.php">
            <span>Open Full Gallery</span>
            <i class="bi bi-images" aria-hidden="true"></i>
        </a>
    </div>
</div>
