<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/states.php';
require_once MODULES_PATH . '/owner/operations-data.php';

$pageTitle = 'Inventory';
$ownerPageHeading = 'Inventory';
$currentPage = 'inventory';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

$items = get_inventory_items();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<!-- Filter & Restock Header -->
<section class="owner-section-card p-3 p-md-4 mb-4 d-flex flex-wrap justify-content-between align-items-end gap-3" aria-label="Inventory controls">
    <div>
        <label for="inventoryStatusFilter" class="form-label">Filter Stock Level</label>
        <select id="inventoryStatusFilter" class="form-select">
            <option value="all">All Items</option>
            <option value="low-only">Low Stock &amp; Out of Stock Only</option>
        </select>
    </div>
    <button type="button" class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#restockModal">
        <i class="bi bi-plus-circle" aria-hidden="true"></i>
        <span>Log Restock</span>
    </button>
</section>

<!-- Stock Table -->
<div class="brand-table-wrap" id="inventoryTableWrap">
    <table class="table table-striped brand-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <?php
                $badgeKey = $item['status'] === 'confirmed' ? 'confirmed' : $item['status'];
                $pct = min(100, (int) round(($item['qty'] / max(1, $item['reorder'] * 2)) * 100));
                $widthClass = $pct === 0 ? 'w-0' : ($pct <= 35 ? 'w-25' : ($pct <= 65 ? 'w-50' : ($pct <= 85 ? 'w-75' : 'w-100')));
                ?>
                <tr class="inventory-row" data-stock-status="<?= e($item['status']) ?>">
                    <td class="fw-semibold"><?= e($item['name']) ?></td>
                    <td><?= e($item['category']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e((string) $item['qty']) ?> <?= e($item['unit']) ?></div>
                        <div class="progress stock-progress mt-1">
                            <div class="progress-bar <?= $widthClass ?> <?= $item['status'] === 'out-of-stock' ? 'bg-danger' : ($item['status'] === 'low-stock' ? 'bg-warning' : 'bg-success') ?>"
                                 role="progressbar"
                                 aria-valuenow="<?= e((string) $pct) ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>
                    </td>
                    <td><?= e((string) $item['reorder']) ?> <?= e($item['unit']) ?></td>
                    <td>
                        <?php if ($item['status'] === 'confirmed'): ?>
                            <span class="status-badge status-badge--confirmed"><i class="bi bi-check-circle" aria-hidden="true"></i><span>In Stock</span></span>
                        <?php else: ?>
                            <?= render_status_badge($badgeKey) ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button type="button"
                                class="btn btn-brand-outline btn-sm-touch"
                                data-bs-toggle="modal"
                                data-bs-target="#restockModal"
                                data-restock-item="<?= e($item['name']) ?>">
                            Restock
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="inventoryEmptyState" class="d-none mt-4">
    <?= render_empty_state('No Matching Stock Items', 'All items in this filter look good.', 'bi-box-seam') ?>
</div>

<!-- Restock Modal -->
<div class="modal fade brand-modal" id="restockModal" tabindex="-1" aria-labelledby="restockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="restockForm" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="restockModalLabel">Restock Inventory</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="restockItemName" class="form-label">Item Name</label>
                        <input type="text" id="restockItemName" class="form-control" placeholder="e.g. Brie Cheese Wheel (250g)" required>
                    </div>
                    <div>
                        <label for="restockQty" class="form-label">Quantity Added</label>
                        <input type="number" id="restockQty" class="form-control" min="1" value="6" required>
                    </div>
                    <div>
                        <label for="restockSupplier" class="form-label">Supplier / Note (Optional)</label>
                        <input type="text" id="restockSupplier" class="form-control" placeholder="e.g. S&R / Santi's Deli">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline btn-sm-touch" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm-touch">Save Restock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
