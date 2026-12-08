<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';
require_once MODULES_PATH . '/packages/data.php';

$pageTitle = 'Packages & Add-ons';
$ownerPageHeading = 'Packages & Add-ons';
$currentPage = 'packages';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

$packages = get_grazing_packages();
$addons = get_grazing_addons();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <p class="text-muted-brand mb-0">Manage grazing table packages and add-ons shown in the customer catalog and booking flow.</p>
    <button type="button" class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addPackageModal">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Add Package</span>
    </button>
</div>

<!-- Packages Grid -->
<h2 class="h4 mb-3">Grazing Packages</h2>
<div class="row g-4 mb-5">
    <?php foreach ($packages as $pkg): ?>
        <div class="col-md-6">
            <article class="owner-section-card owner-package-card p-3 p-md-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="badge rounded-pill text-bg-light border text-dark"><?= e($pkg['category']) ?></span>
                    <span class="fs-5 fw-bold text-chocolate"><?= e(format_peso($pkg['price'])) ?></span>
                </div>
                <h3 class="h5 mb-1"><?= e($pkg['name']) ?></h3>
                <p class="small text-muted-brand mb-2"><?= e(format_guest_range((int) $pkg['min_guests'], (int) $pkg['max_guests'])) ?> &middot; <?= e($pkg['setup_length']) ?></p>
                <p class="small text-muted-brand flex-grow-1 mb-3"><?= e($pkg['summary']) ?></p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch flex-grow-1" data-bs-toggle="modal" data-bs-target="#addPackageModal">
                        <i class="bi bi-pencil" aria-hidden="true"></i>
                        <span>Edit</span>
                    </button>
                    <button type="button"
                            class="btn btn-brand-outline btn-sm-touch flex-grow-1"
                            data-toggle-visibility
                            data-package-name="<?= e($pkg['name']) ?>">
                        <i class="bi bi-eye-slash" aria-hidden="true"></i>
                        <span>Hide</span>
                    </button>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<!-- Add-ons Grid -->
<h2 class="h4 mb-3">Optional Add-ons</h2>
<div class="row g-3">
    <?php foreach ($addons as $addon): ?>
        <div class="col-md-6 col-lg-3">
            <article class="owner-section-card owner-package-card p-3 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <h3 class="h6 mb-0"><?= e($addon['name']) ?></h3>
                    <span class="fw-bold text-chocolate"><?= e(format_peso($addon['price'])) ?></span>
                </div>
                <p class="small text-muted-brand flex-grow-1 mb-3"><?= e($addon['description']) ?></p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch flex-grow-1" data-bs-toggle="modal" data-bs-target="#addPackageModal">Edit</button>
                    <button type="button"
                            class="btn btn-brand-outline btn-sm-touch flex-grow-1"
                            data-toggle-visibility
                            data-package-name="<?= e($addon['name']) ?>">
                        <i class="bi bi-eye-slash" aria-hidden="true"></i>
                        <span>Hide</span>
                    </button>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<!-- Add / Edit Package Modal -->
<div class="modal fade brand-modal" id="addPackageModal" tabindex="-1" aria-labelledby="addPackageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addPackageForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="addPackageModalLabel">Package Details</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="pkgNameInput" class="form-label">Package Name</label>
                        <input type="text" id="pkgNameInput" class="form-control" placeholder="e.g. Classic Grazing Table" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="pkgPriceInput" class="form-label">Price (₱)</label>
                            <input type="number" id="pkgPriceInput" class="form-control" min="500" placeholder="8500" required>
                        </div>
                        <div class="col-6">
                            <label for="pkgCategoryInput" class="form-label">Category</label>
                            <input type="text" id="pkgCategoryInput" class="form-control" placeholder="Signature" required>
                        </div>
                    </div>
                    <div>
                        <label for="pkgSummaryInput" class="form-label">Short Description</label>
                        <textarea id="pkgSummaryInput" class="form-control" rows="2" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch">Save Package</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
