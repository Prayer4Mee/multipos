// JS for Views/restaurant/settings.php
const settingsCfg = window.SETTINGS_CONFIG;

function saveAllSettings() {
    // Collect all form data from all forms
    const forms = ['generalSettingsForm', 'taxSettingsForm', 'businessInfoForm', 'systemSettingsForm', 'legalInfoForm'];
    const allData = {};

    forms.forEach(formId => {
        const formData = new FormData(document.getElementById(formId));
        for (let [key, value] of formData.entries()) {
            allData[key] = value;
        }
    });

    // Show loading state
    const saveBtn    = $('.btn-primary');
    const originalHTML = saveBtn.html();
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Add CSRF token to data
    allData[settingsCfg.csrfToken] = settingsCfg.csrfHash;

    // Send AJAX request
    $.ajax({
        url:      `${settingsCfg.baseUrl}restaurant/${settingsCfg.tenantSlug}/save-settings`,
        type:     'POST',
        data:     allData,
        dataType: 'json',
        success: function (response) {
            saveBtn.prop('disabled', false).html(originalHTML);

            if (response.success) {
                alert(response.message);
                location.reload();
            } else {
                alert('Error: ' + (response.message || 'Failed to save settings'));
            }
        },
        error: function (xhr) {
            saveBtn.prop('disabled', false).html(originalHTML);
            console.log('Error response:', xhr);
            const response = xhr.responseJSON;

            if (typeof response.error === 'object') {
                // Show each validation error on its own line
                let errorMsg = 'Validation errors:\n';
                for (let field in response.error) {
                    errorMsg += `${field}: ${response.error[field]}\n`;
                }
                alert(errorMsg);
            } else {
                alert('Error: ' + (response?.message || response?.error || 'Failed to save settings'));
            }
        }
    });
}
