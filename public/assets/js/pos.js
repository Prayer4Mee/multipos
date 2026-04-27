// POS Terminal JavaScript Functions
// ============================================================
// pos.js — POS Terminal (no PHP tags)
// All PHP/CI4 values are passed in via window.POS_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

// Helpers — read config injected by the view
const cfg = window.POS_CONFIG;

// Build a full URL for any endpoint under this tenant's restaurant route
function url(path) {
    return `${cfg.baseUrl}restaurant/${cfg.tenantSlug}/${path}`;
}

// Return CSRF key/hash as a plain object (merged into $.ajaxSetup data)
function csrfData() {
    return { [cfg.csrfToken]: cfg.csrfHash };
}

// ============================================================
// STATE
// ============================================================
let selectedOrderId     = null;
let currentSortOrder    = 'newest'; // Track current sort order
let allPaidOrders       = [];
let selectedPaidOrderId = null;

// ============================================================
// INIT
// ============================================================
$(document).ready(function () {
    console.log('Document ready, initializing POS...');
    console.log('Tenant slug:', cfg.tenantSlug);
    console.log('Base URL:',    cfg.baseUrl);

    // Set up CSRF token for all AJAX requests BEFORE loading other scripts
    $.ajaxSetup({ data: csrfData() });
    console.log('CSRF token configured for all AJAX requests');

    // Load current orders
    console.log('Loading initial orders...');
    loadCurrentOrders();

    // Set interval to refresh orders every 30 seconds
    setInterval(loadCurrentOrders, 30000);

    // Refresh orders handler
    window.refreshOrders = loadCurrentOrders;
});

// ============================================================
// CURRENT ORDERS - left side
// ============================================================
function loadCurrentOrders() {
    console.log('Loading current orders...');

    // Fetch real DB data via AJAX
    $.ajax({
        url: url('current-orders'),
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (response) {
            console.log('AJAX Success:', response);
            if (response.success) {
                console.log('Orders received:', response.orders);
                renderCurrentOrders(response.orders);
            } else {
                console.error('Failed to load orders:', response.error);
                $('#currentOrdersList').html(emptyState('exclamation-triangle', 'Failed to load orders'));
            }
        },
        error: function (xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            $('#currentOrdersList').html(emptyState('exclamation-triangle', 'Error loading orders'));
        }
    });
}

function renderCurrentOrders(orders) {
    console.log('Rendering orders:', orders);
    const container = $('#currentOrdersList');
    container.empty();

    if (!orders || orders.length === 0) {
        console.log('No orders to display');
        container.html(emptyState('clipboard-list', 'No current orders', 'Orders will appear here when placed'));
        return;
    }

    console.log('Displaying', orders.length, 'orders');
    orders.forEach((order, index) => {
        console.log('Creating order item', index, order);
        container.append(createOrderListItem(order));
    });
}

function createOrderListItem(order) {
    console.log('Creating order list item for:', order);
    const statusClass = getStatusClass(order.status);
    const statusText  = getStatusText(order.status);

    const html = `
        <div class="order-item p-3 border-bottom"
             data-order-id="${order.id}"
             onclick="selectOrder(${order.id})"
             style="cursor:pointer;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1">#${escapeHtml(order.order_number)}</h6>
                    <p class="mb-1 text-muted small">Table ${escapeHtml(order.table_number || 'N/A')}</p>
                    <p class="mb-0 text-muted small">${order.item_count || 0} items</p>
                </div>
                <div class="text-end">
                    <span class="badge ${statusClass} mb-1">${statusText}</span>
                    <p class="mb-0 text-primary fw-bold">₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                </div>
            </div>
        </div>`;

    console.log('Generated HTML:', html);
    return html;
}

function getStatusClass(status) {
    const statusClasses = {
        'created':   'bg-secondary',
        'pending':   'bg-warning',
        'confirmed': 'bg-info',
        'preparing': 'bg-primary',
        'ready':     'bg-success',
        'served':    'bg-dark',
        'paid':      'bg-success',
        'completed': 'bg-secondary',
        'cancelled': 'bg-danger'
    };
    return statusClasses[status] || 'bg-secondary';
}

function getStatusText(status) {
    const statusTexts = {
        'created':   'Created',
        'pending':   'Pending',
        'confirmed': 'Confirmed',
        'preparing': 'Preparing',
        'ready':     'Ready',
        'served':    'Served',
        'paid':      'Paid',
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

// ============================================================
// ORDER SELECTION & DETAILS
// ============================================================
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
        url: url(`order-details/${orderId}`),
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (response) {
            if (response.success) {
                displayOrderDetails(response.order);
            } else {
                console.error('Failed to load order details:', response.error);
                showNotification('Failed to load order details', 'error');
            }
        },
        error: function (xhr, status, error) {
            console.error('AJAX error:', error);
            showNotification('Failed to load order details', 'error');
        }
    });
}

function displayOrderDetails(order) {
    // Create order details modal or update existing section
    // Get formatted order type display
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);

    $('#orderDetailsSection').html(`
        <div class="order-details-section">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order Details - #${escapeHtml(order.order_number)}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Table:</strong> ${order.table_number ? 'Table ' + escapeHtml(order.table_number) : 'N/A'}</p>
                            <p><strong>Customer:</strong> ${escapeHtml(order.customer_name || 'Walk-in')}</p>
                            <p><strong>Order Type:</strong> ${orderTypeDisplay}</p>
                            <p><strong>Status:</strong>
                                <span class="badge ${getStatusClass(order.status)}">${getStatusText(order.status)}</span>
                            </p>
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
                                    <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>
                                </thead>
                                <tbody>${renderItemRows(order.items, 4)}</tbody>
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
        </div>`);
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

// ============================================================
// PAYMENT & PRINT
// ============================================================
function proceedToPayment(orderId) {
    // Redirect to payment page
    window.location.href = url(`payment/${orderId}`);
}

function printReceipt(orderId) {
    // Print receipt functionality
    window.open(url(`print-receipt/${orderId}`), '_blank');
}

// ============================================================
// EDIT ORDER MODAL
// ============================================================
function editOrder(orderId) {
    // Edit order functionality - 주문 수정 모달 표시
    $.ajax({
        url: url(`order-details/${orderId}`),
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (response) {
            console.log('Edit order response:', response);
            if (response.success) {
                showEditOrderModal(response.order);
            } else {
                showNotification('Failed to load order details: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function (xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            showNotification('Failed to load order details: ' + error, 'error');
        }
    });
}

function showEditOrderModal(order) {
    // added this line too so edit order can still work
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);

    // Remove existing modal if any
    $('#editOrderModal').remove();

    // Add modal to body
    $('body').append(buildEditModalHtml(order));

    // Show modal
    $('#editOrderModal').modal('show');

    // Fill the button for the current status on modal open
    setTimeout(() => {
        const currentStatus    = order.status;
        const currentStatusBtn = $(`.status-btn[data-status="${currentStatus}"]`);

        if (currentStatusBtn.length) {
            // Remove outline from all buttons first
            resetStatusButtons();

            // Now fill ONLY the current status button
            activateStatusButton(currentStatusBtn, currentStatus);

            // Mark as selected
            $('#currentEditOrderStatus').val(currentStatus);
        }
    }, 100);

    // Show table field immediately if order is already dine-in
    if (order.order_type === 'dine_in') {
        $('#table-field-edit').show();
        loadAvailableTables(() => {
            if (order.table_id) $('#editTableSelect').val(order.table_id);
        });
    }

    // Load menu items into the select for this modal
    if (typeof loadMenuItemsForSelectionPOS === 'function') {
        loadMenuItemsForSelectionPOS();
    }
}

function buildEditModalHtml(order) {
    const itemRows = order.items ? order.items.map(item => `
        <tr data-order-item-id="${item.id}">
            <td>${escapeHtml(item.item_name || item.menu_item_name || 'Unknown Item')}</td>
            <td>${item.quantity}</td>
            <td>₱${parseFloat(item.unit_price || 0).toFixed(2)}</td>
            <td>₱${parseFloat(item.total_price || (item.unit_price * item.quantity) || 0).toFixed(2)}</td>
            <td>
                <button class="btn btn-sm btn-danger" onclick="deleteItemFromOrderPOS(${item.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>`).join('') : '<tr><td colspan="5" class="text-center">No items</td></tr>';

    return `
        <div class="modal fade" id="editOrderModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Order - #${escapeHtml(order.order_number)}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Order Information</h6>
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + escapeHtml(order.table_number) : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${escapeHtml(order.customer_name || 'Walk-in')}</p>

                                <!-- Order Type Selector (Editable) -->
                                <div class="mb-2">
                                    <label class="form-label"><strong>Order Type:</strong></label>
                                    <select class="form-select form-select-sm" id="editOrderTypeSelect"
                                            onchange="handleOrderTypeChangeInModal(${order.id}, this.value)">
                                        <option value="dine_in"       ${order.order_type === 'dine_in'       ? 'selected' : ''}>🍽️ Dine In</option>
                                        <option value="takeout"       ${order.order_type === 'takeout'       ? 'selected' : ''}>📦 Takeout</option>
                                        <option value="delivery"      ${order.order_type === 'delivery'      ? 'selected' : ''}>🚚 Delivery</option>
                                        <option value="drive_through" ${order.order_type === 'drive_through' ? 'selected' : ''}>🚗 Drive Through</option>
                                    </select>
                                </div>

                                <!-- Table Selection (Dine In Only) -->
                                <div class="mb-3" id="table-field-edit" style="display:none;">
                                    <label class="form-label"><strong>Table Number:</strong></label>
                                    <select class="form-select form-select-sm" id="editTableSelect">
                                        <option value="">-- Select a Table --</option>
                                    </select>
                                    <div id="table-disabled-info-edit" class="field-disabled-info text-danger">
                                        ⚠️ Table selection is only available for Dine In orders
                                    </div>
                                </div>

                                <p><strong>Status:</strong>
                                    <span class="badge ${getStatusClass(order.status)}">${getStatusText(order.status)}</span>
                                </p>
                            </div>

                            <div class="col-md-6">
                                <h6>Order Items</h6>

                                <!-- Add Item Section -->
                                <div class="card mb-3" id="pos_addItemCard" style="background-color:#f8f9fa;">
                                    <div class="card-body p-2">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-7">
                                                <select class="form-select form-select-sm" id="pos_addMenuItemSelect">
                                                    <option value="" disabled selected>- Select an item to add -</option>
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <input type="number" class="form-control form-control-sm"
                                                       id="pos_addItemQuantity" value="1" min="1">
                                            </div>
                                            <div class="col-2">
                                                <button class="btn btn-sm btn-success w-100"
                                                        onclick="addItemToOrderPOS(${order.id})">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th>Action</th></tr>
                                        </thead>
                                        <tbody id="pos_edit_order_items_table">${itemRows}</tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <h6>Update Order Status</h6>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-warning status-btn"
                                        data-status="pending"   data-original-class="btn-outline-warning"
                                        onclick="selectStatusToSave('pending', this)">Pending</button>
                                <button type="button" class="btn btn-outline-info status-btn"
                                        data-status="preparing" data-original-class="btn-outline-info"
                                        onclick="selectStatusToSave('preparing', this)">Preparing</button>
                                <button type="button" class="btn btn-outline-success status-btn"
                                        data-status="ready"     data-original-class="btn-outline-success"
                                        onclick="selectStatusToSave('ready', this)">Ready</button>
                                <button type="button" class="btn btn-outline-primary status-btn"
                                        data-status="served"    data-original-class="btn-outline-primary"
                                        onclick="selectStatusToSave('served', this)">Served</button>
                            </div>
                            <!-- Track currently selected status (not saved yet) -->
                            <div id="status-selection-info" class="mt-2 small text-muted" style="display:none;">
                                ✏️ Status will be updated to: <strong id="pendingStatusDisplay"></strong><br>
                                Click "Save Changes" to confirm
                            </div>
                            <!-- Hidden field to store selected status -->
                            <input type="hidden" id="currentEditOrderStatus" value="${order.status}">
                            <input type="hidden" id="currentOrderStatus"     value="${order.status}">
                            <!-- Store current table ID for remember feature -->
                            <input type="hidden" id="currentOrderTableId"    value="${order.table_id || ''}">
                            <!-- Store original order values for comparison -->
                            <input type="hidden" id="originalOrderType"   value="${order.order_type}">
                            <input type="hidden" id="originalOrderStatus" value="${order.status}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger"  onclick="cancelOrder(${order.id})">Cancel Order</button>
                        <button type="button" class="btn btn-success" onclick="saveOrderChanges(${order.id})">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
}

// ============================================================
// STATUS BUTTONS
// ============================================================

// Select status and FILL the button with color — removes auto-saving
function selectStatusToSave(status, buttonElement) {
    // Remove selected class and filled colors from ALL buttons
    resetStatusButtons();

    // Fill the clicked button with colors
    activateStatusButton($(buttonElement), status);

    // Save the selected status to hidden field
    $('#currentEditOrderStatus').val(status);

    // Show info
    const statusLabel = {
        'pending':   'Pending',
        'preparing': 'Preparing',
        'ready':     'Ready',
        'served':    'Served'
    };

    $('#pendingStatusDisplay').text(statusLabel[status] || status);
    $('#status-selection-info').show();

    console.log('Status selected for save (not saved yet):', status);
}

// Helper — strip all filled colors from every status button
function resetStatusButtons() {
    $('.status-btn').each(function () {
        $(this).removeClass('selected btn-warning btn-info btn-success btn-primary btn-danger btn-secondary');
        $(this).addClass($(this).data('original-class'));
    });
}

// Helper — apply filled color class to one button and mark it selected
function activateStatusButton(btn, status) {
    btn.removeClass(btn.data('original-class'));
    btn.addClass(getStatusButtonClass(status)).addClass('selected');
}

// Helper to get button color for status
function getStatusButtonClass(status) {
    const classes = {
        'pending':   'btn-warning',
        'preparing': 'btn-info',
        'ready':     'btn-success',
        'served':    'btn-primary',
        'completed': 'btn-secondary'
    };
    return classes[status] || 'btn-secondary';
}

// ============================================================
// SAVE ORDER CHANGES
// ============================================================
function saveOrderChanges(orderId) {
    // Currently, order type auto-saves via changeOrderType()
    // This function can be expanded for other changes
    // Get values from form elements
    const orderType      = $('#editOrderTypeSelect').val();
    const tableId        = $('#editTableSelect').val();
    const currentTableId = $('#currentOrderTableId').val();
    const newStatus      = $('#currentEditOrderStatus').val(); // Get pending status

    // Get original values from hidden fields (not PHP)
    const originalOrderType   = $('#originalOrderType').val();
    const originalOrderStatus = $('#originalOrderStatus').val();

    // If dine-in, validate table selection
    if (orderType === 'dine_in' && !tableId && !currentTableId) {
        showNotification('Please select a table for dine-in orders', 'error');
        return;
    }

    // Create array of save operations
    const saveOperations = [];

    // Save order type (if changed from original)
    if (orderType !== originalOrderType) {
        saveOperations.push(changeOrderTypePromise(orderId, orderType));
    }
    // Save status (if changed from original)
    if (newStatus && newStatus !== originalOrderStatus) {
        saveOperations.push(updateOrderStatusPromise(orderId, newStatus));
    }
    // Save table (if changed)
    if (orderType === 'dine_in' && tableId && tableId !== currentTableId) {
        saveOperations.push(updateOrderTablePromise(orderId, tableId));
    }
    // Clear table if changing FROM dine_in TO delivery/drive-through
    if (originalOrderType === 'dine_in' && (orderType === 'delivery' || orderType === 'drive_through')) {
        saveOperations.push(clearOrderTablePromise(orderId));
    }

    // Wait for ALL saves to finish, THEN reload
    Promise.all(saveOperations).then(() => {
        // Now that saves are done, reload both sides
        return Promise.all([
            new Promise(resolve => $.ajax({
                url: url('current-orders'),
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (response) {
                    if (response.success) renderCurrentOrders(response.orders);
                    resolve();
                },
                error: function () { resolve(); }
            })),
            new Promise(resolve => $.ajax({
                url: url(`order-details/${orderId}`),
                method: 'GET',
                success: function (response) {
                    if (response.success) displayOrderDetails(response.order);
                    resolve();
                },
                error: function () { resolve(); }
            }))
        ]);
    }).then(() => {
        // Both reloads done, now close modal
        showNotification('Order changes saved successfully', 'success');
        $('#editOrderModal').modal('hide');
    });
}

function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        updateOrderStatus(orderId, 'cancelled');
    }
}

// ============================================================
// ORDER TYPE
// ============================================================

// Change order type (direct AJAX — used outside the modal)
function changeOrderType(orderId, newOrderType) {
    $.ajax({
        url: url('update-order-type'),
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: { order_id: orderId, order_type: newOrderType },
        success: function (response) {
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
        error: function (xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            showNotification('Failed to update order type: ' + error, 'error');
            location.reload();
        }
    });
}

// Handle order type change in Edit modal
function handleOrderTypeChangeInModal(orderId, newOrderType) {
    const tableField  = $('#table-field-edit');
    const tableSelect = $('#editTableSelect');

    if (newOrderType === 'dine_in') {
        // Show table field and load available tables
        tableField.show();
        loadAvailableTables(() => {
            // Pre-select the current table if the order has one
            const currentTableId = $('#currentOrderTableId').val();
            if (currentTableId) tableSelect.val(currentTableId);
        });
    } else if (newOrderType === 'delivery' || newOrderType === 'drive_through') {
        // Clear table for delivery/drive-through
        tableField.hide();
        tableSelect.val('');
    } else {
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
        url: url('clear-order-table'),
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: { order_id: orderId },
        success: function (response) {
            console.log('Table cleared:', response);
            if (response.success) {
                console.log('Order table cleared successfully');
            }
        },
        error: function (xhr, status, error) {
            console.error('Error clearing table:', error);
        }
    });
}

// Load available tables for selection
function loadAvailableTables(callback) {
    $.ajax({
        url: url('available-tables'),
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (response) {
            console.log('Available tables:', response);
            if (response.success && response.tables) {
                const tableSelect = $('#editTableSelect');
                tableSelect.empty().append('<option value="">-- Select a Table --</option>');

                response.tables.forEach(function (table) {
                    tableSelect.append(`<option value="${table.id}">✅ Table ${escapeHtml(table.table_number)}</option>`);
                });

                if (typeof callback === 'function') callback();
            }
        },
        error: function (xhr, status, error) {
            console.error('Error loading tables:', error);
            showNotification('Failed to load available tables', 'error');
        }
    });
}

// Update table for dine-in order
function updateOrderTable(orderId, newTableId) {
    $.ajax({
        url: url('update-order-table'),
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: { order_id: orderId, table_id: newTableId },
        success: function (response) {
            console.log('Update table response:', response);
            if (response.success) {
                showNotification('Table updated successfully', 'success');
                loadCurrentOrders(); // Refresh
            } else {
                showNotification('Failed to update table: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function (xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            showNotification('Failed to update table: ' + error, 'error');
        }
    });
}

// ============================================================
// MENU ITEMS & ORDER ITEMS (edit modal)
// ============================================================

// Ito siya mga boss yung pipili ka
// POS modal: Load available menu items into select
function loadMenuItemsForSelectionPOS() {
    $.ajax({
        url: url('menu-items'),
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (data) {
            if (data.success) {
                const select = $('#pos_addMenuItemSelect');
                if (!select.length) return;
                select.empty().append('<option value="" disabled selected>- Select an item to add -</option>');
                data.items.forEach(function (item) {
                    select.append(`<option value="${item.id}">${escapeHtml(item.name)} (₱${parseFloat(item.price).toFixed(2)})</option>`);
                });
                if ($.fn.select2) {
                    $('#pos_addMenuItemSelect').select2({
                        placeholder: '- Select an item to add -',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $('#editOrderModal')
                    });
                }
            }
        },
        error: function (xhr) { console.error('Error loading menu items for POS modal:', xhr); }
    });
}

// Add item to order via AJAX (POS modal)
function addItemToOrderPOS(orderId) {
    const menuItemId = $('#pos_addMenuItemSelect').val();
    const quantity   = parseInt($('#pos_addItemQuantity').val()) || 1;
    if (!menuItemId) { showNotification('Please select an item', 'error'); return; }

    $.ajax({
        url: url('add-order-item'),
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        data: { order_id: orderId, menu_item_id: menuItemId, quantity: quantity },
        success: function (data) {
            if (data.success) {
                showNotification('Item added successfully', 'success');
                const selectedText = $('#pos_addMenuItemSelect option:selected').text();
                const namePart     = selectedText.split(' (₱')[0];
                const priceMatch   = selectedText.match(/₱([0-9.,]+)/);
                const unitPrice    = priceMatch ? parseFloat(priceMatch[1].replace(/,/g, '')) : 0;
                const tbody        = $('#pos_edit_order_items_table');
                if (tbody.find('tr td[colspan]').length) tbody.empty();
                tbody.append(`
                    <tr data-order-item-id="${data.item_id}">
                        <td>${escapeHtml(namePart)}</td>
                        <td>${quantity}</td>
                        <td>₱${unitPrice.toFixed(2)}</td>
                        <td>₱${(unitPrice * quantity).toFixed(2)}</td>
                        <td>
                            <button class="btn btn-sm btn-danger" onclick="deleteItemFromOrderPOS(${data.item_id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>`);
                $('#pos_addMenuItemSelect').val('');
                $('#pos_addItemQuantity').val(1);
            } else {
                showNotification('Error: ' + (data.error || 'Failed to add item'), 'error');
            }
        },
        error: function (xhr) {
            console.error('Error adding item to order (POS):', xhr);
            showNotification('Error adding item', 'error');
        }
    });
}

// Delete order item via AJAX (POS modal)
function deleteItemFromOrderPOS(orderItemId) {
    if (!confirm('Are you sure you want to delete this item?')) return;

    $.ajax({
        url: url('delete-order-item'),
        method: 'POST',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        data: { order_item_id: orderItemId },
        success: function (data) {
            if (data.success) {
                showNotification('Item deleted successfully', 'success');
                $(`#pos_edit_order_items_table tr[data-order-item-id="${orderItemId}"]`).remove();
                const tbody = $('#pos_edit_order_items_table');
                if (!tbody.children().length)
                    tbody.html('<tr><td colspan="5" class="text-center">No items</td></tr>');
            } else {
                showNotification('Error: ' + (data.error || 'Failed to delete item'), 'error');
            }
        },
        error: function (xhr) {
            console.error('Error deleting item from order (POS):', xhr);
            showNotification('Error deleting item', 'error');
        }
    });
}

// Direct AJAX status update (used by cancelOrder and updateOrderStatus buttons outside modal)
function updateOrderStatus(orderId, status) {
    $.ajax({
        url: url('update-order-status'),
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: { order_id: orderId, status: status },
        success: function (response) {
            console.log('Update status response:', response);
            if (response.success) {
                showNotification('Order status updated successfully', 'success');
            } else {
                showNotification('Failed to update order status: ' + (response.error || 'Unknown error'), 'error');
            }
        },
        error: function (xhr, status, error) {
            console.error('AJAX error:', xhr, status, error);
            console.error('Response text:', xhr.responseText);
            showNotification('Failed to update order status: ' + error, 'error');
        }
    });
}

// ============================================================
// PROMISE-BASED AJAX WRAPPERS
// (used by saveOrderChanges so all updates finish before reloading)
// ============================================================
function changeOrderTypePromise(orderId, newOrderType) {
    return ajaxPromise('POST', url('update-order-type'), { order_id: orderId, order_type: newOrderType });
}

function updateOrderStatusPromise(orderId, status) {
    return ajaxPromise('POST', url('update-order-status'), { order_id: orderId, status: status });
}

function updateOrderTablePromise(orderId, newTableId) {
    return ajaxPromise('POST', url('update-order-table'), { order_id: orderId, table_id: newTableId });
}

function clearOrderTablePromise(orderId) {
    return ajaxPromise('POST', url('clear-order-table'), { order_id: orderId });
}

// Shared Promise wrapper — resolves on both success and error so Promise.all never aborts
function ajaxPromise(method, endpoint, data) {
    return new Promise(resolve => $.ajax({
        url: endpoint,
        method: method,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        data: data,
        success: resolve,
        error:   resolve
    }));
}

// ============================================================
// PRINT PAID RECEIPTS FUNCTIONALITY
// ============================================================
function openPrintPaidReceiptsModal() {
    // Load paid orders and show modal
    loadPaidOrders();
    new bootstrap.Modal(document.getElementById('printPaidReceiptsModal')).show();
}

function loadPaidOrders() {
    console.log('Loading paid orders...');

    $.ajax({
        url: url('paid-orders'),
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (response) {
            console.log('Paid orders loaded:', response);
            if (response.success) {
                allPaidOrders = response.orders;
                // Apply default sort (newest first)
                sortPaidOrdersByDate('newest');
            } else {
                showNotification('Failed to load paid orders', 'error');
            }
        },
        error: function (xhr, status, error) {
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

// Render with payment dates displayed (replaces renderPaidOrders)
function renderPaidOrdersWithDates(orders) {
    const container = $('#paidOrdersList');
    container.empty();

    if (!orders || orders.length === 0) {
        container.html(emptyState('check-circle', 'No paid orders found'));
        return;
    }

    const html = orders.map(order => {
        const paymentDate = order.updated_at || order.completed_at || order.created_at;
        const dateDisplay = new Date(paymentDate).toLocaleDateString('en-US', {
            year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit'
        });

        return `
            <div class="order-item p-3 border-bottom"
                 data-order-id="${order.id}"
                 onclick="selectPaidOrder(${order.id})"
                 style="cursor:pointer;">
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
            </div>`;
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
    $.ajax({
        url: url(`order-details/${orderId}`),
        method: 'GET',
        success: function (response) {
            if (response.success) displayPaidOrderDetails(response.order);
            else showNotification('Failed to load order details', 'error');
        },
        error: function (xhr, status, error) {
            console.error('Error:', error);
            showNotification('Failed to load order details', 'error');
        }
    });
}

function displayPaidOrderDetails(order) {
    $('#paidOrderDetailsSection').html(`
        <div class="card">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">Order Details - #${escapeHtml(order.order_number)}</h6>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-12">
                        <p><strong>Table:</strong>      ${order.table_number ? 'Table ' + escapeHtml(order.table_number) : 'N/A'}</p>
                        <p><strong>Customer:</strong>   ${escapeHtml(order.customer_name || 'Walk-in')}</p>
                        <p><strong>Order Time:</strong> ${formatDateTime(order.ordered_at)}</p>
                        <p><strong>Items:</strong>      ${order.items ? order.items.length : 0}</p>
                    </div>
                </div>

                <hr>

                <h6>Items:</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Item</th><th>Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>${renderItemRows(order.items, 4, true)}</tbody>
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
        </div>`);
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
        const orderNumber  = (order.order_number  || '').toLowerCase();
        const customerName = (order.customer_name || '').toLowerCase();
        const tableNumber  = (order.table_number  || '').toString().toLowerCase();
        const total        = (order.total_amount  || '').toString();
        const status       = (order.status        || '').toLowerCase();

        // Track which field(s) matched
        order.searchMatch = [];

        if (orderNumber.includes(searchTerm))  order.searchMatch.push('Order #');
        if (customerName.includes(searchTerm)) order.searchMatch.push('Customer');
        if (tableNumber.includes(searchTerm))  order.searchMatch.push('Table');
        if (total.includes(searchTerm))        order.searchMatch.push('Amount');
        if (status.includes(searchTerm))       order.searchMatch.push('Status');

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
        container.html(emptyState('search', 'No orders found', 'Try searching for order number, customer name, or table number'));
        return;
    }

    const html = orders.map(order => `
        <div class="order-item p-3 border-bottom"
             data-order-id="${order.id}"
             onclick="selectPaidOrder(${order.id})"
             style="cursor:pointer;">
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
                    <p class="mb-0 text-muted small">
                        <i class="fas fa-list"></i> ${order.items ? order.items.length : 0} items
                    </p>
                </div>
                <div class="text-end">
                    <span class="badge bg-success mb-1">Paid</span>
                    <p class="mb-0 text-primary fw-bold">₱${parseFloat(order.total_amount || 0).toFixed(2)}</p>
                </div>
            </div>
        </div>`).join('');

    container.html(html);
}

// ============================================================
// UTILITIES
// ============================================================

// Helper function to escape HTML and prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

// Helper to generate a centred empty-state block
function emptyState(icon, message, sub = '') {
    return `<div class="text-center text-muted py-4">
        <i class="fas fa-${icon} fa-3x mb-3"></i>
        <p>${message}</p>
        ${sub ? `<small>${sub}</small>` : ''}
    </div>`;
}

// Shared item-row renderer used in both the details view and the paid-orders view
function renderItemRows(items, colspan, useMenuName = false) {
    if (!items || !items.length)
        return `<tr><td colspan="${colspan}" class="text-center">No items</td></tr>`;

    return items.map(item => {
        const name = useMenuName
            ? escapeHtml(item.menu_item_name || item.item_name)
            : escapeHtml(item.item_name || item.menu_item_name || 'Unknown Item');
        return `<tr>
            <td>${name}</td>
            <td>${item.quantity}</td>
            <td>₱${parseFloat(item.unit_price || 0).toFixed(2)}</td>
            <td>₱${parseFloat(item.total_price || (item.unit_price * item.quantity) || 0).toFixed(2)}</td>
        </tr>`;
    }).join('');
}

function formatDateTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleString('en-US', {
        year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit'
    });
}

function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' :
                       type === 'error'   ? 'alert-danger'  : 'alert-info';

    const notification = $(`
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed"
             style="top:20px; right:20px; z-index:9999; min-width:300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);

    $('body').append(notification);

    // Auto remove after 3 seconds
    setTimeout(() => notification.alert('close'), 3000);
}
