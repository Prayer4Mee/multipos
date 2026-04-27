<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Tenants') ?> — MultiPOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: { 900: '#0f1117', 800: '#181c27', 700: '#1e2333', 600: '#2a3045' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-dark-900 text-slate-200 min-h-screen flex">

<!-- SIDEBAR -->
<aside class="fixed top-0 left-0 w-52 h-screen bg-dark-800 border-r border-dark-600 flex flex-col z-50">
    <div class="p-5 border-b border-dark-600 flex items-center gap-3">
        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center text-sm">
            <i class="fas fa-store"></i>
        </div>
        <div>
            <div class="font-semibold text-sm">MultiPOS</div>
            <div class="text-xs text-slate-500 font-mono">ADMIN PANEL</div>
        </div>
    </div>

    <nav class="flex-1 p-3 space-y-0.5">
        <p class="text-xs text-slate-500 uppercase tracking-widest px-2 py-2">Main</p>
        <a href="<?= base_url('admin/dashboard') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:bg-dark-700 hover:text-white text-sm transition">
            <i class="fas fa-tachometer-alt w-4 text-center"></i> Dashboard
        </a>
        <a href="<?= base_url('admin/tenants') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-blue-500/10 text-blue-400 text-sm">
            <i class="fas fa-building w-4 text-center"></i> Tenants
        </a>
        <a href="<?= base_url('admin/employees') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:bg-dark-700 hover:text-white text-sm transition">
            <i class="fas fa-users w-4 text-center"></i> Employees
        </a>

        <p class="text-xs text-slate-500 uppercase tracking-widest px-2 py-2 pt-4">System</p>
        <a href="<?= base_url('admin/settings') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:bg-dark-700 hover:text-white text-sm transition">
            <i class="fas fa-cog w-4 text-center"></i> Settings
        </a>
        <a href="<?= base_url('auth/logout') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-red-400 hover:bg-red-500/10 text-sm transition">
            <i class="fas fa-sign-out-alt w-4 text-center"></i> Logout
        </a>
    </nav>

    <div class="p-3 border-t border-dark-600">
        <div class="flex items-center gap-2.5 bg-dark-700 rounded-lg px-3 py-2">
            <div class="w-7 h-7 bg-blue-700 rounded-full flex items-center justify-center text-xs font-semibold flex-shrink-0">
                <?= strtoupper(substr($current_user['username'] ?? 'A', 0, 1)) ?>
            </div>
            <div>
                <div class="text-xs font-medium"><?= esc($current_user['username'] ?? 'Admin') ?></div>
                <div class="text-xs text-slate-500"><?= ucfirst($current_user['role'] ?? 'admin') ?></div>
            </div>
        </div>
    </div>
</aside>

<!-- MAIN -->
<div class="ml-52 flex-1 flex flex-col">

    <!-- TOPBAR -->
    <div class="sticky top-0 z-40 bg-dark-800 border-b border-dark-600 px-8 py-4 flex items-center justify-between">
        <div>
            <h1 class="text-base font-semibold">Manage Tenants</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                <a href="/admin/dashboard" class="hover:text-slate-300">Dashboard</a> / Tenants
            </p>
        </div>
        <a href="<?= base_url('admin/tenants/create') ?>" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fas fa-plus text-xs"></i> New Tenant
        </a>
    </div>

    <!-- CONTENT -->
    <div class="p-8 flex-1">

        <!-- Flash Messages -->
        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="flex items-center gap-3 bg-green-500/10 border border-green-500/25 text-green-400 text-sm px-4 py-3 rounded-xl mb-5">
                <i class="fas fa-check-circle"></i>
                <?= esc($success) ?>
                <button onclick="this.parentElement.remove()" class="ml-auto text-green-400/60 hover:text-green-400">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="flex items-center gap-3 bg-red-500/10 border border-red-500/25 text-red-400 text-sm px-4 py-3 rounded-xl mb-5">
                <i class="fas fa-exclamation-circle"></i>
                <?= esc($error) ?>
                <button onclick="this.parentElement.remove()" class="ml-auto text-red-400/60 hover:text-red-400">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <?php
            $total      = count($tenants ?? []);
            $active     = count(array_filter($tenants ?? [], fn($t) => $t['status'] === 'active'));
            $suspended  = count(array_filter($tenants ?? [], fn($t) => $t['status'] === 'suspended'));
            $enterprise = count(array_filter($tenants ?? [], fn($t) => ($t['subscription_plan'] ?? '') === 'enterprise'));
        ?>
        <div class="grid grid-cols-4 gap-4 mb-7">
            <div class="bg-dark-800 border border-dark-600 rounded-xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-500/15 text-blue-400 rounded-xl flex items-center justify-center">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <div class="text-xl font-semibold"><?= $total ?></div>
                    <div class="text-xs text-slate-500">Total Tenants</div>
                </div>
            </div>
            <div class="bg-dark-800 border border-dark-600 rounded-xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 bg-green-500/15 text-green-400 rounded-xl flex items-center justify-center">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="text-xl font-semibold"><?= $active ?></div>
                    <div class="text-xs text-slate-500">Active</div>
                </div>
            </div>
            <div class="bg-dark-800 border border-dark-600 rounded-xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 bg-yellow-500/15 text-yellow-400 rounded-xl flex items-center justify-center">
                    <i class="fas fa-pause-circle"></i>
                </div>
                <div>
                    <div class="text-xl font-semibold"><?= $suspended ?></div>
                    <div class="text-xs text-slate-500">Suspended</div>
                </div>
            </div>
            <div class="bg-dark-800 border border-dark-600 rounded-xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-500/15 text-purple-400 rounded-xl flex items-center justify-center">
                    <i class="fas fa-crown"></i>
                </div>
                <div>
                    <div class="text-xl font-semibold"><?= $enterprise ?></div>
                    <div class="text-xs text-slate-500">Enterprise</div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-dark-800 border border-dark-600 rounded-xl overflow-hidden">

            <!-- Table Header -->
            <div class="px-5 py-4 border-b border-dark-600 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="font-medium text-sm">All Tenants</span>
                    <span class="text-xs text-slate-500 bg-dark-700 px-2.5 py-1 rounded-full"><?= $total ?> total</span>
                </div>
                <div class="flex items-center gap-2 bg-dark-700 border border-dark-600 rounded-lg px-3 py-2">
                    <i class="fas fa-search text-slate-500 text-xs"></i>
                    <input type="text" id="searchInput" placeholder="Search tenants..."
                           class="bg-transparent outline-none text-sm text-slate-200 placeholder-slate-500 w-48">
                </div>
            </div>

            <?php if (!empty($tenants)): ?>
            <div class="overflow-x-auto">
                <table class="w-full" id="tenantTable">
                    <thead>
                        <tr class="bg-dark-700 text-xs text-slate-500 uppercase tracking-wide">
                            <th class="px-5 py-3 text-left font-medium">#</th>
                            <th class="px-5 py-3 text-left font-medium">Restaurant</th>
                            <th class="px-5 py-3 text-left font-medium">Owner</th>
                            <th class="px-5 py-3 text-left font-medium">Type</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3 text-left font-medium">Plan</th>
                            <th class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-600">
                        <?php foreach ($tenants as $tenant): ?>
                        <tr class="hover:bg-dark-700/50 transition"
                            data-search="<?= strtolower(esc($tenant['restaurant_name']) . ' ' . esc($tenant['owner_name']) . ' ' . esc($tenant['tenant_slug'])) ?>">

                            <td class="px-5 py-4 text-xs text-slate-500 font-mono"><?= $tenant['id'] ?></td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-sm"><?= esc($tenant['restaurant_name']) ?></div>
                                <div class="text-xs text-slate-500 font-mono mt-0.5">/<?= esc($tenant['tenant_slug']) ?></div>
                                <?php if (!empty($tenant['database_name'])): ?>
                                    <span class="text-xs font-mono bg-blue-500/10 text-blue-300 border border-blue-500/20 px-2 py-0.5 rounded mt-1 inline-block">
                                        <?= esc($tenant['database_name']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="px-5 py-4">
                                <div class="text-sm"><?= esc($tenant['owner_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= esc($tenant['owner_email']) ?></div>
                            </td>

                            <td class="px-5 py-4 text-xs text-slate-400">
                                <?= ucfirst(esc($tenant['business_type'])) ?>
                            </td>

                            <td class="px-5 py-4">
                                <?php if ($tenant['status'] === 'active'): ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-green-500/10 text-green-400 px-2.5 py-1 rounded-full">
                                        <span class="w-1.5 h-1.5 bg-green-400 rounded-full"></span> Active
                                    </span>
                                <?php elseif ($tenant['status'] === 'suspended'): ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-yellow-500/10 text-yellow-400 px-2.5 py-1 rounded-full">
                                        <span class="w-1.5 h-1.5 bg-yellow-400 rounded-full"></span> Suspended
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-slate-500/10 text-slate-400 px-2.5 py-1 rounded-full">
                                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span> <?= ucfirst($tenant['status']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="px-5 py-4">
                                <?php if ($tenant['subscription_plan'] === 'enterprise'): ?>
                                    <span class="text-xs font-semibold bg-purple-500/15 text-purple-300 px-2 py-0.5 rounded uppercase tracking-wide">Enterprise</span>
                                <?php elseif ($tenant['subscription_plan'] === 'sme'): ?>
                                    <span class="text-xs font-semibold bg-blue-500/15 text-blue-300 px-2 py-0.5 rounded uppercase tracking-wide">SME</span>
                                <?php else: ?>
                                    <span class="text-xs font-semibold bg-slate-500/15 text-slate-400 px-2 py-0.5 rounded uppercase tracking-wide">Startup</span>
                                <?php endif; ?>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5 justify-end">
                                    <!-- Edit -->
                                    <a href="/admin/tenants/edit/<?= $tenant['id'] ?>"
                                       class="w-7 h-7 flex items-center justify-center rounded-lg border border-dark-600 bg-dark-700 text-slate-400 hover:text-white hover:border-slate-500 transition text-xs"
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <!-- Suspend / Activate -->
                                    <?php if ($tenant['status'] === 'active'): ?>
                                        <a href="/admin/tenants/suspend/<?= $tenant['id'] ?>"
                                           class="w-7 h-7 flex items-center justify-center rounded-lg border border-dark-600 bg-dark-700 text-slate-400 hover:text-yellow-400 hover:border-yellow-500/50 transition text-xs"
                                           title="Suspend"
                                           onclick="return confirm('Suspend <?= esc($tenant['restaurant_name']) ?>?')">
                                            <i class="fas fa-pause"></i>
                                        </a>
                                    <?php elseif ($tenant['status'] === 'suspended'): ?>
                                        <a href="/admin/tenants/activate/<?= $tenant['id'] ?>"
                                           class="w-7 h-7 flex items-center justify-center rounded-lg border border-dark-600 bg-dark-700 text-slate-400 hover:text-green-400 hover:border-green-500/50 transition text-xs"
                                           title="Activate"
                                           onclick="return confirm('Activate <?= esc($tenant['restaurant_name']) ?>?')">
                                            <i class="fas fa-play"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Delete -->
                                    <button onclick="confirmDelete(<?= $tenant['id'] ?>, '<?= esc($tenant['restaurant_name']) ?>')"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg border border-dark-600 bg-dark-700 text-slate-400 hover:text-red-400 hover:border-red-500/50 transition text-xs"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php else: ?>
                <div class="text-center py-16 text-slate-500">
                    <div class="w-14 h-14 bg-dark-700 rounded-2xl flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fas fa-building"></i>
                    </div>
                    <h5 class="text-white font-medium mb-1">No Tenants Yet</h5>
                    <p class="text-sm mb-5">Create your first restaurant tenant to get started.</p>
                    <a href="/admin/tenants/create" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg inline-flex items-center gap-2 transition">
                        <i class="fas fa-plus text-xs"></i> Create First Tenant
                    </a>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- DELETE MODAL -->
<div id="deleteModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-dark-800 border border-dark-600 rounded-xl w-full max-w-md mx-4 shadow-xl">
        <div class="flex items-center justify-between px-6 py-4 border-b border-dark-600">
            <h5 class="font-semibold text-sm flex items-center gap-2">
                <i class="fas fa-trash text-red-400"></i> Delete Tenant
            </h5>
            <button onclick="closeModal()" class="text-slate-500 hover:text-white transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
        <div class="px-6 py-5 text-sm text-slate-400">
            Are you sure you want to delete
            <strong id="deleteRestaurantName" class="text-white"></strong>?
            <div class="mt-3 text-red-400 text-xs font-medium mb-1">
                <i class="fas fa-exclamation-triangle mr-1"></i> This will permanently:
            </div>
            <ul class="list-disc list-inside text-xs text-slate-400 space-y-1 ml-1">
                <li>Remove the owner account</li>
                <li>Delete the tenant record</li>
            </ul>
            <p class="mt-3 text-xs text-slate-500">
                <i class="fas fa-info-circle mr-1"></i> 
                The restaurant database will <span class="text-white">not</span> be deleted and can be managed manually.
            </p>
        </div>
        <div class="px-6 py-4 border-t border-dark-600 flex justify-end gap-2">
            <button onclick="closeModal()"
                    class="bg-dark-700 border border-dark-600 text-slate-300 hover:text-white text-sm px-4 py-2 rounded-lg transition">
                Cancel
            </button>
            <a id="deleteConfirmBtn" href="#"
               class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition flex items-center gap-2">
                <i class="fas fa-trash text-xs"></i> Yes, Delete
            </a>
        </div>
    </div>
</div>

<script>
    // Search
    document.getElementById('searchInput').addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#tenantTable tbody tr').forEach(row => {
            row.style.display = row.dataset.search.includes(q) ? '' : 'none';
        });
    });

    // Modal
    function confirmDelete(id, name) {
        document.getElementById('deleteRestaurantName').textContent = name;
        document.getElementById('deleteConfirmBtn').href = '<?= base_url('admin/tenants/delete') ?>/' + id;
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }

    // Close on backdrop click
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
</script>
</body>
</html>