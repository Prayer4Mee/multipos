// JS for Views/restaurant/inventory.php
let currentItemId = null;
let currentStock = 0;

// Scoped selectors — only targets the inventory table, never the CI profiler table
const $inventoryTbody = () => $('#inventoryTable tbody');

$(document).ready(function() {

    // --- AUTO SORT ON LOAD: Low Stock top, Out of Stock bottom ---
    sortByStatusPriority();

    // --- STATUS FILTER PILLS ---
    $('#statusFilter button').on('click', function() {
        applyStatusFilter($(this).attr('data-filter'));
    });

    // --- SORTABLE COLUMN HEADERS ---
    let sortDirection = {};
    $('#inventoryTable th.sortable').on('click', function() {
        const col = parseInt($(this).attr('data-col'));
        sortDirection[col] = !sortDirection[col]; // toggle asc/desc
        const asc = sortDirection[col];

        // Update icons
        $('#inventoryTable th.sortable i').attr('class', 'fas fa-sort text-muted ms-1');
        $(this).find('i').attr('class', 'fas fa-sort-' + (asc ? 'up' : 'down') + ' ms-1');

        const tbody = $inventoryTbody();
        const rows = tbody.find('tr').toArray();

        rows.sort(function(a, b) {
            const aText = $(a).find('td').eq(col).text().trim();
            const bText = $(b).find('td').eq(col).text().trim();
            const aNum = parseFloat(aText.replace(/[₱,]/g, ''));
            const bNum = parseFloat(bText.replace(/[₱,]/g, ''));
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return asc ? aNum - bNum : bNum - aNum;
            }
            return asc ? aText.localeCompare(bText) : bText.localeCompare(aText);
        });

        const fragment = document.createDocumentFragment();
        rows.forEach(row => fragment.appendChild(row));
        tbody[0].appendChild(fragment);
    });

    // --- NEW ADJUSTMENT TYPE BUTTON GROUP ---
    $('#adjustmentTypeGroup button').on('click', function() {
        $('#adjustmentTypeGroup button').removeClass('active btn-secondary btn-success btn-danger')
            .addClass('btn-outline-secondary btn-outline-success btn-outline-danger'.split(' ')[
                ['set','add','subtract'].indexOf($(this).attr('data-type'))
            ]);

        // Simpler: just reset all then activate clicked
        $('#adjustmentTypeGroup button').removeClass('active');
        $('#adjustmentTypeGroup button[data-type="set"]').removeClass('btn-secondary').addClass('btn-outline-secondary');
        $('#adjustmentTypeGroup button[data-type="add"]').removeClass('btn-success').addClass('btn-outline-success');
        $('#adjustmentTypeGroup button[data-type="subtract"]').removeClass('btn-danger').addClass('btn-outline-danger');

        const type = $(this).attr('data-type');
        $(this).addClass('active');
        if (type === 'set') $(this).removeClass('btn-outline-secondary').addClass('btn-secondary');
        if (type === 'add') $(this).removeClass('btn-outline-success').addClass('btn-success');
        if (type === 'subtract') $(this).removeClass('btn-outline-danger').addClass('btn-danger');

        updateStockPreview();
    });

    $('#editNewStock').on('input', updateStockPreview);
});

// --- FILTER FUNCTION (also called by summary cards) ---
function applyStatusFilter(filter) {
    // Update pill states
    $('#statusFilter button').each(function() {
        const f = $(this).attr('data-filter');
        $(this).removeClass('active btn-secondary btn-success btn-warning btn-danger')
               .addClass({
                   'all': 'btn-outline-secondary',
                   'in-stock': 'btn-outline-success',
                   'low-stock': 'btn-outline-warning',
                   'out-of-stock': 'btn-outline-danger'
               }[f]);
    });
    const activeClasses = {
        'all': 'btn-secondary',
        'in-stock': 'btn-success',
        'low-stock': 'btn-warning',
        'out-of-stock': 'btn-danger'
    };
    $(`#statusFilter button[data-filter="${filter}"]`)
        .removeClass('btn-outline-secondary btn-outline-success btn-outline-warning btn-outline-danger')
        .addClass('active ' + activeClasses[filter]);

    // Show/hide rows
    $inventoryTbody().find('tr').each(function() {
        if (filter === 'all' || $(this).attr('data-status') === filter) {
            $(this).removeClass('d-none');
        } else {
            $(this).addClass('d-none');
        }
    });
}

// --- AUTO SORT: Low Stock first, then In Stock, Out of Stock last ---
function sortByStatusPriority() {
    const priority = { 'low-stock': 1, 'in-stock': 2, 'out-of-stock': 3 };
    const tbody = $inventoryTbody();
    const rows = tbody.find('tr').toArray();
    rows.sort((a, b) => {
        const aP = priority[$(a).attr('data-status')] || 2;
        const bP = priority[$(b).attr('data-status')] || 2;
        return aP - bP;
    });
    const fragment = document.createDocumentFragment();
    rows.forEach(row => fragment.appendChild(row));
    tbody[0].appendChild(fragment);
}


// --- STOCK PREVIEW for new modal ---
function updateStockPreview() {
    const type = $('#adjustmentTypeGroup button.active').attr('data-type') || 'set';
    const input = parseFloat($('#editNewStock').val()) || 0;
    const preview = $('#adjustmentPreview');

    if (type === 'set') {
        $('#adjustmentLabel').text('New Stock Quantity *');
        preview.text('');
    } else if (type === 'add') {
        $('#adjustmentLabel').text('Amount to Add *');
        const result = currentStock + input;
        preview.html(`Result: <strong>${result.toFixed(3)}</strong>`);
    } else {
        $('#adjustmentLabel').text('Amount to Subtract *');
        const result = Math.max(0, currentStock - input);
        preview.html(`Result: <strong>${result.toFixed(3)}</strong>`);
    }
}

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
    $('#adjustmentTypeGroup button').removeClass('active btn-secondary btn-success btn-danger')
        .addClass(function() {
            const t = $(this).attr('data-type');
            return t === 'set' ? 'btn-outline-secondary' : t === 'add' ? 'btn-outline-success' : 'btn-outline-danger';
        });
    $('#adjustmentTypeGroup button[data-type="set"]').addClass('active btn-secondary').removeClass('btn-outline-secondary');
    $('#adjustmentPreview').text('');
    document.getElementById('adjustmentReason').value = '';

    // Show modal
    $('#editQuantityModal').modal('show');
}

/**
 * Update new stock based on adjustment type
 */
function updateStock() {
    const type = $('#adjustmentTypeGroup button.active').attr('data-type') || 'set';
    let inputVal = parseFloat(document.getElementById('editNewStock').value);
    let newStock;

    if (type === 'set') {
        newStock = inputVal;
    } else if (type === 'add') {
        newStock = currentStock + inputVal;
    } else {
        newStock = Math.max(0, currentStock - inputVal);
    }

    if (isNaN(newStock) || newStock < 0) {
        alert('Please enter a valid stock quantity');
        return;
    }

    const reason = document.getElementById('adjustmentReason').value;
    const updateBtn = $('#editQuantityModal .btn-primary');
    updateBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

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
                document.getElementById('stock-' + currentItemId).textContent = parseFloat(newStock).toFixed(3);
                $('#editQuantityModal').modal('hide');
                alert('Stock updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to update stock'));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + (response?.error || 'Failed to update stock'));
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