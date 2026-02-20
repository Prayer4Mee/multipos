// JS for Views/restaurant/inventory.php
let currentItemId = null;
let currentStock = 0;

/**
 * Save new inventory item
 */
function saveItem() {
    const form = document.getElementById('addItemForm');
    const formData = new FormData(form);

    // Validate required fields
    const requiredFields = ['item_name', 'category', 'current_stock', 'reorder_level', 'unit_cost'];
    for (let field of requiredFields) {
        if (!formData.get(field)) {
            alert('Please fill in all required fields');
            return;
        }
    }

    // Show loading
    const saveBtn = $('#addItemModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Send AJAX request
    $.ajax({
        url: `${AppConfig.baseUrl}/add-inventory-item`,
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                alert('Inventory item added successfully!');
                $('#addItemModal').modal('hide');
                form.reset();
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to add item'));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;

            // Handle array of errors
            if (typeof response.error === 'object') {
                let errorMsg = 'Validation errors:\n';
                for (let field in response.error) {
                    errorMsg += `${field}: ${response.error[field]}\n`;
                }
                alert(errorMsg);
            } else {
                alert('Error: ' + (response?.error || 'Failed to add item'));
            }
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Item');
        }
    });
}

/**
 * Open edit quantity modal
 */
function editQuantity(itemId, itemName, currentStockAmount) {
    currentItemId = itemId;
    currentStock = currentStockAmount;

    // Populate modal fields
    document.getElementById('editItemId').value = itemId;
    document.getElementById('editItemName').value = itemName;
    document.getElementById('editCurrentStock').value = currentStockAmount;
    document.getElementById('editNewStock').value = currentStockAmount;
    document.getElementById('adjustmentType').value = 'set';
    document.getElementById('adjustmentAmount').value = '';
    document.getElementById('adjustmentReason').value = '';

    // Reset adjustment amount div visibility
    document.getElementById('adjustmentAmountDiv').style.display = 'none';

    // Show modal
    $('#editQuantityModal').modal('show');
}

/**
 * Update new stock based on adjustment type
 */
function updateNewStock() {
    const adjustmentType = document.getElementById('adjustmentType').value;
    const adjustmentAmountDiv = document.getElementById('adjustmentAmountDiv');
    const adjustmentAmount = document.getElementById('adjustmentAmount').value;
    const newStockInput = document.getElementById('editNewStock');

    if (adjustmentType === 'set') {
        adjustmentAmountDiv.style.display = 'none';
    } else {
        adjustmentAmountDiv.style.display = 'block';

        if (adjustmentAmount) {
            let newStock = currentStock;
            if (adjustmentType === 'add') {
                newStock = parseFloat(currentStock) + parseFloat(adjustmentAmount);
            } else if (adjustmentType === 'subtract') {
                newStock = Math.max(0, parseFloat(currentStock) - parseFloat(adjustmentAmount));
            }
            newStockInput.value = newStock.toFixed(3);
        }
    }
}

/**
 * Update stock via AJAX
 */
function updateStock() {
    const newStock = document.getElementById('editNewStock').value;
    const reason = document.getElementById('adjustmentReason').value;

    if (!newStock || newStock < 0) {
        alert('Please enter a valid stock quantity');
        return;
    }

    // Show loading
    const updateBtn = $('#editQuantityModal .btn-primary');
    updateBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

    console.log('Updating stock - ID: ' + currentItemId + ', New Stock: ' + newStock);

    // Send AJAX request
    $.ajax({
        url: `${AppConfig.baseUrl}/update-inventory-stock/${currentItemId}`,
        type: 'POST',
        data: {
            inventory_id: currentItemId,
            new_stock: newStock,
            reason: reason,
            [AppConfig.csrfToken]: AppConfig.csrfHash
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Update the table
                document.getElementById('stock-' + currentItemId).textContent = parseFloat(newStock).toFixed(3);

                // Hide modal
                $('#editQuantityModal').modal('hide');

                alert('Stock updated successfully!');

                // Refresh to update summary
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to update stock'));
            }
        },
        error: function(xhr) {
            console.log('Error response:', xhr);
            const response = xhr.responseJSON;
            console.log('Full response:', response);

            // Handle validation errors
            if (typeof response.error === 'object') {
                let errorMsg = 'Validation errors:\n';
                for (let field in response.error) {
                    errorMsg += `${field}: ${response.error[field]}\n`;
                    console.log(`${field}: ${response.error[field]}`);
                }
                alert(errorMsg);
            } else {
                alert('Error: ' + (response?.error || 'Failed to update stock'));
            }
        },
        complete: function() {
            updateBtn.prop('disabled', false).html('Update Stock');
        }
    });
}

/**
 * Delete inventory item
 */
function deleteItem(itemId) {
    if (!confirm('Are you sure you want to delete this item?')) {
        return;
    }

    $.ajax({
        url: `${AppConfig.baseUrl}/delete-inventory-item/${itemId}`,
        type: 'POST',
        data: {
            [AppConfig.csrfToken]: AppConfig.csrfHash
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Item deleted successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to delete item'));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + (response?.error || 'Failed to delete item'));
        }
    });
}

/**
 * Refresh inventory page
 */
function refreshInventory() {
    location.reload();
}
