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

        if (filter === 'all') {
            $(this).removeClass('btn-outline-secondary').addClass('active btn-secondary');
        } else if (filter === '1') {
            $(this).removeClass('btn-outline-success').addClass('active btn-success');
        } else {
            $(this).removeClass('btn-outline-danger').addClass('active btn-danger');
        }

        $('.menu-item-col').each(function() {
            if (filter === 'all' || $(this).data('available') == filter) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }
        });
    });
});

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

                $('#editItemModal').modal('show');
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
    if (!confirm('Are you sure you want to delete this menu item?')) return;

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
                alert('Menu item deleted successfully!');
                $(`[onclick="editMenuItem(${itemId})"]`).closest('.col-md-6, .col-lg-4').remove();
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

    const saveBtn = $('#addCategoryModal .btn-success');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      MenuConfig.urls.addCategory,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#addCategoryModal').modal('hide');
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

    const saveBtn = $('#addItemModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      MenuConfig.urls.addItem,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#addItemModal').modal('hide');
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

    const saveBtn = $('#editItemModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      MenuConfig.urls.updateItem,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#editItemModal').modal('hide');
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

function sortMenuItemsByAvailability() {
    $('.tab-pane').each(function() {
        const row   = $(this).find('.row').first();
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