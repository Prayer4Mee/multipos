<?php
// ============================================================================
// Sidebar Component
// app/Views/components/sidebar.php
// ============================================================================
log_message('debug', 'Sidebar loaded. kitchen_orders_count = ' . ($kitchen_orders_count ?? 'NOT SET'));

// Base nav link classes
$navBase = 'nav-link-item flex items-center gap-3 px-3 py-2.5 mx-2 my-0.5 rounded-xl text-slate-600 text-sm font-medium transition-all duration-200 hover:bg-slate-100 hover:text-slate-900 whitespace-nowrap overflow-hidden';
// This navBase is very sensitive, depending on the specifics, the reponsiveness could change
$activeAdd = '!bg-yellow-400 !text-slate-900 shadow-sm font-semibold';
?>

<style>
    /* ── Sidebar transition ─────────────────────────────── */
    #app-sidebar {
        transition: width 0.27s cubic-bezier(0.4, 0, 0.2, 1);
        /* The duration of transition, change the number after width 
        Depending on timer like 0.15s for faster and snappy transition
        or 0.5 for slow and smooth transition*/
        overflow: visible; 
        /* The arrow */
    }

    /* ── Collapsed state ────────────────────────────────── */
    #app-sidebar.collapsed { width: 4rem !important; }
    /* Size of the sidebar in collapsed form */

    /* Hide text + labels + badges when collapsed */
    #app-sidebar.collapsed .sidebar-text,
    #app-sidebar.collapsed .sidebar-label,
    #app-sidebar.collapsed .sidebar-badge { display: none !important; }

    /* Center icons when collapsed */
    #app-sidebar.collapsed .nav-link-item {
        justify-content: center !important;
        gap: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-left: 0.5rem !important;
        margin-right: 0.5rem !important;
    }

    /* Prevent active highlight from sliding when collapsed */
    #app-sidebar.collapsed .nav-link-item { transform: none !important; }

    /* Keep the brand logo centered when collapsed */
    #app-sidebar.collapsed .sidebar-brand-text { display: none !important; }
    #app-sidebar.collapsed .brand-row { justify-content: center !important; }

    /* Tighten dividers */
    #app-sidebar.collapsed hr {
        margin-left: 0.5rem !important;
        margin-right: 0.5rem !important;
    }

    /* Hide section labels */
    #app-sidebar.collapsed .sidebar-label { display: none !important; }

    /* ── Toggle button ──────────────────────────────────── */
    #sidebar-toggle {
        position: absolute;
        top: 4.2rem;
        right: -0.875rem;       /* half the button width, straddles the edge */
        z-index: 50;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 9999px;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        box-shadow: 0 3px 12px rgba(0,0,0,0.10);
        /* The box shadow of the arrow container */
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.2s, box-shadow 0.2s;
    }
    #sidebar-toggle:hover {
        background: #fef9c3;
        box-shadow: 0 1px 10px rgba(0,0,0,0.14);
    }
    #sidebar-toggle .toggle-icon {
        font-size: 0.6rem;
        color: #a24b4b; 
        /* Color of the arrow */
        transition: transform 0.27s ease;
        /* Duration of the arrow icon, don't forget to sync this too */
    }
    #app-sidebar.collapsed #sidebar-toggle .toggle-icon {
        transform: rotate(180deg); 
        /* Rotation of arrow transforming */
    }

    /* ── Scrollable nav area ────────────────────────────── */
    #sidebar-nav {
        overflow-y: auto;
        overflow-x: hidden;
        flex: 1;
        scrollbar-width: thin;
        scrollbar-color: #e2e8f0 transparent;
    }
    #sidebar-nav::-webkit-scrollbar { width: 4px; }
    #sidebar-nav::-webkit-scrollbar-track { background: transparent; }
    #sidebar-nav::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 9999px; }

    /* ── Active icon accent color ───────────────────────── */
    .nav-link-item.<?= str_replace(' ', '.', trim($activeAdd)) ?> i { color: #92400e; }
</style>

<!-- ═══════════════════════════════════════════════════════
     SIDEBAR WRAPPER
     ═══════════════════════════════════════════════════════ -->
<div id="app-sidebar"
    class="relative w-56 shrink-0 flex flex-col"
    style="min-height: 100vh; background: #ffffff; box-shadow: 4px 0 16px rgba(0,0,0,0.08);">
    <!-- The sidebar, the right part is the shadow that make it look embossed -->

    <!-- ── Floating toggle button (straddles sidebar edge) ── -->
    <button id="sidebar-toggle" onclick="toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar">
        <i class="fas fa-chevron-left toggle-icon"></i>
    </button>

    <!-- ── Brand / Logo ──────────────────────────────────── -->
    <div class="brand-row flex items-center gap-3 px-4 py-4 border-b border-slate-100">
        <!-- Logo circle -->
        <div class="shrink-0 w-8 h-8 rounded-xl bg-yellow-400 flex items-center justify-center shadow-sm">
            <i class="fas fa-store text-yellow-900 text-sm"></i>
        </div>
        <div class="sidebar-brand-text min-w-0">
            <p class="text-slate-900 font-bold text-sm leading-tight truncate">
                <?= $tenant->restaurant_name ?? 'Restaurant' ?>
            </p>
            <p class="text-slate-400 text-xs leading-tight truncate">TouchPoint POS</p>
        </div>
    </div>

    <!-- ── User role chip ─────────────────────────────────── -->
    <div class="sidebar-badge px-4 py-2.5 border-b border-slate-100">
        <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-600 text-xs font-semibold px-2.5 py-1 rounded-full">
            <i class="fas fa-user-tag text-slate-400 text-[10px]"></i>
            <span class="sidebar-text"><?= ucfirst($current_user->role ?? 'staff') ?></span>
        </span>
    </div>

    <!-- ── Navigation (scrollable) ───────────────────────── -->
    <nav id="sidebar-nav" class="flex flex-col pt-2 pb-4">

        <!-- Dashboard -->
        <a class="<?= $navBase ?> <?= (uri_string() == "restaurant/{$tenant->tenant_slug}/dashboard") ? $activeAdd : '' ?>"
           href="<?= base_url("restaurant/{$tenant->tenant_slug}/dashboard") ?>"
           title="Dashboard">
            <i class="fas fa-tachometer-alt w-4 text-center shrink-0 text-slate-400"></i>
            <span class="sidebar-text">Dashboard</span>
        </a>

        <?php if (in_array($current_user->role ?? 'staff', ['cashier', 'manager', 'owner', 'staff'])): ?>
            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/pos") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/pos") ?>"
               title="POS System">
                <i class="fas fa-cash-register w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">POS System</span>
            </a>
        <?php endif; ?>

        <?php if (in_array($current_user->role ?? 'staff', ['kitchen_staff', 'manager', 'owner'])): ?>
            <a class="<?= $navBase ?> <?= (uri_string() == "restaurant/{$tenant->tenant_slug}/kitchen") ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/kitchen") ?>"
               title="Kitchen Display">
                <i class="fas fa-utensils w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text flex-1">Kitchen Display</span>
                <?php if (($kitchen_orders_count ?? 0) > 0): ?>
                    <span class="sidebar-badge ml-auto bg-yellow-400 text-yellow-900 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0">
                        <?= $kitchen_orders_count ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <?php if (in_array($current_user->role ?? 'staff', ['waiter', 'manager', 'owner', 'staff'])): ?>
            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/tables") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/tables") ?>"
               title="Tables">
                <i class="fas fa-chair w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Tables</span>
            </a>
        <?php endif; ?>

        <?php if (in_array($current_user->role ?? 'staff', ['manager', 'owner', 'accountant'])): ?>
            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/reports") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/reports") ?>"
               title="Reports">
                <i class="fas fa-chart-line w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Reports</span>
            </a>
        <?php endif; ?>

        <!-- ── Management Section ────────────────────────── -->
        <?php if (in_array($current_user->role ?? 'staff', ['manager', 'owner'])): ?>
            <hr class="my-2 mx-3 border-slate-100">
            <p class="sidebar-label text-slate-400 text-[10px] font-bold uppercase tracking-widest px-5 mb-1">Management</p>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/staff") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/staff") ?>"
               title="Staff Management">
                <i class="fas fa-users w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text flex-1">Staff Management</span>
                <span class="sidebar-badge ml-auto bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0">3</span>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/menu") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/menu") ?>"
               title="Menu Management">
                <i class="fas fa-book-open w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Menu Management</span>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/inventory") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/inventory") ?>"
               title="Inventory">
                <i class="fas fa-boxes w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text flex-1">Inventory</span>
                <?php if (($low_stock_count ?? 0) > 0): ?>
                    <span class="sidebar-badge ml-auto bg-red-100 text-red-600 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0">
                        <?= $low_stock_count ?>
                    </span>
                <?php endif; ?>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/settings") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/settings") ?>"
               title="Settings">
                <i class="fas fa-cog w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Settings</span>
            </a>
        <?php endif; ?>

        <!-- ── Cashier Specific ──────────────────────────── -->
        <?php if (($current_user->role ?? 'staff') === 'cashier'): ?>
            <hr class="my-2 mx-3 border-slate-100">
            <p class="sidebar-label text-slate-400 text-[10px] font-bold uppercase tracking-widest px-5 mb-1">Cashier Tools</p>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/transactions") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/transactions") ?>"
               title="Transactions">
                <i class="fas fa-receipt w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Transactions</span>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/customers") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/customers") ?>"
               title="Customers">
                <i class="fas fa-users w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Customers</span>
            </a>
        <?php endif; ?>

        <!-- ── Kitchen Staff Specific ────────────────────── -->
        <?php if (($current_user->role ?? 'staff') === 'kitchen_staff'): ?>
            <hr class="my-2 mx-3 border-slate-100">
            <p class="sidebar-label text-slate-400 text-[10px] font-bold uppercase tracking-widest px-5 mb-1">Kitchen Tools</p>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/kitchen/orders") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/kitchen/orders") ?>"
               title="Order Management">
                <i class="fas fa-clipboard-list w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Order Management</span>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/kitchen/inventory") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/kitchen/inventory") ?>"
               title="Kitchen Inventory">
                <i class="fas fa-warehouse w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Kitchen Inventory</span>
            </a>
        <?php endif; ?>

        <!-- ── Waiter Specific ───────────────────────────── -->
        <?php if (($current_user->role ?? 'staff') === 'waiter'): ?>
            <hr class="my-2 mx-3 border-slate-100">
            <p class="sidebar-label text-slate-400 text-[10px] font-bold uppercase tracking-widest px-5 mb-1">Service Tools</p>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/orders") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/orders") ?>"
               title="Take Orders">
                <i class="fas fa-clipboard-check w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Take Orders</span>
            </a>

            <a class="<?= $navBase ?> <?= (strpos(uri_string(), "restaurant/{$tenant->tenant_slug}/reservations") !== false) ? $activeAdd : '' ?>"
               href="<?= base_url("restaurant/{$tenant->tenant_slug}/reservations") ?>"
               title="Reservations">
                <i class="fas fa-calendar-alt w-4 text-center shrink-0 text-slate-400"></i>
                <span class="sidebar-text">Reservations</span>
            </a>
        <?php endif; ?>

        <!-- ── Footer links ──────────────────────────────── -->
        <hr class="my-2 mx-3 border-slate-100">

        <a class="<?= $navBase ?>"
           href="<?= base_url("restaurant/{$tenant->tenant_slug}/profile") ?>"
           title="Profile">
            <i class="fas fa-user-circle w-4 text-center shrink-0 text-slate-400"></i>
            <span class="sidebar-text">Profile</span>
        </a>

        <a class="<?= $navBase ?>"
           href="<?= base_url("restaurant/{$tenant->tenant_slug}/help") ?>"
           title="Help">
            <i class="fas fa-question-circle w-4 text-center shrink-0 text-slate-400"></i>
            <span class="sidebar-text">Help</span>
            <!-- Hindi naman gumagana itong Help. Tayo pa yata gagawa ng Help na yan ahahahaha -->
        </a>

        <a class="<?= $navBase ?> hover:!bg-red-50 hover:!text-red-600"
           href="<?= base_url('auth/logout') ?>"
           title="Logout">
            <i class="fas fa-sign-out-alt w-4 text-center shrink-0 text-slate-400"></i>
            <span class="sidebar-text">Logout</span>
        </a>

    </nav>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    }

    // Restore last saved state on every page load
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        document.getElementById('app-sidebar').classList.add('collapsed');
    }
</script>