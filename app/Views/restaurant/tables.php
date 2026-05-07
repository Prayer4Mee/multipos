<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="tables-container">

    <!-- ── Page Header ───────────────────────────────────────── -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="flex items-center gap-2 text-xl font-bold text-slate-800">
            <i class="fas fa-table text-slate-500"></i> Table Management
        </h1>
        <div class="flex flex-wrap items-center gap-2">
            <button onclick="refreshTables()"
                    class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-slate-600 border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                <i class="fas fa-sync-alt text-xs"></i>
                <span class="hidden sm:inline">Refresh</span>
            </button>
            <?php if (!empty($deleted_tables)): ?>
            <button data-bs-toggle="modal" data-bs-target="#restoreModal"
                    class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition-colors">
                <i class="fas fa-undo text-xs"></i>
                <span class="hidden sm:inline">Restore Tables</span>
                <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                    <?= count($deleted_tables) ?>
                </span>
            </button>
            <?php endif; ?>
            <button data-bs-toggle="modal" data-bs-target="#addTableModal"
                    class="flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg hover:bg-red-600 transition-colors shadow-sm">
                <i class="fas fa-plus text-xs"></i>
                <span class="hidden sm:inline">Add Table</span>
                <span class="sm:hidden">Add</span>
            </button>
        </div>
    </div>

    <!-- ── Stat Cards ─────────────────────────────────────────── -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-emerald-500 hover:bg-emerald-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-emerald-100 mb-0.5">Available</p>
                <p class="text-2xl font-bold leading-tight"><?= $stats['available_tables'] ?></p>
                <p class="text-[10px] text-emerald-200 mt-0.5">Capacity: <?= $stats['available_capacity'] ?></p>
            </div>
            <i class="fas fa-check-circle text-2xl text-emerald-300"></i>
        </div>

        <div class="rounded-xl px-4 py-3 flex items-center justify-between bg-amber-400 hover:bg-amber-500 transition-colors">
            <div>
                <p class="text-xs font-semibold text-amber-900/70 mb-0.5">Occupied</p>
                <p class="text-2xl font-bold leading-tight text-amber-900"><?= $stats['occupied_tables'] ?></p>
                <p class="text-[10px] text-amber-900/60 mt-0.5">Rate: <?= $stats['occupancy_rate'] ?>%</p>
            </div>
            <i class="fas fa-users text-2xl text-amber-900/30"></i>
        </div>

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-red-500 hover:bg-red-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-red-100 mb-0.5">Reserved</p>
                <p class="text-2xl font-bold leading-tight"><?= $stats['reserved_tables'] ?></p>
                <p class="text-[10px] text-red-200 mt-0.5">Pending</p>
            </div>
            <i class="fas fa-clock text-2xl text-red-300"></i>
        </div>

        <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-slate-500 hover:bg-slate-600 transition-colors">
            <div>
                <p class="text-xs font-semibold text-slate-300 mb-0.5">Cleaning</p>
                <p class="text-2xl font-bold leading-tight"><?= $stats['cleaning_tables'] ?></p>
                <p class="text-[10px] text-slate-400 mt-0.5">In Progress</p>
            </div>
            <i class="fas fa-broom text-2xl text-slate-400"></i>
        </div>

    </div>

    <!-- ── Summary Row ────────────────────────────────────────── -->
    <div class="grid grid-cols-2 gap-3 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm px-4 py-3">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Total Tables</p>
            <p class="text-2xl font-bold text-red-500 leading-tight"><?= $stats['total_tables'] ?></p>
            <p class="text-xs text-slate-400 mt-0.5">Total Capacity: <?= $stats['total_capacity'] ?> seats</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm px-4 py-3">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Occupancy Rate</p>
            <p class="text-2xl font-bold text-amber-500 leading-tight"><?= $stats['occupancy_rate'] ?>%</p>
            <p class="text-xs text-slate-400 mt-0.5">Currently occupied tables</p>
        </div>
    </div>

    <!-- ── Tables Grid ────────────────────────────────────────── -->
    <div id="tables-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
        <?php foreach ($restaurant_tables as $table): ?>
        <?php
            $status = strtolower($table->status);
            switch ($status) {
                case 'available':
                    $borderColor = 'border-emerald-200';
                    $iconColor   = 'text-emerald-500';
                    $badgeBg     = 'bg-emerald-100 text-emerald-700';
                    $dotColor    = 'bg-emerald-400';
                    break;
                case 'occupied':
                    $borderColor = 'border-amber-200';
                    $iconColor   = 'text-amber-500';
                    $badgeBg     = 'bg-amber-100 text-amber-700';
                    $dotColor    = 'bg-amber-400';
                    break;
                case 'reserved':
                    $borderColor = 'border-red-200';
                    $iconColor   = 'text-red-500';
                    $badgeBg     = 'bg-red-100 text-red-700';
                    $dotColor    = 'bg-red-400';
                    break;
                case 'cleaning':
                    $borderColor = 'border-slate-200';
                    $iconColor   = 'text-slate-400';
                    $badgeBg     = 'bg-slate-100 text-slate-500';
                    $dotColor    = 'bg-slate-400';
                    break;
                default: // unavailable
                    $borderColor = 'border-slate-200';
                    $iconColor   = 'text-slate-300';
                    $badgeBg     = 'bg-slate-800 text-white';
                    $dotColor    = 'bg-slate-600';
                    break;
            }
        ?>
        <div class="bg-white rounded-xl border-2 <?= $borderColor ?> shadow-sm cursor-pointer hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 select-none"
            data-table-id="<?= $table->id ?>"
            onclick="editTable('<?= $table->id ?>',
                 '<?= $table->table_number ?>',
                 '<?= $table->capacity ?>',
                 '<?= $table->location ?>',
                 '<?= $status ?>',
                 '<?= esc($table->customer_name ?? '') ?>',
                 '<?= $table->reservation_time ?? '' ?>',
                 '<?= $table->latest_order_id ?? '' ?>')">
                 

            <div class="p-3 text-center">
                <!-- Icon -->
                <div class="flex items-center justify-center mb-2">
                    <i class="fas fa-table text-3xl <?= $iconColor ?>"></i>
                </div>

                <!-- Table number -->
                <p class="font-bold text-slate-800 text-sm mb-1.5">Table <?= $table->table_number ?></p>

                <!-- Status badge -->
                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full <?= $badgeBg ?> whitespace-nowrap">
                    <?= ucfirst($status) ?>
                </span>

                <!-- Details -->
                <div class="mt-2 text-[11px] text-slate-400 leading-snug">
                    <?php if ($status === 'occupied'): ?>
                        <p>Guests: <?= $table->capacity ?>/<?= $table->capacity ?></p>
                        <p>Order: #<?= $table->latest_order_id ?? 'N/A' ?></p>
                    <?php elseif ($status === 'reserved'): ?>
                        <?php if (!empty($table->reservation_time)): ?>
                            <p><i class="far fa-clock"></i> <?= date('M d, h:i A', strtotime($table->reservation_time)) ?></p>
                        <?php else: ?>
                            <p>Time: TBD</p>
                        <?php endif; ?>
                        <p>Name: <?= esc($table->customer_name ?? 'Guest') ?></p>
                    <?php elseif ($status === 'cleaning'): ?>
                        <p>ETA: 5 min</p>
                    <?php else: ?>
                        <p>Capacity: <?= $table->capacity ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>

<!-- ── Add/Edit Table Modal ───────────────────────────────── -->
<div class="modal fade" id="addTableModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-50 border-b border-slate-100 px-5 py-3">
                <h5 class="modal-title text-sm font-semibold text-slate-700">Add New Table</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-5 py-4">
                <form id="addTableForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="table_id" id="edit_table_id">

                    <div class="mb-3">
                        <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Table Number</label>
                        <input type="number" class="form-control" id="table_number_input" name="table_number" min="1" max="100" required>
                        <small class="text-muted">Next available: <strong><?= $next_table_number ?></strong></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Capacity</label>
                        <input type="number" class="form-control" name="capacity" min="1" max="12" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Location</label>
                        <select class="form-select" name="location" required>
                            <option value="" disabled selected>Select Location</option>
                            <option value="indoor">Indoor</option>
                            <option value="outdoor">Outdoor</option>
                            <option value="vip">VIP Section</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="reserved">Reserved</option>
                            <option value="cleaning">Cleaning</option>
                            <option value="unavailable">Unavailable (Maintenance)</option>
                        </select>
                    </div>

                    <!-- Reservation fields — shown only when reserved -->
                    <div id="reservationDetails" style="display:none;">
                        <div class="mb-3">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Reservation Date</label>
                            <input type="date" class="form-control" id="reservationDate" name="reservation_date">
                            <small class="text-muted">Default: Today (<?= date('M d, Y', strtotime($current_date)) ?>)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Reservation Time</label>
                            <input type="time" class="form-control" id="reservationTime" name="reservation_time">
                            <small class="text-muted">Default: Now (<?= date('H:i', strtotime($current_time)) ?>)</small>
                        </div>
                    </div>
                    <div class="mb-3" id="reservationName" style="display:none;">
                        <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Guest Name</label>
                        <input type="text" class="form-control" id="customerName" name="customer_name" placeholder="Enter guest name">
                    </div>
                </form>
            </div>
            <div class="modal-footer justify-content-between border-t border-slate-100 px-5 py-3">
                <button type="button" class="btn btn-danger btn-sm" id="deleteTableBtn" style="display:none;" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i> Delete
                </button>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="saveTable()">Save Changes</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Restore Modal ──────────────────────────────────────── -->
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-50 border-b border-slate-100 px-5 py-3">
                <h5 class="modal-title text-sm font-semibold text-slate-700">
                    <i class="fas fa-undo text-amber-500 mr-1"></i> Restore Deleted Tables
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-5 py-4">
                <?php if (!empty($deleted_tables)): ?>

                <!-- Mobile cards -->
                <div class="divide-y divide-slate-100 sm:hidden -mx-5">
                    <?php foreach ($deleted_tables as $delTable): ?>
                    <div class="px-4 py-3 flex items-center gap-3" data-deleted-table-id="<?= $delTable->id ?>">
                        <div class="bg-slate-400 text-white w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0">
                            <?= $delTable->table_number ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-700 text-sm">Table <?= $delTable->table_number ?></p>
                            <div class="flex flex-wrap gap-1 mt-0.5">
                                <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-1.5 py-0.5 rounded whitespace-nowrap">
                                    <?= ucfirst($delTable->location) ?>
                                </span>
                                <span class="bg-slate-100 text-slate-500 text-[10px] px-1.5 py-0.5 rounded">
                                    <?= $delTable->capacity ?> seats
                                </span>
                            </div>
                        </div>
                        <button onclick="restoreTable('<?= $delTable->id ?>', '<?= $delTable->table_number ?>')"
                                class="flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition-colors shrink-0">
                            <i class="fas fa-undo text-[10px]"></i> Restore
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Desktop table -->
                <div class="overflow-x-auto hidden sm:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Table #</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Capacity</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Location</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Last Status</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($deleted_tables as $delTable): ?>
                            <tr class="hover:bg-slate-50" data-deleted-table-id="<?= $delTable->id ?>">
                                <td class="py-2.5 px-3 font-semibold text-slate-700">Table <?= $delTable->table_number ?></td>
                                <td class="py-2.5 px-3 text-slate-500"><?= $delTable->capacity ?> seats</td>
                                <td class="py-2.5 px-3">
                                    <span class="bg-slate-100 text-slate-600 text-xs font-semibold px-2 py-0.5 rounded-md">
                                        <?= ucfirst($delTable->location) ?>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-500"><?= ucfirst($delTable->status) ?></td>
                                <td class="py-2.5 px-3">
                                    <button onclick="restoreTable('<?= $delTable->id ?>', '<?= $delTable->table_number ?>')"
                                            class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition-colors">
                                        <i class="fas fa-undo"></i> Restore
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php else: ?>
                <div class="flex items-center gap-2 text-sm text-slate-500 py-4">
                    <i class="fas fa-info-circle text-slate-400"></i> No deleted tables to restore.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    window.TABLES_CONFIG = {
        baseUrl:         '<?= base_url() ?>',
        tenantSlug:      '<?= esc($tenant_slug) ?>',
        csrfToken:       '<?= csrf_token() ?>',
        csrfHash:        '<?= csrf_hash() ?>',
        nextTableNumber: <?= $next_table_number ?>,
        currentDate:     '<?= $current_date ?>',
        currentTime:     '<?= $current_time ?>'
    };
</script>
<script src="<?= base_url('assets/js/tables.js') ?>"></script>
<?= $this->endSection() ?>