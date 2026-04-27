<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- ═══════════════════════════════════════════════════
     PAGE HEADER
     ═══════════════════════════════════════════════════ -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <h1 class="flex items-center gap-2 text-xl font-bold text-slate-800">
        <i class="fas fa-users text-slate-500"></i> Staff Management
    </h1>
    <div class="flex flex-wrap items-center gap-2">
        <button onclick="refreshStaff()"
                class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-slate-600 border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
            <i class="fas fa-sync-alt text-xs"></i>
            <span class="hidden sm:inline">Refresh</span>
        </button>

        <?php if (!empty($archived_staff)): ?>
        <button data-bs-toggle="modal" data-bs-target="#archiveModal"
                class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition-colors">
            <i class="fas fa-archive text-xs"></i>
            <span class="hidden sm:inline">Former Staff</span>
            <span class="bg-amber-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                <?= count($archived_staff) ?>
            </span>
        </button>
        <?php endif; ?>

        <button data-bs-toggle="modal" data-bs-target="#addStaffModal"
                class="flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg hover:bg-red-600 transition-colors shadow-sm">
            <i class="fas fa-user-plus text-xs"></i>
            <span class="hidden sm:inline">Add Staff</span>
            <span class="sm:hidden">Add</span>
        </button>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     STAT CARDS
     ═══════════════════════════════════════════════════ -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">

    <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-red-500 hover:bg-red-600 transition-colors">
        <div>
            <p class="text-xs font-semibold text-red-100 mb-0.5">Total Staff</p>
            <p class="text-2xl font-bold leading-tight"><?= $staff_stats['total_staff'] ?></p>
        </div>
        <i class="fas fa-users text-2xl text-red-300"></i>
    </div>

    <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-emerald-500 hover:bg-emerald-600 transition-colors">
        <div>
            <p class="text-xs font-semibold text-emerald-100 mb-0.5">Active Staff</p>
            <p class="text-2xl font-bold leading-tight"><?= $staff_stats['active_staff'] ?></p>
            <p class="text-[10px] text-emerald-200 mt-0.5">Currently working</p>
        </div>
        <i class="fas fa-user-check text-2xl text-emerald-300"></i>
    </div>

    <div class="rounded-xl px-4 py-3 flex items-center justify-between bg-amber-400 hover:bg-amber-500 transition-colors">
        <div>
            <p class="text-xs font-semibold text-amber-900/70 mb-0.5">On Leave</p>
            <p class="text-2xl font-bold leading-tight text-amber-900"><?= $staff_stats['on_leave'] ?></p>
            <p class="text-[10px] text-amber-900/60 mt-0.5">Temporarily away</p>
        </div>
        <i class="fas fa-user-clock text-2xl text-amber-900/30"></i>
    </div>

    <div class="rounded-xl px-4 py-3 text-white flex items-center justify-between bg-slate-500 hover:bg-slate-600 transition-colors">
        <div>
            <p class="text-xs font-semibold text-slate-300 mb-0.5">Inactive</p>
            <p class="text-2xl font-bold leading-tight"><?= $staff_stats['inactive'] ?></p>
            <p class="text-[10px] text-slate-400 mt-0.5">Temporarily off</p>
        </div>
        <i class="fas fa-user-slash text-2xl text-slate-400"></i>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════
     STAFF BY ROLE
     ═══════════════════════════════════════════════════ -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm mb-5">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2 rounded-t-xl">
        <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
            <i class="fas fa-users-cog"></i>
        </span>
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Staff by Role</h5>
    </div>
    <div class="p-4 flex flex-wrap gap-3">
        <?php foreach ($staff_stats['by_role'] as $role => $count): ?>
        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
            <span class="bg-slate-800 text-white text-xs font-semibold px-2 py-0.5 rounded-md">
                <?= ucfirst(str_replace('_', ' ', $role)) ?>
            </span>
            <span class="text-sm text-slate-500"><?= $count ?> staff</span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     STAFF TABLE / CARDS
     ═══════════════════════════════════════════════════ -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
        <span class="w-6 h-6 rounded-lg bg-slate-200 flex items-center justify-center text-slate-500 text-[10px]">
            <i class="fas fa-list"></i>
        </span>
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Staff Members</h5>
    </div>

    <?php if (!empty($staff_members)): ?>

        <?php
        // Pre-compute per-row values once — used by both mobile cards and desktop table
        $rows = [];
        foreach ($staff_members as $staff) {
            $empStatus  = $staff->employment_status;
            $isInactive = in_array($empStatus, ['inactive', 'on_leave']);
            $lastLogin  = $staff->last_login_at
                ? date('M d, Y H:i', strtotime($staff->last_login_at))
                : 'Never';
            $avatarBg = match($empStatus) {
                'active'   => 'bg-red-500',
                'on_leave' => 'bg-amber-400',
                default    => 'bg-slate-400',
            };
            [$statusBg, $statusText] = match($empStatus) {
                'active'   => ['bg-emerald-100 text-emerald-700', 'Active'],
                'inactive' => ['bg-slate-100 text-slate-500',     'Inactive'],
                'on_leave' => ['bg-amber-100 text-amber-700',     'On Leave'],
                default    => ['bg-slate-100 text-slate-500',     ucfirst($empStatus)],
            };
            $roleBg = match($staff->role) {
                'manager'       => 'bg-red-100 text-red-700',
                'cashier'       => 'bg-sky-100 text-sky-700',
                'kitchen_staff' => 'bg-orange-100 text-orange-700',
                'waiter'        => 'bg-violet-100 text-violet-700',
                default         => 'bg-slate-100 text-slate-600',
            };
            $rows[] = compact('staff','empStatus','isInactive','lastLogin','avatarBg','statusBg','statusText','roleBg');
        }
        ?>

        <!-- ── Mobile cards (xs only, hidden sm+) ──────────────── -->
        <div class="divide-y divide-slate-100 sm:hidden">
            <?php foreach ($rows as $r): extract($r); ?>
            <div class="px-4 py-3 flex items-center gap-3 <?= $isInactive ? 'opacity-60' : '' ?>">
                <div class="<?= $avatarBg ?> text-white w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0">
                    <?= strtoupper(substr($staff->first_name, 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-slate-800 text-sm truncate">
                        <?= esc($staff->first_name . ' ' . $staff->last_name) ?>
                    </p>
                    <p class="text-[10px] text-slate-400 truncate"><?= esc($staff->email) ?></p>
                    <div class="flex flex-wrap gap-1 mt-1">
                        <span class="<?= $roleBg ?> text-[10px] font-semibold px-1.5 py-0.5 rounded whitespace-nowrap">
                            <?= ucfirst(str_replace('_', ' ', $staff->role)) ?>
                        </span>
                        <span class="<?= $statusBg ?> text-[10px] font-semibold px-1.5 py-0.5 rounded-full whitespace-nowrap">
                            <?= $statusText ?>
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button onclick="editStaff(<?= $staff->id ?>)" title="Edit"
                            class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-100 transition-colors">
                        <i class="fas fa-edit text-xs"></i>
                    </button>
                    <button onclick="viewStaff(<?= $staff->id ?>)" title="View"
                            class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-sky-500 hover:bg-sky-50 transition-colors">
                        <i class="fas fa-eye text-xs"></i>
                    </button>
                    <button onclick="deleteStaff(<?= $staff->id ?>, '<?= esc($staff->first_name) ?> <?= esc($staff->last_name) ?>')" title="Terminate"
                            class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-red-400 hover:bg-red-50 transition-colors">
                        <i class="fas fa-user-times text-xs"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ── Desktop table (hidden on mobile, shown sm+) ───────── -->
        <div class="overflow-x-auto hidden sm:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Name</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden md:table-cell">Username</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden lg:table-cell">Email</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Role</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden xl:table-cell">Emp. ID</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden xl:table-cell">Last Login</th>
                        <th class="text-left px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($rows as $r): extract($r); ?>
                    <tr class="hover:bg-slate-50 transition-colors <?= $isInactive ? 'opacity-60' : '' ?>">
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="<?= $avatarBg ?> text-white w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0">
                                    <?= strtoupper(substr($staff->first_name, 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-800 leading-tight text-sm">
                                        <?= esc($staff->first_name . ' ' . $staff->last_name) ?>
                                    </p>
                                    <?php if ($empStatus === 'on_leave'): ?>
                                        <p class="text-[10px] text-amber-500 leading-tight"><i class="fas fa-clock"></i> On Leave</p>
                                    <?php elseif ($empStatus === 'inactive'): ?>
                                        <p class="text-[10px] text-slate-400 leading-tight"><i class="fas fa-pause-circle"></i> Inactive</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-slate-600 text-xs hidden md:table-cell"><?= esc($staff->username) ?></td>
                        <td class="px-3 py-2.5 text-slate-500 text-xs hidden lg:table-cell"><?= esc($staff->email) ?></td>
                        <td class="px-3 py-2.5">
                            <span class="<?= $roleBg ?> text-xs font-semibold px-2 py-0.5 rounded-md whitespace-nowrap">
                                <?= ucfirst(str_replace('_', ' ', $staff->role)) ?>
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-slate-500 font-mono text-xs hidden xl:table-cell"><?= esc($staff->employee_id) ?></td>
                        <td class="px-3 py-2.5">
                            <span class="<?= $statusBg ?> text-xs font-semibold px-2 py-0.5 rounded-full whitespace-nowrap">
                                <?= $statusText ?>
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-slate-400 text-xs hidden xl:table-cell"><?= $lastLogin ?></td>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-1">
                                <button onclick="editStaff(<?= $staff->id ?>)" title="Edit"
                                        class="w-7 h-7 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition-colors text-xs">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="viewStaff(<?= $staff->id ?>)" title="View"
                                        class="w-7 h-7 rounded-lg border border-slate-200 flex items-center justify-center text-sky-500 hover:bg-sky-50 hover:text-sky-700 transition-colors text-xs">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="deleteStaff(<?= $staff->id ?>, '<?= esc($staff->first_name) ?> <?= esc($staff->last_name) ?>')" title="Terminate"
                                        class="w-7 h-7 rounded-lg border border-slate-200 flex items-center justify-center text-red-400 hover:bg-red-50 hover:text-red-600 transition-colors text-xs">
                                    <i class="fas fa-user-times"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="px-4 py-12 text-center text-slate-400">
            <i class="fas fa-users text-3xl mb-2 block"></i>
            No staff members found.
        </div>
    <?php endif; ?>
</div>


<!-- ═══════════════════════════════════════════════════
     ADD STAFF MODAL
     ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white border-0 px-5 py-4">
                <h5 class="modal-title text-base font-semibold flex items-center gap-2">
                    <i class="fas fa-user-plus text-red-400"></i> Add New Staff Member
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-5">
                <form id="addStaffForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">First Name</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="">Select Role</option>
                                <option value="manager">Manager</option>
                                <option value="cashier">Cashier</option>
                                <option value="kitchen_staff">Kitchen Staff</option>
                                <option value="waiter">Waiter</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Employee ID</label>
                            <input type="text" class="form-control" name="employee_id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Employment Status</label>
                            <select class="form-select" name="employment_status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="on_leave">🏖 On Leave</option>
                            </select>
                            <small class="text-muted">Setting to <strong>Terminated</strong> moves staff to the archive.</small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 bg-slate-50 px-5 py-3 gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm text-white px-4" style="background:#ef4444" onclick="saveStaff()">
                    <i class="fas fa-save me-1"></i> Save Staff
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     EDIT STAFF MODAL
     ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="editStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white border-0 px-5 py-4">
                <h5 class="modal-title text-base font-semibold flex items-center gap-2">
                    <i class="fas fa-user-edit text-amber-400"></i> Edit Staff Member
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-5">
                <form id="editStaffForm">
                    <input type="hidden" id="editStaffId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">First Name</label>
                            <input type="text" class="form-control" id="editFirstName" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Last Name</label>
                            <input type="text" class="form-control" id="editLastName" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Username</label>
                            <input type="text" class="form-control" id="editUsername" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Email</label>
                            <input type="email" class="form-control" id="editEmail" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Role</label>
                            <select class="form-select" id="editRole" required>
                                <option value="">Select Role</option>
                                <option value="manager">Manager</option>
                                <option value="cashier">Cashier</option>
                                <option value="kitchen_staff">Kitchen Staff</option>
                                <option value="waiter">Waiter</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Employee ID</label>
                            <input type="text" class="form-control" id="editEmployeeId" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Phone</label>
                            <input type="tel" class="form-control" id="editPhone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Employment Status</label>
                            <select class="form-select" id="editEmploymentStatus" required>
                                <option value="active">✅ Active</option>
                                <option value="inactive">⏸ Inactive</option>
                                <option value="on_leave">🏖 On Leave</option>
                                <option value="terminated">❌ Terminated (moves to Archive)</option>
                            </select>
                            <small class="text-muted">Setting to <strong>Terminated</strong> moves staff to the archive.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Hire Date</label>
                            <input type="date" class="form-control" id="editHireDate">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Salary</label>
                            <input type="number" class="form-control" id="editSalary" step="0.01">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">Address</label>
                            <textarea class="form-control" id="editAddress" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-xs font-semibold text-slate-600 uppercase tracking-wider">New Password <span class="text-slate-400 normal-case font-normal">(leave blank to keep current)</span></label>
                            <input type="password" class="form-control" id="editPassword">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 bg-slate-50 px-5 py-3 gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm text-white px-4" style="background:#f59e0b" onclick="updateStaff()">
                    <i class="fas fa-save me-1"></i> Update Staff
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     VIEW STAFF MODAL
     ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="viewStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white border-0 px-5 py-4">
                <h5 class="modal-title text-base font-semibold flex items-center gap-2">
                    <i class="fas fa-id-card text-sky-400"></i> Staff Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left column -->
                    <div class="space-y-3">
                        <?php foreach ([
                            ['ID',          'viewStaffId'],
                            ['First Name',  'viewFirstName'],
                            ['Last Name',   'viewLastName'],
                            ['Username',    'viewUsername'],
                            ['Email',       'viewEmail'],
                            ['Role',        'viewRole'],
                            ['Employee ID', 'viewEmployeeId'],
                        ] as [$label, $id]): ?>
                        <div class="flex items-start gap-2 border-b border-slate-100 pb-2">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider w-28 shrink-0 pt-0.5"><?= $label ?></span>
                            <span class="text-sm text-slate-800 font-medium" id="<?= $id ?>"></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <!-- Right column -->
                    <div class="space-y-3">
                        <?php foreach ([
                            ['Phone',      'viewPhone'],
                            ['Status',     'viewEmploymentStatus'],
                            ['Hire Date',  'viewHireDate'],
                            ['Salary',     'viewSalary'],
                            ['Address',    'viewAddress'],
                            ['Last Login', 'viewLastLogin'],
                        ] as [$label, $id]): ?>
                        <div class="flex items-start gap-2 border-b border-slate-100 pb-2">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider w-28 shrink-0 pt-0.5"><?= $label ?></span>
                            <span class="text-sm text-slate-800 font-medium" id="<?= $id ?>"></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-slate-50 px-5 py-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     ARCHIVE MODAL (Former Staff)
     ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-xl rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white border-0 px-5 py-4">
                <h5 class="modal-title text-base font-semibold flex items-center gap-2">
                    <i class="fas fa-archive text-amber-400"></i> Former Staff — Archive
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-5">
                <p class="text-sm text-slate-500 mb-4">These staff members have been terminated. Their records are kept for reference. You can restore them to Active if needed.</p>

                <?php if (!empty($archived_staff)): ?>

                <!-- Mobile cards -->
                <div class="divide-y divide-slate-100 sm:hidden -mx-5">
                    <?php foreach ($archived_staff as $former): ?>
                    <div class="px-4 py-3 flex items-center gap-3">
                        <div class="bg-slate-400 text-white w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0">
                            <?= strtoupper(substr($former->first_name, 0, 1)) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-700 text-sm truncate">
                                <?= esc($former->first_name . ' ' . $former->last_name) ?>
                            </p>
                            <div class="flex gap-1 mt-0.5 flex-wrap">
                                <span class="text-[10px] font-bold text-red-500 bg-red-50 px-1.5 py-0.5 rounded">Terminated</span>
                                <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-1.5 py-0.5 rounded whitespace-nowrap">
                                    <?= ucfirst(str_replace('_', ' ', $former->role)) ?>
                                </span>
                            </div>
                        </div>
                        <button onclick="restoreStaff('<?= $former->id ?>', '<?= esc($former->first_name) ?> <?= esc($former->last_name) ?>')"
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
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Name</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Role</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden md:table-cell">Employee ID</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider hidden md:table-cell">Last Updated</th>
                                <th class="text-left py-2 px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($archived_staff as $former): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-3">
                                    <p class="font-semibold text-slate-700"><?= esc($former->first_name . ' ' . $former->last_name) ?></p>
                                    <span class="text-[10px] font-bold text-red-500 bg-red-50 px-1.5 py-0.5 rounded">Terminated</span>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="bg-slate-100 text-slate-600 text-xs font-semibold px-2 py-0.5 rounded-md whitespace-nowrap">
                                        <?= ucfirst(str_replace('_', ' ', $former->role)) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-slate-500 font-mono text-xs hidden md:table-cell"><?= esc($former->employee_id) ?></td>
                                <td class="py-3 px-3 text-slate-400 text-xs hidden md:table-cell"><?= date('M d, Y', strtotime($former->updated_at)) ?></td>
                                <td class="py-3 px-3">
                                    <button onclick="restoreStaff('<?= $former->id ?>', '<?= esc($former->first_name) ?> <?= esc($former->last_name) ?>')"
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
                <div class="text-center py-10 text-slate-400">
                    <i class="fas fa-archive text-3xl mb-2 block"></i>
                    No former staff in the archive.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
    .avatar-sm { width: 32px; height: 32px; font-size: 14px; font-weight: bold; }
</style>
<script>
    window.STAFF_CONFIG = {
        baseUrl:    '<?= base_url() ?>',
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/staff.js') ?>"></script>
<?= $this->endSection() ?>