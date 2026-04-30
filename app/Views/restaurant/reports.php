<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="reports-container">

    <!-- ── Page Header ───────────────────────────────────────── -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="flex items-center gap-2 text-xl font-bold text-slate-800">
            <i class="fas fa-chart-line text-slate-500"></i> Reports & Analytics
        </h1>
        <div class="flex flex-wrap items-center gap-2">
            <button onclick="refreshReports()"
                    class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-slate-600 border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                <i class="fas fa-sync-alt text-xs"></i>
                <span class="hidden sm:inline">Refresh</span>
            </button>
            <button onclick="exportReport()"
                    class="flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-emerald-500 rounded-lg hover:bg-emerald-600 transition-colors shadow-sm">
                <i class="fas fa-download text-xs"></i>
                <span class="hidden sm:inline">Export</span>
            </button>
        </div>
    </div>

    <!-- ── Date Filter ────────────────────────────────────────── -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm px-4 py-3 mb-3">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[140px]">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Date Range</label>
                <select class="form-select text-sm" id="dateRange" onchange="handleDateRangeChange()">
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="week">This Week</option>
                    <option value="month" selected>This Month</option>
                    <option value="custom">Custom Range</option>
                </select>
            </div>
            <div class="flex-1 min-w-[140px]" id="customDateRange" style="display:none;">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" class="form-control text-sm" id="fromDate">
            </div>
            <div class="flex-1 min-w-[140px]" id="customDateRange2" style="display:none;">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" class="form-control text-sm" id="toDate">
            </div>
            <button onclick="updateReports()"
                    class="flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg hover:bg-red-600 transition-colors shadow-sm shrink-0">
                <i class="fas fa-filter text-xs"></i> Apply Filter
            </button>
        </div>
    </div>

    <!-- ── Key Metric Cards ───────────────────────────────────── -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-3">

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-red-500 hover:bg-red-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-red-100 mb-0.5">Total Sales</p>
                <p class="text-lg font-bold leading-tight">₱<?= number_format($metrics->total_sales ?? 0, 2) ?></p>
                <p class="text-[10px] text-red-200 mt-0.5">+12% from last month</p>
            </div>
            <i class="fas fa-dollar-sign text-2xl text-red-300"></i>
        </div>

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-emerald-500 hover:bg-emerald-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-emerald-100 mb-0.5">Total Orders</p>
                <p class="text-2xl font-bold leading-tight">342</p>
                <p class="text-[10px] text-emerald-200 mt-0.5">+8% from last month</p>
            </div>
            <i class="fas fa-shopping-cart text-2xl text-emerald-300"></i>
        </div>

        <div class="rounded-xl px-4 py-3 flex items-center justify-between bg-amber-400 hover:bg-amber-500 transition-colors">
            <div>
                <p class="text-xs font-semibold text-amber-900/70 mb-0.5">Avg Order Value</p>
                <p class="text-2xl font-bold leading-tight text-amber-900">₱132</p>
                <p class="text-[10px] text-amber-900/60 mt-0.5">+5% from last month</p>
            </div>
            <i class="fas fa-calculator text-2xl text-amber-900/30"></i>
        </div>

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-sky-500 hover:bg-sky-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-sky-100 mb-0.5">Customer Rating</p>
                <p class="text-2xl font-bold leading-tight">4.2</p>
                <p class="text-[10px] text-sky-200 mt-0.5">Based on 156 reviews</p>
            </div>
            <i class="fas fa-star text-2xl text-sky-300"></i>
        </div>

    </div>

    <!-- ── Charts Row ─────────────────────────────────────────── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-3">

        <!-- Sales Trend Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
                    <i class="fas fa-chart-line"></i>
                </span>
                <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider" id="chartTitle">Sales Trend</h5>
            </div>
            <div class="p-4">
                <div style="position:relative; height:280px;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Selling Items -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
                    <i class="fas fa-fire"></i>
                </span>
                <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Top Selling Items</h5>
            </div>
            <div class="p-4">
                <div id="topItemsList" class="divide-y divide-slate-100">
                    <?php if (!empty($popular_items)): ?>
                        <?php foreach ($popular_items as $index => $item): ?>
                        <div class="flex items-center justify-between py-2.5 top-item-row <?= $index >= 5 ? 'd-none' : '' ?>">
                            <div class="min-w-0 mr-2">
                                <p class="font-semibold text-slate-800 text-sm truncate"><?= esc($item->name) ?></p>
                                <p class="text-xs text-slate-400">₱<?= number_format($item->price, 2) ?></p>
                            </div>
                            <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
                                <?= $item->orders_count ?> sold
                            </span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (count($popular_items) > 5): ?>
                        <div class="pt-3 text-center">
                            <button class="px-4 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-full hover:bg-red-50 transition-colors"
                                    onclick="toggleRows('topItemsList', '.top-item-row', 5, 10, this)">
                                Show More <i class="fas fa-chevron-down ml-1"></i>
                            </button>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-sm text-slate-400 py-4 text-center">No data available for this period.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- ── Hourly Sales + Payment Methods ─────────────────────── -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">

        <!-- Hourly Sales -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
                        <i class="fas fa-clock"></i>
                    </span>
                    <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Hourly Sales</h5>
                </div>
                <!-- Toggle Buttons -->
                <div class="flex items-center rounded-lg border border-slate-200 overflow-hidden text-xs font-semibold">
                    <!-- btnTotal -->
                    <button id="btnTotal" onclick="switchHourlyView('total')"
                        class="px-3 py-1.5 bg-red-500 text-white transition-colors">
                        Total
                    </button>

                    <!-- btnAverage -->
                    <button id="btnAverage" onclick="switchHourlyView('average')"
                        class="px-3 py-1.5 bg-white text-slate-500 transition-colors">
                        Average
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100">
                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Hour</th>
                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Orders</th>
                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider" id="hourlySalesHeader">Sales</th>
                        </tr>
                    </thead>

                    <!-- TOTAL tbody -->
                    <tbody id="hourlyTotalBody" class="divide-y divide-slate-100">
                        <?php if (!empty($hourly_sales)): ?>
                            <?php foreach ($hourly_sales as $index => $hour_data): ?>
                            <tr class="hover:bg-slate-50 hourly-row <?= $index >= 5 ? 'd-none' : '' ?>">
                                <td class="px-4 py-2.5 text-slate-600 font-mono text-xs">
                                    <?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:00 – <?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:59
                                </td>
                                <td class="px-4 py-2.5 text-slate-700"><?= $hour_data->total_orders ?? 0 ?></td>
                                <td class="px-4 py-2.5 font-semibold text-slate-800">₱<?= number_format($hour_data->total_sales ?? 0, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400 text-sm">No hourly sales data available.</td></tr>
                        <?php endif; ?>
                    </tbody>

                    <!-- AVERAGE tbody (hidden by default) -->
                    <tbody id="hourlyAvgBody" class="divide-y divide-slate-100 hidden">
                        <?php if (!empty($avg_hourly_sales)): ?>
                            <?php foreach ($avg_hourly_sales as $index => $hour_data): ?>
                            <tr class="hover:bg-slate-50 hourly-avg-row <?= $index >= 5 ? 'd-none' : '' ?>">
                                <td class="px-4 py-2.5 text-slate-600 font-mono text-xs">
                                    <?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:00 – <?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:59
                                </td>
                                <td class="px-4 py-2.5 text-slate-700"><?= $hour_data->total_orders ?? 0 ?></td>
                                <td class="px-4 py-2.5 font-semibold text-slate-800">₱<?= number_format($hour_data->total_sales ?? 0, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            
                        <?php else: ?>
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400 text-sm">No average data available.</td></tr>
                        <?php endif; ?>
                        </tbody>
                </table>
            </div>
            <?php if (count($hourly_sales) > 5 || count($avg_hourly_sales) > 5): ?>
            <div class="px-4 py-3 text-center border-t border-slate-100">
                <button id="hourlyShowMoreBtn"
                        class="px-4 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-full hover:bg-red-50 transition-colors"
                        onclick="toggleHourlyRows(this)">
                    Show More <i class="fas fa-chevron-down ml-1"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Payment Methods Chart -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
                    <i class="fas fa-credit-card"></i>
                </span>
                <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Payment Methods</h5>
            </div>
            <div class="p-4">
                <div style="position:relative; height:240px;">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- ── Recent Orders ──────────────────────────────────────── -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
                <i class="fas fa-receipt"></i>
            </span>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Recent Orders</h5>
        </div>

        <?php if (!empty($recent_orders)): ?>

        <!-- Mobile cards (xs only) -->
        <div class="divide-y divide-slate-100 sm:hidden">
            <?php foreach ($recent_orders as $index => $order):
                $badgeBg = match($order->status) {
                    'pending'   => 'bg-amber-100 text-amber-700',
                    'preparing' => 'bg-blue-100 text-blue-700',
                    'ready'     => 'bg-emerald-100 text-emerald-700',
                    'served'    => 'bg-indigo-100 text-indigo-700',
                    'completed' => 'bg-purple-100 text-purple-700',
                    'cancelled' => 'bg-red-100 text-red-700',
                    'created'   => 'bg-gray-100 text-gray-500',
                    default     => 'bg-slate-100 text-slate-500',
                };
            ?>
            <div class="px-4 py-3 order-row-mobile <?= $index >= 5 ? 'd-none' : '' ?>">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-slate-800 text-sm">#<?= $order->id ?></span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $badgeBg ?> whitespace-nowrap">
                        <?= ucfirst($order->status) ?>
                    </span>
                </div>
                <p class="text-xs text-slate-500 truncate"><?= esc($order->items ?? 'N/A') ?></p>
                <div class="flex items-center justify-between mt-1">
                    <span class="text-xs text-slate-400">Table <?= $order->table_number ?? 'N/A' ?> · <?= ucfirst($order->payment_method ?? 'N/A') ?></span>
                    <span class="text-sm font-semibold text-slate-700">₱<?= number_format($order->total_amount, 2) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Desktop table (sm+) -->
        <div class="overflow-x-auto hidden sm:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Order ID</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden md:table-cell">Table</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Items</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden lg:table-cell">Payment</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Total</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden lg:table-cell">Time</th>
                    </tr>
                </thead>
                <tbody id="recentOrdersBody" class="divide-y divide-slate-100">
                    <?php foreach ($recent_orders as $index => $order):
                        $badgeBg = match($order->status) {
                            'pending'   => 'bg-amber-100 text-amber-700',
                            'preparing' => 'bg-blue-100 text-blue-700',
                            'ready'     => 'bg-emerald-100 text-emerald-700',
                            'served'    => 'bg-indigo-100 text-indigo-700',
                            'completed' => 'bg-purple-100 text-purple-700',
                            'cancelled' => 'bg-red-100 text-red-700',
                            'created'   => 'bg-gray-100 text-gray-500',
                            default     => 'bg-slate-100 text-slate-500',
                        };
                    ?>
                    <tr class="hover:bg-slate-50 order-row <?= $index >= 5 ? 'd-none' : '' ?>">
                        <td class="px-3 py-2.5 font-bold text-slate-700">#<?= $order->id ?></td>
                        <td class="px-3 py-2.5 text-slate-500 hidden md:table-cell">Table <?= $order->table_number ?? 'N/A' ?></td>
                        <td class="px-3 py-2.5 text-slate-600 max-w-[200px] truncate"><?= esc($order->items ?? 'N/A') ?></td>
                        <td class="px-3 py-2.5 text-slate-500 hidden lg:table-cell"><?= ucfirst($order->payment_method ?? 'N/A') ?></td>
                        <td class="px-3 py-2.5 font-semibold text-slate-800">₱<?= number_format($order->total_amount, 2) ?></td>
                        <td class="px-3 py-2.5">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $badgeBg ?> whitespace-nowrap">
                                <?= ucfirst($order->status) ?>
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-slate-400 text-xs hidden lg:table-cell"><?= date('g:i A', strtotime($order->ordered_at)) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($recent_orders) > 5): ?>
                    <tr>
                        <td colspan="7" class="px-3 py-3 text-center">
                            <button class="px-4 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-full hover:bg-red-50 transition-colors"
                                    onclick="toggleRows('recentOrdersBody', '.order-row', 5, 10, this)">
                                Show More <i class="fas fa-chevron-down ml-1"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Show More -->
        <?php if (count($recent_orders) > 5): ?>
        <div class="px-4 py-3 text-center sm:hidden border-t border-slate-100">
            <button class="px-4 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-full hover:bg-red-50 transition-colors"
                    onclick="toggleRows('recentOrdersBody', '.order-row', 5, 10, this)">
                Show More <i class="fas fa-chevron-down ml-1"></i>
            </button>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="px-4 py-10 text-center text-slate-400 text-sm">
            <i class="fas fa-receipt text-2xl block mb-2"></i>No recent orders found.
        </div>
        <?php endif; ?>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    window.REPORTS_CONFIG = {
        baseUrl:        '<?= base_url() ?>',
        tenantSlug:     '<?= esc($tenant_slug) ?>',
        csrfToken:      '<?= csrf_token() ?>',
        csrfHash:       '<?= csrf_hash() ?>',
        hourlySales:    <?= json_encode($hourly_sales      ?? []) ?>,
        avgHourlySales: <?= json_encode($avg_hourly_sales) ?? [] ?>,
        dailySales:     <?= json_encode($daily_sales       ?? []) ?>,
        paymentMethods: <?= json_encode($payment_methods   ?? []) ?>
    };
</script>
<script src="<?= base_url('assets/js/reports.js') ?>"></script>
<?= $this->endSection() ?>