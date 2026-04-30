<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<style>
    .stat-card, .section-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.09), 0 2px 4px rgba(0,0,0,0.05);
        border-color: #d1d5db;
    }
    .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        color: white;
        flex-shrink: 0;
    }
    .section-title {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #9ca3af;
    }
    .status-box {
        border: 1px solid;
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }
    .status-box-amber  { background: #fffbeb; border-color: #fde68a; }
    .status-box-blue   { background: #eff6ff; border-color: #bfdbfe; }
    .status-box-green  { background: #f0fdf4; border-color: #bbf7d0; }
    .status-box-violet { background: #f5f3ff; border-color: #ddd6fe; }
    tr.order-row { border-left: 3px solid transparent; }
    tr.order-row:hover { background: #f9fafb; }
    tr.status-pending   { border-left-color: #f59e0b; }
    tr.status-preparing { border-left-color: #3b82f6; }
    tr.status-ready     { border-left-color: #10b981; }
    tr.status-served    { border-left-color: #6366f1; }
    tr.status-completed { border-left-color: #8b5cf6; }
    tr.status-cancelled { border-left-color: #ef4444; }
    tr.status-created   { border-left-color: #d1d5db; }
    .quick-btn {
        border-radius: 10px;
        border: 1px solid rgba(0,0,0,0.08);
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        transition: all 0.15s ease;
    }
    .quick-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.14);
        text-decoration: none;
    }
    .quick-btn:active {
        transform: translateY(1px);
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .role-pill {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 999px;
        font-size: 0.72rem;
        padding: 3px 10px;
        color: #4b5563;
    }
    /* Ensure table columns don't force overflow on mid screens */
    .orders-table th, .orders-table td {
        white-space: nowrap;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Removed max-w-screen-xl so content fills the entire available area next to the sidebar -->
<div class="w-full" style="font-family: 'Segoe UI', system-ui, sans-serif;">

    <!-- Header -->
    <div class="flex justify-between items-start gap-3 mb-4">
        <div>
            <h1 class="text-xl font-bold text-gray-800 mb-0"><?= $page_title ?></h1>
            <p class="text-xs text-gray-400 mt-0.5">
                <i class="fas fa-circle text-green-400 text-xs mr-1"></i><?= date('M d, Y - h:i A') ?>
            </p>
        </div>
        <div class="dropdown shrink-0">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-user-circle me-1"></i> <?= $current_user->name ?? 'User' ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#"><i class="fas fa-user-cog me-2 text-gray-400"></i> Profile</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2 text-gray-400"></i> Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="/auth/logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Stats Cards — 2 cols on mobile, 4 cols from sm up -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <?php
        $stats = [
            ['label' => "Today's Sales",  'value' => '₱' . number_format($order_stats['today_revenue'] ?? 0, 2), 'icon' => 'fa-dollar-sign', 'color' => 'bg-blue-500'],
            ['label' => 'Orders Today',   'value' => $order_stats['orders_today'] ?? 0,                          'icon' => 'fa-receipt',      'color' => 'bg-emerald-500'],
            ['label' => 'Pending Orders', 'value' => $order_stats['pending_orders'] ?? 0,                        'icon' => 'fa-clock',        'color' => 'bg-amber-400'],
            ['label' => 'Active Tables',  'value' => $active_tables ?? 0,                                        'icon' => 'fa-table',        'color' => 'bg-violet-500'],
        ];
        ?>
        <?php foreach ($stats as $s): ?>
        <div class="stat-card p-4 flex items-center gap-3">
            <div class="stat-icon <?= $s['color'] ?>">
                <i class="fas <?= $s['icon'] ?>"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-400 font-medium truncate"><?= $s['label'] ?></p>
                <p class="text-lg font-bold text-gray-800 leading-tight"><?= $s['value'] ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Order Status — 2 cols on mobile, 4 cols from sm up -->
    <div class="section-card p-4 mb-4">
        <div class="flex justify-between items-center mb-3">
            <span class="section-title"><i class="fas fa-shopping-cart mr-1"></i> Order Status</span>
            <a href="<?= base_url("restaurant/{$tenant->tenant_slug}/orders") ?>"
               class="text-xs font-semibold text-white bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-lg transition-colors no-underline">
                <i class="fas fa-eye mr-1"></i> View All Orders
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="status-box status-box-amber">
                <p class="text-2xl font-bold text-amber-500"><?= $order_stats['pending_orders'] ?? 0 ?></p>
                <p class="text-xs text-gray-400 mt-1">Pending Orders</p>
            </div>
            <div class="status-box status-box-blue">
                <p class="text-2xl font-bold text-blue-500"><?= $order_stats['preparing_orders'] ?? 0 ?></p>
                <p class="text-xs text-gray-400 mt-1">Preparing</p>
            </div>
            <div class="status-box status-box-green">
                <p class="text-2xl font-bold text-emerald-500"><?= $order_stats['completed_orders'] ?? 0 ?></p>
                <p class="text-xs text-gray-400 mt-1">Completed Today</p>
            </div>
            <div class="status-box status-box-violet">
                <p class="text-2xl font-bold text-violet-600">₱<?= number_format($order_stats['today_revenue'] ?? 0, 2) ?></p>
                <p class="text-xs text-gray-400 mt-1">Today's Revenue</p>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="section-card mb-4">
        <div class="px-5 py-3 border-b border-gray-100">
            <span class="section-title"><i class="fas fa-clock mr-1"></i> Recent Orders</span>
        </div>
        <?php if (!empty($recent_orders)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm orders-table">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-100 text-xs uppercase tracking-wide">
                        <th class="text-left px-5 py-3 font-semibold">Order #</th>
                        <th class="text-left px-3 py-3 font-semibold hidden sm:table-cell">Table</th>
                        <th class="text-left px-3 py-3 font-semibold hidden md:table-cell">Customer</th>
                        <th class="text-left px-3 py-3 font-semibold hidden sm:table-cell">Items</th>
                        <th class="text-left px-3 py-3 font-semibold">Total</th>
                        <th class="text-left px-3 py-3 font-semibold">Status</th>
                        <th class="text-left px-3 py-3 font-semibold hidden md:table-cell">Time</th>
                        <th class="text-left px-3 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order):
                        $badge = [
                            'pending'   => 'bg-amber-100 text-amber-700',
                            'preparing' => 'bg-blue-100 text-blue-700',
                            'ready'     => 'bg-emerald-100 text-emerald-700',
                            'served'    => 'bg-indigo-100 text-indigo-700',
                            'completed' => 'bg-purple-100 text-purple-700',
                            'cancelled' => 'bg-red-100 text-red-700',
                            'created'   => 'bg-gray-100 text-gray-500',
                        ][$order->status] ?? 'bg-gray-100 text-gray-500';
                    ?>
                    <tr class="order-row status-<?= $order->status ?> border-b border-gray-50">
                        <td class="px-5 py-3 font-semibold text-gray-700">#<?= $order->order_number ?></td>
                        <td class="px-3 py-3 text-gray-500 hidden sm:table-cell">Table <?= $order->table_number ?></td>
                        <td class="px-3 py-3 text-gray-600 hidden md:table-cell"><?= $order->customer_name ?: 'Walk-in' ?></td>
                        <td class="px-3 py-3 text-gray-500 hidden sm:table-cell"><?= $order->item_count ?> items</td>
                        <td class="px-3 py-3 font-semibold text-gray-700">₱<?= number_format($order->total_amount, 2) ?></td>
                        <td class="px-3 py-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $badge ?>">
                                <?= ucfirst($order->status) ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-gray-400 hidden md:table-cell"><?= date('H:i', strtotime($order->created_at)) ?></td>
                        <td class="px-3 py-3">
                            <a href="<?= base_url("restaurant/{$tenant->tenant_slug}/orders?order_id=" . $order->id) ?>"
                               class="text-blue-400 hover:text-blue-600 transition-colors">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p class="text-center text-gray-400 py-5 text-sm">No recent orders</p>
        <?php endif; ?>
    </div>

    <!-- Bottom Row — 1 col mobile, 2 col sm, 3 col md -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">

        <!-- Employee Info — spans 2 cols on sm, back to 1 on md -->
        <div class="section-card p-4 sm:col-span-2 md:col-span-1">
            <p class="section-title mb-3"><i class="fas fa-users-cog mr-1"></i> Employee Information</p>
            <div class="flex gap-6 mb-3">
                <div>
                    <p class="text-2xl font-bold text-blue-500"><?= $employee_stats['total_employees'] ?? 0 ?></p>
                    <p class="text-xs text-gray-400">Total</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-emerald-500"><?= $employee_stats['active_employees'] ?? 0 ?></p>
                    <p class="text-xs text-gray-400">Active</p>
                </div>
            </div>
            <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide mb-2">By Role</p>
            <div class="flex flex-wrap gap-1.5">
                <?php foreach ($employee_stats['employees_by_role'] as $role => $count): ?>
                <span class="role-pill"><?= ucfirst($role) ?> <strong><?= $count ?></strong></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-card p-4">
            <p class="section-title mb-3"><i class="fas fa-bolt mr-1"></i> Quick Actions</p>
            <div class="grid grid-cols-2 gap-2">
                <a href="<?= base_url('restaurant/' . $tenant->tenant_slug . '/new-order') ?>"
                   class="quick-btn bg-red-500 hover:bg-red-600 text-white py-2.5 flex flex-col items-center gap-1 no-underline">
                    <i class="fas fa-cash-register text-sm"></i>
                    <span class="text-xs font-semibold">New Order</span>
                </a>
                <a href="<?= base_url('restaurant/' . $tenant->tenant_slug . '/menu') ?>"
                   class="quick-btn bg-emerald-500 hover:bg-emerald-600 text-white py-2.5 flex flex-col items-center gap-1 no-underline">
                    <i class="fas fa-plus text-sm"></i>
                    <span class="text-xs font-semibold">Add Item</span>
                </a>
                <a href="<?= base_url('restaurant/' . $tenant->tenant_slug . '/tables') ?>"
                   class="quick-btn bg-cyan-500 hover:bg-cyan-600 text-white py-2.5 flex flex-col items-center gap-1 no-underline">
                    <i class="fas fa-table text-sm"></i>
                    <span class="text-xs font-semibold">Table View</span>
                </a>
                <a href="<?= base_url('restaurant/' . $tenant->tenant_slug . '/reports') ?>"
                   class="quick-btn bg-amber-400 hover:bg-amber-500 text-white py-2.5 flex flex-col items-center gap-1 no-underline">
                    <i class="fas fa-print text-sm"></i>
                    <span class="text-xs font-semibold">Print Report</span>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="section-card p-4">
            <p class="section-title mb-3"><i class="fas fa-chart-line mr-1"></i> Recent Activity</p>
            <div class="flex flex-col items-center justify-center py-5 text-gray-300">
                <i class="fas fa-inbox text-2xl mb-2"></i>
                <p class="text-xs">No recent activity</p>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>