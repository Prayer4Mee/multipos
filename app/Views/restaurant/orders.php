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
       0% {
            box-shadow: 0 0 10px rgba(13, 202, 240, 0.6);
        }
        50% {
            box-shadow: 0 0 30px rgba(13, 202, 240, 1);
        }
        100% {
            box-shadow: 0 0 10px rgba(13, 202, 240, 0.6);
        }
    }
</style>
<script>
    

    // Start with Persistent Master Copy
let allOrderCards = [];
let currentOrderId = null;
let currentOrderItems = [];
let allMenuItems = [];
$(document).ready(function() {
    // Save all order cards on page load (array)
    allOrderCards = $('#orders-list-container > .col-md-6').toArray();
    
    // Status filter handler
    $('input[name="statusFilter"]').change(function() {
        const status = $(this).val();
        filterOrders(status);
    });
    
    // Handle order highlighting from dashboard link
    const urlParams = new URLSearchParams(window.location.search);
    const highlightOrderId = urlParams.get('order_id');
    
    if (highlightOrderId) {
        // Scroll to the order
        setTimeout(() => {
            const orderCard = $(`.order-card[data-order-id="${highlightOrderId}"]`);
            if (orderCard.length) {
                // Add highlight effect
                orderCard.closest('.col-md-6').addClass('highlight-order');
                
                // Scroll to card
                $('html, body').animate({
                    scrollTop: orderCard.offset().top - 100
                }, 800);
                
                // Remove highlight after 3 seconds
                setTimeout(() => {
                    orderCard.closest('.col-md-6').removeClass('highlight-order');
                }, 3000);
                
                // Optional: Open the edit modal directly
                // openEditOrderModal(highlightOrderId, {...});
            }
        }, 300);
    }
});
// ✅ ADD THESE HELPER FUNCTIONS (before openEditOrderModal)
function getOrderTypeDisplay(orderType) {
    const typeConfig = {
        'dine_in': {
            icon: '🍽️',
            label: 'Dine In',
            class: 'order-type-dine_in'
        },
        'takeout': {
            icon: '📦',
            label: 'Takeout',
            class: 'order-type-takeout'
        },
        'delivery': {
            icon: '🚚',
            label: 'Delivery',
            class: 'order-type-delivery'
        },
        'drive_through': {
            icon: '🚗',
            label: 'Drive Through',
            class: 'order-type-drive_through'
        }
    };
    
    const config = typeConfig[orderType] || { icon: '📋', label: orderType, class: 'order-type-dine_in' };
    return `<span class="order-type-badge ${config.class}">${config.icon} ${config.label}</span>`;
}

function getStatusBadgeClass(status) {
    const statusColors = {
        'pending': 'warning',
        'preparing': 'info',
        'ready': 'success',
        'served': 'success',
        'completed': 'secondary',
        'cancelled': 'danger'
    };
    return statusColors[status] || 'secondary';
}

function getStatusText(status) {
    const statusTexts = {
        'created': 'Created',
        'pending': 'Pending',
        'confirmed': 'Confirmed',
        'preparing': 'Preparing',
        'ready': 'Ready',
        'served': 'Served',
        'paid': 'Paid',
        'completed': 'Completed',
        'cancelled': 'Cancelled'
    };
    return statusTexts[status] || status;
}
function openEditOrderModal(orderId, order) {
    currentOrderId = orderId;
    currentOrderItems = order.items || [];
    
    // Get the order type display
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);
    
    // Create modal with POS-style details at top
    const modalHtml = `
        <div class="modal fade" id="editOrderModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Edit Order - #${order.order_number}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <!-- ✅ READ-ONLY ORDER DETAILS (POS-STYLE) -->
                    <div class="modal-body border-bottom">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${order.customer_name || 'Walk-in'}</p>
                                <p><strong>Order Type:</strong> ${orderTypeDisplay}</p>
                                <p><strong>Status:</strong> <span class="badge bg-${getStatusBadgeClass(order.status)}">${getStatusText(order.status)}</span></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p><strong>Order Time:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                                <p><strong>Items:</strong> ${order.items ? order.items.length : 0}</p>
                                <p><strong>Total:</strong> <span class="h5 text-primary">₱${parseFloat(order.total_amount || 0).toFixed(2)}</span></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- ✅ EDITABLE SECTION -->
                    <div class="modal-body">
                        <div class="row">
                            <!-- Left: Order Information (Editable) -->
                            <div class="col-md-4">
                                <h6 class="mb-3">Modify Order</h6>
                                
                                <!-- Order Type Selector (Editable) -->
                                <div class="mb-2">
                                    <label class="form-label"><strong>Order Type:</strong></label>
                                    <select class="form-select form-select-sm" id="editOrderTypeSelect" onchange="handleOrderTypeChangeInModal(${order.id}, this.value)">
                                        <option value="dine_in" ${order.order_type === 'dine_in' ? 'selected' : ''}>🍽️ Dine In</option>
                                        <option value="takeout" ${order.order_type === 'takeout' ? 'selected' : ''}>📦 Takeout</option>
                                        <option value="delivery" ${order.order_type === 'delivery' ? 'selected' : ''}>🚚 Delivery</option>
                                        <option value="drive_through" ${order.order_type === 'drive_through' ? 'selected' : ''}>🚗 Drive Through</option>
                                    </select>
                                </div>

                                <!-- Table Selection (Dine In Only) -->
                                <div class="mb-3" id="table-field-edit" style="display: none;">
                                    <label class="form-label"><strong>Table Number:</strong></label>
                                    <select class="form-select form-select-sm" id="editTableSelect">
                                        <option value="">-- Select a Table --</option>
                                    </select>
                                </div>
                                
                                <!-- Hidden fields for tracking -->
                                <input type="hidden" id="currentOrderTableId" value="${order.table_id || ''}">
                                <input type="hidden" id="originalOrderType" value="${order.order_type}">
                                <input type="hidden" id="originalOrderStatus" value="${order.status}">
                            </div>

                            <!-- Right: Order Items -->
                            <div class="col-md-8">
                                <h6 class="mb-3">Manage Items</h6>

                                <!-- Add Item Section -->
                                <div class="card mb-3" id="pos_addItemCard" style="background-color: #f8f9fa;">
                                    <div class="card-body p-2">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-7">
                                                <select class="form-select form-select-sm" id="pos_addMenuItemSelect">
                                                    <option value="">- Select an item to add -</option>
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <input type="number" class="form-control form-control-sm" id="pos_addItemQuantity" value="1" min="1">
                                            </div>
                                            <div class="col-2">
                                                <button class="btn btn-sm btn-success w-100" onclick="addItemToOrderPOS(${order.id})">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Items Table -->
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="pos_edit_order_items_table">
                                    ${order.items ? order.items.map(item => `
                                        <tr data-order-item-id="${item.id}">
                                            <td>${item.item_name || item.menu_item_name || 'Unknown Item'}</td>
                                            <td>${item.quantity}</td>
                                            <td>₱${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                                            <td>₱${parseFloat(item.total_price || (item.unit_price * item.quantity) || 0).toFixed(2)}</td>
                                            <td><button class="btn btn-sm btn-danger" onclick="deleteItemFromOrderPOS(${item.id})"><i class="fas fa-trash"></i></button></td>
                                        </tr>
                                    `).join('') : '<tr><td colspan="5" class="text-center">No items</td></tr>'}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    $('#editOrderModal').remove();
    
    // Add modal to body
    $('body').append(modalHtml);
    
    // Show modal FIRST
    const modal = new bootstrap.Modal(document.getElementById('editOrderModal'));
    modal.show();
    
    // Then load menu items (after modal is shown)
    setTimeout(() => {
        loadMenuItemsForSelectionPOS();
        
        // Show table field if dine-in
        if (order.order_type === 'dine_in') {
            $('#table-field-edit').show();
            loadAvailableTables();
            if (order.table_id) {
                setTimeout(() => {
                    $('#editTableSelect').val(order.table_id);
                }, 300);
            }
        }
    }, 300);
}
// Helper function to escape HTML and prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
function markReady(orderId) {
    if (confirm('Mark order #' + orderId + ' as ready?')) {
        $.ajax({
            url: '<?= base_url("restaurant/{$tenant_slug}/update-order-status") ?>',
            method: 'POST',
            data: {
                order_id: orderId,
                status: 'ready'
            },
        success: function (response) {
        // Update UI
        // 1. Update Card
        const orderCard = $(`.order-card[data-order-id="${orderId}"]`);
        // 2. Update Badge
        orderCard.find('.badge')
            .removeClass('bg-info')
            .addClass('bg-success')
            .text('Ready');
        // 3. Update Data Attribute
        orderCard.attr('data-status', 'ready');

        // 4. Update buttons
        const buttonGroup = orderCard.find('.btn-group');
        buttonGroup.html(`
            <button class="btn btn-sm btn-outline-secondary" onclick="markServed(${orderId})">
                <i class="fas fa-check-circle"></i> Served
            </button>
            <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                <i class="fas fa-eye"></i> View
            </button>
        `);
        },
        error:function(xhr) {
            alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON .error : 'Server Error'));
            }
        });
    }
}


function startPreparing(orderId) {
    if (confirm('Start preparing order #' + orderId + '?')) {
       $.ajax({
            url: '<?= base_url("restaurant/{$tenant_slug}/update-order-status") ?>',
            method: 'POST',
            data: {
                order_id: orderId,
                status: 'preparing'
            },
        success: function (response) {
        // Update UI
        // 1. Update Card
        const orderCard = $(`.order-card[data-order-id="${orderId}"]`);
        // 2. Update Badge
        orderCard.find('.badge')
        .removeClass('bg-warning')
        .addClass('bg-info')
        .text('Preparing');
        // 3. Update Data Attribute
        orderCard.attr('data-status', 'preparing');
        
        // 4. Update buttons
        const buttonGroup = orderCard.find('.btn-group');
        buttonGroup.html(`
            <button class="btn btn-sm btn-outline-success" onclick="markReady(${orderId})">
                <i class="fas fa-check"></i> Ready
            </button>
            <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})"
>
                <i class="fas fa-eye"></i> View
            </button>
        `);
        },
        error:function(xhr) {
            alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON .error : 'Server Error'));
            }
        });
    }
}
function markServed(orderId) {
    if (confirm('Mark order #' + orderId + ' as served?')) {
        $.ajax({
            url: '<?= base_url("restaurant/{$tenant_slug}/update-order-status") ?>',
            method: 'POST',
            data: {
                order_id: orderId,
                status: 'served'
            },
            success: function (response) {
                const orderCard = $(`.order-card[data-order-id="${orderId}"]`);
                
                // Reload order details to check payment status
                $.ajax({
                    url: `<?= base_url("restaurant/{$tenant_slug}/order-details") ?>/${orderId}`,
                    method: 'GET',
                    success: function(resp) {
                        const order = resp.order;
                        let badgeText = 'Served';
                        let badgeClass = 'success';
                        let showPaymentButton = true;
                        
                        // Check if both served AND paid
                        if (order.payment_status === 'paid') {
                            badgeText = 'Completed ✓';
                            badgeClass = 'success';
                            showPaymentButton = false;
                        }
                        
                        // Update badge
                        orderCard.find('.badge')
                            .removeClass('bg-warning bg-info bg-secondary')
                            .addClass(`bg-${badgeClass}`)
                            .text(badgeText);
                        
                        // Update data attribute
                        orderCard.attr('data-status', order.payment_status === 'paid' ? 'completed' : 'served');
                        
                        // Update buttons
                        const buttonGroup = orderCard.find('.btn-group');
                        let buttonHtml = `
                            <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                                <i class="fas fa-eye"></i> View
                            </button>
                        `;
                        
                        if (showPaymentButton && order.payment_status !== 'paid') {
                            buttonHtml += `
                                <button class="btn btn-sm btn-outline-primary" onclick="proceedToPayment(${orderId})">
                                    <i class="fas fa-credit-card"></i> Payment
                                </button>
                            `;
                        }
                        
                        buttonHtml += `
                            <button class="btn btn-sm btn-outline-info" onclick="reprintReceipt(${orderId})">
                                <i class="fas fa-print"></i> Receipt
                            </button>
                        `;
                        
                        buttonGroup.html(buttonHtml);
                        
                        showNotification('Order marked as served', 'success');
                    },
                    error: function() {
                        showNotification('Error refreshing order status', 'error');
                    }
                });
            },
            error: function(xhr) {
                alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON.error : 'Server Error'));
            }
        });
    }
}

function proceedToPayment(orderId) {
    window.location.href = `<?= base_url("restaurant/{$tenant_slug}/payment") ?>/${orderId}`;
}

// Allows you to view details to the right side of the screen when you click something
function viewOrder(orderId) {
    // Show loading state
    $('#viewOrderContent').html('<p class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading Order Details...</p>');

    $.ajax({
        url: '<?= base_url("restaurant/{$tenant_slug}/order-details") ?>/' + orderId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log("AJAX Response:", response);  // ← ADD THIS
            console.log("Order object:", response.order);  // ← ADD THIS
            console.log("Table number:", response.order.table_number);  // ← ADD THIS
            console.log("Items:", response.order.items);  // ← ADD THIS
            console.log("Items length:", response.order.items.length);  // ← ADD THIS
            
            if (response.success && response.order) {
                const order = response.order;

                // Build items table from backend data
                const itemsRows = order.items.map(item => `
                    <tr>
                        <td>${escapeHtml(item.menu_item_name)}</td>
                        <td class="text-center">${item.quantity}</td>
                        <td class="text-end">₱${parseFloat(item.unit_price).toFixed(2)}</td>
                        <td class="text-end">₱${(parseFloat(item.unit_price) * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('');

                // Format the order Time
                const orderTime = new Date(order.created_at).toLocaleString();

                // Build the modal HTML
                const html = `
                    <div class="order-details-modal">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Order Details - #ORD${orderId}</strong></p>
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${order.customer_name ? escapeHtml(order.customer_name) : 'N/A'}</p>
                                <p><strong>Status:</strong> <span class="badge bg-info">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p><strong>Order Time:</strong> ${orderTime}</p>
                                <p><strong>Items:</strong> ${order.items.length}</p>
                                <p><strong>Total:</strong> <span class="text-primary h5">₱${parseFloat(order.total_amount).toFixed(2)}</span></p>
                            </div>
                        </div>
                        <hr>

                        <h6><i class="fas fa-list"></i> Order Items</h6>
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsRows.length > 0 ? itemsRows : '<tr><td colspan="4" class="text-center text-muted">No items</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                `;

                $('#viewOrderContent').html(html);
            } else {
                $('#viewOrderContent').html('<p class="text-danger"><i class="fas fa-exclamation-circle"></i> Failed to load order details</p>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading order details:', error);
            let errorMessage = 'Failed to load order details';

            if (xhr.status === 404) {
                errorMessage = 'Order not found';
            } else if (xhr.responseJSON && xhr.responseJSON.error) {
                errorMessage = xhr.responseJSON.error;
            }

            $('#viewOrderContent').html(`
                <p class="text-danger">
                    <i class="fas fa-exclamation-circle"></i> ${errorMessage}
                </p>
            `);
        }
    });

    // Show the modal
    $('#viewOrderModal').modal('show');
}


function getOrderDisplayStatus(order) {
    // Both served AND paid = Completed
    if (order.status === 'served' && order.payment_status === 'paid') {
        return {
            status: 'completed',
            text: 'Completed',
            badgeClass: 'bg-success'
        };
    }
    
    // Served but not paid yet
    if (order.status === 'served' && order.payment_status === 'pending') {
        return {
            status: 'served-unpaid',
            text: 'Served (Unpaid)',
            badgeClass: 'bg-warning'
        };
    }
    
    // Paid but not served yet
    if (order.status !== 'served' && order.payment_status === 'paid') {
        return {
            status: 'paid-unserved',
            text: 'Paid (Not Served)',
            badgeClass: 'bg-info'
        };
    }
    
    // Refunded
    if (order.payment_status === 'refunded') {
        return {
            status: 'refunded',
            text: 'Refunded',
            badgeClass: 'bg-danger'
        };
    }
    
    // Standard statuses
    const statusMap = {
        'pending': { text: 'Pending', badgeClass: 'bg-warning' },
        'preparing': { text: 'Preparing', badgeClass: 'bg-info' },
        'ready': { text: 'Ready', badgeClass: 'bg-success' },
        'served': { text: 'Served', badgeClass: 'bg-success' }
    };
    
    const mapping = statusMap[order.status] || { text: order.status, badgeClass: 'bg-secondary' };
    return {
        status: order.status,
        text: mapping.text,
        badgeClass: mapping.badgeClass
    };
}
// ========== EDIT ORDER MODAL VARIABLES & FUNCTIONS ==========
// ========== EDIT ORDER MODAL - COMPLETE JAVASCRIPT ==========




// Load available menu items
function loadMenuItemsForSelection() {
    fetch('<?= base_url("restaurant/{$tenant_slug}/menu-items") ?>', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            allMenuItems = data.items;
            
            // Populate the select dropdown
            const select = document.getElementById('addMenuItemSelect');
            select.innerHTML = '<option value="">-- Select an item to add --</option>';
            
            data.items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.name} (₱${parseFloat(item.price).toFixed(2)})`;
                select.appendChild(option);
            });
        }
    })
    .catch(error => console.error('Error loading menu items:', error));
}

// Render order items in the modal
function renderOrderItems() {
    const tbody = document.getElementById('modalOrderItemsTable');
    tbody.innerHTML = '';
    
    if (currentOrderItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No items in this order</td></tr>';
        updateModalTotals();
        return;
    }
    
    currentOrderItems.forEach(item => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(item.item_name || item.name)}</td>
            <td>₱${parseFloat(item.unit_price).toFixed(2)}</td>
            <td>${item.quantity}</td>
            <td>₱${(parseFloat(item.unit_price) * item.quantity).toFixed(2)}</td>
            <td>
                <button class="btn btn-sm btn-danger" onclick="deleteItemFromOrder(${item.id})">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    updateModalTotals();
}

// Update totals display in modal
function updateModalTotals() {
    const subtotal = currentOrderItems.reduce((sum, item) => {
        return sum + (parseFloat(item.unit_price) * item.quantity);
    }, 0);
    
    const serviceCharge = subtotal * 0.10;
    const vat = (subtotal + serviceCharge) * 0.12;
    const total = subtotal + serviceCharge + vat;
    
    document.getElementById('modalSubtotal').textContent = '₱' + subtotal.toFixed(2);
    document.getElementById('modalServiceCharge').textContent = '₱' + serviceCharge.toFixed(2);
    document.getElementById('modalVAT').textContent = '₱' + vat.toFixed(2);
    document.getElementById('modalTotal').textContent = '₱' + total.toFixed(2);
}

// Add item to current order
function addItemToCurrentOrder() {
    const menuItemId = document.getElementById('addMenuItemSelect').value;
    const quantity = parseInt(document.getElementById('addItemQuantity').value) || 1;
    
    if (!menuItemId) {
        showNotification('Please select an item', 'error');
        return;
    }
    
    if (quantity < 1) {
        showNotification('Quantity must be at least 1', 'error');
        return;
    }
    
    // Send request to add item
    fetch('<?= base_url("restaurant/{$tenant_slug}/add-order-item") ?>', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
            order_id: currentOrderId,
            menu_item_id: menuItemId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item added successfully', 'success');
            
            // Find the menu item to add to our local array
            const menuItem = allMenuItems.find(item => item.id == menuItemId);
            if (menuItem) {
                // Check if item already exists in order
                const existingItem = currentOrderItems.find(item => item.menu_item_id == menuItemId);
                if (existingItem) {
                    existingItem.quantity += quantity;
                } else {
                    currentOrderItems.push({
                        id: data.item_id,
                        menu_item_id: menuItemId,
                        item_name: menuItem.name,
                        unit_price: menuItem.price,
                        quantity: quantity
                    });
                }
            }
            
            // Reset form and re-render
            document.getElementById('addMenuItemSelect').value = '';
            document.getElementById('addItemQuantity').value = 1;
            renderOrderItems();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding item: ' + error.message, 'error');
    });
}

// Delete item from order
function deleteItemFromOrder(orderItemId) {
    if (!confirm('Are you sure you want to delete this item?')) {
        return;
    }
    
    fetch('<?= base_url("restaurant/{$tenant_slug}/delete-order-item") ?>', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
            order_item_id: orderItemId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item deleted successfully', 'success');
            
            // Remove from local array
            currentOrderItems = currentOrderItems.filter(item => parseInt(item.id) !== parseInt(orderItemId));
            renderOrderItems();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error deleting item: ' + error.message, 'error');
    });
}

// Cancel order
document.addEventListener('DOMContentLoaded', function() {
    const cancelBtn = document.getElementById('cancelOrderBtn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (!confirm('Are you sure you want to cancel this entire order?')) {
                return;
            }
            // Add your cancel order logic here
            showNotification('Order cancelled', 'info');
            bootstrap.Modal.getInstance(document.getElementById('editOrderModal')).hide();
        });
    }
});

// View Order with Edit Modal
function viewOrderWithEdit(orderId) {
    // First get order details
    $.ajax({
        url: '<?= base_url("restaurant/{$tenant_slug}/order-details") ?>/' + orderId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success && response.order) {
                // Open edit modal instead of view modal
                openEditOrderModal(orderId, response.order);
            }
        },
        error: function(xhr) {
            showNotification('Error loading order', 'error');
        }
    });
}

function refreshOrders() {
    location.reload();
}
</script>
<?= $this->endSection() ?>
