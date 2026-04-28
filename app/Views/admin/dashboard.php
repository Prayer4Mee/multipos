<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;600&display=swap');
        body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Syne', sans-serif; }

        #app-sidebar {
            transition: width 0.27s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: visible;
        }
        #app-sidebar.collapsed { width: 4rem !important; }
        #app-sidebar.collapsed .sidebar-text,
        #app-sidebar.collapsed .sidebar-label { display: none !important; }
        #app-sidebar.collapsed .nav-link-item {
            justify-content: center !important;
            gap: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0.5rem !important;
            margin-right: 0.5rem !important;
        }
        #app-sidebar.collapsed .sidebar-brand-text { display: none !important; }
        #app-sidebar.collapsed .brand-row { justify-content: center !important; }
        #app-sidebar.collapsed hr {
            margin-left: 0.5rem !important;
            margin-right: 0.5rem !important;
        }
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
        #sidebar-toggle:hover { background: #ef4444; border-color: #ef4444; }
        #sidebar-toggle .toggle-icon {
            font-size: 0.6rem;
            color: #d1d5db;
            transition: transform 0.27s ease;
        }
        #app-sidebar.collapsed #sidebar-toggle .toggle-icon { transform: rotate(180deg); }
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
            #app-sidebar hr { margin-left: 0.5rem !important; margin-right: 0.5rem !important; }
            #sidebar-toggle { display: none !important; }
        }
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
<body class="bg-gray-100 min-h-screen">

    <!-- Navbar -->
    <nav class="bg-gray-900 border-b border-gray-800">
        <div class="px-6 h-12 flex items-center justify-between">
            <a href="<?= site_url('admin/dashboard') ?>" class="flex items-center gap-2 text-white font-display font-bold tracking-tight text-sm">
                <span class="w-6 h-6 rounded-md bg-red-500 flex items-center justify-center text-xs">
                    <i class="fas fa-store"></i>
                </span>
                MultiPOS <span class="text-red-400">Admin</span>
            </a>
            <div class="flex items-center gap-0.5">
                <span class="hidden sm:flex items-center gap-1.5 text-gray-400 text-xs px-3 py-1.5 mr-1">
                    <i class="fas fa-user text-[10px]"></i>
                    <span class="font-medium text-gray-200"><?= $current_user['username'] ?? 'Admin' ?></span>
                </span>
                <?php foreach ([
                    [site_url('admin/tenants'),   'fa-building',     'Tenants'],
                    [site_url('admin/employees'), 'fa-users',        'Employees'],
                    [site_url('/'),               'fa-home',         'Home'],
                    [site_url('auth/logout'),     'fa-sign-out-alt', 'Logout'],
                ] as [$href, $icon, $label]): ?>
                <a href="<?= $href ?>"
                   class="flex items-center gap-1.5 text-gray-400 hover:text-white text-xs px-2.5 py-1.5 rounded-lg hover:bg-gray-800 transition-colors">
                    <i class="fas <?= $icon ?> text-[10px]"></i>
                    <span class="hidden sm:inline"><?= $label ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>

    <div class="flex">

        <!-- SIDEBAR -->
        <div id="app-sidebar"
             class="relative w-56 shrink-0 flex flex-col bg-gray-900"
             style="min-height: calc(100vh - 48px); box-shadow: 4px 0 16px rgba(0,0,0,0.25);">

            <button id="sidebar-toggle" onclick="toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left toggle-icon"></i>
            </button>

            <div class="brand-row flex items-center gap-3 px-4 py-4 border-b border-gray-800">
                <div class="shrink-0 w-8 h-8 rounded-xl bg-red-500 flex items-center justify-center shadow-sm">
                    <i class="fas fa-store text-white text-sm"></i>
                </div>
                <div class="sidebar-brand-text min-w-0">
                    <p class="text-white font-display font-bold text-sm leading-tight truncate">MultiPOS</p>
                    <p class="text-gray-500 text-xs leading-tight truncate">Admin Panel</p>
                </div>
            </div>

            <nav id="sidebar-nav" class="flex flex-col pt-2 pb-4">

                <p class="sidebar-label text-gray-600 text-[10px] font-bold uppercase tracking-widest px-5 mb-1 mt-1">Navigation</p>

                <a href="<?= site_url('admin/dashboard') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-semibold transition-all duration-200 whitespace-nowrap overflow-hidden bg-gray-700 text-white shadow-sm">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs">
                        <i class="fas fa-tachometer-alt w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text">Dashboard</span>
                </a>

                <hr class="my-2 mx-3 border-gray-800">

                <p class="sidebar-label text-gray-600 text-[10px] font-bold uppercase tracking-widest px-5 mb-1 mt-1">Quick Actions</p>

                <a href="<?= site_url('admin/tenants') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-medium transition-all duration-200 whitespace-nowrap overflow-hidden bg-gray-700 text-white hover:bg-gray-600">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs">
                        <i class="fas fa-building w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text font-display font-semibold">Manage Tenants</span>
                </a>

                <a href="<?= site_url('admin/tenants/create') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-medium transition-all duration-200 whitespace-nowrap overflow-hidden bg-emerald-600 text-white hover:bg-emerald-500">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center text-xs">
                        <i class="fas fa-plus w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text font-display font-semibold">Create Tenant</span>
                </a>

                <a href="<?= site_url('admin/users') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-medium transition-all duration-200 whitespace-nowrap overflow-hidden bg-gray-700 text-white hover:bg-gray-600">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs">
                        <i class="fas fa-user-shield w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text font-display font-semibold">Users</span>
                </a>

                <a href="<?= site_url('admin/employees') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-medium transition-all duration-200 whitespace-nowrap overflow-hidden bg-gray-700 text-white hover:bg-gray-600">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs">
                        <i class="fas fa-users w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text font-display font-semibold">Employees</span>
                </a>

                <a href="<?= site_url('admin/settings') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-sm font-medium transition-all duration-200 whitespace-nowrap overflow-hidden bg-red-600 text-white hover:bg-red-500">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center text-xs">
                        <i class="fas fa-cog w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text font-display font-semibold">System Settings</span>
                </a>

                <hr class="my-3 mx-3 border-gray-800">

                <a href="<?= site_url('auth/logout') ?>"
                   class="nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-gray-500 text-sm font-medium transition-all duration-200 hover:bg-red-900/40 hover:text-red-400 whitespace-nowrap overflow-hidden">
                    <span class="shrink-0 w-7 h-7 rounded-lg bg-gray-800 flex items-center justify-center text-xs">
                        <i class="fas fa-sign-out-alt w-4 text-center"></i>
                    </span>
                    <span class="sidebar-text">Logout</span>
                </a>

            </nav>
        </div>

        <!-- Main Content -->
        <main class="flex-1 p-6 min-w-0 overflow-auto">

            <h1 class="font-display font-bold text-2xl text-gray-900 flex items-center gap-2 mb-6">
                <i class="fas fa-tachometer-alt text-gray-500"></i> <?= $page_title ?>
            </h1>

            <!-- Row 1: Tenant Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">

                <a href="<?= site_url('admin/tenants') ?>" class="bg-gray-900 rounded-xl p-5 text-white flex items-center justify-between hover:bg-gray-800 transition-colors">
                    <div>
                        <p class="text-sm font-semibold text-gray-400 mb-2">Total Tenants</p>
                        <p class="font-display font-bold text-3xl"><?= $total_tenants ?? 0 ?></p>
                    </div>
                    <i class="fas fa-building text-3xl text-gray-600"></i>
                </a>

                <a href="<?= site_url('admin/tenants') ?>" class="bg-emerald-500 rounded-xl p-5 text-white flex items-center justify-between hover:bg-emerald-600 transition-colors">
                    <div>
                        <p class="text-sm font-semibold text-emerald-100 mb-2">Active Tenants</p>
                        <p class="font-display font-bold text-3xl"><?= $active_tenants ?? 0 ?></p>
                    </div>
                    <i class="fas fa-check-circle text-3xl text-emerald-300"></i>
                </a>

                <a href="<?= site_url('admin/tenants') ?>" class="bg-amber-400 rounded-xl p-5 flex items-center justify-between hover:bg-amber-500 transition-colors">
                    <div>
                        <p class="text-sm font-semibold text-amber-900/70 mb-2">Suspended</p>
                        <p class="font-display font-bold text-3xl text-amber-900"><?= $suspended_tenants ?? 0 ?></p>
                    </div>
                    <i class="fas fa-pause-circle text-3xl text-amber-900/40"></i>
                </a>

                <div class="bg-red-500 rounded-xl p-5 text-white flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-red-100 mb-2">Total Revenue</p>
                        <p class="font-display font-bold text-2xl truncate">₱<?= number_format($total_revenue ?? 0) ?></p>
                    </div>
                    <i class="fas fa-peso-sign text-3xl text-red-300"></i>
                </div>

            </div>

            <!-- Row 2: Employee Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">

                <a href="<?= site_url('admin/employees') ?>" class="bg-violet-500 rounded-xl p-5 text-white flex items-center justify-between hover:bg-violet-600 transition-colors">
                    <div>
                        <p class="text-sm font-semibold text-violet-100 mb-2">Total Employees</p>
                        <p class="font-display font-bold text-3xl"><?= $employee_stats['total_employees'] ?? 0 ?></p>
                    </div>
                    <i class="fas fa-users text-3xl text-violet-300"></i>
                </a>

                <a href="<?= site_url('admin/employees') ?>" class="bg-sky-500 rounded-xl p-5 text-white flex items-center justify-between hover:bg-sky-600 transition-colors">
                    <div>
                        <p class="text-sm font-semibold text-sky-100 mb-2">Active Employees</p>
                        <p class="font-display font-bold text-3xl"><?= $employee_stats['active_employees'] ?? 0 ?></p>
                    </div>
                    <i class="fas fa-user-check text-3xl text-sky-300"></i>
                </a>

                <!-- Employees by Restaurant -->
                <div class="col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-gray-200 flex items-center justify-center text-gray-500 text-[10px]">
                            <i class="fas fa-users-cog"></i>
                        </span>
                        <h5 class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Employees by Restaurant</h5>
                    </div>
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2">
                        <?php foreach ($employee_stats['employees_by_tenant'] ?? [] as $tenant => $count): ?>
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-gray-100 last:border-0">
                            <span class="bg-gray-900 text-white text-xs font-semibold px-2 py-0.5 rounded-md truncate max-w-[120px]"><?= ucfirst($tenant) ?></span>
                            <span class="text-sm text-gray-500 whitespace-nowrap"><?= $count ?> employees</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('adminSidebarCollapsed', sidebar.classList.contains('collapsed'));
        }
        if (localStorage.getItem('adminSidebarCollapsed') === 'true') {
            document.getElementById('app-sidebar').classList.add('collapsed');
        }
    </script>

</body>
</html>