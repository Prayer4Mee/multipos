<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { font-family: 'Outfit', sans-serif; }

    /* ── Strip main.php padding/overflow for this page ── */
    .content-area {
        padding: 0 !important;
        overflow: hidden !important;
    }

    .settings-page {
        display: flex;
        width: 100%;
        height: calc(100vh - 56px);
        overflow: hidden;
    }

    /* ══ LEFT SIDEBAR ══════════════════════════════════ */
    .settings-sidebar {
        width: 260px;
        min-width: 260px;
        display: flex;
        flex-direction: column;
        padding: 1.5rem 0.75rem 1rem;
        gap: 0.25rem;
        overflow-y: auto;
        border-right: 1px solid #e5e5e5;
    }

    .settings-sidebar-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1a1a1a;
        padding: 0 0.75rem 1rem;
        letter-spacing: -0.3px;
    }

    .settings-nav-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.6rem 0.875rem;
        border-radius: 8px;
        cursor: pointer;
        color: #444;
        font-size: 0.875rem;
        font-weight: 500;
        transition: all 0.15s ease;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }
    .settings-nav-item:hover {
        background: rgba(0,0,0,0.06);
        color: #1a1a1a;
    }
    .settings-nav-item.active {
        background: #fff;
        color: #1a1a1a;
        font-weight: 600;
        box-shadow: 0 1px 4px rgba(0,0,0,0.08);
    }
    .settings-nav-item .nav-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
    }
    .settings-nav-item.active .nav-icon,
    .settings-nav-item:hover .nav-icon {
        box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    }

    /* Icon colors per section */
    .icon-general   { background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; }
    .icon-tax       { background: linear-gradient(135deg, #f7971e, #ffd200); color: #fff; }
    .icon-business  { background: linear-gradient(135deg, #11998e, #38ef7d); color: #fff; }
    .icon-system    { background: linear-gradient(135deg, #4facfe, #00f2fe); color: #fff; }
    .icon-legal     { background: linear-gradient(135deg, #f953c6, #b91d73); color: #fff; }

    /* ══ MAIN CONTENT ══════════════════════════════════ */
    .settings-main {
        flex: 1;
        overflow-y: auto;
        padding: 2rem 2.5rem;
        min-width: 0;
    }

    .settings-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.75rem;
    }
    .settings-header-left {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }
    .settings-breadcrumb {
        font-size: 0.75rem;
        color: #888;
        font-weight: 500;
    }
    .settings-page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a1a1a;
        letter-spacing: -0.4px;
        margin: 0;
    }

    .save-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.6rem 1.25rem;
        border-radius: 8px;
        border: none;
        background: #0067c0;
        color: #fff;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        font-family: 'Outfit', sans-serif;
        transition: all 0.15s;
        box-shadow: 0 2px 8px rgba(0,103,192,0.3);
    }
    .save-btn:hover {
        background: #0052a3;
        box-shadow: 0 4px 12px rgba(0,103,192,0.4);
        transform: translateY(-1px);
    }

    /* ══ SECTION PANELS ════════════════════════════════ */
    .settings-section { display: none; }
    .settings-section.active { display: block; }

    .settings-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e8e8e8;
        margin-bottom: 1rem;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }

    .settings-card-header {
        padding: 1rem 1.25rem 0.875rem;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        align-items: center;
        gap: 0.625rem;
    }
    .settings-card-header-icon {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
    }
    .settings-card-header h3 {
        font-size: 0.875rem;
        font-weight: 600;
        color: #1a1a1a;
        margin: 0;
    }

    /* ── Settings rows ─────────────────────────────── */
    .setting-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.875rem 1.25rem;
        border-bottom: 1px solid #f7f7f7;
        gap: 1.5rem;
        transition: background 0.1s;
    }
    .setting-row:last-child { border-bottom: none; }
    .setting-row:hover { background: #fafafa; }

    .setting-row-label {
        flex: 1;
        min-width: 0;
    }
    .setting-row-label .label-title {
        font-size: 0.875rem;
        font-weight: 500;
        color: #1a1a1a;
        margin-bottom: 0.1rem;
    }
    .setting-row-label .label-desc {
        font-size: 0.75rem;
        color: #888;
    }

    .setting-row-control {
        flex-shrink: 0;
        min-width: 220px;
        max-width: 280px;
    }

    .setting-row-control input[type="text"],
    .setting-row-control input[type="email"],
    .setting-row-control input[type="tel"],
    .setting-row-control input[type="number"],
    .setting-row-control select {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #1a1a1a;
        background: #fafafa;
        outline: none;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .setting-row-control input:focus,
    .setting-row-control select:focus {
        border-color: #0067c0;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(0,103,192,0.1);
    }

    .setting-row-control textarea {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #1a1a1a;
        background: #fafafa;
        outline: none;
        font-family: 'Outfit', sans-serif;
        resize: vertical;
        transition: border-color 0.2s;
        min-height: 80px;
    }
    .setting-row-control textarea:focus {
        border-color: #0067c0;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(0,103,192,0.1);
    }

    /* ── Toggle switch ─────────────────────────────── */
    .toggle-wrap {
        display: flex;
        align-items: center;
        gap: 0.625rem;
    }
    .toggle {
        position: relative;
        width: 44px;
        height: 24px;
        flex-shrink: 0;
    }
    .toggle input { display: none; }
    .toggle-track {
        position: absolute;
        inset: 0;
        background: #ccc;
        border-radius: 999px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .toggle-track::after {
        content: '';
        position: absolute;
        left: 3px;
        top: 3px;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #fff;
        transition: transform 0.2s;
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .toggle input:checked + .toggle-track { background: #0067c0; }
    .toggle input:checked + .toggle-track::after { transform: translateX(20px); }
    .toggle-label { font-size: 0.82rem; color: #555; font-weight: 500; }

    /* ── Color picker ──────────────────────────────── */
    .color-wrap {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .color-swatch {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: 2px solid #e2e8f0;
        cursor: pointer;
        overflow: hidden;
        padding: 0;
    }
    .color-swatch input[type="color"] {
        width: 52px;
        height: 52px;
        border: none;
        padding: 0;
        margin: -8px;
        cursor: pointer;
        background: none;
    }
    .color-hex {
        font-size: 0.8rem;
        color: #555;
        font-family: monospace;
        font-weight: 500;
    }

    /* ── 2-col grid rows ───────────────────────────── */
    .setting-row-3col {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 1rem;
        padding: 0.875rem 1.25rem;
    }
    .setting-col label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: block;
        margin-bottom: 0.35rem;
    }
    .setting-col input,
    .setting-col select {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #1a1a1a;
        background: #fafafa;
        outline: none;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s;
    }
    .setting-col input:focus,
    .setting-col select:focus {
        border-color: #0067c0;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(0,103,192,0.1);
    }

    /* ══ RESPONSIVE ════════════════════════════════════ */
    @media (max-width: 768px) {
        .settings-page { flex-direction: column; height: auto; overflow: auto; }
        .settings-sidebar {
            width: 100%;
            min-width: unset;
            flex-direction: row;
            overflow-x: auto;
            padding: 0.75rem;
            gap: 0.5rem;
            border-right: none;
            border-bottom: 1px solid #e5e5e5;
        }
        .settings-sidebar-title { display: none; }
        .settings-nav-item { flex-direction: column; gap: 0.3rem; font-size: 0.7rem; padding: 0.5rem; min-width: 70px; text-align: center; }
        .settings-nav-item .nav-icon { width: 28px; height: 28px; font-size: 0.75rem; }
        .settings-main { padding: 1rem; }
        .setting-row { flex-direction: column; align-items: flex-start; gap: 0.5rem; }
        .setting-row-control { width: 100%; max-width: 100%; min-width: unset; }
        .setting-row-3col { grid-template-columns: 1fr; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="settings-page">

    <!-- ══ SIDEBAR ══════════════════════════════════════ -->
    <aside class="settings-sidebar">
        <div class="settings-sidebar-title">Settings</div>

        <button class="settings-nav-item active" onclick="showSection('general', this)">
            <span class="nav-icon icon-general"><i class="fas fa-sliders-h"></i></span>
            General
        </button>
        <button class="settings-nav-item" onclick="showSection('tax', this)">
            <span class="nav-icon icon-tax"><i class="fas fa-calculator"></i></span>
            Tax & Pricing
        </button>
        <button class="settings-nav-item" onclick="showSection('business', this)">
            <span class="nav-icon icon-business"><i class="fas fa-building"></i></span>
            Business Info
        </button>
        <button class="settings-nav-item" onclick="showSection('system', this)">
            <span class="nav-icon icon-system"><i class="fas fa-desktop"></i></span>
            System
        </button>
        <button class="settings-nav-item" onclick="showSection('legal', this)">
            <span class="nav-icon icon-legal"><i class="fas fa-file-contract"></i></span>
            Legal
        </button>
    </aside>

    <!-- ══ MAIN ═════════════════════════════════════════ -->
    <main class="settings-main">

        <div class="settings-header">
            <div class="settings-header-left">
                <span class="settings-breadcrumb">Settings &rsaquo; <span id="breadcrumb-label">General</span></span>
                <h1 class="settings-page-title" id="page-title">General Settings</h1>
            </div>
            <button class="save-btn" onclick="saveAllSettings()">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>

        <!-- ── GENERAL ───────────────────────────────── -->
        <div class="settings-section active" id="section-general">
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-general"><i class="fas fa-store"></i></span>
                    <h3>Restaurant Identity</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Restaurant Name</div>
                        <div class="label-desc">Displayed on receipts and the POS header</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="text" name="restaurant_name" maxlength="100" value="<?= $tenant->restaurant_name ?? '' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Business Type</div>
                        <div class="label-desc">Determines default settings for your type</div>
                    </div>
                    <div class="setting-row-control">
                        <select name="business_type">
                            <option value="restaurant" <?= ($settings->business_type ?? '') === 'restaurant' ? 'selected' : '' ?>>Restaurant</option>
                            <option value="cafe"       <?= ($settings->business_type ?? '') === 'cafe'       ? 'selected' : '' ?>>Cafe</option>
                            <option value="fast_food"  <?= ($settings->business_type ?? '') === 'fast_food'  ? 'selected' : '' ?>>Fast Food</option>
                            <option value="bar"        <?= ($settings->business_type ?? '') === 'bar'        ? 'selected' : '' ?>>Bar</option>
                        </select>
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Currency</div>
                        <div class="label-desc">Used for all price displays and receipts</div>
                    </div>
                    <div class="setting-row-control">
                        <select name="currency">
                            <option value="PHP" <?= ($settings->currency ?? '') === 'PHP' ? 'selected' : '' ?>>PHP (₱)</option>
                            <option value="USD" <?= ($settings->currency ?? '') === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                            <option value="EUR" <?= ($settings->currency ?? '') === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                        </select>
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Timezone</div>
                        <div class="label-desc">Affects timestamps on orders and reports</div>
                    </div>
                    <div class="setting-row-control">
                        <select name="timezone">
                            <option value="Asia/Manila"      <?= ($settings->timezone ?? '') === 'Asia/Manila'      ? 'selected' : '' ?>>Asia/Manila</option>
                            <option value="UTC"              <?= ($settings->timezone ?? '') === 'UTC'              ? 'selected' : '' ?>>UTC</option>
                            <option value="America/New_York" <?= ($settings->timezone ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New_York</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── TAX & PRICING ─────────────────────────── -->
        <div class="settings-section" id="section-tax">
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-tax"><i class="fas fa-percent"></i></span>
                    <h3>Tax Rates</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">VAT Rate</div>
                        <div class="label-desc">Value-added tax applied to all orders (%)</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="number" name="vat_rate" step="0.01" value="<?= $settings->vat_rate ?? '12.00' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Service Charge Rate</div>
                        <div class="label-desc">Service charge added to dine-in orders (%)</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="number" name="service_charge_rate" step="0.01" value="<?= $settings->service_charge_rate ?? '10.00' ?>">
                    </div>
                </div>
            </div>

            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-tax"><i class="fas fa-tag"></i></span>
                    <h3>Order Limits</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Minimum Order Amount</div>
                        <div class="label-desc">Orders below this value will be rejected</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="number" name="min_order_amount" step="0.01" value="<?= $settings->min_order_amount ?? '0.00' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Delivery Fee</div>
                        <div class="label-desc">Flat fee charged on delivery orders</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="number" name="delivery_fee" step="0.01" value="<?= $settings->delivery_fee ?? '0.00' ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- ── BUSINESS INFO ─────────────────────────── -->
        <div class="settings-section" id="section-business">
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-business"><i class="fas fa-user-tie"></i></span>
                    <h3>Owner Details</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Owner Name</div>
                        <div class="label-desc">Full name of the business owner</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="text" name="owner_name" maxlength="100" value="<?= $settings->owner_name ?? '' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Owner Email</div>
                        <div class="label-desc">Used for system notifications</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="email" name="owner_email" maxlength="100" value="<?= $settings->owner_email ?? '' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Owner Phone</div>
                        <div class="label-desc">Philippine mobile or landline number</div>
                    </div>
                    <div class="setting-row-control">
                        <input type="tel" name="owner_phone" maxlength="20" value="<?= $settings->owner_phone ?? '' ?>">
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Business Address</div>
                        <div class="label-desc">Printed on official receipts</div>
                    </div>
                    <div class="setting-row-control">
                        <textarea name="business_address" maxlength="100"><?= $settings->business_address ?? '' ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── SYSTEM ─────────────────────────────────── -->
        <div class="settings-section" id="section-system">
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-system"><i class="fas fa-paint-brush"></i></span>
                    <h3>Appearance</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Theme Color</div>
                        <div class="label-desc">Primary accent color used across the POS</div>
                    </div>
                    <div class="setting-row-control">
                        <div class="color-wrap">
                            <label class="color-swatch">
                                <input type="color" name="theme_color"
                                    value="<?= $settings->theme_color ?? '#007bff' ?>"
                                    oninput="document.getElementById('hex-display').textContent = this.value">
                            </label>
                            <span class="color-hex" id="hex-display"><?= $settings->theme_color ?? '#007bff' ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-system"><i class="fas fa-receipt"></i></span>
                    <h3>Receipt Customization</h3>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Receipt Header</div>
                        <div class="label-desc">Text printed at the top of every receipt</div>
                    </div>
                    <div class="setting-row-control">
                        <textarea name="receipt_header" rows="3" placeholder="e.g. Thank you for dining with us!"><?= $settings->receipt_header ?? '' ?></textarea>
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Receipt Footer</div>
                        <div class="label-desc">Text printed at the bottom of every receipt</div>
                    </div>
                    <div class="setting-row-control">
                        <textarea name="receipt_footer" rows="3" placeholder="e.g. Please come back again soon!"><?= $settings->receipt_footer ?? '' ?></textarea>
                    </div>
                </div>

                <div class="setting-row">
                    <div class="setting-row-label">
                        <div class="label-title">Auto Print Receipt</div>
                        <div class="label-desc">Automatically print receipt after each order</div>
                    </div>
                    <div class="setting-row-control">
                        <div class="toggle-wrap">
                            <label class="toggle">
                                <input type="checkbox" name="auto_print_receipt" id="autoPrintReceipt"
                                    <?= ($settings->auto_print_receipt ?? '0') == '1' ? 'checked' : '' ?>>
                                <span class="toggle-track"></span>
                            </label>
                            <span class="toggle-label" id="toggle-label-print">
                                <?= ($settings->auto_print_receipt ?? '0') == '1' ? 'Enabled' : 'Disabled' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── LEGAL ──────────────────────────────────── -->
        <div class="settings-section" id="section-legal">
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="settings-card-header-icon icon-legal"><i class="fas fa-landmark"></i></span>
                    <h3>BIR & Tax Registration</h3>
                </div>

                <div class="setting-row-3col">
                    <div class="setting-col">
                        <label>TIN Number</label>
                        <input type="text" name="tin_number" maxlength="12"
                            placeholder="123-456-789-000"
                            value="<?= $settings->tin_number ?? '' ?>">
                    </div>
                    <div class="setting-col">
                        <label>BIR Permit Number</label>
                        <input type="text" name="bir_permit_number" maxlength="50"
                            value="<?= $settings->bir_permit_number ?? '' ?>">
                    </div>
                    <div class="setting-col">
                        <label>VAT Registered</label>
                        <select name="vat_registered">
                            <option value="1" <?= ($settings->vat_registered ?? '') === '1' ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= ($settings->vat_registered ?? '') === '0' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>


<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    window.SETTINGS_CONFIG = {
        baseUrl:    '<?= base_url() ?>',
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/settings.js') ?>"></script>
<?= $this->endSection() ?>