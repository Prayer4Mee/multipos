<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="pos-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-cash-register"></i> POS Terminal</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshPOS()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newOrderModal">
                <i class="fas fa-plus"></i> New Order
            </button>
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
                                            <span class="badge bg-primary">₱<?= number_format($item->price, 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <p class="text-muted text-center">No menu items available</p>
                            </div>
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
                        <p class="text-muted text-center">No items selected</p>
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
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Order Details -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Order Details</h6>
                            </div>
                            <div class="card-body">
                                <form id="newOrderForm">
                                    <div class="mb-3">
                                        <label class="form-label">Table Number</label>
                                        <select class="form-select" id="newOrderTableId" name="table_id" required>
                                            <option value="">Select Table</option>
                                            <?php if (!empty($tables)): ?>
                                                <?php foreach ($tables as $table): ?>
                                                    <option value="<?= $table->id ?>">Table <?= $table->table_number ?> (<?= $table->capacity ?> seats)</option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Customer Name</label>
                                        <input type="text" class="form-control" id="newOrderCustomerName" name="customer_name" placeholder="Optional">
                                    </div>
                                </form>
                                
                                <!-- Order Summary -->
                                <div class="mt-4">
                                    <h6>Order Summary</h6>
                                    <div id="newOrderItems" class="mb-3" style="max-height: 400px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0.375rem; padding: 10px; min-height: 200px;">
                                        <p class="text-muted">No items added yet</p>
                                    </div>
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Total:</strong>
                                        <strong id="newOrderTotal">₱0.00</strong>
                                    </div>
                                    <button type="button" class="btn btn-success w-100" id="createNewOrderBtn" onclick="createNewOrder()" disabled>
                                        <i class="fas fa-check"></i> Create Order
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Menu Selection -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Select Menu Items</h6>
                            </div>
                            <div class="card-body">
                                <!-- Menu Categories -->
                                <div class="mb-3">
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-outline-primary active" onclick="filterNewOrderMenu('all')">All</button>
                                        <?php if (!empty($menu_categories)): ?>
                                            <?php foreach ($menu_categories as $category): ?>
                                                <button type="button" class="btn btn-outline-primary" onclick="filterNewOrderMenu(<?= $category->id ?>)">
                                                    <?= esc($category->name) ?>
                                                </button>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Menu Items -->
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
                                                            <button class="btn btn-sm btn-primary add-to-order-btn" data-item-id="<?= $item->id ?>" data-item-name="<?= esc($item->name) ?>" data-item-price="<?= $item->price ?>">
                                                                <i class="fas fa-plus"></i> Add
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="col-12">
                                            <p class="text-muted text-center">No menu items available</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="orderDetailContent">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-warning" id="cancelOrderBtn" onclick="cancelOrder()" style="display: none;">
                    <i class="fas fa-times"></i> Cancel Order
                </button>
                <button type="button" class="btn btn-info" id="updateStatusBtn" onclick="updateOrderStatusFromModal()" style="display: none;">
                    <i class="fas fa-edit"></i> Update Status
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Process Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="paymentForm">
                    <input type="hidden" id="paymentOrderId">
                    <div class="mb-3">
                        <label class="form-label">Order #</label>
                        <input type="text" class="form-control" id="paymentOrderNumber" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Table</label>
                        <input type="text" class="form-control" id="paymentTableNumber" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Order Total</label>
                        <input type="text" class="form-control" id="paymentOrderTotal" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select class="form-select" id="paymentMethod" required>
                            <option value="">Select Payment Method</option>
                            <option value="cash">Cash</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="digital">Digital Wallet</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount Received</label>
                        <input type="number" class="form-control" id="paymentAmountReceived" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Change</label>
                        <input type="text" class="form-control" id="paymentChangeAmount" readonly>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="completePayment()">Complete Payment</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    window.POS_BACKUP_CONFIG = {
        baseUrl:    '<?= base_url() ?>',
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/pos_backup.js') ?>"></script>
<?= $this->endSection() ?>
