<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="inventory-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-boxes"></i> Inventory Management</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshInventory()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fas fa-plus"></i> Add Item
            </button>
        </div>
    </div>

    <!-- Inventory Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white" style="cursor:pointer" onclick="applyStatusFilter('all')">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">Total Items</h4>
                            <h2 class="mb-0"><?= $summary_stats['total_items'] ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-boxes fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white" style="cursor:pointer" onclick="applyStatusFilter('in-stock')">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">In Stock</h4>
                            <h2 class="mb-0"><?= $summary_stats['in_stock'] ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white" style="cursor:pointer" onclick="applyStatusFilter('low-stock')">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">Low Stock</h4>
                            <h2 class="mb-0"><?= $summary_stats['low_stock'] ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white" style="cursor:pointer" onclick="applyStatusFilter('out-of-stock')">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">Out of Stock</h4>
                            <h2 class="mb-0"><?= $summary_stats['out_of_stock'] ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0">
                <i class="fas fa-list"></i> Inventory Items
            </h5>
            <div id="statusFilter" class="d-flex gap-2">
                <button class="btn btn-sm btn-secondary active" data-filter="all">All</button>
                <button class="btn btn-sm btn-outline-success" data-filter="in-stock">In Stock</button>
                <button class="btn btn-sm btn-outline-warning" data-filter="low-stock">Low Stock</button>
                <button class="btn btn-sm btn-outline-danger" data-filter="out-of-stock">Out of Stock</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="inventoryTable">
                    <thead>
                        <tr>
                            <th class="sortable" data-col="0" style="cursor:pointer">Item Name <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-col="1" style="cursor:pointer">Item Code <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-col="2" style="cursor:pointer">Category <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th>Unit</th>
                            <th class="sortable" data-col="4" style="cursor:pointer">Current Stock <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-col="5" style="cursor:pointer">Reorder Level <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-col="6" style="cursor:pointer">Unit Cost <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th>Supplier</th>
                            <th>Storage Location</th>
                            <th class="sortable" data-col="9" style="cursor:pointer">Status <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($inventory_items)): ?>
                            <?php foreach ($inventory_items as $item): ?>
                                <?php
                                // Determine status and badge class
                                $status = 'In Stock';
                                $badgeClass = 'bg-success';
                                if ($item->quantity == 0) {
                                    $status = 'Out of Stock';
                                    $badgeClass = 'bg-danger';
                                } elseif ($item->quantity <= $item->reorder_level) {
                                    $status = 'Low Stock';
                                    $badgeClass = 'bg-warning';
                                }
                                ?>
                                <tr data-status="<?= $item->quantity == 0 ? 'out-of-stock' : ($item->quantity <= $item->reorder_level ? 'low-stock' : 'in-stock') ?>">
                                    <td><?= esc($item->name) ?></td>
                                    <td><?= esc($item->item_code) ?: '<span class="text-muted">—</span>' ?></td>
                                    <td>
                                        <?php if (!empty($item->category)): ?>
                                            <span class="badge bg-info"><?= esc($item->category) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($item->unit) ?></td>
                                    <td id="stock-<?= $item->id ?>">
                                        <strong><?= number_format($item->quantity, 0) ?></strong>
                                    </td>
                                    <td><?= number_format($item->reorder_level, 0) ?></td>
                                    <td>₱<?= number_format($item->unit_cost, 2) ?></td>
                                    <td><?= esc($item->supplier) ?: '<span class="text-muted">—</span>' ?></td>
                                    <td><?= esc($item->storage_location) ?: '<span class="text-muted">—</span>' ?></td>
                                    <td>
                                        <span class="badge <?= $badgeClass ?>" id="status-<?= $item->id ?>">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    <td>
                                         <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" 
                                                onclick="editQuantity(<?= $item->id ?>, '<?= esc($item->name, 'js') ?>', 
                                                <?= $item->quantity ?>)"
                                                title="Edit Stock">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" 
                                                onclick="deleteItem(<?= $item->id ?>)"
                                                title="Delete Item">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted">
                                    <i class="fas fa-info-circle"></i> No inventory items found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination Controls -->
            <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <label class="mb-0 text-muted small">Rows per page:</label>
                    <select id="rowsPerPage" class="form-select form-select-sm" style="width:auto">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div id="paginationInfo" class="text-muted small"></div>
                <nav aria-label="Inventory pagination">
                    <ul class="pagination pagination-sm mb-0" id="paginationControls"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>
<!-- Form Field -->
<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Inventory Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addItemForm">
                    <?= csrf_field() ?>
    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Item Name *</label>
                                <input type="text" class="form-control" name="item_name" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Item Code</label>
                                <input type="text" class="form-control" name="item_code" placeholder="e.g., SKU-001">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <input type="text" class="form-control" name="category" placeholder="e.g., Chickenjoy, Beverages">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Unit</label>
                                <input type="text" class="form-control" name="unit_of_measure" placeholder="pcs, kg, liters" value="pcs">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Current Stock *</label>
                                <input type="number" class="form-control" name="current_stock" step="0.001" value="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Reorder Level *</label>
                                <input type="number" class="form-control" name="reorder_level" step="0.001" value="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Unit Cost *</label>
                                <input type="number" class="form-control" name="unit_cost" step="0.01" value="0.00" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Supplier</label>
                                <input type="text" class="form-control" name="supplier" placeholder="e.g., ABC Distributors">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Storage Location</label>
                                <input type="text" class="form-control" name="storage_location" placeholder="e.g., Freezer A, Shelf B">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Any additional notes..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveItem()">Save Item</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Quantity Modal -->
<div class="modal fade" id="editQuantityModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Stock Quantity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editQuantityForm">
                    <input type="hidden" id="editItemId" name="item_id">
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" id="editItemName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Stock</label>
                        <input type="number" class="form-control" id="editCurrentStock" step="1" readonly>
                    </div>
                    <!-- Change -->
                    <div class="mb-3">
                        <label class="form-label">Adjustment Type</label>
                        <div class="btn-group w-100" id="adjustmentTypeGroup">
                            <button type="button" class="btn btn-outline-secondary active" data-type="set">Set Amount</button>
                            <button type="button" class="btn btn-outline-success" data-type="add">+ Add</button>
                            <button type="button" class="btn btn-outline-danger" data-type="subtract">− Subtract</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" id="adjustmentLabel">New Stock Quantity *</label>
                        <input type="number" class="form-control" id="editNewStock" name="new_stock" step="1" min="0" required>
                        <div class="form-text text-muted" id="adjustmentPreview"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Reason (Optional)</label>
                        <textarea class="form-control" id="adjustmentReason" name="reason" rows="2" 
                            placeholder="Enter reason for stock adjustment..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateStock()">Update Stock</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>





<?= $this->section('scripts') ?>
<script>
    window.AppConfig = {
        baseUrl: '<?= base_url("restaurant/{$tenant->tenant_slug}") ?>',
        csrfToken: '<?= csrf_token() ?>',
        csrfHash: '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/inventory.js') ?>"></script>
<?= $this->endSection() ?>