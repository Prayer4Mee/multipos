// JS for Views/restaurant/tables.php
// ============================================================
// tables.js — Tables Management Page (no PHP tags)
// All PHP/CI4 values are passed in via window.TABLES_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const tablesCfg = window.TABLES_CONFIG;

// Helper — build a full URL for any tables endpoint
function tablesUrl(path) {
    return `${tablesCfg.baseUrl}restaurant/${tablesCfg.tenantSlug}/${path}`;
}

// Helper — append CSRF token to a FormData object
function appendCsrf(formData) {
    formData.append(tablesCfg.csrfToken, tablesCfg.csrfHash);
}

// ============================================================
// INIT
// ============================================================
$(document).ready(function () {
    // 1. Reset Modal for NEW tables
    $('[data-bs-target="#addTableModal"]').on('click', function () {
        $('#addTableForm')[0].reset();
        $('#edit_table_id').val('');
        $('#table_number_input').val(tablesCfg.nextTableNumber);
        $('#table_number_input').prop('disabled', false); // Enable for new tables
        $('#reservationDate').val(tablesCfg.currentDate);
        $('#reservationTime').val(tablesCfg.currentTime);
        $('#deleteTableBtn').hide();
        $('#addTableModal .modal-title').text('Add New Table');
        $('#addTableModal .btn-primary').text('Add Table');

        // Hide reservation fields for new "Available" table
        $('#reservationDetails, #reservationName').hide();
    });

    // 2. Handle Status change
    $('select[name="status"]').change(function () {
        toggleReservationFields($(this).val());
    });
});

// ============================================================
// EDIT TABLE — populate modal with existing table data
// ============================================================

// 4. Edit table function
function editTable(id, number, capacity, location, status, custName = '', resTime = '') {
    $('#addTableModal .modal-title').text('Edit Table ' + number);
    $('#addTableModal .btn-primary').text('Save Changes');

    $('#edit_table_id').val(id);
    $('#table_number_input').val(number);
    $('#table_number_input').prop('disabled', true); // DISABLE table number when editing
    $('input[name="capacity"]').val(capacity);
    $('select[name="location"]').val(location);
    $('select[name="status"]').val(status);

    $('#customerName').val(custName);

    // Parse reservation time into separate date and time
    if (resTime) {
        try {
            const dateTimeObj = new Date(resTime);
            const dateStr = dateTimeObj.toISOString().split('T')[0];
            const timeStr = dateTimeObj.toTimeString().slice(0, 5);
            $('#reservationDate').val(dateStr);
            $('#reservationTime').val(timeStr);
        } catch (e) {
            // Fallback to current values if parsing fails
            $('#reservationDate').val(tablesCfg.currentDate);
            $('#reservationTime').val(tablesCfg.currentTime);
        }
    } else {
        $('#reservationDate').val(tablesCfg.currentDate);
        $('#reservationTime').val(tablesCfg.currentTime);
    }

    toggleReservationFields(status);
    $('#deleteTableBtn').show();
    $('#addTableModal').modal('show');
}

// ============================================================
// TOGGLE RESERVATION FIELDS
// ============================================================

// 5. Toggle reservation fields
function toggleReservationFields(status) {
    if (status === 'reserved') {
        $('#reservationDetails, #reservationName').slideDown();
        $('#customerName').attr('required', true);
        $('#reservationDate').attr('required', true);
        $('#reservationTime').attr('required', true);
    } else {
        $('#reservationDetails, #reservationName').slideUp();
        $('#customerName').attr('required', false);
        $('#reservationDate').attr('required', false);
        $('#reservationTime').attr('required', false);
    }
}

// ============================================================
// SAVE TABLE — add or update a table
// ============================================================

// 6. Save table
function saveTable() {
    const status      = $('select[name="status"]').val();
    const tableNumber = $('#table_number_input').val();

    // Validate reserved table fields
    if (status === 'reserved') {
        if (!$('#customerName').val().trim()) {
            alert('Guest name is required for reserved tables');
            return;
        }
        if (!$('#reservationDate').val()) {
            alert('Reservation date is required');
            return;
        }
        if (!$('#reservationTime').val()) {
            alert('Reservation time is required');
            return;
        }
    }

    // Use FormData with the form that contains CSRF token
    const formData = new FormData($('#addTableForm')[0]);

    // Ensure table_number is always included
    formData.set('table_number', tableNumber);

    const saveBtn     = $('#addTableModal .btn-primary');
    const originalText = saveBtn.html();
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:         tablesUrl('save-table'),
        type:        'POST',
        data:        formData,
        processData: false,
        contentType: false,
        dataType:    'json',
        success: function (response) {
            if (response.success) {
                alert(response.message);
                $('#addTableModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + (typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error));
            }
        },
        error: function (xhr) {
            console.error('Status:', xhr.status);
            console.error('Response:', xhr.responseText);

            if (xhr.status === 403) {
                alert('Security Error: CSRF token expired. Please refresh the page and try again.');
            } else {
                alert('❌ Error: ' + xhr.statusText || '. Something went wrong. Please try again.');
            }
        },
        complete: function () {
            saveBtn.prop('disabled', false).html(originalText);
        }
    });
}

// ============================================================
// DELETE TABLE
// ============================================================

// 7. Delete table
function confirmDelete() {
    const tableId  = $('#edit_table_id').val();
    const tableNum = $('#table_number_input').val();

    if (confirm('Are you sure you want to delete Table #' + tableNum + '? This action cannot be undone.')) {
        // Create FormData to include CSRF token properly
        const deleteData = new FormData();
        deleteData.append('table_id', tableId);

        // Get CSRF token from the form
        const csrfName  = $('input[name^="csrf_"]').attr('name');
        const csrfValue = $('input[name^="csrf_"]').val();
        if (csrfName && csrfValue) {
            deleteData.append(csrfName, csrfValue);
        }

        $.ajax({
            url:         tablesUrl('delete-table'),
            type:        'POST',
            data:        deleteData,
            processData: false,
            contentType: false,
            dataType:    'json',
            success: function (response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Delete failed: ' + (response.error || 'Unknown error'));
                }
            },
            error: function (xhr) {
                console.error('Status:', xhr.status);
                console.error('Response:', xhr.responseText);
                if (xhr.status === 403) {
                    alert('Security Error: Please refresh the page and try again.');
                } else {
                    alert('Error deleting table. Please try again.');
                }
            }
        });
    }
}

// ============================================================
// RESTORE TABLE
// ============================================================

// NEW: Restore function
function restoreTable(tableId, tableNum) {
    if (confirm('Restore Table #' + tableNum + '?')) {
        const restoreData = new FormData();
        restoreData.append('table_id', tableId);

        // Get CSRF token from the form
        const csrfName  = $('input[name^="csrf_"]').attr('name');
        const csrfValue = $('input[name^="csrf_"]').val();
        if (csrfName && csrfValue) {
            restoreData.append(csrfName, csrfValue);
        }

        $.ajax({
            url:         tablesUrl('restore-table'),
            type:        'POST',
            data:        restoreData,
            processData: false,
            contentType: false,
            dataType:    'json',
            success: function (response) {
                if (response.success) {
                    $('#restoreModal').modal('hide');
                    alert('✅ ' + response.message || 'Table restored successfully!');
                    setTimeout(function () {
                        location.reload(true);
                    }, 300);
                } else {
                    alert('Restore failed: ' + (response.error || 'Unknown error'));
                }
            },
            error: function (xhr) {
                alert('Error restoring table. Please try again.');
            }
        });
    }
}

// ============================================================
// MISC
// ============================================================
function refreshTables() {
    location.reload();
}
