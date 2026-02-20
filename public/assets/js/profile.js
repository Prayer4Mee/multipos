// JS for Views/restaurant/profile.php
const profileCfg = window.PROFILE_CONFIG;

function refreshProfile() {
    location.reload();
}

function saveProfile() {
    const form     = document.getElementById('editProfileForm');
    const formData = new FormData(form);

    // Convert percentage values to decimal
    const taxRate      = parseFloat(formData.get('tax_rate')) / 100;
    const serviceCharge = parseFloat(formData.get('service_charge_rate')) / 100;

    const data = {
        restaurant_name:     formData.get('restaurant_name'),
        currency:            formData.get('currency'),
        tax_rate:            taxRate,
        service_charge_rate: serviceCharge,
        theme_color:         formData.get('theme_color'),
        [profileCfg.csrfToken]: profileCfg.csrfHash  // CSRF key/value from config
    };

    // Show loading
    const saveBtn = $('#editProfileModal .btn-primary');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Send AJAX request
    $.ajax({
        url:      `${profileCfg.baseUrl}restaurant/${profileCfg.tenantSlug}/update-profile`,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                $('#editProfileModal').modal('hide');
                alert('Profile updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Failed to update profile'));
            }
        },
        error: function (xhr) {
            const response = xhr.responseJSON;
            alert('Error: ' + (response?.error || 'Failed to update profile'));
        },
        complete: function () {
            saveBtn.prop('disabled', false).html('Save Changes');
        }
    });
}