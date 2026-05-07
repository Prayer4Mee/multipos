// JS for Views/restaurant/tables.php
// ============================================================
// tables.js — Tables Management Page (no PHP tags)
// All PHP/CI4 values are passed in via window.TABLES_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const tablesCfg = window.TABLES_CONFIG;

// ============================================================
// STYLE MAP — single source of truth for status → classes
// ============================================================
const STATUS_STYLES = {
    available:   { border: 'border-emerald-200', icon: 'text-emerald-500', badge: 'bg-emerald-100 text-emerald-700' },
    occupied:    { border: 'border-amber-200',   icon: 'text-amber-500',   badge: 'bg-amber-100 text-amber-700'    },
    reserved:    { border: 'border-red-200',     icon: 'text-red-500',     badge: 'bg-red-100 text-red-700'        },
    cleaning:    { border: 'border-slate-200',   icon: 'text-slate-400',   badge: 'bg-slate-100 text-slate-500'    },
    unavailable: { border: 'border-slate-200',   icon: 'text-slate-300',   badge: 'bg-slate-800 text-white'        },
};

const ALL_BORDERS = Object.values(STATUS_STYLES).map(s => s.border).join(' ');
const ALL_ICONS   = Object.values(STATUS_STYLES).map(s => s.icon).join(' ');
const ALL_BADGES  = Object.values(STATUS_STYLES).map(s => s.badge).join(' ');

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

// ============================================================
// HELPERS
// ============================================================
function tablesUrl(path) {
    return `${tablesCfg.baseUrl}restaurant/${tablesCfg.tenantSlug}/${path}`;
}

function appendCsrf(formData) {
    formData.append(tablesCfg.csrfToken, tablesCfg.csrfHash);
}

// CI4 regenerates the CSRF token after every POST response.
// Read the fresh value from the cookie and keep tablesCfg + the hidden
// form input in sync so the next request never sends a stale hash.
function refreshCsrf() {
    const name  = tablesCfg.csrfToken;
    const match = document.cookie.split('; ').find(c => c.startsWith(name + '='));
    if (match) {
        const newHash = decodeURIComponent(match.split('=')[1]);
        tablesCfg.csrfHash = newHash;
        $('input[name="' + name + '"]').val(newHash);
    }
}

// Build the details HTML block based on status
function buildDetailsHtml(status, capacity, custName, resDate, resTime, orderId = '') {
    if (status === 'reserved' && resDate && resTime) {
        const resDateTime = new Date(`${resDate}T${resTime}`);
        const formatted   = resDateTime.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
                          + ', ' + resDateTime.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        return `<p><i class="far fa-clock"></i> ${formatted}</p><p>Name: ${custName || 'Guest'}</p>`;
    }
    if (status === 'cleaning')  return `<p>ETA: 5 min</p>`;
    if (status === 'occupied')  return `<p>Guests: ${capacity}/${capacity}</p><p>Order: #${orderId || 'N/A'}</p>`;
    return `<p>Capacity: ${capacity}</p>`;
}

// Build a brand-new table card element
function buildTableCard(tableId, tableNumber, capacity, location, status, custName, resDate, resTime, orderId = '') {
    const s           = STATUS_STYLES[status] || STATUS_STYLES.unavailable;
    const detailsHtml = buildDetailsHtml(status, capacity, custName, resDate, resTime, orderId);
    const label       = status.charAt(0).toUpperCase() + status.slice(1);
    const resTime24   = (resDate && resTime) ? `${resDate}T${resTime}` : '';

    const div = document.createElement('div');
    div.className = `bg-white rounded-xl border-2 ${s.border} shadow-sm cursor-pointer hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 select-none`;
    div.setAttribute('data-table-id', tableId);
    div.setAttribute('onclick', `editTable('${tableId}','${tableNumber}','${capacity}','${location}','${status}','${custName}','${resTime24}')`);
    div.innerHTML = `
        <div class="p-3 text-center">
            <div class="flex items-center justify-center mb-2">
                <i class="fas fa-table text-3xl ${s.icon}"></i>
            </div>
            <p class="font-bold text-slate-800 text-sm mb-1.5">Table ${tableNumber}</p>
            <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full ${s.badge} whitespace-nowrap">
                ${label}
            </span>
            <div class="mt-2 text-[11px] text-slate-400 leading-snug">
                ${detailsHtml}
            </div>
        </div>`;
    return div;
}

// Update an existing card in place
function updateCardInDom(tableId, status, capacity, custName, resDate, resTime) {
    const s    = STATUS_STYLES[status] || STATUS_STYLES.unavailable;
    const card = $(`[data-table-id="${tableId}"]`);
    if (!card.length) return;

    const label       = status.charAt(0).toUpperCase() + status.slice(1);
    const detailsHtml = buildDetailsHtml(status, capacity, custName, resDate, resTime);
    const resTime24   = (resDate && resTime) ? `${resDate}T${resTime}` : '';

    // Update border
    card.removeClass(ALL_BORDERS).addClass(s.border);
    // Update icon color
    card.find('.fa-table').removeClass(ALL_ICONS).addClass(s.icon);
    // Update badge
    card.find('span.inline-block').removeClass(ALL_BADGES).addClass(s.badge).text(label);
    // Update details
    card.find('.mt-2').html(detailsHtml);

    // Update onclick with new data
    const loc = card.attr('onclick').match(/'([^']+)','[^']+','[^']+','([^']+)'/);
    const location = loc ? loc[2] : '';
    card.attr('onclick', `editTable('${tableId}','${card.find('p.font-bold').text().replace('Table ','').trim()}','${capacity}','${location}','${status}','${custName}','${resTime24}')`);
}

// ============================================================
// INIT
// ============================================================
$(document).ready(function () {
    // Reset modal for NEW tables
    $('[data-bs-target="#addTableModal"]').on('click', function () {
        $('#addTableForm')[0].reset();
        $('#edit_table_id').val('');
        $('#table_number_input').val(tablesCfg.nextTableNumber);
        $('#table_number_input').prop('disabled', false);
        $('#reservationDate').val(tablesCfg.currentDate);
        $('#reservationTime').val(tablesCfg.currentTime);
        $('#deleteTableBtn').hide();
        $('#addTableModal .modal-title').text('Add New Table');
        $('#addTableModal .btn-primary').text('Add Table');
        $('#reservationDetails, #reservationName').hide();
    });

    // Handle status change
    $('select[name="status"]').change(function () {
        toggleReservationFields($(this).val());
    });
});

// ============================================================
// EDIT TABLE
// ============================================================
function editTable(id, number, capacity, location, status, custName = '', resTime = '', orderId = '') {
    $('#addTableModal .modal-title').text('Edit Table ' + number);
    $('#addTableModal .btn-primary').text('Save Changes');

    $('#edit_table_id').val(id);
    $('#table_number_input').val(number);
    $('#table_number_input').prop('disabled', true);
    $('input[name="capacity"]').val(capacity);
    $('select[name="location"]').val(location);
    $('select[name="status"]').val(status);
    $('#customerName').val(custName);

    if (resTime) {
        try {
            const dateTimeObj = new Date(resTime);
            $('#reservationDate').val(dateTimeObj.toISOString().split('T')[0]);
            $('#reservationTime').val(dateTimeObj.toTimeString().slice(0, 5));
        } catch (e) {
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
// SAVE TABLE — fully dynamic, no reload
// ============================================================
function saveTable() {
    const status      = $('select[name="status"]').val();
    const tableNumber = $('#table_number_input').val();

    if (status === 'reserved') {
        if (!$('#customerName').val().trim()) { showToast('Guest name is required for reserved tables', 'warning'); return; }
        if (!$('#reservationDate').val())     { showToast('Reservation date is required', 'warning'); return; }
        if (!$('#reservationTime').val())     { showToast('Reservation time is required', 'warning'); return; }
    }

    const formData = new FormData($('#addTableForm')[0]);
    formData.set('table_number', tableNumber);

    const saveBtn      = $('#addTableModal .btn-primary');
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
                $('#addTableModal').modal('hide');

                const tableId  = $('#edit_table_id').val();
                const capacity = $('input[name="capacity"]').val();
                const location = $('select[name="location"]').val();
                const custName = $('#customerName').val().trim();
                const resDate  = $('#reservationDate').val();
                const resTime  = $('#reservationTime').val();

                if (tableId) {
                    // ── EDIT: update existing card in place ──
                    updateCardInDom(tableId, status, capacity, custName, resDate, resTime);
                    showToast(response.message || 'Table updated!', 'success');
                } else {
                    // ── ADD: inject new card into the grid ──
                    const newId   = response.table_id || response.id || Date.now();
                    const newCard = buildTableCard(newId, tableNumber, capacity, location, status, custName, resDate, resTime);
                    // Animate in
                    newCard.style.opacity = '0';
                    newCard.style.transform = 'scale(0.9)';
                    document.getElementById('tables-grid').appendChild(newCard);
                    requestAnimationFrame(() => {
                        newCard.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                        newCard.style.opacity    = '1';
                        newCard.style.transform  = 'scale(1)';
                    });
                    showToast(response.message || 'Table added!', 'success');
                }
            } else {
                showToast(typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error, 'error');
            }
        },
        error: function (xhr) {
            if (xhr.status === 403) {
                showToast('Security Error: CSRF token expired. Please refresh the page.', 'error');
            } else {
                showToast('Error: ' + (xhr.statusText || 'Something went wrong.'), 'error');
            }
        },
        complete: function () {
            saveBtn.prop('disabled', false).html(originalText);
            refreshCsrf();
        }
    });
}

// ============================================================
// DELETE TABLE — dynamic removal, no reload
// ============================================================
function confirmDelete() {
    const tableId  = $('#edit_table_id').val();
    const tableNum = $('#table_number_input').val();
    const capacity = $('input[name="capacity"]').val();
    const location = $('select[name="location"]').val();
    const status   = $('select[name="status"]').val();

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
                    $('#addTableModal').modal('hide');
                    window.location.reload();
                } else {
                    showToast('Delete failed: ' + (response.error || 'Unknown error'), 'error');
                }
            },
            error: function (xhr) {
                if (xhr.status === 403) {
                    showToast('Security Error: Please refresh the page and try again.', 'error');
                } else {
                    showToast('Error deleting table. Please try again.', 'error');
                }
            },
            complete: function () {
                refreshCsrf();
            }
        });
    }, 'danger');
}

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

                    // Remove from restore modal (both mobile and desktop)
                    $(`[data-deleted-table-id="${tableId}"]`).fadeOut(200, function () { $(this).remove(); });

                    // Decrement the Restore Tables button badge; hide when empty
                    const $restoreBtn = $('[data-bs-target="#restoreModal"]');
                    const $badge      = $restoreBtn.find('.bg-amber-500');
                    const remaining   = (parseInt($badge.text()) || 1) - 1;
                    if (remaining <= 0) {
                        $restoreBtn.hide();
                    } else {
                        $badge.text(remaining);
                    }

                    // Add restored card back to the grid as "available"
                    const newCard = buildTableCard(tableId, tableNum, response.capacity || '?', response.location || 'indoor', 'available', '', '', '');
                    newCard.style.opacity   = '0';
                    newCard.style.transform = 'scale(0.9)';
                    document.getElementById('tables-grid').appendChild(newCard);
                    requestAnimationFrame(() => {
                        newCard.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                        newCard.style.opacity    = '1';
                        newCard.style.transform  = 'scale(1)';
                    });

                    showToast(response.message || `Table #${tableNum} restored!`, 'success');
                } else {
                    showToast('Restore failed: ' + (response.error || 'Unknown error'), 'error');
                }
            },
            error: function () {
                showToast('Error restoring table. Please try again.', 'error');
            },
            complete: function () {
                refreshCsrf();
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