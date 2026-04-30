// JS for Views/restaurant/menu.php
function parseError(error) {
    if (!error) return 'An unknown error occurred';
    if (typeof error === 'string') return error;
    if (typeof error === 'object') return Object.values(error).join(' | ');
    return String(error);
}

$(document).ready(function() {
    sortMenuItemsByAvailability();

    $('#menuTabs button').click(function() {
        $('#menuTabs button').removeClass('active');
        $(this).addClass('active');
    });

    $('#availabilityFilter button').click(function() {
        const filter = $(this).attr('data-filter');

        $('#availabilityFilter button[data-filter="all"]').removeClass('active btn-secondary').addClass('btn-outline-secondary');
        $('#availabilityFilter button[data-filter="1"]').removeClass('active btn-success').addClass('btn-outline-success');
        $('#availabilityFilter button[data-filter="0"]').removeClass('active btn-danger').addClass('btn-outline-danger');
        // Reset all buttons to inactive state
        $('#availabilityFilter button[data-filter="all"]')
            .removeClass('bg-gray-500 text-white border-gray-500')
            .addClass('text-gray-600 bg-white border-gray-400');

        $('#availabilityFilter button[data-filter="1"]')
            .removeClass('bg-green-600 text-white border-green-600')
            .addClass('text-green-600 bg-white border-green-600');

        $('#availabilityFilter button[data-filter="0"]')
            .removeClass('bg-red-600 text-white border-red-600')
            .addClass('text-red-600 bg-white border-red-600');

        // Activate the clicked button
        if (filter === 'all') {
            $(this).removeClass('text-gray-600 bg-white border-gray-400')
                   .addClass('bg-gray-500 text-white border-gray-500');
        } else if (filter === '1') {
            $(this).removeClass('text-green-600 bg-white border-green-600')
                   .addClass('bg-green-600 text-white border-green-600');
        } else {
            $(this).removeClass('text-red-600 bg-white border-red-600')
                   .addClass('bg-red-600 text-white border-red-600');
        }

        // Show/hide menu item cards
        $('.menu-item-col').each(function() {
            if (filter === 'all' || $(this).data('available') == filter) {
                $(this).removeClass('hidden');
            } else {
                $(this).addClass('hidden');
            }
        });
    });
});

// ── CRUD functions ───────────────────────────────────────────────────────────
function editMenuItem(itemId) {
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
                $('#editItemAvailable').prop('checked', item.is_available == 1);

                $('#editItemCategory').empty();
                MenuConfig.categories.forEach(function(cat) {
                    $('#editItemCategory').append(
                        `<option value="${cat.id}" ${item.category_id == cat.id ? 'selected' : ''}>${cat.name}</option>`
                    );
                });
                openModal('editItemModal');
            } else {
                alert('Failed to fetch item: ' + parseError(response.error));
            }
        },
        error: function() {
            alert('Network error fetching menu item.');
        }
    });
}

function deleteMenuItem(itemId) {
    if (!confirm('Are you sure you want to delete this menu item?')) {
        return; // They cancelled, like how I like my friends
    }

    $.ajax({
        url: MenuConfig.urls.deleteItem + '/' + itemId,
        type: 'POST',
        data: {
            item_id: itemId,
            [MenuConfig.csrf.token]: MenuConfig.csrf.hash
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Menu Item deleted successfully!');
                // Remove the card from DOM without reloading
                $('#menuTabsContent').find(`[onclick="editMenuItem(${itemId})"]`).closest('.menu-item-col').remove();
            } else {
                alert('Failed to delete item: ' + parseError(response.error));
            }
        },
        error: function() {
            alert('Network error deleting menu item.');
        }
    });
}

function saveMenuCategory() {
    const form     = document.getElementById('addCategoryForm');
    const formData = new FormData(form);


    const data = {
        name:          formData.get('name'),
        description:   formData.get('description'),
        color_code:    formData.get('color_code'),
        display_order: formData.get('display_order'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };

    // Show loading
    const saveBtn = $('#addCategoryModal .btn-success, #addCategoryModal button[onclick="saveMenuCategory()"]');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      MenuConfig.urls.addCategory,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                closeModal('addCategoryModal');
                alert('Menu category added successfully!');
                location.reload();
            } else {
                alert('Error: ' + parseError(response.error));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + parseError(response?.error));
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Category');
        }
    });
}

function saveMenuItem() {
    const form     = document.getElementById('addItemForm');
    const formData = new FormData(form);


    const data = {
        category_id:  formData.get('category_id'),
        name:         formData.get('name'),
        description:  formData.get('description'),
        price:        formData.get('price'),
        cost_price:   formData.get('cost_price'),
        vat_type:     formData.get('vat_type'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };

    // Show loading
    const saveBtn = $('#addItemModal button[onclick="saveMenuItem()"]');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');


    $.ajax({
        url:      MenuConfig.urls.addItem,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                closeModal('addItemModal');
                alert('Menu item added successfully!');
                location.reload();
            } else {
                alert('Error: ' + parseError(response.error));
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + parseError(response?.error));
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Item');
        }
    });
}

function saveEditedMenuItem() {
    const form     = document.getElementById('editItemForm');
    const formData = new FormData(form);


    const data = {
        item_id:      formData.get('item_id'),
        name:         formData.get('name'),
        description:  formData.get('description'),
        price:        formData.get('price'),
        category_id:  formData.get('category_id'),
        is_available: $('#editItemAvailable').is(':checked') ? 1 : 0,
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };

    const saveBtn = $('#editItemModal button[onclick="saveEditedMenuItem()"]');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      MenuConfig.urls.updateItem,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                closeModal('editItemModal');
                alert('Menu item updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + parseError(response.error));
            }
        },
        error: function() {
            alert('Network error updating menu item.');
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('Save Changes');
        }
    });
}
function editMenuCategory(categoryId) {
    $.ajax({
        url: MenuConfig.urls.getCategory + '/' + categoryId,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const cat = response.category;
                $('#editCategoryId').val(cat.id);
                $('#editCategoryName').val(cat.name);
                $('#editCategoryDescription').val(cat.description);
                $('#editCategoryDisplayOrder').val(cat.display_order);
                // Sync the color picker + preview
                $('#editCategoryColorPicker').val(cat.color_code);
                $('#editColorPreviewBar').css('background-color', cat.color_code);
                $('#editColorHexLabel').text(cat.color_code);
                openModal('editCategoryModal');
            } else {
                alert('Failed to fetch category data');
            }
        },
        error: function() {
            alert('Error fetching category');
        }
    });
}

function saveEditedMenuCategory() {
    const form = document.getElementById('editCategoryForm');
    const formData = new FormData(form);

    const data = {
        category_id:   formData.get('category_id'),
        name:          formData.get('name'),
        description:   formData.get('description'),
        color_code:    formData.get('color_code'),
        display_order: formData.get('display_order'),
        [MenuConfig.csrf.token]: MenuConfig.csrf.hash
    };

    const saveBtn = $('#editCategoryModal button[onclick="saveEditedMenuCategory()"]');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url: MenuConfig.urls.updateCategory,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                closeModal('editCategoryModal');
                alert('Category updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to update category'));
            }
        },
        error: function() {
            alert('Error updating category');
        },
        complete: function() {
            saveBtn.prop('disabled', false).html('<i class="fas fa-save mr-1.5"></i> Save Changes');
        }
    });
}

function deleteMenuCategory() {
    const categoryId = $('#editCategoryId').val();

    if (!confirm('Are you sure you want to delete this category? This cannot be undone.')) {
        return;
    }

    $.ajax({
        url: MenuConfig.urls.deleteCategory,
        type: 'POST',
        data: {
            category_id: categoryId,
            [MenuConfig.csrf.token]: MenuConfig.csrf.hash
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                closeModal('editCategoryModal');
                alert('Category deleted successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to delete category'));
            }
        },
        error: function() {
            alert('Error deleting category');
        }
    });
}

// ── Helpers ──────────────────────────────────────────────────────────────────
function sortMenuItemsByAvailability() {
    $('.tab-pane').each(function() {
        const row = $(this).find('.grid').first();
        const items = row.find('.menu-item-col').toArray();
        items.sort((a, b) => {
            return parseInt($(b).data('available')) - parseInt($(a).data('available'));
        });
        items.forEach(item => row.append(item));
    });
}

function refreshMenu() {
    location.reload();
}