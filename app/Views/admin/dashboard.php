<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;600&display=swap');
        body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Syne', sans-serif; }

        /* ── Sidebar transition ─────────────────────────────── */
        #app-sidebar {
            transition: width 0.27s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: visible;
        }

        /* ── Collapsed state ────────────────────────────────── */
        #app-sidebar.collapsed { width: 4rem !important; }

        /* Hide text + labels when collapsed */
        #app-sidebar.collapsed .sidebar-text,
        #app-sidebar.collapsed .sidebar-label { display: none !important; }

        /* Center icons when collapsed */
        #app-sidebar.collapsed .nav-link-item {
            justify-content: center !important;
            gap: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0.5rem !important;
            margin-right: 0.5rem !important;
        }

        /* Keep brand row centered when collapsed */
        #app-sidebar.collapsed .sidebar-brand-text { display: none !important; }
        #app-sidebar.collapsed .brand-row { justify-content: center !important; }

        /* Tighten dividers */
        #app-sidebar.collapsed hr {
            margin-left: 0.5rem !important;
            margin-right: 0.5rem !important;
        }

        /* ── Toggle button ──────────────────────────────────── */
        #sidebar-toggle {
            position: absolute;
            top: 4.2rem;
            right: -0.875rem;
            z-index: 50;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 9999px;
            background: #1f2937;
            border: 2px solid #374151;
            box-shadow: 0 3px 12px rgba(0,0,0,0.30);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s;
        }
        #sidebar-toggle:hover {
            background: #ef4444;
            border-color: #ef4444;
        }
        #sidebar-toggle .toggle-icon {
            font-size: 0.6rem;
            color: #d1d5db;
            transition: transform 0.27s ease;
        }
        #app-sidebar.collapsed #sidebar-toggle .toggle-icon {
            transform: rotate(180deg);
        }

        /* ── Auto-collapse on small screens ────────────────── */
        @media (max-width: 768px) {
            #app-sidebar { width: 4rem !important; }
            #app-sidebar .sidebar-text,
            #app-sidebar .sidebar-label,
            #app-sidebar .sidebar-brand-text { display: none !important; }
            #app-sidebar .nav-link-item {
                justify-content: center !important;
                gap: 0 !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
                margin-left: 0.5rem !important;
                margin-right: 0.5rem !important;
            }
            #app-sidebar .brand-row { justify-content: center !important; }
            #app-sidebar hr {
                margin-left: 0.5rem !important;
                margin-right: 0.5rem !important;
            }
            /* Hide toggle button on mobile — sidebar is always icon-only */
            #sidebar-toggle { display: none !important; }
        }

        /* ── Scrollable nav area ────────────────────────────── */
        #sidebar-nav {
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1;
            scrollbar-width: thin;
            scrollbar-color: #374151 transparent;
        }
        #sidebar-nav::-webkit-scrollbar { width: 4px; }
        #sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        #sidebar-nav::-webkit-scrollbar-thumb { background: #374151; border-radius: 9999px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/admin">
                <i class="fas fa-store"></i> MultiPOS Admin
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?= $current_user['username'] ?? 'Admin' ?>
                </span>
                <a class="nav-link" href="/admin/tenants">
                    <i class="fas fa-building"></i> Tenants
                </a>
                <a class="nav-link" href="/admin/employees">
                    <i class="fas fa-users"></i> Employees
                </a>
                <a class="nav-link" href="/">
                    <i class="fas fa-home"></i> Home
                </a>
                <a class="nav-link" href="/auth/logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="h3 mb-4">
                    <i class="fas fa-tachometer-alt"></i> <?= $page_title ?>
                </h1>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Total Tenants</h4>
                                <h2 class="mb-0"><?= $total_tenants ?? 0 ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-building fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Active Tenants</h4>
                                <h2 class="mb-0"><?= $active_tenants ?? 0 ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                    <i class="fas fa-building text-3xl text-gray-600"></i>
                </div>

            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Suspended</h4>
                                <h2 class="mb-0"><?= $suspended_tenants ?? 0 ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-pause-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                    <i class="fas fa-check-circle text-3xl text-emerald-300"></i>
                </div>

            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Total Revenue</h4>
                                <h2 class="mb-0">₱<?= number_format($total_revenue ?? 0) ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-dollar-sign fa-2x"></i>
                            </div>
                        </div>
                    </div>
                    <i class="fas fa-pause-circle text-3xl text-amber-900/40"></i>
                </div>

        <!-- Employee Statistics -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Total Employees</h4>
                                <h2 class="mb-0"><?= $employee_stats['total_employees'] ?? 0 ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                        </div>
                    </div>
                    <i class="fas fa-peso-sign text-3xl text-red-300"></i>
                </div>

            </div>

            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title">Active Employees</h4>
                                <h2 class="mb-0"><?= $employee_stats['active_employees'] ?? 0 ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-check fa-2x"></i>
                            </div>
                        </div>
                    </div>
                    <i class="fas fa-users text-3xl text-violet-300"></i>
                </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users-cog"></i> Employees by Restaurant
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($employee_stats['employees_by_tenant'] ?? [] as $tenant => $count): ?>
                            <div class="col-6 mb-2">
                                <span class="badge bg-primary me-2"><?= ucfirst($tenant) ?></span>
                                <span class="text-muted"><?= $count ?> employees</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <a href="/admin/tenants" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-building"></i><br>
                                    Manage Tenants
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="/admin/tenant/create" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-plus"></i><br>
                                    Create New Tenant
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="/admin/settings" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-cog"></i><br>
                                    System Settings
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('adminSidebarCollapsed', sidebar.classList.contains('collapsed'));
        }

        // Restore saved state on page load
        if (localStorage.getItem('adminSidebarCollapsed') === 'true') {
            document.getElementById('app-sidebar').classList.add('collapsed');
        }
    </script>

</body>
</html>