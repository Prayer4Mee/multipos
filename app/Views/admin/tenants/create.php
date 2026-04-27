<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Create Tenant') ?> — MultiPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }

        .sidebar {
            position: fixed; top: 0; left: 0;
            width: 220px; height: 100vh;
            background: #1e293b;
            display: flex; flex-direction: column;
            z-index: 100;
        }
        .sidebar-brand {
            padding: 20px 18px;
            border-bottom: 1px solid #334155;
            color: white;
            font-size: 16px; font-weight: 700;
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar-brand .icon {
            width: 30px; height: 30px; background: #3b82f6;
            border-radius: 6px; display: flex; align-items: center;
            justify-content: center; font-size: 13px; flex-shrink: 0;
        }
        .sidebar nav { flex: 1; padding: 12px 10px; }
        .sidebar .nav-link {
            color: #94a3b8; font-size: 13.5px; font-weight: 500;
            padding: 9px 12px; border-radius: 6px;
            display: flex; align-items: center; gap: 9px;
            text-decoration: none; margin-bottom: 2px;
        }
        .sidebar .nav-link:hover { background: #334155; color: #e2e8f0; }
        .sidebar .nav-link.active { background: #3b82f6; color: white; }
        .sidebar .nav-link i { width: 15px; text-align: center; font-size: 12px; }
        .sidebar-footer {
            padding: 14px 10px; border-top: 1px solid #334155;
        }
        .user-info {
            display: flex; align-items: center; gap: 9px;
            background: #334155; border-radius: 8px; padding: 8px 10px;
        }
        .user-avatar {
            width: 28px; height: 28px; background: #3b82f6;
            border-radius: 50%; display: flex; align-items: center;
            justify-content: center; font-size: 11px; font-weight: 700;
            color: white; flex-shrink: 0;
        }
        .user-name  { font-size: 12.5px; font-weight: 600; color: #e2e8f0; line-height: 1.2; }
        .user-role  { font-size: 10.5px; color: #64748b; }

        .main { margin-left: 220px; min-height: 100vh; }

        .topbar {
            background: white; border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 50;
        }
        .topbar-title { font-size: 16px; font-weight: 700; color: #1e293b; }
        .breadcrumb-text { font-size: 12px; color: #94a3b8; margin-top: 1px; }
        .breadcrumb-text a { color: #94a3b8; text-decoration: none; }
        .breadcrumb-text a:hover { color: #3b82f6; }

        .content { padding: 24px 28px; }

        /* ── Cards ── */
        .form-section {
            background: white; border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .form-section-header {
            padding: 14px 20px; border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px; font-weight: 600; color: #1e293b;
            display: flex; align-items: center; gap: 8px;
            background: #f8fafc;
        }
        .form-section-header i { color: #3b82f6; font-size: 13px; }
        .form-section-body { padding: 20px; }

        /* ── Form controls ── */
        label {
            font-size: 12.5px; font-weight: 600; color: #374151;
            margin-bottom: 5px; display: block;
        }
        label .req { color: #ef4444; }

        .form-control, .form-select {
            font-size: 13.5px; border: 1px solid #d1d5db;
            border-radius: 7px; padding: 8px 11px;
            color: #1e293b;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,.12);
            outline: none;
        }
        .form-control.is-invalid, .form-select.is-invalid {
            border-color: #ef4444;
        }
        .form-hint { font-size: 11.5px; color: #9ca3af; margin-top: 4px; }
        .err-msg   { font-size: 11.5px; color: #ef4444; margin-top: 4px; }

        /* ── Slug preview ── */
        .slug-preview {
            font-size: 11.5px; color: #3b82f6;
            font-family: monospace; margin-top: 4px;
        }

        /* ── Password ── */
        .pw-wrap { position: relative; }
        .pw-toggle {
            position: absolute; right: 10px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; color: #9ca3af;
            cursor: pointer; padding: 0; font-size: 13px;
        }
        .strength-bar { height: 3px; background: #e5e7eb; border-radius: 2px; margin-top: 6px; overflow: hidden; }
        .strength-fill { height: 100%; border-radius: 2px; transition: width .3s, background .3s; width: 0; }
        .strength-label { font-size: 11px; color: #9ca3af; margin-top: 3px; }
        .match-msg { font-size: 11.5px; margin-top: 4px; }

        /* ── Alert ── */
        .alert-errors {
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 8px; padding: 12px 16px; margin-bottom: 20px;
            font-size: 13px; color: #dc2626;
        }
        .alert-errors ul { margin: 6px 0 0; padding-left: 16px; }

        /* ── Buttons ── */
        .btn-back {
            border: 1px solid #d1d5db; background: white;
            color: #374151; padding: 8px 16px; border-radius: 7px;
            font-size: 13px; font-weight: 500; cursor: pointer;
            text-decoration: none; display: inline-flex;
            align-items: center; gap: 6px;
        }
        .btn-back:hover { background: #f9fafb; color: #1e293b; }

        .btn-submit {
            background: #3b82f6; color: white; border: none;
            padding: 9px 22px; border-radius: 7px; font-size: 13.5px;
            font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; gap: 7px;
            transition: background .15s;
        }
        .btn-submit:hover { background: #2563eb; }
        .btn-submit:disabled { background: #93c5fd; cursor: not-allowed; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="icon"><i class="fas fa-store text-white"></i></div>
        MultiPOS
    </div>
    <nav>
        <a href="<?= base_url('admin/dashboard') ?>" class="nav-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="<?= base_url('admin/tenants') ?>" class="nav-link active">
            <i class="fas fa-building"></i> Tenants
        </a>
        <a href="<?= base_url('admin/employees') ?>" class="nav-link">
            <i class="fas fa-users"></i> Employees
        </a>
        <a href="<?= base_url('admin/settings') ?>" class="nav-link">
            <i class="fas fa-cog"></i> Settings
        </a>
        <a href="<?= base_url('auth/logout') ?>" class="nav-link" style="color:#f87171">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($current_user['username'] ?? 'A', 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= esc($current_user['username'] ?? 'Admin') ?></div>
                <div class="user-role"><?= ucfirst($current_user['role'] ?? 'admin') ?></div>
            </div>
        </div>
    </div>
</aside>

<!-- MAIN -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div>
            <div class="topbar-title">Create New Tenant</div>
            <div class="breadcrumb-text">
                <a href="<?= base_url('admin/dashboard') ?>">Dashboard</a> /
                <a href="<?= base_url('admin/tenants') ?>">Tenants</a> /
                New
            </div>
        </div>
        <a href="<?= base_url('admin/tenants') ?>" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <?php if (!empty($errors)): ?>
            <div class="alert-errors">
                <strong><i class="fas fa-exclamation-circle"></i> Please fix the following:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('admin/tenants/create') ?>" method="POST" id="tenantForm" novalidate>
            <?= csrf_field() ?>

            <div class="row g-4">
                <div class="col-lg-8">

                    <!-- Restaurant Info -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <i class="fas fa-store"></i> Restaurant Information
                        </div>
                        <div class="form-section-body">
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label>Restaurant Name <span class="req">*</span></label>
                                    <input type="text" name="restaurant_name" id="restaurant_name"
                                           class="form-control <?= isset($errors['restaurant_name']) ? 'is-invalid' : '' ?>"
                                           value="<?= esc($old['restaurant_name'] ?? '') ?>"
                                           placeholder="e.g. Jollibee Makati">
                                    <?php if (isset($errors['restaurant_name'])): ?>
                                        <div class="err-msg"><?= esc($errors['restaurant_name']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Slug / Identifier <span class="req">*</span></label>
                                    <input type="text" name="tenant_slug" id="tenant_slug"
                                           class="form-control <?= isset($errors['tenant_slug']) ? 'is-invalid' : '' ?>"
                                           value="<?= esc($old['tenant_slug'] ?? '') ?>"
                                           placeholder="e.g. jollibee-makati">
                                    <div class="slug-preview" id="slugPreview"></div>
                                    <?php if (isset($errors['tenant_slug'])): ?>
                                        <div class="err-msg"><?= esc($errors['tenant_slug']) ?></div>
                                    <?php else: ?>
                                        <div class="form-hint">Lowercase, numbers, hyphens only.</div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Business Type <span class="req">*</span></label>
                                    <select name="business_type" class="form-select <?= isset($errors['business_type']) ? 'is-invalid' : '' ?>">
                                        <option value="">Select…</option>
                                        <?php foreach (['restaurant' => 'Restaurant', 'cafe' => 'Cafe', 'bar' => 'Bar', 'fastfood' => 'Fast Food', 'cloud_kitchen' => 'Cloud Kitchen', 'other' => 'Other'] as $v => $l): ?>
                                            <option value="<?= $v ?>" <?= ($old['business_type'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['business_type'])): ?>
                                        <div class="err-msg"><?= esc($errors['business_type']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Subscription Plan <span class="req">*</span></label>
                                    <select name="subscription_plan" class="form-select <?= isset($errors['subscription_plan']) ? 'is-invalid' : '' ?>">
                                        <?php foreach (['startup' => 'Startup', 'sme' => 'SME', 'enterprise' => 'Enterprise'] as $v => $l): ?>
                                            <option value="<?= $v ?>" <?= ($old['subscription_plan'] ?? 'startup') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['subscription_plan'])): ?>
                                        <div class="err-msg"><?= esc($errors['subscription_plan']) ?></div>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- Owner Info -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <i class="fas fa-user-tie"></i> Owner Information
                        </div>
                        <div class="form-section-body">
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label>Owner Full Name <span class="req">*</span></label>
                                    <input type="text" name="owner_name"
                                           class="form-control <?= isset($errors['owner_name']) ? 'is-invalid' : '' ?>"
                                           value="<?= esc($old['owner_name'] ?? '') ?>"
                                           placeholder="Juan Dela Cruz">
                                    <?php if (isset($errors['owner_name'])): ?>
                                        <div class="err-msg"><?= esc($errors['owner_name']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Owner Email <span class="req">*</span></label>
                                    <input type="email" name="owner_email"
                                           class="form-control <?= isset($errors['owner_email']) ? 'is-invalid' : '' ?>"
                                           value="<?= esc($old['owner_email'] ?? '') ?>"
                                           placeholder="owner@restaurant.com">
                                    <?php if (isset($errors['owner_email'])): ?>
                                        <div class="err-msg"><?= esc($errors['owner_email']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Phone <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="tel" name="owner_phone" class="form-control"
                                           value="<?= esc($old['owner_phone'] ?? '') ?>"
                                           placeholder="+63 9XX XXX XXXX">
                                </div>

                                <div class="col-md-6">
                                    <label>Business Address <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" name="business_address" class="form-control"
                                           value="<?= esc($old['business_address'] ?? '') ?>"
                                           placeholder="Full street address">
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- Login Credentials -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <i class="fas fa-key"></i> Owner Login Credentials
                        </div>
                        <div class="form-section-body">
                            <p style="font-size:12.5px;color:#6b7280;margin-bottom:16px">
                                The owner will use these to log in at
                                <code style="font-size:11.5px;background:#f1f5f9;padding:2px 6px;border-radius:4px;color:#3b82f6">/restaurant/{slug}/dashboard</code>
                            </p>
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label>Username <span class="req">*</span></label>
                                    <input type="text" name="owner_username" id="owner_username"
                                           class="form-control <?= isset($errors['owner_username']) ? 'is-invalid' : '' ?>"
                                           value="<?= esc($old['owner_username'] ?? '') ?>"
                                           placeholder="e.g. jollibee_owner"
                                           autocomplete="off">
                                    <?php if (isset($errors['owner_username'])): ?>
                                        <div class="err-msg"><?= esc($errors['owner_username']) ?></div>
                                    <?php else: ?>
                                        <div class="form-hint">Letters, numbers, hyphens, underscores only.</div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6"></div><!-- spacer -->

                                <div class="col-md-6">
                                    <label>Password <span class="req">*</span></label>
                                    <div class="pw-wrap">
                                        <input type="password" name="owner_password" id="owner_password"
                                               class="form-control <?= isset($errors['owner_password']) ? 'is-invalid' : '' ?>"
                                               placeholder="Min. 8 characters" autocomplete="new-password">
                                        <button type="button" class="pw-toggle" data-target="owner_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                                    <div class="strength-label" id="strengthLabel"></div>
                                    <?php if (isset($errors['owner_password'])): ?>
                                        <div class="err-msg"><?= esc($errors['owner_password']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label>Confirm Password <span class="req">*</span></label>
                                    <div class="pw-wrap">
                                        <input type="password" name="owner_password_confirm" id="owner_password_confirm"
                                               class="form-control <?= isset($errors['owner_password_confirm']) ? 'is-invalid' : '' ?>"
                                               placeholder="Re-enter password" autocomplete="new-password">
                                        <button type="button" class="pw-toggle" data-target="owner_password_confirm">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="match-msg" id="matchMsg"></div>
                                    <?php if (isset($errors['owner_password_confirm'])): ?>
                                        <div class="err-msg"><?= esc($errors['owner_password_confirm']) ?></div>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= base_url('admin/tenants') ?>" class="btn-back">Cancel</a>
                        <button type="submit" class="btn-submit" id="submitBtn">
                            <i class="fas fa-plus-circle"></i> Create Tenant
                        </button>
                    </div>

                </div><!-- /col-8 -->

                <!-- Sidebar info -->
                <div class="col-lg-4">
                    <div class="form-section" style="position:sticky;top:76px">
                        <div class="form-section-header">
                            <i class="fas fa-info-circle"></i> What gets created
                        </div>
                        <div class="form-section-body" style="font-size:13px;color:#6b7280">
                            <ul style="padding-left:18px;margin:0;line-height:1.9">
                                <li>Tenant record in <strong style="color:#1e293b">multiposdb.tenants</strong></li>
                                <li>New restaurant database</li>
                                <li>All tables (orders, menu, staff…)</li>
                                <li>Owner login account</li>
                            </ul>

                            <div style="margin-top:16px;padding-top:14px;border-top:1px solid #f1f5f9">
                                <div style="font-size:11.5px;font-weight:600;color:#374151;margin-bottom:6px">Database</div>
                                <code id="dbPreview" style="font-size:11.5px;background:#f1f5f9;padding:4px 8px;border-radius:5px;color:#3b82f6;display:block;word-break:break-all">
                                    restaurant_{slug}_db
                                </code>
                            </div>

                            <div style="margin-top:12px">
                                <div style="font-size:11.5px;font-weight:600;color:#374151;margin-bottom:6px">Login URL</div>
                                <code id="urlPreview" style="font-size:11.5px;background:#f1f5f9;padding:4px 8px;border-radius:5px;color:#3b82f6;display:block;word-break:break-all">
                                    /restaurant/{slug}/dashboard
                                </code>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const nameEl    = document.getElementById('restaurant_name');
    const slugEl    = document.getElementById('tenant_slug');
    const slugPrev  = document.getElementById('slugPreview');
    const dbPrev    = document.getElementById('dbPreview');
    const urlPrev   = document.getElementById('urlPreview');
    const userEl    = document.getElementById('owner_username');
    let slugEdited  = false;

    function updatePreviews(slug) {
        const db  = 'restaurant_' + slug.replace(/-/g, '_') + '_db';
        const url = '/restaurant/' + slug + '/dashboard';
        slugPrev.textContent = slug ? '→ ' + url : '';
        dbPrev.textContent   = slug ? db  : 'restaurant_{slug}_db';
        urlPrev.textContent  = slug ? url : '/restaurant/{slug}/dashboard';
    }

    nameEl.addEventListener('input', function () {
        if (slugEdited) return;
        const s = this.value.toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim().replace(/\s+/g, '-').substring(0, 50);
        slugEl.value = s;
        updatePreviews(s);
        if (!userEl.value) userEl.value = s.replace(/-/g, '_') + '_owner';
    });

    slugEl.addEventListener('input', function () {
        slugEdited = true;
        updatePreviews(this.value);
        if (!userEl.value) userEl.value = this.value.replace(/-/g, '_') + '_owner';
    });

    if (slugEl.value) updatePreviews(slugEl.value);

    // Password strength
    const passEl  = document.getElementById('owner_password');
    const fillEl  = document.getElementById('strengthFill');
    const lblEl   = document.getElementById('strengthLabel');
    const confEl  = document.getElementById('owner_password_confirm');
    const matchEl = document.getElementById('matchMsg');

    passEl.addEventListener('input', function () {
        const p = this.value; let s = 0;
        if (p.length >= 8)  s++;
        if (p.length >= 12) s++;
        if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
        if (/[0-9]/.test(p)) s++;
        if (/[^A-Za-z0-9]/.test(p)) s++;
        const lvl = [
            {w:0,   c:'',        t:''},
            {w:20,  c:'#ef4444', t:'Very weak'},
            {w:40,  c:'#f97316', t:'Weak'},
            {w:60,  c:'#eab308', t:'Fair'},
            {w:80,  c:'#22c55e', t:'Strong'},
            {w:100, c:'#10b981', t:'Very strong'},
        ][Math.min(s, 5)];
        fillEl.style.width      = lvl.w + '%';
        fillEl.style.background = lvl.c;
        lblEl.textContent       = lvl.t;
        lblEl.style.color       = lvl.c;
        checkMatch();
    });

    confEl.addEventListener('input', checkMatch);

    function checkMatch() {
        if (!confEl.value) { matchEl.textContent = ''; return; }
        if (passEl.value === confEl.value) {
            matchEl.innerHTML = '<span style="color:#22c55e"><i class="fas fa-check-circle"></i> Passwords match</span>';
        } else {
            matchEl.innerHTML = '<span style="color:#ef4444"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
        }
    }

    // Toggle password visibility
    document.querySelectorAll('.pw-toggle').forEach(btn => {
        btn.addEventListener('click', function () {
            const inp  = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            inp.type   = inp.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    });

    // Prevent double submit
    document.getElementById('tenantForm').addEventListener('submit', function () {
        const btn = document.getElementById('submitBtn');
        btn.disabled  = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating…';
    });
})();
</script>
</body>
</html>