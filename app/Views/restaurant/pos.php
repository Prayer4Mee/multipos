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
    /* Order Type Badge Styling */
    .order-type-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 500;
        font-size: 0.9rem;
    }
    .order-type-dine_in {
        background-color: #d4edda;  /* Green */
        color: #155724;
    }
    .order-type-takeout {
        background-color: #d1ecf1;  /* Blue */
        color: #0c5460;
    }
    .order-type-delivery {
        background-color: #fff3cd;  /* Yellow */
        color: #856404;
    }
    .order-type-drive_through {
        background-color: #f8d7da;  /* Red */
        color: #721c24;
    }
    .status-btn {
    box-shadow: none !important;
    outline: none !important;
    
    }
    /* Status Button Base */
    .status-btn {
        box-shadow: none !important;
        outline: none !important;
    }

    /* FILLED buttons (when active) - white text! */
    .status-btn.btn-warning,
    .status-btn.btn-info,
    .status-btn.btn-success,
    .status-btn.btn-primary {
        color: white !important;
        font-weight: 400;
        border: none !important;
    }

    /* OUTLINE buttons (default) */
    .status-btn.btn-outline-warning,
    .status-btn.btn-outline-info,
    .status-btn.btn-outline-success,
    .status-btn.btn-outline-primary {
        color: inherit;
        font-weight: 400;
    }

    /* Selected state */
    .status-btn.selected {
        font-weight: 400 !important;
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
                    <!-- NEW: Print Paid Receipts Button -->
                    <button class="btn btn-info me-2" onclick="openPrintPaidReceiptsModal()">
                        <i class="fas fa-print"></i> Print Paid Receipts
                    </button>
                    <a href="<?= base_url("restaurant/{$tenant->tenant_slug}/new-order") ?>" class="btn btn-success">
                <i class="fas fa-plus"></i> New Order
                    </a>
                    </div>
                </div>
            </div>
        </div>

    <div class="row">
        <!-- Left Side: Current Orders -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Current Orders</h5>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshOrders()">
                        <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                    <div id="currentOrdersList">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                            <p>Loading orders...</p>
                </div>
            </div>
        </div>
    </div>
</div>

        <!-- Right Side: Order Details & Payment -->
        <div class="col-md-6">
                    <!-- Order Details -->
            <div id="orderDetailsSection">
                        <div class="card">
                            <div class="card-header">
                        <h5 class="card-title mb-0">Order Details</h5>
                            </div>
                    <div class="card-body text-center text-muted">
                        <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                        <p>Select an order from the list to view details and process payment</p>
                                    </div>
                                    </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                    
<!-- Print Paid Receipts Modal -->
<div class="modal fade" id="printPaidReceiptsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-print"></i> Print Paid Receipts
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Left: Paid Orders List -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Paid Orders</h6>
                            </div>
                            <div class="card-body p-0">
                                <!-- Search Box & Sort Box -->
                                <div class="p-3 border-bottom">
                                    <input type="text" 
                                           id="paidOrdersSearch" 
                                           class="form-control form-control-sm" 
                                           placeholder="Search order number..."
                                           onkeyup="searchPaidOrders()">
                                </div>
                                <!-- Sort Buttons -->
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <button type="button" class="btn btn-outline-success" onclick="sortPaidOrdersByDate('newest')" title="Newest first">
                                        <i class="fas fa-arrow-down"></i> Newest
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="sortPaidOrdersByDate('oldest')" title="Oldest first">
                                        <i class="fas fa-arrow-up"></i> Oldest
                                    </button>
                                </div>

                                <!-- Orders List -->
                                <div id="paidOrdersList" style="max-height: 500px; overflow-y: auto;">
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                                        <p>Loading paid orders...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Order Details -->
                    <div class="col-md-6">
                        <div id="paidOrderDetailsSection">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Order Details</h6>
                                </div>
                                <div class="card-body text-center text-muted">
                                    <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                                    <p>Select an order to view details</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// POS Terminal JavaScript Functions

let selectedOrderId = null;
let currentSortOrder = 'newest'; //  Track current sort order


$(document).ready(function() {
    console.log('Document ready, initializing POS...');
    console.log('Tenant slug:', '<?= $tenant->tenant_slug ?>');
    console.log('Base URL:', '<?= base_url() ?>');
    
    
    // Set up CSRF token for all AJAX requests BEFORE loading other scripts
        $.ajaxSetup({
            data: {
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            }
        });
        console.log('CSRF token configured for all AJAX requests');
    



    // Load current orders
    console.log('Loading initial orders...');
    loadCurrentOrders();
    
    // Set interval to refresh orders every 30 seconds
    setInterval(loadCurrentOrders, 30000);
    
    // Refresh orders handler
    window.refreshOrders = function() {
        loadCurrentOrders();
    };
});


function loadCurrentOrders() {
    console.log('Loading current orders...');
    
    // 실제 DB 데이터를 AJAX로 가져오기
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/current-orders") ?>`,
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(response) {
            console.log('AJAX Success:', response);
            if (response.success) {
                console.log('Orders received:', response.orders);
                renderCurrentOrders(response.orders);
            } else {
                console.error('Failed to load orders:', response.error);
                $('#currentOrdersList').html('<div class="text-center text-muted py-4"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><p>Failed to load orders</p></div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            $('#currentOrdersList').html('<div class="text-center text-muted py-4"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><p>Error loading orders</p></div>');
        }
    });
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
function renderCurrentOrders(orders) {
    console.log('Rendering orders:', orders);
    const container = $('#currentOrdersList');
    container.empty();
    
    if (!orders || orders.length === 0) {
        console.log('No orders to display');
        container.html(`
            <div class="text-center text-muted py-4">
                <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                <p>No current orders</p>
                <small>Orders will appear here when placed</small>
            </div>
        `);
        return;
    }
    
    console.log('Displaying', orders.length, 'orders');
    orders.forEach((order, index) => {
        console.log('Creating order item', index, order);
        const orderItem = createOrderListItem(order);
        container.append(orderItem);
    });
}

function createOrderListItem(order) {
    console.log('Creating order list item for:', order);
        const statusClass = getStatusClass(order.status);
    const statusText = getStatusText(order.status);
    
    const html = `
        <div class="order-item p-3 border-bottom" data-order-id="${order.id}" onclick="selectOrder(${order.id})" style="cursor: pointer;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1">#${order.order_number}</h6>
                    <p class="mb-1 text-muted small">Table ${order.table_number || 'N/A'}</p>
                    <p class="mb-0 text-muted small">${order.item_count || 0} items</p>
                </div>
                <div class="text-end">
                    <span class="badge ${statusClass} mb-1">${statusText}</span>
                    <p class="mb-0 text-primary fw-bold">₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                </div>
                </div>
            </div>
        `;
    
    console.log('Generated HTML:', html);
    return html;
}

function getStatusClass(status) {
    const statusClasses = {
        'created': 'bg-secondary',
        'pending': 'bg-warning',
        'confirmed': 'bg-info',
        'preparing': 'bg-primary',
        'ready': 'bg-success',
        'served': 'bg-dark',
        'paid': 'bg-success',
        'completed': 'bg-secondary',
        'cancelled': 'bg-danger'
    };
    return statusClasses[status] || 'bg-secondary';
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

// Format order type with icon and badge - lmao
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
function selectOrder(orderId) {
    // Remove previous selection
    $('.order-item').removeClass('selected');
    
    // Add selection to clicked item
    $(`.order-item[data-order-id="${orderId}"]`).addClass('selected');
    
    selectedOrderId = orderId;
    
    // Load order details
    loadOrderDetails(orderId);
}

function loadOrderDetails(orderId) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/order-details") ?>/${orderId}`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                displayOrderDetails(response.order);
            } else {
                console.error('Failed to load order details:', response.error);
                showNotification('Failed to load order details', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            showNotification('Failed to load order details', 'error');
        }
    });
}

function displayOrderDetails(order) {
    // Create order details modal or update existing section
    // Get formatted order type display
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);

    const orderDetailsHtml = `
        <div class="order-details-section">
                <div class="card">
                    <div class="card-header">
                    <h5 class="mb-0">Order Details - #${order.order_number}</h5>
                    </div>
                    <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                        <p><strong>Customer:</strong> ${order.customer_name || 'Walk-in'}</p>
                        <p><strong>Order Type:</strong> ${orderTypeDisplay}</p>  <!-- Added this! -->
                            <p><strong>Status:</strong> <span class="badge ${getStatusClass(order.status)}">${getStatusText(order.status)}</span></p>
            </div>
            <div class="col-md-6">
                            <p><strong>Order Time:</strong> ${formatDateTime(order.ordered_at)}</p>
                            <p><strong>Items:</strong> ${order.items ? order.items.length : 0}</p>
                            <p><strong>Total:</strong> ₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                    </div>
                    </div>
                    
                    <div class="order-items mb-3">
                        <h6>Order Items:</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${order.items && order.items.length > 0 ? order.items.map(item => `
                                        <tr>
                                            <td>${item.item_name || item.menu_item_name || 'Unknown Item'}</td>
                                            <td>${item.quantity}</td>
                                            <td>₱${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                                            <td>₱${parseFloat(item.total_price || (item.unit_price * item.quantity) || 0).toFixed(2)}</td>
                                        </tr>
                                    `).join('') : '<tr><td colspan="4" class="text-center">No items</td></tr>'}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" onclick="proceedToPayment(${order.id})">
                            <i class="fas fa-credit-card"></i> Proceed to Payment
                        </button>
                        <button class="btn btn-outline-secondary" onclick="printReceipt(${order.id})">
                            <i class="fas fa-print"></i> Print Receipt
                        </button>
                        <button class="btn btn-outline-info" onclick="editOrder(${order.id})">
                            <i class="fas fa-edit"></i> Edit Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Update the order details section
    $('#orderDetailsSection').html(orderDetailsHtml);
}

function getOrderDisplayStatus(order) {
    if (order.status === 'served' && order.payment_status === 'paid') {
        return 'Completed ✓';
    }
    if (order.status === 'served' && order.payment_status === 'pending') {
        return 'Served (Unpaid)';
    }
    if (order.status !== 'served' && order.payment_status === 'paid') {
        return 'Paid (Not Served)';
    }
    if (order.payment_status === 'refunded') {
        return 'Refunded';
    }
    return order.status.charAt(0).toUpperCase() + order.status.slice(1);
}

function proceedToPayment(orderId) {
    // Redirect to payment page
     window.location.href = `<?= base_url("restaurant/{$tenant_slug}/payment") ?>/${orderId}`;
}


function editOrder(orderId) {
    // Edit order functionality - 주문 수정 모달 표시
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/order-details") ?>/${orderId}`,
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(response) {
            console.log('Edit order response:', response);
            if (response.success) {
                showEditOrderModal(response.order);
            } else {
                showNotification('Failed to load order details: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            showNotification('Failed to load order details: ' + error, 'error');
        }
    });
}

function showEditOrderModal(order) {
    // added this line too so edit order can still work
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);
    const modalHtml = `
        <div class="modal fade" id="editOrderModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Order - #${order.order_number}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Order Information</h6>
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${order.customer_name || 'Walk-in'}</p>
                                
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
                                        <div id="table-disabled-info-edit" class="field-disabled-info text-danger">
                                            ⚠️ Table selection is only available for Dine In orders
                                        </div>
                                    </div>

                                <p><strong>Status:</strong> <span class="badge ${getStatusClass(order.status)}">${getStatusText(order.status)}</span></p>
                            </div>

                            <div class="col-md-6">
                                <h6>Order Items</h6>

                                <!-- Add Item Section -->
                                <div class="card mb-3" id="pos_addItemCard" style="background-color: #f8f9fa;">
                                    <div class="card-body p-2">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-7">
                                                <select class="form-select form-select-sm" id="pos_addMenuItemSelect">
                                                    <option value="" >- Select an item to add -</option>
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
                        
                        <div class="mt-3">
                            <h6>Update Order Status</h6>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-warning status-btn" data-status="pending" data-original-class="btn-outline-warning" onclick="selectStatusToSave('pending', this)">Pending</button>
                                <button type="button" class="btn btn-outline-info status-btn" data-status="preparing" data-original-class="btn-outline-info" onclick="selectStatusToSave('preparing', this)">Preparing</button>
                                <button type="button" class="btn btn-outline-success status-btn" data-status="ready" data-original-class="btn-outline-success" onclick="selectStatusToSave('ready', this)">Ready</button>
                                <button type="button" class="btn btn-outline-primary status-btn" data-status="served" data-original-class="btn-outline-primary" onclick="selectStatusToSave('served', this)">Served</button>
                            </div>
                            <!-- Track currently selected status (not saved yet) -->
                            <div id="status-selection-info" class="mt-2 small text-muted" style="display: none;">
                                ✏️ Status will be updated to: <strong id="pendingStatusDisplay"></strong><br>
                                Click "Save Changes" to confirm
                            </div>
                            <!-- Hidden field to store selected status -->
                            <input type="hidden" id="currentEditOrderStatus" value="${order.status}">
                            <input type="hidden" id="currentOrderStatus" value="${order.status}">
                            <!-- Store current table ID for remember feature -->
                            <input type="hidden" id="currentOrderTableId" value="${order.table_id || ''}">
                            <!-- Store original order values for comparison -->
                            <input type="hidden" id="originalOrderType" value="${order.order_type}">
                            <input type="hidden" id="originalOrderStatus" value="${order.status}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger" onclick="cancelOrder(${order.id})">Cancel Order</button>
                        <button type="button" class="btn btn-success" onclick="saveOrderChanges(${order.id})">
                            <i class="fas fa-save"></i> Save Changes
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
    
    // Show modal
    $('#editOrderModal').modal('show');

    // Fill the button for the current status on modal open
    setTimeout(() => {
        const currentStatus = order.status;
        const currentStatusBtn = $(`.status-btn[data-status="${currentStatus}"]`);
        
        if (currentStatusBtn.length) {
           // Remove outline from all buttons first
            $('.status-btn').each(function() {
                $(this).removeClass('selected');
                $(this).removeClass('btn-warning btn-info btn-success btn-primary');
                $(this).addClass($(this).data('original-class'));
            });
        
            // Now fill ONLY the current status button
            const filledClass = getStatusButtonClass(currentStatus);
            const originalClass = currentStatusBtn.data('original-class');
            
            currentStatusBtn.removeClass(originalClass);
            currentStatusBtn.addClass(filledClass);
            currentStatusBtn.addClass('selected');

            // Mark as selected
            $('#currentEditOrderStatus').val(currentStatus);
        }
    }, 100);

    // Show table field immediately if order is already dine-in
    if (order.order_type === 'dine_in') {
        $('#table-field-edit').show();
        loadAvailableTables();
        setTimeout(() => {
            if (order.table_id) {
                $('#editTableSelect').val(order.table_id);
            }
        }, 200);
    }

    // Load menu items into the select for this modal
    if (typeof loadMenuItemsForSelectionPOS === 'function') {
        loadMenuItemsForSelectionPOS();
    }
}
// Ito siya mga boss yung pipili ka
// POS modal: Load available menu items into select
function loadMenuItemsForSelectionPOS() {
    $.ajax({
        url: '<?= base_url("restaurant/{$tenant->tenant_slug}/menu-items") ?>',
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(data) {
            if (data.success) {
                const select = $('#pos_addMenuItemSelect');
                if (!select.length) return;
                select.empty().append('<option value=""disabled selected>- Select an item to add -</option>');
                data.items.forEach(function(item) {
                    select.append(`<option value="${item.id}">${item.name} (₱${parseFloat(item.price).toFixed(2)})</option>`);
                });
            }
        },
        error: function(xhr) { console.error('Error loading menu items for POS modal:', xhr); }
    });
}

// Add item to order via AJAX (POS modal)
function addItemToOrderPOS(orderId) {
    const menuItemId = $('#pos_addMenuItemSelect').val();
    const quantity = parseInt($('#pos_addItemQuantity').val()) || 1;
    if (!menuItemId) { showNotification('Please select an item', 'error'); return; }

    $.ajax({
        url: '<?= base_url("restaurant/{$tenant->tenant_slug}/add-order-item") ?>',
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        data: { order_id: orderId, menu_item_id: menuItemId, quantity: quantity },
        success: function(data) {
            if (data.success) {
                showNotification('Item added successfully', 'success');
                const selectedText = $('#pos_addMenuItemSelect option:selected').text();
                const namePart = selectedText.split(' (₱')[0];
                const priceMatch = selectedText.match(/₱([0-9.,]+)/);
                const unitPrice = priceMatch ? parseFloat(priceMatch[1].replace(/,/g, '')) : 0;
                const tbody = $('#pos_edit_order_items_table');
                if (tbody.find('tr td[colspan]').length) tbody.empty();
                const tr = `<tr data-order-item-id="${data.item_id}">
                    <td>${namePart}</td>
                    <td>${quantity}</td>
                    <td>₱${unitPrice.toFixed(2)}</td>
                    <td>₱${(unitPrice * quantity).toFixed(2)}</td>
                    <td><button class="btn btn-sm btn-danger" onclick="deleteItemFromOrderPOS(${data.item_id})"><i class="fas fa-trash"></i></button></td>
                </tr>`;
                tbody.append(tr);
                $('#pos_addMenuItemSelect').val(''); $('#pos_addItemQuantity').val(1);
            } else {
                showNotification('Error: ' + (data.error || 'Failed to add item'), 'error');
            }
        },
        error: function(xhr) { console.error('Error adding item to order (POS):', xhr); showNotification('Error adding item', 'error'); }
    });
}

// Delete order item via AJAX (POS modal)
function deleteItemFromOrderPOS(orderItemId) {
    if (!confirm('Are you sure you want to delete this item?')) return;

    $.ajax({
        url: '<?= base_url("restaurant/{$tenant->tenant_slug}/delete-order-item") ?>',
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        data: { order_item_id: orderItemId },
        success: function(data) {
            if (data.success) {
                showNotification('Item deleted successfully', 'success');
                $(`#pos_edit_order_items_table tr[data-order-item-id="${orderItemId}"]`).remove();
                const tbody = $('#pos_edit_order_items_table');
                if (tbody.children().length === 0) tbody.html('<tr><td colspan="5" class="text-center">No items</td></tr>');
            } else {
                showNotification('Error: ' + (data.error || 'Failed to delete item'), 'error');
            }
        },
        error: function(xhr) { console.error('Error deleting item from order (POS):', xhr); showNotification('Error deleting item', 'error'); }
    });
}

function updateOrderStatus(orderId, status) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-status") ?>`,
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: {
            order_id: orderId,
            status: status
        },
        success: function(response) {
            console.log('Update status response:', response);
            if (response.success) {
                showNotification('Order status updated successfully', 'success');
            } else {
                showNotification('Failed to update order status: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            showNotification('Failed to update order status: ' + error, 'error');
        }
    });
}
function saveOrderChanges(orderId) {
    // Currently, order type auto-saves via changeOrderType()
    // This function can be expanded for other changes
    // Get values from form elements
    const orderType = $('#editOrderTypeSelect').val();
    const tableId = $('#editTableSelect').val();
    const currentTableId = $('#currentOrderTableId').val();
    const newStatus = $('#currentEditOrderStatus').val(); // Get pending status
    
    // Get Original values from hidden fields (not PHP)
    const originalOrderType = $('#originalOrderType').val();
    const originalOrderStatus = $('#originalOrderStatus').val();
    
    // If dine-in, validate table selection
    if (orderType === 'dine_in' && !tableId) {
        if (!currentTableId && !tableId) {
            showNotification('Please select a table for dine-in orders', 'error');
            return;
        }

    }
    // Create array of save operations
    const saveOperations = [];

     // Save Order type (if changed from original)
    if (orderType !== originalOrderType) {
        saveOperations.push(changeOrderTypePromise(orderId, orderType));
    }
    // Save Status (if changed from original)
    if (newStatus && newStatus !== originalOrderStatus) {
        saveOperations.push(updateOrderStatusPromise(orderId, newStatus));
    }
    // Save Table (if changed)
    if (orderType === 'dine_in' && tableId && tableId !== currentTableId) {
        saveOperations.push(updateOrderTablePromise(orderId, tableId));
    }
    // Clear table if changing FROM dine_in TO delivery/drive-through
    if (originalOrderType === 'dine_in' && (orderType === 'delivery' || orderType === 'drive_through')) {
        saveOperations.push(clearOrderTablePromise(orderId));
    }

    showNotification('Order changes saved successfully', 'success');

    // Wait for ALL saves to finish, THEN reload
    Promise.all(saveOperations).then(() => {
        // Now that saves are done, reload both sides
        return Promise.all([
            new Promise(resolve => {
                $.ajax({
                    url: `<?= base_url("restaurant/{$tenant->tenant_slug}/current-orders") ?>`,
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    success: function(response) {
                        if (response.success) renderCurrentOrders(response.orders);
                        resolve();
                    },
                    error: function() { resolve(); }
                });
            }),
            new Promise(resolve => {
                $.ajax({
                    url: `<?= base_url("restaurant/{$tenant->tenant_slug}/order-details") ?>/${orderId}`,
                    method: 'GET',
                    success: function(response) {
                        if (response.success) displayOrderDetails(response.order);
                        resolve();
                    },
                    error: function() { resolve(); }
                });
            })
        ]);
    }).then(() => {
        // Both reloads done, now close modal
        showNotification('Order changes saved successfully', 'success');
        $('#editOrderModal').modal('hide');
    });
}

//Select status and FILL the button with color and removing auto-saving
function selectStatusToSave(status, buttonElement) {
    // Remove selected class and filled colors from ALL buttons
    $('.status-btn').each(function() {
        $(this).removeClass('selected');
        // Remove any filled classes
        $(this).removeClass('btn-warning btn-info btn-success btn-primary btn-danger btn-secondary');
        // Restore to outline class
        $(this).addClass($(this).data('original-class'));
    });
    
    // Fill the clicked button with colors
    const filledClass = getStatusButtonClass(status);
    $(buttonElement).removeClass($(buttonElement).data('original-class'));
    $(buttonElement).addClass(filledClass);
    $(buttonElement).addClass('selected');
    
    // Save the selected status to hidden field
    $('#currentEditOrderStatus').val(status);
    
    // Show info
    const statusLabel = {
        'pending': 'Pending',
        'preparing': 'Preparing',
        'ready': 'Ready',
        'served': 'Served'
    };
    
    $('#pendingStatusDisplay').text(statusLabel[status] || status);
    $('#status-selection-info').show();
    
    console.log('Status selected for save (not saved yet):', status);
}

// Helper to get button color for status
function getStatusButtonClass(status) {
    const classes = {
        'pending': 'warning', // Filled yellow
        'preparing': 'info', // Filled cyan
        'ready': 'success', // Filled green
        'served': 'primary', // Filled blue
        'completed': 'secondary'
    };
    return 'btn-' + (classes[status] || 'secondary');
}
function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        updateOrderStatus(orderId, 'cancelled');
    }
}
// Change order type
function changeOrderType(orderId, newOrderType) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-type") ?>`,
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: {
            order_id: orderId,
            order_type: newOrderType
        },
        success: function(response) {
            console.log('Update order type response:', response);
            if (response.success) {
                showNotification('Order type updated to: ' + newOrderType.replace('_', ' ').toUpperCase(), 'success');
                // Refresh the orders list to show updated type
                loadCurrentOrders();
            } else {
                showNotification('Failed to update order type: ' + (response.error || 'Unknown error'), 'error');
                // Reset the select to previous value
                location.reload();
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            showNotification('Failed to update order type: ' + error, 'error');
            location.reload();
        }
    });
}
// Handle order type change in Edit modal
function handleOrderTypeChangeInModal(orderId, newOrderType) {
    const tableField = $('#table-field-edit');
    const tableSelect = $('#editTableSelect');
    
    if (newOrderType === 'dine_in') {
        // Show table field and load available tables
        tableField.show();
        loadAvailableTables();
        // Pre-select the current table if order has one
        // Set it after tables load
        setTimeout(() => {
            // Get current order's table from the hidden field
            const currentOrderData = {
                table_id: $('#currentOrderTableId').val() // We'll add this field
            };
            
            if (currentOrderData.table_id) {
                tableSelect.val(currentOrderData.table_id);
            }
        }, 200);
    } 
    else if (newOrderType === 'delivery' || newOrderType === 'drive_through') {
        // Clear table for delivery/drive-through
        tableField.hide();
        tableSelect.val('');
    } 
    else {
        // Hide table field
        tableField.hide();
        tableSelect.val(''); // Clear selection
    }
    
    // Auto-save order type
    // changeOrderType(orderId, newOrderType);
    
    // Just show info
    showNotification('Order type will change to: ' + newOrderType.replace('_', ' ').toUpperCase(), 'info');

}
// Clear table assignment (set to NULL)
function clearOrderTable(orderId) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/clear-order-table") ?>`,
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: {
            order_id: orderId
        },
        success: function(response) {
            console.log('Table cleared:', response);
            if (response.success) {
                console.log('Order table cleared successfully');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error clearing table:', error);
        }
    });
}

// ✅ NEW: Load available tables for selection
function loadAvailableTables() {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/available-tables") ?>`,
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(response) {
            console.log('Available tables:', response);
            if (response.success && response.tables) {
                const tableSelect = $('#editTableSelect');
                tableSelect.empty();
                tableSelect.append('<option value="">-- Select a Table --</option>');
                
                response.tables.forEach(function(table) {
                    tableSelect.append(`
                        <option value="${table.id}">
                            ✅ Table ${table.table_number}
                        </option>
                    `);
                });
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading tables:', error);
            showNotification('Failed to load available tables', 'error');
        }
    });
}

// ✅ NEW: Update table for dine-in order
function updateOrderTable(orderId, newTableId) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-table") ?>`,
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: {
            order_id: orderId,
            table_id: newTableId
        },
        success: function(response) {
            console.log('Update table response:', response);
            if (response.success) {
                showNotification('Table updated successfully', 'success');
                loadCurrentOrders(); // Refresh
            } else {
                showNotification('Failed to update table: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            showNotification('Failed to update table: ' + error, 'error');
        }
    });
}

function formatDateTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 'alert-info';
    
    const notification = $(`
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    $('body').append(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.alert('close');
    }, 3000);
}
// ==========================================
// PRINT PAID RECEIPTS FUNCTIONALITY
// ==========================================

let allPaidOrders = [];
let selectedPaidOrderId = null;

function printReceipt(orderId) {
    // Print receipt functionality
    window.open(`<?= base_url("restaurant/{$tenant->tenant_slug}/print-receipt") ?>/${orderId}`, '_blank');
}

function openPrintPaidReceiptsModal() {
    // Load paid orders and show modal
    loadPaidOrders();
    const modal = new bootstrap.Modal(document.getElementById('printPaidReceiptsModal'));
    modal.show();
}

function loadPaidOrders() {
    console.log('Loading paid orders...');
    
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/paid-orders") ?>`,
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(response) {
            console.log('Paid orders loaded:', response);
            if (response.success) {
                allPaidOrders = response.orders;
                // ✅ Apply default sort (newest first)
                sortPaidOrdersByDate('newest');
                // renderPaidOrders(response.orders); //  No sorting
            } else {
                showNotification('Failed to load paid orders', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading paid orders:', error);
            showNotification('Error loading paid orders', 'error');
        }
    });
}

// Sort paid orders by payment date
function sortPaidOrdersByDate(order) {
    currentSortOrder = order;
    
    let sorted = [...allPaidOrders];
    
    if (order === 'newest') {
        // Sort descending (newest first)
        sorted.sort((a, b) => new Date(b.updated_at || b.completed_at || b.created_at) - new Date(a.updated_at || a.completed_at || a.created_at));
    } else if (order === 'oldest') {
        // Sort ascending (oldest first)
        sorted.sort((a, b) => new Date(a.updated_at || a.completed_at || a.created_at) - new Date(b.updated_at || b.completed_at || b.created_at));
    }
    
    renderPaidOrdersWithDates(sorted);
}
// Render with payment dates displayed (replace renderPaidOrders)
function renderPaidOrdersWithDates(orders) {
    const container = $('#paidOrdersList');
    container.empty();
    
    if (!orders || orders.length === 0) {
        container.html(`
            <div class="text-center text-muted py-4">
                <i class="fas fa-check-circle fa-3x mb-3"></i>
                <p>No paid orders found</p>
            </div>
        `);
        return;
    }
    
    const html = orders.map(order => {
        const paymentDate = order.updated_at || order.completed_at || order.created_at;
        const dateDisplay = new Date(paymentDate).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        return `
            <div class="order-item p-3 border-bottom" 
                 data-order-id="${order.id}" 
                 onclick="selectPaidOrder(${order.id})" 
                 style="cursor: pointer;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">#${escapeHtml(order.order_number)}</h6>
                        <p class="mb-1 text-muted small">
                            <i class="fas fa-calendar-alt"></i> ${dateDisplay}
                        </p>
                        <p class="mb-0 text-muted small">Table ${escapeHtml(order.table_number || 'N/A')}</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-success mb-1">Paid</span>
                        <p class="mb-0 text-primary fw-bold">₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    container.html(html);
}

function selectPaidOrder(orderId) {
    // Remove previous selection
    $('#paidOrdersList .order-item').removeClass('bg-light border-start border-info border-3');
    
    // Add selection to clicked item
    $(`#paidOrdersList .order-item[data-order-id="${orderId}"]`).addClass('bg-light border-start border-info border-3');
    
    selectedPaidOrderId = orderId;
    
    // Load and display order details
    loadPaidOrderDetails(orderId);
}

function loadPaidOrderDetails(orderId) {
    $.ajax({
        url: `<?= base_url("restaurant/{$tenant->tenant_slug}/order-details") ?>/${orderId}`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                displayPaidOrderDetails(response.order);
            } else {
                showNotification('Failed to load order details', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showNotification('Failed to load order details', 'error');
        }
    });
}

function displayPaidOrderDetails(order) {
    const detailsHtml = `
        <div class="card">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">Order Details - #${escapeHtml(order.order_number)}</h6>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-12">
                        <p><strong>Table:</strong> ${order.table_number ? 'Table ' + escapeHtml(order.table_number) : 'N/A'}</p>
                        <p><strong>Customer:</strong> ${escapeHtml(order.customer_name || 'Walk-in')}</p>
                        <p><strong>Order Time:</strong> ${escapeHtml(formatDateTime(order.ordered_at))}</p>
                        <p><strong>Items:</strong> ${order.items ? order.items.length : 0}</p>
                    </div>
                </div>
                
                <hr>
                
                <h6>Items:</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${order.items && order.items.length > 0 ? order.items.map(item => `
                                <tr>
                                    <td>${escapeHtml(item.menu_item_name || item.item_name)}</td>
                                    <td>${item.quantity}</td>
                                    <td class="text-end">₱${parseFloat(item.unit_price).toFixed(2)}</td>
                                    <td class="text-end">₱${parseFloat(item.total_price || (item.unit_price * item.quantity)).toFixed(2)}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="4" class="text-center">No items</td></tr>'}
                        </tbody>
                    </table>
                </div>
                
                <hr>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <p class="text-muted small">Subtotal</p>
                        <p>₱${parseFloat(order.subtotal || 0).toFixed(2)}</p>
                    </div>
                    <div class="col-6">
                        <p class="text-muted small">Total</p>
                        <h5 class="text-primary">₱${parseFloat(order.total_amount).toFixed(2)}</h5>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <button class="btn btn-success" onclick="printReceipt(${order.id})">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                </div>
            </div>
        </div>
    `;
    
    $('#paidOrderDetailsSection').html(detailsHtml);
}

function searchPaidOrders() {
    const searchTerm = $('#paidOrdersSearch').val().toLowerCase().trim();
    
    if (searchTerm === '') {
        // Re-apply current sort order when clearing search
        sortPaidOrdersByDate(currentSortOrder);
        return;
    }
    
    // Search across multiple fields with match tracking
    const filtered = allPaidOrders.filter(order => {
        const orderNumber = (order.order_number || '').toLowerCase();
        const customerName = (order.customer_name || '').toLowerCase();
        const tableNumber = (order.table_number || '').toString().toLowerCase();
        const total = (order.total_amount || '').toString();
        const status = (order.status || '').toLowerCase();
        
        // Track which field(s) matched
        order.searchMatch = [];
        
        if (orderNumber.includes(searchTerm)) {
            order.searchMatch.push('Order #');
        }
        if (customerName.includes(searchTerm)) {
            order.searchMatch.push('Customer');
        }
        if (tableNumber.includes(searchTerm)) {
            order.searchMatch.push('Table');
        }
        if (total.includes(searchTerm)) {
            order.searchMatch.push('Amount');
        }
        if (status.includes(searchTerm)) {
            order.searchMatch.push('Status');
        }
        
        return order.searchMatch.length > 0;
    });

    // Apply current sort order to filtered results
    if (currentSortOrder === 'oldest') {
        filtered.sort((a, b) => new Date(a.updated_at || a.completed_at || a.created_at) - new Date(b.updated_at || b.completed_at || b.created_at));
    } else {
        filtered.sort((a, b) => new Date(b.updated_at || b.completed_at || b.created_at) - new Date(a.updated_at || a.completed_at || a.created_at));
    }
    
    renderPaidOrdersWithMatch(filtered);
}

function renderPaidOrdersWithMatch(orders) {
    const container = $('#paidOrdersList');
    container.empty();
    
    if (!orders || orders.length === 0) {
        container.html(`
            <div class="text-center text-muted py-4">
                <i class="fas fa-search fa-3x mb-3"></i>
                <p>No orders found</p>
                <small>Try searching for order number, customer name, or table number</small>
            </div>
        `);
        return;
    }
    
    const html = orders.map(order => `
        <div class="order-item p-3 border-bottom" 
             data-order-id="${order.id}" 
             onclick="selectPaidOrder(${order.id})" 
             style="cursor: pointer;">
            <div class="d-flex justify-content-between align-items-center">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h6 class="mb-0">#${escapeHtml(order.order_number)}</h6>
                        ${order.searchMatch ? `<small class="badge bg-warning text-dark">${escapeHtml(order.searchMatch.join(', '))}</small>` : ''}
                    </div>
                    <p class="mb-1 text-muted small">
                        <i class="fas fa-user"></i> ${escapeHtml(order.customer_name || 'Walk-in')} 
                        ${order.table_number ? `| <i class="fas fa-chair"></i> Table ${escapeHtml(order.table_number)}` : ''}
                    </p>
                    <p class="mb-0 text-muted small"><i class="fas fa-list"></i> ${order.items ? order.items.length : 0} items</p>
                </div>
                <div class="text-end">
                    <span class="badge bg-success mb-1">Paid</span>
                    <p class="mb-0 text-primary fw-bold">₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                </div>
            </div>
        </div>
    `).join('');
    
    container.html(html);
}
// ✅ Convert save functions to return Promises
function changeOrderTypePromise(orderId, newOrderType) {
    return new Promise((resolve) => {
        $.ajax({
            url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-type") ?>`,
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            data: { order_id: orderId, order_type: newOrderType },
            success: function(response) { resolve(); },
            error: function() { resolve(); }
        });
    });
}

function updateOrderStatusPromise(orderId, status) {
    return new Promise((resolve) => {
        $.ajax({
            url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-status") ?>`,
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            data: { order_id: orderId, status: status },
            success: function(response) { resolve(); },
            error: function() { resolve(); }
        });
    });
}

function updateOrderTablePromise(orderId, newTableId) {
    return new Promise((resolve) => {
        $.ajax({
            url: `<?= base_url("restaurant/{$tenant->tenant_slug}/update-order-table") ?>`,
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            data: { order_id: orderId, table_id: newTableId },
            success: function(response) { resolve(); },
            error: function() { resolve(); }
        });
    });
}

function clearOrderTablePromise(orderId) {
    return new Promise((resolve) => {
        $.ajax({
            url: `<?= base_url("restaurant/{$tenant->tenant_slug}/clear-order-table") ?>`,
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            data: { order_id: orderId },
            success: function(response) { resolve(); },
            error: function() { resolve(); }
        });
    });
}
</script>
<?= $this->endSection() ?>
