let orderItems = [];
let currentCategory = "all";

$(document).ready(function() {
    updateItemCount();
    
    // Order Type Change Handler - added this 
    $('#order-type').on('change', function() {
        const orderType = $(this).val();
        updateOrderTypeFields(orderType);
    });
    
    // Category filter
    $('.category-btn').click(function() {
        $('.category-btn').removeClass('active');
        $(this).addClass('active');
        currentCategory = String($(this).data('category')); // Now converts to string
        filterMenuItems();
    });
    
    // Search functionality
    $('#menu-search').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        filterMenuItems(searchTerm);
    });
});

/**
 * Update fields visibility and requirements based on order type
 */
function updateOrderTypeFields(orderType) {
    const guestsField = $('#guests-field');
    const tableField = $('#table-field');
    const guestsInput = $('#guests-count');
    const tableSelect = $('#table-select');
    const tablDisabledInfo = $('#table-disabled-info');
    
    if (orderType === 'dine_in') {
        // Show and enable fields for Dine In
        guestsField.show();
        tableField.show();
        guestsInput.prop('disabled', false);
        tableSelect.prop('disabled', false);
        tablDisabledInfo.removeClass('show');
    } else {
        // Hide/disable fields for other order types
        guestsField.hide();
        tableField.hide();
        guestsInput.prop('disabled', true);
        tableSelect.prop('disabled', true);
        tableSelect.val(''); // Clear selection
        guestsInput.val('1'); // Reset to default
        tablDisabledInfo.addClass('show');
    }
}

function filterMenuItems(searchTerm = '') {
    $('#menu-items-table tr').each(function() {
        const $row = $(this);
        const itemCategory = String($row.data('category')); // Now converts to string
        const itemName = $row.find('td:nth-child(2)').text().toLowerCase();
        
        const categoryMatch = currentCategory === 'all' || itemCategory === currentCategory;
        const searchMatch = searchTerm === '' || itemName.includes(searchTerm);
        
        if (categoryMatch && searchMatch) {
            $row.show();
        } else {
            $row.hide();
        }
    });
    
    updateItemCount();
}

function updateItemCount() {
    const visibleItems = $('#menu-items-table tr:visible').length;
    $('#item-count').text(visibleItems + ' items');
}

function addToOrder(id, name, price) {
    const existingItem = orderItems.find(item => item.id === id);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        orderItems.push({
            id: id,
            name: name,
            price: price,
            quantity: 1
        });
    }
    
    updateOrderDisplay();
    showNotification('Item added to order', 'success');
}

function removeFromOrder(id) {
    orderItems = orderItems.filter(item => item.id !== id);
    updateOrderDisplay();
}

function updateQuantity(id, newQuantity) {
    const item = orderItems.find(item => item.id === id);
    if (item) {
        if (newQuantity <= 0) {
            removeFromOrder(id);
        } else {
            item.quantity = newQuantity;
            updateOrderDisplay();
        }
    }
}

function updateOrderDisplay() {
    const orderList = $('#order-items-list');
    orderList.empty();
    
    if (orderItems.length === 0) {
        orderList.html(`
            <div class="text-muted text-center py-3">
                <i class="fas fa-shopping-cart"></i><br>
                No items added yet
            </div>
        `);
        $('#create-order-btn').prop('disabled', true);
        $('#order-item-count').text('0');  // Update item count
    } else {
        orderItems.forEach(item => {
            const itemHtml = `
                <div class="order-item">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="fw-bold">${item.name}</div>
                            <small class="text-muted">₱${item.price.toFixed(2)} each</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <button class="btn btn-sm btn-outline-secondary me-1" onclick="updateQuantity(${item.id}, ${item.quantity - 1})">
                                <i class="fas fa-minus"></i>
                            </button>
                            <span class="mx-2 fw-bold">${item.quantity}</span>
                            <button class="btn btn-sm btn-outline-secondary me-2" onclick="updateQuantity(${item.id}, ${item.quantity + 1})">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="fw-bold text-primary">₱${(item.price * item.quantity).toFixed(2)}</span>
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromOrder(${item.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            orderList.append(itemHtml);
        });
        
        $('#create-order-btn').prop('disabled', false);
        $('#order-item-count').text(orderItems.length);  // ✅ Update item count
    }
    
    updateTotals();
}

function updateTotals() {
    const vatRate = OrderConfig.tenantConfig.vat_rate;
    const serviceChargeRate = OrderConfig.tenantConfig.service_charge_rate;

    const subtotal = orderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const serviceCharge = subtotal * serviceChargeRate;
    const vat = subtotal * vatRate;
    const total = subtotal + serviceCharge + vat;

    $('#subtotal').text('₱' + subtotal.toFixed(2));
    $('#service-charge').text('₱' + serviceCharge.toFixed(2));
    $('#vat').text('₱' + vat.toFixed(2));
    $('#total').text('₱' + total.toFixed(2));
}

function createOrder() {
     // Get all form values
    const orderType = $('#order-type').val();
    const guestCount = $('#guests-count').val();
    const tableId = $('#table-select').val();
    const customerName = $('#customer-name').val();

    // Validation
    if (!customerName.trim()) {
        showNotification('Please enter customer name', 'error');
        return;
    }
    // Validate table selection only for Dine In orders
    if (orderType === 'dine_in' && !tableId) {
        showNotification('Please select a table for dine-in orders', 'error');
        return;
    }
    if (orderItems.length === 0) {
        showNotification('Please add items to order', 'error');
        return;
    }
    
    $('#create-order-btn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Creating order...');
    
    // Get VAT and service charge rates from tenant config (or use defaults)
    // These should be passed from the view as data attributes or global variables
    const vatRate = OrderConfig.tenantConfig.vat_rate;
    const serviceChargeRate = OrderConfig.tenantConfig.service_charge_rate;
    
    // Calculate totals
    const subtotal = orderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const serviceCharge = subtotal * serviceChargeRate;
    const vat = subtotal * vatRate; 
    const total = subtotal + serviceCharge + vat;

    console.log('Sending order with:', {
        order_type: orderType,
        table_id: tableId || null, // for dine in only!
        guest_count: guestCount,
        customer_name: customerName,
        items: orderItems.length
    });
    
    // Send to backend
    fetch(OrderConfig.urls.createOrder, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': OrderConfig.csrf.hash
        },
        body: new URLSearchParams({
            [OrderConfig.csrf.token]: OrderConfig.csrf.hash,  // ADD THIS
            order_type: orderType,
            table_id: tableId || '',  // Empty for non-dine-in lang naman
            guest_count: guestCount,
            customer_name: customerName,
            special_instructions: '',
            subtotal: subtotal.toFixed(2),
            service_charge: serviceCharge.toFixed(2),
            vat_amount: vat.toFixed(2),
            total_amount: total.toFixed(2),
            items: JSON.stringify(orderItems.map(item => ({
                id: item.id,
                name: item.name,
                price: item.price,
                quantity: item.quantity
            })))
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Response:', data);
        if (data.success) {
            showNotification('Order #' + data.order_number + ' created successfully!', 'success');
            
            // Reset form
            orderItems = [];
            $('#customer-name').val('');
            $('#guests-count').val('1');
            updateOrderDisplay();;
            
            // Redirect to POS after 2 seconds
            setTimeout(() => {
                window.location.href = OrderConfig.urls.pos;
            }, 2000);
        } else {
            const errorMsg = typeof data.error === 'object' 
                ? Object.values(data.error).join(', ')
                : data.error || 'Unknown error';
            showNotification('Error: ' + errorMsg, 'error');
            $('#create-order-btn').prop('disabled', false).html('<i class="fas fa-check"></i> Create Order');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error: ' + error.message, 'error');
        $('#create-order-btn').prop('disabled', false).html('<i class="fas fa-check"></i> Create Order');
    });
}

function showNotification(message, type) {
    const alertClass = type === 'success' ? 'alert-success' : type === 'error' ? 'alert-danger' : 'alert-info';
    const notification = $(`
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    $('body').append(notification);
    
    setTimeout(() => {
        notification.alert('close');
    }, 3000);
}
