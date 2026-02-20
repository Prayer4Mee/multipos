<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<style>
    .order-item:hover {
        background-color: #f8f9fa;
    }
    .order-item.selected {
        background-color: #e3f2fd;
        border-left: 4px solid #2196f3;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-cash-register"></i> POS Terminal</h1>
                <div>
                    <button class="btn btn-primary me-2" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newOrderModal">
                        <i class="fas fa-plus"></i> New Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Side: Current Orders & Menu Categories -->
        <div class="col-md-4">
            <!-- Current Orders -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Current Orders</h5>
                </div>
                <div class="card-body p-0" style="max-height: 300px; overflow-y: auto;">
                    <div id="currentOrdersList">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                            <p>Loading orders...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Categories -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Menu Categories</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <a href="#" class="list-group-item list-group-item-action active" data-category="all">
                            <i class="fas fa-th-large"></i> All Items
                        </a>
                        <?php if (!empty($menu_categories)): ?>
                            <?php foreach ($menu_categories as $category): ?>
                                <a href="#" class="list-group-item list-group-item-action" data-category="<?= $category->id ?>">
                                    <i class="fas fa-utensils"></i> <?= esc($category->name) ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Center: Menu Items -->
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Menu Items</h5>
                </div>
                <div class="card-body">
                    <div class="row" id="menuItems">
                        <?php if (!empty($menu_items)): ?>
                            <?php foreach ($menu_items as $item): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card menu-item" data-item-id="<?= $item->id ?>" data-price="<?= $item->price ?>" data-category="<?= $item->category_id ?>">
                                        <div class="card-body text-center">
                                            <i class="fas fa-utensils fa-2x text-primary mb-2"></i>
                                            <h6><?= esc($item->name) ?></h6>
                                            <p class="text-muted small"><?= esc($item->description) ?></p>
                                            <button class="btn btn-primary btn-sm">₱<?= number_format($item->price, 2) ?></button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Order Details & Order Summary -->
        <div class="col-md-3">
            <!-- Order Details -->
            <div id="orderDetailsSection" class="mb-3">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Order Details</h5>
                    </div>
                    <div class="card-body text-center text-muted">
                        <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                        <p>Select an order from the list to view details</p>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Table Number</label>
                        <select class="form-select" id="tableSelect">
                            <option value="">Select Table</option>
                            <?php if (!empty($tables)): ?>
                                <?php foreach ($tables as $table): ?>
                                    <option value="<?= $table->id ?>">Table <?= $table->table_number ?> (<?= $table->capacity ?> seats)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div id="orderItems">
                        <p class="text-muted">No items selected</p>
                    </div>
                    
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Total:</strong>
                        <strong id="orderTotal">₱0.00</strong>
                    </div>
                    
                    <div class="d-grid gap-2 mt-3">
                        <button class="btn btn-primary" id="placeOrderBtn" disabled>
                            <i class="fas fa-check"></i> Place Order
                        </button>
                        <button class="btn btn-outline-secondary" id="clearOrderBtn">
                            <i class="fas fa-trash"></i> Clear Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New Order Modal -->
<div class="modal fade" id="newOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6>Menu Categories</h6>
                        <div class="list-group">
                            <a href="#" class="list-group-item list-group-item-action active" onclick="filterNewOrderMenu('all')">All</a>
                            <?php if (!empty($menu_categories)): ?>
                                <?php foreach ($menu_categories as $category): ?>
                                    <a href="#" class="list-group-item list-group-item-action" onclick="filterNewOrderMenu(<?= $category->id ?>)">
                                        <?= esc($category->name) ?>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h6>Select Menu Items</h6>
                        <div class="row" id="newOrderMenuItems">
                            <?php if (!empty($menu_items)): ?>
                                <?php foreach ($menu_items as $item): ?>
                                    <div class="col-md-6 col-lg-4 mb-3 menu-item-new" data-category="<?= $item->category_id ?>" data-item-id="<?= $item->id ?>" data-price="<?= $item->price ?>" data-name="<?= esc($item->name) ?>">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title"><?= esc($item->name) ?></h6>
                                                <p class="card-text text-muted small"><?= esc($item->description) ?></p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="h6 text-primary mb-0">₱<?= number_format($item->price, 2) ?></span>
                                                    <button class="btn btn-sm btn-outline-primary add-to-order-btn" 
                                                            data-item-id="<?= $item->id ?>" 
                                                            data-item-name="<?= esc($item->name) ?>" 
                                                            data-item-price="<?= $item->price ?>">
                                                        Add
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="startNewOrder()">Start Order</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    window.POS_CLEAN_CONFIG = {
        baseUrl:    '<?= base_url() ?>',
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/pos_clean.js') ?>"></script>
<?= $this->endSection() ?>
