// JS for Views/restaurant/settings.php
const settingsCfg = window.SETTINGS_CONFIG;

// ── Sidebar navigation ─────────────────────────────────────
const sectionTitles = {
    general:  { label: 'General',       title: 'General Settings' },
    tax:      { label: 'Tax & Pricing', title: 'Tax & Pricing' },
    business: { label: 'Business Info', title: 'Business Information' },
    system:   { label: 'System',        title: 'System Settings' },
    legal:    { label: 'Legal',         title: 'Legal Information' },
};

function showSection(id, btn) {
    document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.settings-nav-item').forEach(b => b.classList.remove('active'));

    document.getElementById('section-' + id).classList.add('active');
    btn.classList.add('active');

    document.getElementById('breadcrumb-label').textContent = sectionTitles[id].label;
    document.getElementById('page-title').textContent = sectionTitles[id].title;
}

// ── Toggle label update ────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const autoPrint = document.getElementById('autoPrintReceipt');
    if (autoPrint) {
        autoPrint.addEventListener('change', function () {
            document.getElementById('toggle-label-print').textContent = this.checked ? 'Enabled' : 'Disabled';
        });
    }
});

// ── Save all settings ──────────────────────────────────────
function saveAllSettings() {
    // Collect all named inputs/selects/textareas from the whole settings page
    const allData = {};
    document.querySelectorAll('.settings-page [name]').forEach(el => {
        if (el.type === 'checkbox') {
            allData[el.name] = el.checked ? '1' : '0';
        } else {
            allData[el.name] = el.value;
        }
    });

    // Show loading state
    const saveBtn     = $('.save-btn');
    const originalHTML = saveBtn.html();
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Add CSRF token
    allData[settingsCfg.csrfToken] = settingsCfg.csrfHash;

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
            const response = xhr.responseJSON;

            if (response && typeof response.error === 'object') {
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