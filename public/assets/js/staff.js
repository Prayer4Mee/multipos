// JS for Views/restaurant/staff.php

// ============================================================
// staff.js — Staff Management Page (no PHP tags)
// All PHP/CI4 values are passed in via window.STAFF_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const staffCfg = window.STAFF_CONFIG;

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
        if (!confirm('⚠️ Setting status to Terminated will move this staff to the Archive. Continue?')) return;
    }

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
                alert('✅ ' + response.message);
                $('#editStaffModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + (typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error));
            }
        },
        error: function (xhr) {
            alert('Error: ' + (xhr.responseJSON?.error || xhr.statusText));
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
                alert('Failed to fetch staff data');
            }
        },
        error: function () {
            alert('error fetching staff data');
        }
    });
}

// Just a fallback if edit failed. Can be removed and it is optional
function fallBackEditFromTable(staffId) {
    // Find the staff member data from the table
    const row = document.querySelector(`button[onclick="editStaff(${staffId})"]`).closest('tr');
    if (!row) {
        alert('Staff member not found');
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
                alert('Failed to fetch staff details');
            }
        },
        error: function () { alert('Error fetching staff details'); }
    });
}

// ============================================================
// DELETE STAFF — terminate and move to archive
// ============================================================
function deleteStaff(staffId, staffName) {
    if (!confirm(`⚠️ Terminate "${staffName}"?\n\nThey will be moved to the Former Staff archive. You can restore them later.`)) return;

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
                alert('✅ ' + response.message);
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Unknown error'));
            }
        },
        error: function () { alert('Error terminating staff.'); }
    });
}

// ============================================================
// SAVE STAFF — add new staff member
// ============================================================
function saveStaff() {
    const form     = document.getElementById('addStaffForm');
    const formData = new FormData(form);
    const required = ['first_name', 'last_name', 'username', 'email', 'role', 'employee_id', 'password'];

    for (let field of required) {
        if (!formData.get(field)) { alert('Please fill in all required fields'); return; }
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
                alert('✅ ' + response.message);
                $('#addStaffModal').modal('hide');
                form.reset();
                location.reload();
            } else {
                alert('Error: ' + (typeof response.error === 'object'
                    ? Object.values(response.error).join('\n')
                    : response.error));
            }
        },
        error: function (xhr) {
            alert('Error: ' + (xhr.responseJSON?.error || xhr.statusText));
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
    if (!confirm(`Restore "${staffName}" back to Active?`)) return;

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
                alert('✅ ' + response.message);
                setTimeout(() => location.reload(true), 300);
            } else {
                alert('Error: ' + (response.error || 'Unknown error'));
            }
        },
        error: function () { alert('Error restoring staff.'); }
    });
}

// ============================================================
// MISC
// ============================================================
function refreshStaff() {
    location.reload();
}