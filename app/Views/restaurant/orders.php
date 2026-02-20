<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="orders-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-clipboard-check"></i> Orders Management</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-primary" onclick="location.href='<?= base_url('restaurant/' . $tenant_slug . '/new-order') ?>'">
                <i class="fas fa-plus"></i> New Order
            </button>
        </div>
    </div>

    <!-- Order Status Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="btn-group" role="group">
                <input type="radio" class="btn-check" name="statusFilter" id="all" value="all" checked>
                <label class="btn btn-outline-primary" for="all">All Orders</label>

                <input type="radio" class="btn-check" name="statusFilter" id="pending" value="pending">
                <label class="btn btn-outline-warning" for="pending">Pending</label>

                <input type="radio" class="btn-check" name="statusFilter" id="preparing" value="preparing">
                <label class="btn btn-outline-info" for="preparing">Preparing</label>

                <input type="radio" class="btn-check" name="statusFilter" id="ready" value="ready">
                <label class="btn btn-outline-success" for="ready">Ready</label>

                <input type="radio" class="btn-check" name="statusFilter" id="completed" value="completed">
                <label class="btn btn-outline-secondary" for="completed">Completed</label>
                <!-- Added this two statusFilter -->
                <input type="radio" class="btn-check" name="statusFilter" id="served" value="served">
                <label class="btn btn-outline-success" for="served">Served</label>

                <input type="radio" class="btn-check" name="statusFilter" id="cancelled" value="cancelled">
                <label class="btn btn-outline-danger" for="cancelled">Cancelled</label>
            </div>
        </div>
    </div>

    <!-- Orders List -->

    <div class="row" id="orders-list-container">

<?php if (empty($orders)): ?>
    <div class="col-12 text-center p-5 text-muted">
        No orders found.
    </div>
<?php endif; ?>

<?php foreach ($orders as $order): ?>

<?php
    // Determine actual status based on served + paid logic
    // 1 COMPLETED always
    if ($order->status === 'completed') {
        $displayStatus = 'completed';
        $badgeText = 'Completed ✓';
        $badgeClass = 'success';
    // } if ($order->status === 'served' && $order->payment_status === 'paid') {
    //     $displayStatus = 'completed';
    //     $badgeText = 'Completed ✓';
    //     $badgeClass = 'success';
    // 2. Served but not paying yet!
    } elseif ($order->status === 'served' && $order->payment_status === 'pending') {
        $displayStatus = 'served-unpaid';
        $badgeText = 'Served (Unpaid)';
        $badgeClass = 'warning';
    } elseif ($order->status !== 'served' && $order->payment_status === 'paid') {
        $displayStatus = 'paid-unserved';
        $badgeText = 'Paid (Not Served)';
        $badgeClass = 'info';
    // 3. Paid but not yet served
    } elseif (
        $order->payment_status === 'paid' && !in_array($order->status, ['served', 'completed'])) {
        $displayStatus = 'paid-unserved';
        $badgeText = 'Paid (Not Served)';
        $badgeClass = 'info';
    // 4. Special Case = refund
    } elseif ($order->payment_status === 'refunded') {
        $displayStatus = 'refunded';
        $badgeText = 'Refunded';
        $badgeClass = 'danger';
    // 5. Work flow: pending->preparing->ready->served
    } else {
        $statusMap = [
            'pending'   => ['warning', 'Pending'],
            'preparing' => ['info', 'Preparing'],
            'ready'     => ['success', 'Ready'],
            'served'    => ['success', 'Served'],
            'cancelled' => ['danger', 'Cancelled']
        ];
        [$badgeClass, $badgeText] = $statusMap[$order->status] ?? ['dark', ucfirst($order->status)];
        $displayStatus = $order->status;
    }
?>
<!-- Detection Filter -->
<div class="col-md-6 col-lg-4 mb-3">
    <div class="card order-card"
         data-order-id="<?= esc($order->id) ?>"
         data-status="<?= esc($displayStatus) ?>">

        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Order #<?= esc($order->id) ?></h6>
            <span class="badge bg-<?= $badgeClass ?>">
                <?= $badgeText ?>
            </span>
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-8">
                    <p class="mb-1"><strong>Table <?= esc($order->table_id) ?></strong></p>
                    <p class="mb-1 text-muted small"><?= esc($order->guest_count) ?> guests</p>
                    <p class="mb-1 text-muted small">
                        Ordered: <?= date('g:i A', strtotime($order->created_at)) ?>
                    </p>
                </div>
                <div class="col-4 text-end">
                    <h6 class="text-primary mb-0">
                        ₱<?= number_format($order->total_amount, 2) ?>
                    </h6>
                </div>
            </div>

            <hr class="my-2">

            <div class="order-items">
                <?php foreach ($order->items as $item): ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small">
                            <?= esc($item->menu_item_name) ?> x<?= esc($item->quantity) ?>
                        </span>
                        <span class="small">
                            ₱<?= number_format($item->unit_price ?? 0, 2) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            
<!-- Take note: This is where you can change the status of your orders! -->
            <!-- Wrapper for Cancelled Button -->
            <?php $isCompleted = ($order->status === 'completed');?>
                
            <div class="mt-3">
                <div class="btn-group w-100">
                    <?php if (!$isCompleted && $order->status !== 'cancelled'): ?>

                        <?php if ($order->status === 'pending'): ?>
                            <button class="btn btn-sm btn-outline-info"
                                    onclick="startPreparing(<?= $order->id ?>)">
                                <i class="fas fa-play"></i> Start
                            </button>

                        <?php elseif ($order->status === 'preparing'): ?>
                            <button class="btn btn-sm btn-outline-success"
                                    onclick="markReady(<?= $order->id ?>)">
                                <i class="fas fa-check"></i> Ready
                            </button>

                        <?php elseif ($order->status === 'ready'): ?>
                            <button class="btn btn-sm btn-outline-secondary"
                                    onclick="markServed(<?= $order->id ?>)">
                                <i class="fas fa-check-circle"></i> Served
                            </button>
                        <?php endif; ?>
                    <?php endif; ?> <!-- end cancelled wrapper -->
            <!-- Note: Always show this!!!!! -->
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="viewOrderWithEdit(<?= $order->id ?>)">
                            <i class="fas fa-eye"></i> View
                        </button>

                        <!-- Always show print receipt button -->
                        <button class="btn btn-sm btn-outline-info"
                                onclick="reprintReceipt(<?= $order->id ?>)">
                            <i class="fas fa-print"></i> Receipt
                        </button>

                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
</div>

<!-- New Order Modal -->
<div class="modal fade" id="newOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newOrderForm">
                    <div class="row">
                        <!-- Oder Type -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Order Type</label>
                                <select class="form-select" name="order_type" required>
                                    <option value="">Select Order Type</option>
                                    <option value="dine_in" selected>Dine In</option>
                                    <option value="takeout">Takeout</option>
                                    <option value="delivery">Delivery</option>
                                    <option value="drive_through">Drive Through</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Table Number</label>
                                <select class="form-select" name="table_id" required>
                                    <option value="">Select Table</option>
                                    <option value="1">Table 1</option>
                                    <option value="2">Table 2</option>
                                    <option value="3">Table 3</option>
                                    <option value="4">Table 4</option>
                                    <option value="5">Table 5</option>
                                    <option value="6">Table 6</option>
                                    <option value="7">Table 7</option>
                                    <option value="8">Table 8</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Number of Guests</label>
                                <input type="number" class="form-control" name="guests" min="1" max="12" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Customer Name (Optional)</label>
                        <input type="text" class="form-control" name="customer_name" placeholder="Enter customer name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Special Instructions</label>
                        <textarea class="form-control" name="instructions" rows="3" placeholder="Any special requests or instructions"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createOrder()">Create Order</button>
            </div>
        </div>
    </div>
</div>

<!-- View Order Modal -->
<div class="modal fade" id="viewOrderModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Order Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewOrderContent">
        <!-- Order details will be injected here -->
        <p class="text-center text-muted">Loading...</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<!-- EDIT ORDER MODAL -->
<div class="modal fade" id="editOrderModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Order - <span id="modalOrderNumber"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Left: Order Information -->
                    <div class="col-md-4">
                        <h6 class="mb-3">Order Information</h6>
                        <div class="mb-3">
                            <strong>Table:</strong> <span id="modalTableNumber"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Customer:</strong> <span id="modalCustomerName"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Status:</strong>
                            <span id="modalOrderStatus" class="badge"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Order Type:</strong> <span id="modalOrderType"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Status:</strong>
                            <span id="modalOrderStatus" class="badge"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Payment Status:</strong> <span id="modalPaymentStatus" class="badge"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Order Time:</strong> <span id="modalOrderTime"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Items:</strong> <span id="modalItemCount"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Total:</strong> <span id="modalTotalAmount" class="text-primary fw-bold"></span>
                        </div>
                    </div>

                    <!-- Right: Order Items -->
                    <div class="col-md-8">
                        <h6 class="mb-3">Order Items</h6>
                        
                        <!-- Add Item Section -->
                        <div class="card mb-3" id="addItemCard" style="background-color: #f8f9fa;">
                            <div class="card-body">
                                <h6 class="card-title mb-3">
                                    <i class="fas fa-plus-circle"></i> Add New Item
                                </h6>
                                <div class="row">
                                    <div class="col-md-8">
                                        <select class="form-select form-select-sm" id="addMenuItemSelect">
                                            <option value="">-- Select an item to add --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" class="form-control form-control-sm" id="addItemQuantity" value="1" min="1" max="50">
                                    </div>
                                    <div class="col-md-2">
                                        <button class="btn btn-sm btn-success w-100" onclick="addItemToCurrentOrder()">
                                            <i class="fas fa-plus"></i> Add
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40%">Item</th>
                                        <th width="15%">Price</th>
                                        <th width="15%">Qty</th>
                                        <th width="15%">Total</th>
                                        <th width="15%">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="modalOrderItemsTable">
                                    <!-- Populated dynamically -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Order Totals -->
                        <div class="card mt-3">
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col-6">Subtotal:</div>
                                    <div class="col-6 text-end"><strong id="modalSubtotal">₱0.00</strong></div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-6">Service Charge (10%):</div>
                                    <div class="col-6 text-end"><span id="modalServiceCharge">₱0.00</span></div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-6">VAT (12%):</div>
                                    <div class="col-6 text-end"><span id="modalVAT">₱0.00</span></div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-6"><strong>Total:</strong></div>
                                    <div class="col-6 text-end"><strong id="modalTotal" style="font-size: 1.2rem; color: #007bff;">₱0.00</strong></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="cancelOrderBtn">Cancel Order</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
    .highlight-order .order-card {
        box-shadow: 0 0 20px rgba(13, 202, 240, 0.8) !important;
        border: 2px solid #0dcaf0;
        animation: pulse-highlight 0.6s ease-in-out;
    }
    @keyframes pulse-highlight {
        0%   { box-shadow: 0 0 10px rgba(13, 202, 240, 0.6); }
        50%  { box-shadow: 0 0 30px rgba(13, 202, 240, 1); }
        100% { box-shadow: 0 0 10px rgba(13, 202, 240, 0.6); }
    }
</style>
<script>
    const OrdersConfig = {
        urls: {
            updateStatus:   '<?= base_url("restaurant/{$tenant_slug}/update-order-status") ?>',
            orderDetails:   '<?= base_url("restaurant/{$tenant_slug}/order-details") ?>',
            menuItems:      '<?= base_url("restaurant/{$tenant_slug}/menu-items") ?>',
            addOrderItem:   '<?= base_url("restaurant/{$tenant_slug}/add-order-item") ?>',
            deleteOrderItem:'<?= base_url("restaurant/{$tenant_slug}/delete-order-item") ?>',
            payment:        '<?= base_url("restaurant/{$tenant_slug}/payment") ?>',
            receipt:        '<?= base_url("restaurant/{$tenant_slug}/print-receipt") ?>',
        },
        csrf: {
            token: '<?= csrf_token() ?>',
            hash:  '<?= csrf_hash() ?>'
        }
    };
</script>
<script src="<?= base_url('assets/js/orders.js') ?>"></script>
<?= $this->endSection() ?>

