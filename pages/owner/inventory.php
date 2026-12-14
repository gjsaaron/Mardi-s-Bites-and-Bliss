<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';

$pageTitle = 'Inventory';
$ownerPageHeading = 'Inventory';
$currentPage = 'inventory';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Mobile Filter + Add Item Bar -->
<div class="d-flex d-md-none justify-content-between align-items-center gap-2 mb-3">
    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-filter-popup-open="inventoryFilterPanel">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span>Filters</span>
        <span class="badge rounded-pill bg-success ms-1 d-none" data-filter-count>0</span>
    </button>
    <button type="button" class="btn btn-brand btn-sm-touch" data-open-add-inventory data-bs-toggle="modal" data-bs-target="#addInventoryItemModal">
        <i class="bi bi-plus-circle" aria-hidden="true"></i>
        <span>Add Item</span>
    </button>
</div>

<!-- Filter & Restock Header -->
<section class="owner-filter-panel mb-md-4" id="inventoryFilterPanel" aria-label="Inventory controls">
    <div class="owner-filter-dialog owner-section-card p-3 p-md-4 w-100">
        <div class="d-flex d-md-none justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h5 mb-0">Filter Inventory</h2>
            <button type="button" class="btn-close" data-filter-popup-close aria-label="Close filters"></button>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="inventorySearchInput" class="form-label small mb-1">Search Item</label>
                <input type="search" id="inventorySearchInput" class="form-control" placeholder="Search item name or category...">
            </div>
            <div class="col-6 col-md-3">
                <label for="inventoryCategoryFilter" class="form-label small mb-1">Category</label>
                <select id="inventoryCategoryFilter" class="form-select">
                    <option value="">All Categories</option>
                    <option value="Tableware">Tableware</option>
                    <option value="Utensils">Utensils</option>
                    <option value="Packaging">Packaging</option>
                    <option value="Styling">Styling</option>
                    <option value="Hygiene">Hygiene</option>
                    <option value="Ingredients">Ingredients</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="inventoryStatusFilter" class="form-label small mb-1">Stock Level</label>
                <select id="inventoryStatusFilter" class="form-select">
                    <option value="all">All Items</option>
                    <option value="low-only">Low Stock &amp; Out of Stock Only</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-none d-md-grid">
                <button type="button" class="btn btn-brand" id="openAddInventoryBtn" data-bs-toggle="modal" data-bs-target="#addInventoryItemModal">
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    <span>Add Item</span>
                </button>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="inventoryIncludeInactive">
                <label class="form-check-label small" for="inventoryIncludeInactive">Show inactive items</label>
            </div>
            <button type="button" class="btn btn-brand-outline btn-sm-touch" id="openAllLogsBtn">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>View Stock Audit Logs</span>
            </button>
        </div>
        <div class="d-flex d-md-none justify-content-end gap-2 mt-3 pt-2 border-top">
            <button type="button" class="btn btn-brand btn-sm-touch w-100" data-filter-popup-close>Apply Filters</button>
        </div>
    </div>
</section>

<!-- Stock Table -->
<div class="brand-table-wrap" id="inventoryTableWrap">
    <table class="table table-striped brand-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Unit Cost</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="inventoryTableBody">
            <tr>
                <td colspan="7" class="text-center text-muted-brand py-4">Loading inventory...</td>
            </tr>
        </tbody>
    </table>
</div>

<div id="inventoryEmptyState" class="d-none mt-4">
    <?= render_empty_state('No Matching Stock Items', 'Try adjusting your search or filter criteria.', 'bi-box-seam') ?>
</div>

<!-- Adjust Stock Modal (Stock In / Manual Usage / Spoilage) -->
<div class="modal fade brand-modal" id="restockModal" tabindex="-1" aria-labelledby="restockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="restockForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="restockModalLabel">Adjust Inventory Stock</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="restockItemName" class="form-label">Item Name</label>
                        <input type="text" id="restockItemName" class="form-control" readonly>
                    </div>
                    <div>
                        <label for="adjustChangeType" class="form-label">Adjustment Type</label>
                        <select id="adjustChangeType" class="form-select" required>
                            <option value="Stock_In">Stock In (+)</option>
                            <option value="Manual_Usage">Manual Usage (-)</option>
                            <option value="Spoilage_Adjustment">Spoilage / Damage (-)</option>
                        </select>
                    </div>
                    <div>
                        <label for="restockQty" class="form-label">Quantity</label>
                        <input type="number" id="restockQty" class="form-control" min="0.01" step="0.01" value="6" required>
                    </div>
                    <div>
                        <label for="restockSupplier" class="form-label">Remarks / Supplier (Optional)</label>
                        <input type="text" id="restockSupplier" class="form-control" maxlength="1000" placeholder="e.g. S&amp;R / Event prep">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch">Save Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Inventory Item Modal -->
<div class="modal fade brand-modal" id="addInventoryItemModal" tabindex="-1" aria-labelledby="addInventoryItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addInventoryItemForm" novalidate>
                <input type="hidden" id="editInventoryId" value="">
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="addInventoryItemModalLabel">Add Inventory Item</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="newItemName" class="form-label">Item Name</label>
                        <input type="text" id="newItemName" class="form-control" maxlength="150" placeholder="e.g. Brie Cheese Wheel" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="newItemCategory" class="form-label">Category</label>
                            <input type="text" id="newItemCategory" class="form-control" maxlength="80" placeholder="Packaging" required>
                        </div>
                        <div class="col-6">
                            <label for="newItemUnit" class="form-label">Unit</label>
                            <input type="text" id="newItemUnit" class="form-control" maxlength="40" placeholder="pcs / kg / packs" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4" id="newItemStockWrap">
                            <label for="newItemStock" class="form-label">Initial Stock</label>
                            <input type="number" step="0.01" min="0" id="newItemStock" class="form-control" value="10" required>
                        </div>
                        <div class="col-4">
                            <label for="newItemReorder" class="form-label">Reorder Level</label>
                            <input type="number" step="0.01" min="0" id="newItemReorder" class="form-control" value="3" required>
                        </div>
                        <div class="col-4">
                            <label for="newItemUnitCost" class="form-label">Unit Cost (₱)</label>
                            <input type="number" step="0.01" min="0" id="newItemUnitCost" class="form-control" value="0" required>
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="newItemIsActive" checked>
                        <label class="form-check-label" for="newItemIsActive">Item Active</label>
                    </div>
                    <div id="editStockAdjustWrap" class="d-none border-top pt-3 mt-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small">Adjust Stock (Optional)</span>
                            <span class="small text-muted-brand" id="editCurrentStockText"></span>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label for="editAdjustType" class="form-label small mb-1">Adjustment Type</label>
                                <select id="editAdjustType" class="form-select form-select-sm">
                                    <option value="">No stock change</option>
                                    <option value="Stock_In">Stock In (+)</option>
                                    <option value="Manual_Usage">Manual Usage (-)</option>
                                    <option value="Spoilage_Adjustment">Spoilage / Damage (-)</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label for="editAdjustQty" class="form-label small mb-1">Quantity</label>
                                <input type="number" step="0.01" min="0" id="editAdjustQty" class="form-control form-control-sm" placeholder="0">
                            </div>
                            <div class="col-12">
                                <label for="editAdjustRemarks" class="form-label small mb-1">Remarks / Supplier (Optional)</label>
                                <input type="text" id="editAdjustRemarks" class="form-control form-control-sm" maxlength="1000" placeholder="e.g. S&amp;R / Event prep">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-danger btn-sm-touch d-none" id="deleteInventoryItemBtn">Delete</button>
                        <button type="button" class="btn btn-brand-outline btn-sm-touch d-none" id="viewInventoryLogsBtn">Logs</button>
                    </div>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-brand btn-sm-touch">Save Item</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Inventory Stock Audit Logs Modal (P1-5 / FR-13) -->
<div class="modal fade brand-modal" id="inventoryLogsModal" tabindex="-1" aria-labelledby="inventoryLogsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="inventoryLogsModalLabel">Inventory Stock Audit Logs</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="brand-table-wrap">
                    <table class="table table-sm table-striped brand-table mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Delta</th>
                                <th>Resulting</th>
                                <th>Admin</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="inventoryLogsBody">
                            <tr><td colspan="7" class="text-center text-muted-brand py-4">Loading logs...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <div class="small text-muted-brand" id="logsPaginationInfo">Showing 0 logs</div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="logsPrevBtn" disabled>Previous</button>
                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="logsNextBtn" disabled>Next</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-brand btn-sm-touch" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
