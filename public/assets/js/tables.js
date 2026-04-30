// JS for Views/restaurant/tables.php
// ============================================================
// tables.js — Tables Management Page (no PHP tags)
// All PHP/CI4 values are passed in via window.TABLES_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const tablesCfg = window.TABLES_CONFIG;

// ============================================================
// TOAST NOTIFICATION
// ============================================================
function showToast(message, type = 'success') {
    const existing = document.getElementById('tablesT0ast');
    if (existing) existing.remove();
    const icons  = { success: '<i class="fas fa-check-circle"></i>', error: '<i class="fas fa-times-circle"></i>', warning: '<i class="fas fa-exclamation-triangle"></i>' };
    const colors = { success: 'bg-emerald-500', error: 'bg-red-500', warning: 'bg-amber-400' };
    const toast  = document.createElement('div');
    toast.id = 'tablesT0ast';
    toast.className = `fixed bottom-5 right-5 z-[9999] flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium ${colors[type]} transition-all duration-300 opacity-0 translate-y-2`;
    toast.style.cssText = 'min-width:220px;max-width:360px';
    toast.innerHTML = `<span class="text-lg shrink-0">${icons[type]||icons.success}</span><span class="flex-1 leading-snug">${message}</span><button onclick="this.closest('#tablesT0ast').remove()" class="ml-1 opacity-70 hover:opacity-100 transition-opacity text-base leading-none">&times;</button>`;
    document.body.appendChild(toast);
    requestAnimationFrame(() => { toast.classList.remove('opacity-0','translate-y-2'); toast.classList.add('opacity-100','translate-y-0'); });
    setTimeout(() => { toast.classList.add('opacity-0','translate-y-2'); setTimeout(() => toast.remove(), 300); }, 3500);
}

// ============================================================
// CONFIRM DIALOG
// ============================================================
function showConfirm(message, onConfirm, type = 'warning') {
    const existing = document.getElementById('tablesConfirmOverlay');
    if (existing) existing.remove();
    const icons   = { warning: '<i class="fas fa-exclamation-triangle text-amber-400 text-2xl"></i>', danger: '<i class="fas fa-trash text-red-400 text-2xl"></i>' };
    const btnCols = { warning: 'bg-amber-400 hover:bg-amber-500 text-white', danger: 'bg-red-500 hover:bg-red-600 text-white' };
    const overlay = document.createElement('div');
    overlay.id = 'tablesConfirmOverlay';
    overlay.className = 'fixed inset-0 z-[10000] flex items-center justify-center bg-black/40 backdrop-blur-sm opacity-0 transition-opacity duration-200';
    overlay.innerHTML = `<div id="tablesConfirmBox" class="bg-white rounded-2xl shadow-2xl p-6 mx-4 w-full max-w-sm scale-95 transition-transform duration-200"><div class="flex flex-col items-center text-center gap-3"><div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center">${icons[type]||icons.warning}</div><p class="text-sm text-slate-700 font-medium leading-relaxed">${message}</p></div><div class="flex gap-2 mt-5"><button id="tablesConfirmCancel" class="flex-1 px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">Cancel</button><button id="tablesConfirmOk" class="flex-1 px-4 py-2 text-sm font-semibold rounded-xl transition-colors ${btnCols[type]||btnCols.warning}">Confirm</button></div></div>`;
    document.body.appendChild(overlay);
    requestAnimationFrame(() => { overlay.classList.remove('opacity-0'); overlay.classList.add('opacity-100'); overlay.querySelector('#tablesConfirmBox').classList.remove('scale-95'); overlay.querySelector('#tablesConfirmBox').classList.add('scale-100'); });
    const close = () => { overlay.classList.add('opacity-0'); setTimeout(() => overlay.remove(), 200); };
    overlay.querySelector('#tablesConfirmOk').addEventListener('click', () => { close(); onConfirm(); });
    overlay.querySelector('#tablesConfirmCancel').addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
}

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
            showToast('Guest name is required for reserved tables', 'warning');
            return;
        }
        if (!$('#reservationDate').val()) {
            showToast('Reservation date is required', 'warning');
            return;
        }
        if (!$('#reservationTime').val()) {
            showToast('Reservation time is required', 'warning');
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
                showToast(response.message, 'success');
                $('#addTableModal').modal('hide');
                location.reload();
            } else {
                showToast(typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error, 'error');
            }
        },
        error: function (xhr) {
            console.error('Status:', xhr.status);
            console.error('Response:', xhr.responseText);
            if (xhr.status === 403) {
                showToast('Security Error: CSRF token expired. Please refresh the page and try again.', 'error');
            } else {
                showToast('Error: ' + (xhr.statusText || 'Something went wrong. Please try again.'), 'error');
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

    showConfirm(`Delete <strong>Table #${tableNum}</strong>?<br><span class="text-xs text-slate-400 mt-1 block">This action cannot be undone.</span>`, () => {
        const deleteData = new FormData();
        deleteData.append('table_id', tableId);
        const csrfName  = $('input[name^="csrf_"]').attr('name');
        const csrfValue = $('input[name^="csrf_"]').val();
        if (csrfName && csrfValue) deleteData.append(csrfName, csrfValue);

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
                    showToast('Delete failed: ' + (response.error || 'Unknown error'), 'error');
                }
            },
            error: function (xhr) {
                console.error('Status:', xhr.status);
                console.error('Response:', xhr.responseText);
                if (xhr.status === 403) {
                    showToast('Security Error: Please refresh the page and try again.', 'error');
                } else {
                    showToast('Error deleting table. Please try again.', 'error');
                }
            }
        });
    }, 'danger');
}

// ============================================================
// RESTORE TABLE
// ============================================================

// NEW: Restore function
function restoreTable(tableId, tableNum) {
    showConfirm(`Restore <strong>Table #${tableNum}</strong> back to available?`, () => {
        const restoreData = new FormData();
        restoreData.append('table_id', tableId);
        const csrfName  = $('input[name^="csrf_"]').attr('name');
        const csrfValue = $('input[name^="csrf_"]').val();
        if (csrfName && csrfValue) restoreData.append(csrfName, csrfValue);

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
                    showToast(response.message || 'Table restored successfully!', 'success');
                    setTimeout(() => location.reload(true), 300);
                } else {
                    showToast('Restore failed: ' + (response.error || 'Unknown error'), 'error');
                }
            },
            error: function () {
                showToast('Error restoring table. Please try again.', 'error');
            }
        });
    }, 'warning');
}

// ============================================================
// MISC
// ============================================================
function refreshTables() {
    location.reload();
}