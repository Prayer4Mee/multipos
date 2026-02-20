<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="staff-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-users"></i> Staff Management</h1>
        <!-- Button -->
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshStaff()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <!-- Add this for former Staffs -->
            <?php if (!empty($archived_staff)): ?>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#archiveModal">
                    <i class="fas fa-archive"></i> Former Staff (<?= count($archived_staff) ?>)
                </button>
            <?php endif; ?>
            <!-- Button -->
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fas fa-user-plus"></i> Add Staff
            </button>

        </div>
    </div>

    <!-- Staff Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">Total Staff</h4>
                            <h2 class="mb-0"><?= $staff_stats['total_staff'] ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-users fa-2x"></i>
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
                            <h4 class="card-title">Active Staff</h4>
                            <h2 class="mb-0"><?= $staff_stats['active_staff'] ?></h2>
                            <small>Currently working</small> <!-- For only the active and working! -->
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-user-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Let's be kind and let them have some leave! -->
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">On Leave</h4>
                            <h2 class="mb-0"><?= $staff_stats['on_leave'] ?></h2>
                            <small>Temporarily away</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-user-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Good bye! -->
        <div class="col-md-3">
            <div class="card bg-secondary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title">Inactive</h4>
                            <h2 class="mb-0"><?= $staff_stats['inactive'] ?></h2>
                            <small>Temporarily off</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-user-slash fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <!-- Staff Classification? -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users-cog"></i> Staff by Role
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($staff_stats['by_role'] as $role => $count): ?>
                        <div class="col-6 mb-2">
                            <span class="badge bg-secondary me-2"><?= ucfirst($role) ?></span>
                            <span class="text-muted"><?= $count ?> staff</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-list"></i> Staff Members
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Employee ID</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($staff_members)): ?>
                            <?php foreach ($staff_members as $staff): ?>
                                <?php
                                    $empStatus  = $staff->employment_status;
                                    $isInactive = in_array($empStatus, ['inactive', 'on_leave']);
                                    $lastLogin  = $staff->last_login_at
                                        ? date('M d, Y H:i', strtotime($staff->last_login_at))
                                        : 'Never';

                                    // Status badge colors
                                    $statusBadge = match($empStatus) {
                                        'active'    => 'bg-success',
                                        'inactive'  => 'bg-secondary',
                                        'on_leave'  => 'bg-warning text-dark',
                                        default     => 'bg-secondary',
                                    };
                                    $statusLabel = match($empStatus) {
                                        'active'   => 'Active',
                                        'inactive' => 'Inactive',
                                        'on_leave' => 'On Leave',
                                        default    => ucfirst($empStatus),
                                    };
                                ?>
                                <!-- Greyed out row for inactive/on_leave -->
                                <tr class="<?= $isInactive ? 'table-secondary staff-inactive' : '' ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm <?= $isInactive ? 'bg-secondary' : 'bg-primary' ?> text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                                <?= strtoupper(substr($staff->first_name, 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong class="<?= $isInactive ? 'text-muted' : '' ?>">
                                                    <?= esc($staff->first_name . ' ' . $staff->last_name) ?>
                                                </strong>
                                                <?php if ($empStatus === 'on_leave'): ?>
                                                    <br><small class="text-warning"><i class="fas fa-clock"></i> On Leave</small>
                                                <?php elseif ($empStatus === 'inactive'): ?>
                                                    <br><small class="text-muted"><i class="fas fa-pause-circle"></i> Inactive</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="<?= $isInactive ? 'text-muted' : '' ?>"><?= esc($staff->username) ?></td>
                                    <td class="<?= $isInactive ? 'text-muted' : '' ?>"><?= esc($staff->email) ?></td>
                                    <td><span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $staff->role)) ?></span></td>
                                    <td class="<?= $isInactive ? 'text-muted' : '' ?>"><?= esc($staff->employee_id) ?></td>
                                    <td><span class="badge <?= $statusBadge ?>"><?= $statusLabel ?></span></td>
                                    <td class="<?= $isInactive ? 'text-muted' : '' ?>"><?= $lastLogin ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="editStaff(<?= $staff->id ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-info" onclick="viewStaff(<?= $staff->id ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteStaff(<?= $staff->id ?>, '<?= esc($staff->first_name) ?> <?= esc($staff->last_name) ?>')" title="Terminate">
                                                <i class="fas fa-user-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    <i class="fas fa-info-circle"></i> No staff members found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Staff Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addStaffForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="manager">Manager</option>
                                    <option value="cashier">Cashier</option>
                                    <option value="kitchen_staff">Kitchen Staff</option>
                                    <option value="waiter">Waiter</option>
                                    <option value="staff">Staff</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employee ID</label>
                                <input type="text" class="form-control" name="employee_id" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employment Status</label>
                                <select class="form-select" name="employment_status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="on_leave">🏖 On Leave</option>
                                </select>
                                <small class="text-muted">Setting to <strong>Terminated</strong> will move this staff to the Former Staff archive.</small>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveStaff()">Save Staff</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Staff Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editStaffForm">
                    <input type="hidden" id="editStaffId">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" id="editFirstName" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="editLastName" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" id="editUsername" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" id="editEmail" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" id="editRole" required>
                                    <option value="">Select Role</option>
                                    <option value="manager">Manager</option>
                                    <option value="cashier">Cashier</option>
                                    <option value="kitchen_staff">Kitchen Staff</option>
                                    <option value="waiter">Waiter</option>
                                    <option value="staff">Staff</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employee ID</label>
                                <input type="text" class="form-control" id="editEmployeeId" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="editPhone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employment Status</label>
                                <select class="form-select" id="editEmploymentStatus" required>
                                    <option value="active">✅ Active</option>
                                    <option value="inactive">⏸ Inactive</option>
                                    <option value="on_leave">🏖 On Leave</option>
                                    <option value="terminated">❌ Terminated (moves to Archive)</option>
                                </select>
                                <small class="text-muted">Setting to <strong>Terminated</strong> will move this staff to the Former Staff archive.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Hire Date</label>
                                <input type="date" class="form-control" id="editHireDate">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Salary</label>
                                <input type="number" class="form-control" id="editSalary" step="0.01">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" id="editAddress" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (Leave blank to keep current)</label>
                        <input type="password" class="form-control" id="editPassword">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateStaff()">Update Staff</button>
            </div>
        </div>
    </div>
</div>

<!-- View Staff Modal -->
<div class="modal fade" id="viewStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Staff Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>ID:</strong> <span id="viewStaffId"></span></p>
                        <p><strong>First Name:</strong> <span id="viewFirstName"></span></p>
                        <p><strong>Last Name:</strong> <span id="viewLastName"></span></p>
                        <p><strong>Username:</strong> <span id="viewUsername"></span></p>
                        <p><strong>Email:</strong> <span id="viewEmail"></span></p>
                        <p><strong>Role:</strong> <span id="viewRole"></span></p>
                        <p><strong>Employee ID:</strong> <span id="viewEmployeeId"></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Phone:</strong> <span id="viewPhone"></span></p>
                        <p><strong>Status:</strong> <span id="viewEmploymentStatus"></span></p>
                        <p><strong>Hire Date:</strong> <span id="viewHireDate"></span></p>
                        <p><strong>Salary:</strong> <span id="viewSalary"></span></p>
                        <p><strong>Address:</strong> <span id="viewAddress"></span></p>
                        <p><strong>Last Login:</strong> <span id="viewLastLogin"></span></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!-- Archive, for former staff (Modal) -->
<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-archive"></i> Former Staff — Archive</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">These staff members have been terminated. Their records are kept for reference. You can restore them to Active if needed.</p>
                <?php if (!empty($archived_staff)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Employee ID</th>
                                    <th>Email</th>
                                    <th>Last Updated</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($archived_staff as $former): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-muted"><?= esc($former->first_name . ' ' . $former->last_name) ?></strong>
                                            <br><span class="badge bg-danger">Terminated</span>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= ucfirst(str_replace('_', ' ', $former->role)) ?></span></td>
                                        <td class="text-muted"><?= esc($former->employee_id) ?></td>
                                        <td class="text-muted"><?= esc($former->email) ?></td>
                                        <td class="text-muted"><?= date('M d, Y', strtotime($former->updated_at)) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="restoreStaff('<?= $former->id ?>', '<?= esc($former->first_name) ?> <?= esc($former->last_name) ?>')">
                                                <i class="fas fa-undo"></i> Restore
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No former staff in the archive.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
.avatar-sm {
    width: 32px;
    height: 32px;
    font-size: 14px;
    font-weight: bold;
}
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
