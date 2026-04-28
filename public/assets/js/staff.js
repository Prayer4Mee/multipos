// JS for Views/restaurant/staff.php

// ============================================================
// staff.js — Staff Management Page (no PHP tags)
// All PHP/CI4 values are passed in via window.STAFF_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const staffCfg = window.STAFF_CONFIG;

// ============================================================
// TOAST NOTIFICATION
// ============================================================
function showToast(message, type = 'success') {
    const existing = document.getElementById('staffToast');
    if (existing) existing.remove();

    const icons = {
        success: '<i class="fas fa-check-circle"></i>',
        error:   '<i class="fas fa-times-circle"></i>',
        warning: '<i class="fas fa-exclamation-triangle"></i>',
    };

    const colors = {
        success: 'bg-emerald-500',
        error:   'bg-red-500',
        warning: 'bg-amber-400',
    };

    const toast = document.createElement('div');
    toast.id = 'staffToast';
    toast.className = `fixed bottom-5 right-5 z-[9999] flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium ${colors[type]} transition-all duration-300 opacity-0 translate-y-2`;
    toast.style.minWidth = '220px';
    toast.style.maxWidth = '360px';
    toast.innerHTML = `
        <span class="text-lg shrink-0">${icons[type] || icons.success}</span>
        <span class="flex-1 leading-snug">${message}</span>
        <button onclick="this.closest('#staffToast').remove()" class="ml-1 opacity-70 hover:opacity-100 transition-opacity text-base leading-none">&times;</button>
    `;

    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-y-2');
        toast.classList.add('opacity-100', 'translate-y-0');
    });

    // Auto-dismiss after 3.5s
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// ============================================================
// CONFIRM DIALOG
// ============================================================
function showConfirm(message, onConfirm, type = 'warning') {
    const existing = document.getElementById('staffConfirmOverlay');
    if (existing) existing.remove();

    const icons = {
        warning: '<i class="fas fa-exclamation-triangle text-amber-400 text-2xl"></i>',
        danger:  '<i class="fas fa-user-times text-red-400 text-2xl"></i>',
    };
    const confirmBtnColors = {
        warning: 'bg-amber-400 hover:bg-amber-500 text-white',
        danger:  'bg-red-500 hover:bg-red-600 text-white',
    };

    const overlay = document.createElement('div');
    overlay.id = 'staffConfirmOverlay';
    overlay.className = 'fixed inset-0 z-[10000] flex items-center justify-center bg-black/40 backdrop-blur-sm opacity-0 transition-opacity duration-200';
    overlay.innerHTML = `
        <div id="staffConfirmBox" class="bg-white rounded-2xl shadow-2xl p-6 mx-4 w-full max-w-sm scale-95 transition-transform duration-200">
            <div class="flex flex-col items-center text-center gap-3">
                <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center">
                    ${icons[type] || icons.warning}
                </div>
                <p class="text-sm text-slate-700 font-medium leading-relaxed">${message}</p>
            </div>
            <div class="flex gap-2 mt-5">
                <button id="staffConfirmCancel"
                    class="flex-1 px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                    Cancel
                </button>
                <button id="staffConfirmOk"
                    class="flex-1 px-4 py-2 text-sm font-semibold rounded-xl transition-colors ${confirmBtnColors[type] || confirmBtnColors.warning}">
                    Confirm
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(overlay);

    requestAnimationFrame(() => {
        overlay.classList.remove('opacity-0');
        overlay.classList.add('opacity-100');
        overlay.querySelector('#staffConfirmBox').classList.remove('scale-95');
        overlay.querySelector('#staffConfirmBox').classList.add('scale-100');
    });

    const close = () => {
        overlay.classList.add('opacity-0');
        setTimeout(() => overlay.remove(), 200);
    };

    overlay.querySelector('#staffConfirmOk').addEventListener('click', () => { close(); onConfirm(); });
    overlay.querySelector('#staffConfirmCancel').addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
}

// Helper — build a full URL for any staff endpoint
function staffUrl(path) {
    return `${staffCfg.baseUrl}restaurant/${staffCfg.tenantSlug}/${path}`;
}

// ============================================================
// UPDATE STAFF
// Uses for editstaff modal.
// It's the JavaScript that powers the "Edit Staff" modal.
// When you click "Update Staff", this function gathers the form data
// and sends it to your backend to update the database.
// ============================================================
function updateStaff() {
    const staffId  = $('#editStaffId').val();
    const newStatus = $('#editEmploymentStatus').val();

    // Warn before terminating
    if (newStatus === 'terminated') {
        showConfirm('Setting status to Terminated will move this staff to the Archive. Continue?', () => {
            _doUpdateStaff();
        }, 'danger');
        return;
    }
    _doUpdateStaff();
}

function _doUpdateStaff() {
    const staffId  = $('#editStaffId').val();
    const newStatus = $('#editEmploymentStatus').val();
    const formData = {
        staff_id:          staffId,
        first_name:        $('#editFirstName').val(),
        last_name:         $('#editLastName').val(),
        username:          $('#editUsername').val(),
        email:             $('#editEmail').val(),
        role:              $('#editRole').val(),
        employee_id:       $('#editEmployeeId').val(),
        phone:             $('#editPhone').val(),
        employment_status: newStatus,
        hire_date:         $('#editHireDate').val(),
        salary:            $('#editSalary').val(),
        address:           $('#editAddress').val(),
        password:          $('#editPassword').val(),
        csrf_token:        staffCfg.csrfHash
    };

    const updateBtn = $('#editStaffModal .btn-primary');
    updateBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

    $.ajax({
        url:      staffUrl('update-staff'),
        type:     'POST',
        data:     formData,
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#editStaffModal').modal('hide');
                location.reload();
            } else {
                showToast((typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error), 'error');
            }
        },
        error: function (xhr) {
            showToast(xhr.responseJSON?.error || xhr.statusText, 'error');
        },
        complete: function () {
            updateBtn.prop('disabled', false).html('Update Staff');
        }
    });
}

// ============================================================
// EDIT STAFF — fetch staff data and populate modal
// ============================================================
function editStaff(staffId) {
    // 1. Fetch staff data via AJAX
    $.ajax({
        url:      staffUrl('get-staff') + '/' + staffId,
        type:     'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                const staff = response.staff;
                $('#editStaffId').val(staff.id);
                $('#editFirstName').val(staff.first_name);
                $('#editLastName').val(staff.last_name);
                $('#editUsername').val(staff.username);
                $('#editEmail').val(staff.email);
                $('#editRole').val(staff.role);               // a value set
                $('#editEmployeeId').val(staff.employee_id);
                $('#editPhone').val(staff.phone);
                $('#editEmploymentStatus').val(staff.employment_status); // a value set
                $('#editHireDate').val(staff.hire_date);
                $('#editSalary').val(staff.salary);
                $('#editAddress').val(staff.address);
                // $('#editPasswordHash').val(staff.password_hash);
                $('#editPassword').val(''); // Always clear password field

                // Show modal
                $('#editStaffModal').modal('show');
            } else {
                showToast('Failed to fetch staff data', 'error');
            }
        },
        error: function () {
            showToast('Error fetching staff data', 'error');
        }
    });
}

// Just a fallback if edit failed. Can be removed and it is optional
function fallBackEditFromTable(staffId) {
    // Find the staff member data from the table
    const row = document.querySelector(`button[onclick="editStaff(${staffId})"]`).closest('tr');
    if (!row) {
        showToast('Staff member not found', 'warning');
        return;
    }

    // Extract data from table row (correct column order)
    const nameCell  = row.cells[0].querySelector('strong');
    const nameText  = nameCell ? nameCell.textContent.trim() : '';
    const nameParts = nameText.split(' ');
    const firstName = nameParts[0] || '';
    const lastName  = nameParts.slice(1).join(' ') || '';
    const username  = row.cells[1].textContent.trim();
    const email     = row.cells[2].textContent.trim();
    const roleBadge = row.cells[3].querySelector('.badge');
    const role      = roleBadge ? roleBadge.textContent.trim().toLowerCase() : '';
    const employeeId   = row.cells[4].textContent.trim();
    const statusBadge  = row.cells[5].querySelector('.badge');
    const status       = statusBadge ? statusBadge.textContent.trim().toLowerCase() : '';

    // Populate edit form
    document.getElementById('editStaffId').value          = staffId;
    document.getElementById('editFirstName').value        = firstName;
    document.getElementById('editLastName').value         = lastName;
    document.getElementById('editUsername').value         = username;
    document.getElementById('editEmail').value            = email;
    document.getElementById('editRole').value             = role;
    document.getElementById('editEmployeeId').value       = employeeId;
    document.getElementById('editEmploymentStatus').value = status;

    // Clear password field
    document.getElementById('editPassword').value = '';

    // Show modal
    $('#editStaffModal').modal('show');
}

// ============================================================
// VIEW STAFF — fetch and display read-only staff details
// ============================================================
function viewStaff(staffId) {
    $.ajax({
        url:      staffUrl('get-staff') + '/' + staffId,
        type:     'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                const s = response.staff;
                document.getElementById('viewStaffId').textContent          = s.id;
                document.getElementById('viewFirstName').textContent        = s.first_name;
                document.getElementById('viewLastName').textContent         = s.last_name;
                document.getElementById('viewUsername').textContent         = s.username;
                document.getElementById('viewEmail').textContent            = s.email;
                document.getElementById('viewRole').textContent             = s.role;
                document.getElementById('viewEmployeeId').textContent       = s.employee_id;
                document.getElementById('viewPhone').textContent            = s.phone || 'N/A';
                document.getElementById('viewEmploymentStatus').textContent = s.employment_status.toUpperCase();
                document.getElementById('viewHireDate').textContent         = s.hire_date || 'N/A';
                document.getElementById('viewSalary').textContent           = s.salary ? '₱' + parseFloat(s.salary).toLocaleString() : 'N/A';
                document.getElementById('viewAddress').textContent          = s.address || 'N/A';
                document.getElementById('viewLastLogin').textContent        = s.last_login_at || 'Never';
                $('#viewStaffModal').modal('show');
            } else {
                showToast('Failed to fetch staff details', 'error');
            }
        },
        error: function () { showToast('Error fetching staff details', 'error'); }
    });
}

// ============================================================
// DELETE STAFF — terminate and move to archive
// ============================================================
function deleteStaff(staffId, staffName) {
    showConfirm(`Terminate "<strong>${staffName}</strong>"?<br><span class="text-xs text-slate-400 mt-1 block">They will be moved to the Former Staff archive. You can restore them later.</span>`, () => {
        const data = new FormData();
        data.append('staff_id', staffId);
        data.append(staffCfg.csrfToken, staffCfg.csrfHash);

        $.ajax({
            url:          staffUrl('delete-staff') + '/' + staffId,
            type:         'POST',
            data:         data,
            processData:  false,
            contentType:  false,
            dataType:     'json',
            success: function (response) {
                if (response.success) {
                    showToast(response.message, 'success');
                    location.reload();
                } else {
                    showToast(response.error || 'Unknown error', 'error');
                }
            },
            error: function () { showToast('Error terminating staff.', 'error'); }
        });
    }, 'danger');
}

// ============================================================
// SAVE STAFF — add new staff member
// ============================================================
function saveStaff() {
    const form     = document.getElementById('addStaffForm');
    const formData = new FormData(form);
    const required = ['first_name', 'last_name', 'username', 'email', 'role', 'employee_id', 'password'];

    for (let field of required) {
        if (!formData.get(field)) { showToast('Please fill in all required fields', 'warning'); return; }
    }

    formData.append(staffCfg.csrfToken, staffCfg.csrfHash);

    const saveBtn = $('#addStaffModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:         staffUrl('add-staff'),
        type:        'POST',
        data:        formData,
        processData: false,
        contentType: false,
        dataType:    'json',
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#addStaffModal').modal('hide');
                form.reset();
                location.reload();
            } else {
                showToast((typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error), 'error');
            }
        },
        error: function (xhr) {
            showToast(xhr.responseJSON?.error || xhr.statusText, 'error');
        },
        complete: function () {
            saveBtn.prop('disabled', false).html('Save Staff');
        }
    });
}

// ============================================================
// RESTORE STAFF — move from archive back to active
// ============================================================
function restoreStaff(staffId, staffName) {
    showConfirm(`Restore "<strong>${staffName}</strong>" back to Active?`, () => {
        const data = new FormData();
        data.append('staff_id', staffId);
        data.append(staffCfg.csrfToken, staffCfg.csrfHash);

        $.ajax({
            url:         staffUrl('restore-staff'),
            type:        'POST',
            data:        data,
            processData: false,
            contentType: false,
            dataType:    'json',
            success: function (response) {
                if (response.success) {
                    $('#archiveModal').modal('hide');
                    showToast(response.message, 'success');
                    setTimeout(() => location.reload(true), 300);
                } else {
                    showToast(response.error || 'Unknown error', 'error');
                }
            },
            error: function () { showToast('Error restoring staff.', 'error'); }
        });
    }, 'warning');
}

// ============================================================
// MISC
// ============================================================
function refreshStaff() {
    location.reload();
}