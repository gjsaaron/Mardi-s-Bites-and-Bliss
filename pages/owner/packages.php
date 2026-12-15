<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/cards.php';

$pageTitle = 'Packages & Add-ons';
$ownerPageHeading = 'Packages & Add-ons';
$currentPage = 'packages';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <p class="text-muted-brand mb-0">Manage grazing table packages, optional add-ons, pricing tiers, and active catalog visibility.</p>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-brand btn-sm-touch" id="openAddPackageBtn" data-bs-toggle="modal" data-bs-target="#packageFormModal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Package</span>
        </button>
        <button type="button" class="btn btn-brand-olive btn-sm-touch" id="openAddAddonBtn" data-bs-toggle="modal" data-bs-target="#addonFormModal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Add-on</span>
        </button>
        <a class="btn btn-brand-outline btn-sm-touch" href="<?= BASE_URL ?>/pages/grazing-tables.php" target="_blank">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            <span>Preview Public Catalog</span>
        </a>
    </div>
</div>

<!-- Packages Grid -->
<h2 class="h4 mb-3">Grazing Packages</h2>
<div class="row g-4 mb-5" id="ownerPackagesGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading packages...</p>
    </div>
</div>

<!-- Add-ons Grid -->
<h2 class="h4 mb-3">Optional Add-ons</h2>
<div class="row g-3" id="ownerAddonsGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading add-ons...</p>
    </div>
</div>

<!-- Add / Edit Package Modal -->
<div class="modal fade brand-modal" id="packageFormModal" tabindex="-1" aria-labelledby="packageFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="packageSaveForm" novalidate>
                <input type="hidden" id="pkgEditId" value="">
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="packageFormModalLabel">Add Package</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <label for="pkgName" class="form-label">Package Name</label>
                            <input type="text" id="pkgName" class="form-control" maxlength="120" placeholder="e.g. Set D Deluxe" required>
                        </div>
                        <div class="col-md-4 pt-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="pkgIsActive" checked>
                                <label class="form-check-label" for="pkgIsActive">Active in Public Catalog</label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="pkgDesc" class="form-label">Description</label>
                        <input type="text" id="pkgDesc" class="form-control" maxlength="1000" placeholder="Short tagline or grazing spread summary">
                    </div>
                    <div>
                        <label for="pkgInclusions" class="form-label">Inclusions</label>
                        <textarea id="pkgInclusions" class="form-control" rows="2" maxlength="2000" placeholder="List included cheeses, cold cuts, fruits, props..."></textarea>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Pax Tiers &amp; Pricing</label>
                            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="addPkgTierBtn">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                <span>Add Tier</span>
                            </button>
                        </div>
                        <div id="pkgTiersContainer" class="d-flex flex-column gap-2"></div>
                    </div>
                    <div class="border-top pt-3 mt-1" id="pkgPhotosSection">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <label class="form-label mb-0">Package Photos</label>
                                <div class="small text-muted-brand">Upload a main hero photo or gallery photos for this package.</div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="btn btn-brand-outline btn-sm mb-0" style="cursor: pointer;">
                                    <i class="bi bi-image" aria-hidden="true"></i>
                                    <span>Upload Hero</span>
                                    <input type="file" id="pkgHeroPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp">
                                </label>
                                <label class="btn btn-brand-outline btn-sm mb-0" style="cursor: pointer;">
                                    <i class="bi bi-images" aria-hidden="true"></i>
                                    <span>Add Gallery</span>
                                    <input type="file" id="pkgGalleryPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp" multiple>
                                </label>
                            </div>
                        </div>
                        <div id="pkgPhotosGrid" class="row g-2">
                            <div class="col-12"><p class="small text-muted-brand mb-0">No custom photos uploaded yet (using default fallback photos).</p></div>
                        </div>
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

<!-- Add / Edit Optional Add-on Modal -->
<div class="modal fade brand-modal" id="addonFormModal" tabindex="-1" aria-labelledby="addonFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addonSaveForm" novalidate>
                <input type="hidden" id="addonEditId" value="">
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="addonFormModalLabel">Add Optional Add-on</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <label for="addonName" class="form-label">Add-on Name</label>
                            <input type="text" id="addonName" class="form-control" maxlength="120" placeholder="e.g. Donut Wall" required>
                        </div>
                        <div class="col-md-4 pt-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="addonIsActive" checked>
                                <label class="form-check-label" for="addonIsActive">Active in Public Catalog</label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="addonDesc" class="form-label">Description</label>
                        <input type="text" id="addonDesc" class="form-control" maxlength="1000" placeholder="Short description shown on the booking form">
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Pricing Tiers (Option / Pax Label &amp; Price)</label>
                            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="addAddonTierBtn">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                <span>Add Tier</span>
                            </button>
                        </div>
                        <div id="addonTiersContainer" class="d-flex flex-column gap-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch" id="saveAddonBtn">Save Add-on</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tier Consumable Recipe Mappings Modal -->
<div class="modal fade brand-modal" id="tierMappingsModal" tabindex="-1" aria-labelledby="tierMappingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="tierMappingsForm" novalidate>
                <input type="hidden" id="mapPackageTierId" value="">
                <input type="hidden" id="mapAddonTierId" value="">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h5 mb-0" id="tierMappingsModalLabel">Consumable Recipe Mapping</h2>
                        <div class="small text-muted-brand" id="tierMappingsSubtitle">—</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <p class="small text-muted-brand mb-0">
                            Specify required consumable quantities per booking unit. Used for 3–7 day shortage alerts and Event Prep Sheets.
                        </p>
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="addMappingRowBtn">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Add Consumable</span>
                        </button>
                    </div>
                    <div id="tierMappingsRows" class="d-flex flex-column gap-2">
                        <p class="small text-muted-brand mb-0">Loading mappings...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch" id="saveTierMappingsBtn">Save Recipe Mappings</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
