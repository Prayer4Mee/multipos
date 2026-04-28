// JS for Views/restaurant/profile.php
const profileCfg = window.PROFILE_CONFIG;

// ── Toast Notification ────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
    // Remove any existing toast
    const existing = document.getElementById('profile-toast');
    if (existing) existing.remove();

    const isSuccess = type === 'success';

    const toast = document.createElement('div');
    toast.id = 'profile-toast';
    toast.style.cssText = `
        position: fixed;
        bottom: 24px;
        right: 24px;
        transform: translateY(20px);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 20px;
        border-radius: 999px;
        font-size: 14px;
        font-weight: 600;
        color: #fff;
        background: ${isSuccess ? '#22c55e' : '#ef4444'};
        box-shadow: 0 8px 24px rgba(0,0,0,0.18);
        z-index: 9999;
        opacity: 0;
        transition: opacity 0.25s ease, transform 0.25s ease;
        max-width: calc(100vw - 48px);
        white-space: normal;
        word-break: break-word;
        pointer-events: none;
    `;

    const icon = document.createElement('i');
    icon.className = isSuccess ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
    icon.style.fontSize = '16px';

    const text = document.createElement('span');
    text.textContent = message;

    toast.appendChild(icon);
    toast.appendChild(text);
    document.body.appendChild(toast);

    // Animate in
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });
    });

    // Auto dismiss after 3s
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(20px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ── Profile Actions ───────────────────────────────────────────────────────────
function refreshProfile() {
    location.reload();
}

function saveProfile() {
    const form     = document.getElementById('editProfileForm');
    const formData = new FormData(form);

    // Convert percentage values to decimal
    const taxRate       = parseFloat(formData.get('tax_rate')) / 100;
    const serviceCharge = parseFloat(formData.get('service_charge_rate')) / 100;

    const data = {
        restaurant_name:     formData.get('restaurant_name'),
        currency:            formData.get('currency'),
        tax_rate:            taxRate,
        service_charge_rate: serviceCharge,
        theme_color:         formData.get('theme_color'),
        [profileCfg.csrfToken]: profileCfg.csrfHash
    };

    // Show loading
    const saveBtn = $('#editProfileModal button[onclick="saveProfile()"]');
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    $.ajax({
        url:      `${profileCfg.baseUrl}restaurant/${profileCfg.tenantSlug}/update-profile`,
        type:     'POST',
        data:     data,
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                $('#editProfileModal').modal('hide');
                showToast('Profile updated successfully!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast('Error: ' + (response.error || 'Failed to update profile'), 'error');
            }
        },
        error: function (xhr) {
            const response = xhr.responseJSON;
            showToast('Error: ' + (response?.error || 'Failed to update profile'), 'error');
        },
        complete: function () {
            saveBtn.prop('disabled', false).html('Save Changes');
        }
    });
}