<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="reports-container">
    <!---------------------------------- 
    Contains Reports and Analytics 
    ----------------------------------->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-chart-line"></i> Reports & Analytics</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshReports()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-success" onclick="exportReport()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>
    <!---------------------------------- 
    Ends: Contains Reports and Analytics 
    ----------------------------------->

    <!----------------------------------
    Date Range Filter 
    ----------------------------------->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <label class="form-label">Date Range</label>
                    <select class="form-select" id="dateRange" onchange="updateReports()">
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="week">This Week</option>
                        <option value="month" selected>This Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="col-md-3" id="customDateRange" style="display: none;">
                    <label class="form-label">From Date</label>
                    <input type="date" class="form-control" id="fromDate">
                </div>
                <div class="col-md-3" id="customDateRange2" style="display: none;">
                    <label class="form-label">To Date</label>
                    <input type="date" class="form-control" id="toDate">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary mt-4" onclick="updateReports()">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!----------------------------------
    End: Date Range Filter 
    ----------------------------------->

    <!----------------------------------
    Key Metrics: Cards of Total Sales, Total Orders, Avg Order Value, Customer Rating 
    ----------------------------------->
     <!-- Total Sales -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">₱<?= number_format($metrics->total_sales ?? 0, 2) ?></h4>
                            <p class="mb-0">Total Sales</p>
                        </div>
                        <i class="fas fa-dollar-sign fa-2x"></i>
                    </div>
                    <small class="opacity-75">+12% from last month</small>
                </div>
            </div>
        </div>
        <!-- Total Orders -->
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">342</h4>
                            <p class="mb-0">Total Orders</p>
                        </div>
                        <i class="fas fa-shopping-cart fa-2x"></i>
                    </div>
                    <small class="opacity-75">+8% from last month</small>
                </div>
            </div>
        </div>
        <!-- Avg Order Value -->
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">₱132</h4>
                            <p class="mb-0">Avg Order Value</p>
                        </div>
                        <i class="fas fa-calculator fa-2x"></i>
                    </div>
                    <small class="opacity-75">+5% from last month</small>
                </div>
            </div>
        </div>
        <!-- Customer Rating -->
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">4.2</h4>
                            <p class="mb-0">Customer Rating</p>
                        </div>
                        <i class="fas fa-star fa-2x"></i>
                    </div>
                    <small class="opacity-75">Based on 156 reviews</small>
                </div>
            </div>
        </div>
    </div>
    <!----------------------------------
    End: Key Metrics: Cards of Total Sales, Total Orders, Avg Order Value, Customer Rating  
    ----------------------------------->

    <!----------------------------------
    Charts Row 
    ----------------------------------->
    <div class="row mb-4">
        <!-- Sales Trend Chart -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Sales Trend</h5>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <!-- Top Selling Items -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Selling Items</h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush" id="topItemsList">
                        <?php if (!empty($popular_items)): ?>
                            <?php foreach ($popular_items as $index => $item): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center top-item-row <?= $index >= 5 ? 'd-none' : '' ?>"><div>
                                    <strong><?= $item->name ?></strong>
                                    <br>
                                    <small class="text-muted">₱<?= number_format($item->price, 2) ?></small>
                                </div>
                                <span class="badge bg-primary rounded-pill"><?= $item->orders_count ?> sold</span>
                            </div>
                            <?php endforeach; ?>

                            <?php if (count($popular_items) > 5): ?>
                            <div class="list-group-item text-center p-1">
                                <button class="btn btn-sm btn-primary px-4 rounded-pill" onclick="toggleRows('topItemsList', '.top-item-row', 5, 10, this)">
                                    Show More <i class="fas fa-chevron-down ms-1"></i>
                                </button>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="list-group-item">No data available for this month.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    <!----------------------------------
    End: Charts Row 
    ----------------------------------->

    <!----------------------------------  
    Detailed Reports 
    ----------------------------------->
    <div class="row">
        <!-- Hourly Sales -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Hourly Sales</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Hour</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <!-- Add your php code here -->
                            <tbody>
                                <?php if (!empty($hourly_sales)): ?>
                                    <?php foreach ($hourly_sales as $index => $hour_data): ?>
                                        <tr class="hourly-row <?= $index >= 5 ? 'd-none' : '' ?>">
                                            <td><?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:00 - <?= str_pad($hour_data->hour, 2, '0', STR_PAD_LEFT) ?>:59</td>
                                            <td><?= $hour_data->total_orders ?? 0 ?></td>
                                            <td>₱<?= number_format($hour_data->total_sales ?? 0, 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (count($hourly_sales) > 5): ?>
                                    <tr id="hourlyToggleRow">
                                        <td colspan="3" class="text-center p-1">
                                            <button class="btn btn-sm btn-primary px-4 rounded-pill" onclick="toggleRows(null, '.hourly-row', 5, 8, this)">
                                                Show More <i class="fas fa-chevron-down ms-1"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <tr><td colspan="3">No hourly sales data available for today.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Payment Methods Chart -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Methods</h5>
                </div>
                <div class="card-body">
                    <canvas id="paymentChart" height="200"></canvas>
                </div>
            </div>
        </div>

    </div>
    <!----------------------------------  
    End: Detailed Reports 
    ----------------------------------->

    <!----------------------------------
    Recent Orders 
    ----------------------------------->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <!-- Main Header: Recent Orders -->
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Orders</h5>
                </div>
                <!-- List -->
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Table</th>
                                    <th>Items</th>
                                    <th>Payment</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <!-- Input your php code here -->
                            <tbody>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $index => $order): ?>
                                        <?php 
                                            $badgeClass = match($order->status) {
                                                'completed' => 'bg-success',
                                                'pending'   => 'bg-warning',
                                                'cancelled' => 'bg-danger',
                                                default     => 'bg-secondary'
                                            };
                                        ?>
                                        <tr class="order-row <?= $index >= 5 ? 'd-none' : '' ?>">
                                            <td>#<?= $order->id ?></td>
                                            <td>Table <?= $order->table_number ?? 'N/A' ?></td>
                                            <td><?= $order->items ?? 'N/A' ?></td>
                                            <td><?= ucfirst($order->payment_method ?? 'N/A') ?></td>
                                            <td>₱<?= number_format($order->total_amount, 2) ?></td>
                                            <td><span class="badge <?= $badgeClass ?>"><?= ucfirst($order->status) ?></span></td>
                                            <td><?= date('g:i A', strtotime($order->ordered_at)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center">No recent orders found.</td></tr>
                                <?php endif; ?>
                                <?php if (count($recent_orders) > 5): ?>
                                    <tr id="ordersToggleRow">
                                        <td colspan="7" class="text-center p-2">
                                            <button class="btn btn-sm btn-primary px-4 rounded-pill" onclick="toggleRows(null, '.order-row', 5, 10, this)">
                                                Show More <i class="fas fa-chevron-down ms-1"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<!----------------------------------
End: Recent Orders 
----------------------------------->
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    window.REPORTS_CONFIG = {
        baseUrl:      '<?= base_url() ?>',
        tenantSlug:   '<?= esc($tenant_slug) ?>',
        csrfToken:    '<?= csrf_token() ?>',
        csrfHash:     '<?= csrf_hash() ?>',
        hourlySales:  <?= json_encode($hourly_sales  ?? []) ?>,
        dailySales:   <?= json_encode($daily_sales   ?? []) ?>,
        paymentMethods: <?= json_encode($payment_methods ?? []) ?>
    };
</script>
<script src="<?= base_url('assets/js/reports.js') ?>"></script>
<?= $this->endSection() ?>
