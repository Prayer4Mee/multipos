// JS for Views/restaurant/menu.php
$(document).ready(function() {
    // Initialize tabs
    $('#menuTabs button').click(function() {
        $('#menuTabs button').removeClass('active');
        $(this).addClass('active');
    });
});

function editMenuItem(itemId) {
    // TODO: Implement edit functionality
    // alert('Edit menu item: ' + itemId);
    // 1. Fetch menu item data via Ajax
    $.ajax({
        url: MenuConfig.urls.getItem + '/' + itemId,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const item = response.item;
                $('#editItemId').val(item.id);
                $('#editItemName').val(item.name);
                $('#editItemDescription').val(item.description);
                $('#editItemPrice').val(item.price);
                
                // Populate category select
                MenuConfig.categories.forEach(function(cat) {
                    $('#editItemCategory').append(
                        `<option value="${cat.id}" ${item.category_id == cat.id ? 'selected' : ''}>${cat.name}</option>`
                    );
                });
                // Show Modal
                $('#editItemModal').modal('show');
            } else {
                alert('Failed to fetch item data');
            }
        },
        error: function() {
            alert('Error fetching menu item');
        }
    });
}

function deleteMenuItem(itemId) {
    if (!confirm('Are you sure you want to delete this menu item?')) {
        // TODO: Implement delete functionality
        // alert('Menu item deleted: ' + itemId);
        return; // They Cancelled, like how I like my friends
    }

    $.ajax({
        url: MenuConfig.urls.deleteItem + '/' + itemId,
        type: 'POST',
        data: {
            item_id: itemId,
            [MenuConfig.csrf.token]: MenuConfig.csrf.hash
        },
        dataType: 'json',
        success: function(response){
            if (response.success){
            alert('Menu Item deleted successfully!');
            // Optional: remove the card from DOM without reloading
            $('#menuTabsContent').find(`[onclick="editMenuItem(${itemId})"]`).closest('.col-md-6, .col-lg-4').remove();
            } else {
                alert('Failed to delete item: ' + (response.error || 'Unknown error'));
            }
        },
        error: function() {
            alert('Error deleting menu item');
        }
    });
}


function saveMenuCategory() {
    const form = document.getElementById('addCategoryForm');
    const formData = new FormData(form);
    
    const data = {
        name: formData.get('name'),
        description: formData.get('description'),
        color_code: formData.get('color_code'),
        display_order: formData.get('display_order'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };
    
    // Show loading
    const saveBtn = $('#addCategoryModal .btn-success');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
    
    // Send AJAX request
    $.ajax({
        url: MenuConfig.urls.addCategory,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#addCategoryModal').modal('hide');
                alert('Menu category added successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to add category'));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + (response?.error || 'Failed to add category'));
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Category');
        }
    });
}

function saveMenuItem() {
    const form = document.getElementById('addItemForm');
    const formData = new FormData(form);
    
    const data = {
        category_id: formData.get('category_id'),
        name: formData.get('name'),
        description: formData.get('description'),
        price: formData.get('price'),
        cost_price: formData.get('cost_price'),
        vat_type: formData.get('vat_type'),
        preparation_time: formData.get('preparation_time'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };
    
    // Show loading
    const saveBtn = $('#addItemModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
    
    // Send AJAX request
    $.ajax({
        url: MenuConfig.urls.addItem,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#addItemModal').modal('hide');
                alert('Menu item added successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to add menu item'));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + (response?.error || 'Failed to add menu item'));
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Item');
        }
    });
}

// Save Updated Item via Ajax
function saveEditedMenuItem() {
    const form = document.getElementById('editItemForm');
    const formData = new FormData(form);
    
    const data = {
        item_id: formData.get('item_id'),
        name: formData.get('name'),
        description: formData.get('description'),
        price: formData.get('price'),
        category_id: formData.get('category_id'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };

    const saveBtn = $('#editItemModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url: MenuConfig.urls.updateItem,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#editItemModal').modal('hide');
                alert('Menu item updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to update item'));
            }
        },
        error: function() {
            alert('Error updating menu item');
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Changes');
        }
    });
}


function refreshMenu() {
    location.reload();
}
