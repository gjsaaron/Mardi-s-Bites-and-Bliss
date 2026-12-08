<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/gallery/data.php';

$pageTitle = 'Gallery';
$currentPage = 'gallery';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$items = get_gallery_items();
$categories = array_values(array_unique(array_column($items, 'category')));

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <header class="text-center mb-4 mb-md-5">
            <h1 class="display-5 mb-2">Event Gallery</h1>
            <p class="text-muted-brand mb-4">
                Browse past grazing spreads and click any photo to inspect setup details.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2"
                 role="group"
                 aria-label="Filter gallery by event type"
                 data-filter-group="gallery"
                 data-filter-target=".gallery-filter-item"
                 data-filter-empty="#galleryEmptyState">
                <button type="button" class="filter-pill active" data-filter-value="all" aria-pressed="true">All</button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="filter-pill" data-filter-value="<?= e($category) ?>" aria-pressed="false">
                        <?= e($category) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </header>

        <div class="row g-4" id="galleryGrid">
            <?php foreach ($items as $item): ?>
                <div class="col-sm-6 col-lg-4 gallery-filter-item" data-category="<?= e($item['category']) ?>">
                    <button type="button"
                            class="gallery-card-btn h-100"
                            data-lightbox-title="<?= e($item['title']) ?>"
                            data-lightbox-category="<?= e($item['category']) ?>"
                            data-lightbox-guests="<?= e($item['guests']) ?>"
                            data-lightbox-caption="<?= e($item['caption']) ?>"
                            data-lightbox-image="<?= e($item['image'] ?? '') ?>">
                        <?= render_overlay_gallery_card($item, false) ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="galleryEmptyState" class="d-none mt-4">
            <?= render_empty_state(
                'No Gallery Photos in This Category',
                'Select another category above to view more celebrations.',
                'bi-images'
            ) ?>
        </div>
    </div>
</main>

<!-- Gallery Lightbox Modal -->
<div class="modal fade brand-modal" id="galleryLightboxModal" tabindex="-1" aria-labelledby="lightboxTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5 mb-0" id="lightboxTitle">Gallery Preview</h2>
                    <div class="small text-muted-brand" id="lightboxMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close lightbox"></button>
            </div>
            <div class="modal-body">
                <img id="lightboxImage" src="" alt="Gallery preview" class="img-fluid rounded-3 w-100 object-fit-cover mb-3 d-none">
                <div id="lightboxPlaceholder" class="photo-placeholder photo-placeholder--hero mb-3" role="img" aria-label="Enlarged gallery preview">
                    <i class="bi bi-image" aria-hidden="true"></i>
                    <span class="photo-placeholder-label" id="lightboxPhotoLabel">Photo Preview</span>
                    <span class="photo-placeholder-sub">Full-resolution photo will display here once uploaded to /assets/images/</span>
                </div>
                <p class="mb-0 text-muted-brand" id="lightboxCaption"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Close</button>
                <a class="btn btn-brand btn-sm-touch" href="<?= BASE_URL ?>/pages/book.php">Book Similar Setup</a>
            </div>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/footer.php'; ?>
