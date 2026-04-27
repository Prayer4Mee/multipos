<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= base_url('admin/dashboard') ?>">
                <i class="fas fa-store"></i> MultiPOS Admin
            </a>
            <div class="navbar-nav ms-auto align-items-center">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield"></i>
                    <?= esc($current_user['username'] ?? 'Admin') ?>
                    <span class="badge bg-secondary ms-1"><?= esc($current_user['role'] ?? 'manager') ?></span>
                </span>
                <a class="nav-link" href="<?= base_url('admin/tenants') ?>">
                    <i class="fas fa-building"></i> Tenants
                </a>
                <a class="nav-link" href="<?= base_url('admin/employees') ?>">
                    <i class="fas fa-users"></i> Employees
                </a>
                <a class="nav-link" href="<?= base_url('admin/settings') ?>">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a class="nav-link text-danger" href="<?= base_url('auth/logout') ?>">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-4">

        <!-- Page Title -->
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3 mb-0">
                    <i class="fas fa-tachometer-alt"></i> <?= esc($page_title) ?>
                </h1>
                <small class="text-muted">Welcome back, <?= esc($current_user['username'] ?? 'Admin') ?></small>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tenant Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Total Tenants</div>
                                <h2 class="mb-0"><?= $total_tenants ?? 0 ?></h2>
                            </div>
                            <i class="fas fa-building fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Active Tenants</div>
                                <h2 class="mb-0"><?= $active_tenants ?? 0 ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-warning text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Suspended</div>
                                <h2 class="mb-0"><?= $suspended_tenants ?? 0 ?></h2>
                            </div>
                            <i class="fas fa-pause-circle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Total Revenue</div>
                                <h2 class="mb-0">₱<?= number_format($total_revenue ?? 0) ?></h2>
                            </div>
                            <i class="fas fa-peso-sign fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card bg-dark text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Total Employees</div>
                                <h2 class="mb-0"><?= $employee_stats['total_employees'] ?? 0 ?></h2>
                            </div>
                            <i class="fas fa-users fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-secondary text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title fw-semibold">Active Employees</div>
                                <h2 class="mb-0"><?= $employee_stats['active_employees'] ?? 0 ?></h2>
                            </div>
                            <i class="fas fa-user-check fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users-cog text-primary"></i> Employees by Restaurant
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($employee_stats['employees_by_tenant'])): ?>
                            <div class="row g-2">
                                <?php foreach ($employee_stats['employees_by_tenant'] as $tenant => $count): ?>
                                <div class="col-6">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary"><?= esc(ucfirst((string)$tenant)) ?></span>
                                        <span class="text-muted small"><?= $count ?> employee<?= $count !== 1 ? 's' : '' ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0"><i class="fas fa-info-circle"></i> No employee data available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt text-warning"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="<?= base_url('admin/tenants') ?>" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-building d-block mb-1"></i>
                                    Manage Tenants
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="<?= base_url('admin/tenants/create') ?>" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-plus d-block mb-1"></i>
                                    Create New Tenant
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="<?= base_url('admin/settings') ?>" class="btn btn-info btn-lg w-100 text-white">
                                    <i class="fas fa-cog d-block mb-1"></i>
                                    System Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /container -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>