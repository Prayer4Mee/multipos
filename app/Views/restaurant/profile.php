<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="min-h-screen bg-gray-50 p-6">

  <!-- Page Header -->
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
      <i class="fas fa-building text-red-500"></i>
      Restaurant Profile
    </h1>
    <div class="flex gap-2">
      <button
        onclick="refreshProfile()"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50 hover:border-gray-400 transition-colors shadow-sm"
      >
        <i class="fas fa-sync-alt"></i> Refresh
      </button>
      <button
        data-bs-toggle="modal"
        data-bs-target="#editProfileModal"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-500 text-white text-sm font-medium hover:bg-red-600 transition-colors shadow-sm"
      >
        <i class="fas fa-edit"></i> Edit Profile
      </button>
    </div>
  </div>

  <!-- Top Row: Restaurant Info + User Info -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

    <!-- Restaurant Information -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
        <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
          <i class="fas fa-store text-red-500"></i> Restaurant Information
        </h2>
      </div>
      <div class="divide-y divide-gray-100">

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Restaurant Name</span>
          <span class="text-sm text-gray-800 font-semibold"><?= $settings->restaurant_name ?? $tenant->restaurant_name ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Tenant ID</span>
          <code class="text-sm bg-gray-100 text-red-500 font-mono px-2 py-0.5 rounded"><?= $tenant_slug ?></code>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Currency</span>
          <span class="text-sm text-gray-800"><?= $settings->currency ?? 'PHP' ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Tax Rate</span>
          <span class="text-sm text-gray-800"><?= ($settings->tax_rate ?? 0.12) * 100 ?>%</span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Service Charge</span>
          <span class="text-sm text-gray-800"><?= ($settings->service_charge_rate ?? 0.10) * 100 ?>%</span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Theme Color</span>
          <span
            class="inline-flex items-center gap-2 text-xs font-mono font-semibold px-3 py-1 rounded-full text-white shadow-sm"
            style="background-color: <?= $settings->theme_color ?? '#667eea' ?>"
          >
            <?= $tenant->theme_color ?? '#667eea' ?>
          </span>
        </div>

      </div>
    </div>

    <!-- Current User Information -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
        <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
          <i class="fas fa-user text-red-500"></i> Current User Information
        </h2>
      </div>
      <div class="divide-y divide-gray-100">

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Name</span>
          <span class="text-sm text-gray-800"><?= $user_info->name ?? 'N/A' ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Username</span>
          <span class="text-sm text-gray-800"><?= $user_info->username ?? 'N/A' ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Email</span>
          <span class="text-sm text-gray-800"><?= $user_info->email ?? 'N/A' ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Role</span>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
            <?= ucfirst($user_info->role ?? 'N/A') ?>
          </span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Employee ID</span>
          <span class="text-sm text-gray-800"><?= $user_info->employee_id ?? 'N/A' ?></span>
        </div>

        <div class="flex items-center px-5 py-3">
          <span class="w-40 text-sm font-medium text-gray-500">Restaurant</span>
          <span class="text-sm text-gray-800"><?= $user_info->restaurant_name ?? 'N/A' ?></span>
        </div>

      </div>
    </div>
  </div>

  <!-- Restaurant Statistics -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
      <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
        <i class="fas fa-chart-bar text-red-500"></i> Restaurant Statistics
      </h2>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 divide-x divide-y md:divide-y-0 divide-gray-100">

      <div class="flex flex-col items-center justify-center py-8 px-4 text-center">
        <span class="text-3xl font-bold text-red-500 mb-1"><?= $total_tables ?? 0 ?></span>
        <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Total Tables</span>
      </div>

      <div class="flex flex-col items-center justify-center py-8 px-4 text-center">
        <span class="text-3xl font-bold text-green-500 mb-1"><?= $menu_items ?? 0 ?></span>
        <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Menu Items</span>
      </div>

      <div class="flex flex-col items-center justify-center py-8 px-4 text-center">
        <span class="text-3xl font-bold text-yellow-500 mb-1"><?= $active_orders ?? 0 ?></span>
        <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Active Orders</span>
      </div>

      <div class="flex flex-col items-center justify-center py-8 px-4 text-center">
        <span class="text-3xl font-bold text-blue-500 mb-1">₱<?= number_format($today_revenue ?? 0, 2) ?></span>
        <span class="text-xs font-medium text-gray-500 uppercase tracking-wide">Today's Revenue</span>
      </div>

    </div>
  </div>

</div>

<!-- Edit Profile Modal (Bootstrap modal structure kept, styled with Tailwind) -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-xl overflow-hidden border-0 shadow-xl">

      <div class="flex items-center justify-between px-6 py-4 bg-gray-50 border-b border-gray-200">
        <h5 class="text-base font-semibold text-gray-800">Edit Restaurant Profile</h5>
        <button type="button" class="text-gray-400 hover:text-gray-600 transition-colors" data-bs-dismiss="modal">
          <i class="fas fa-times text-lg"></i>
        </button>
      </div>

      <div class="px-6 py-5">
        <form id="editProfileForm">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Restaurant Name</label>
              <input
                type="text"
                name="restaurant_name"
                value="<?= $settings->restaurant_name ?? $tenant->restaurant_name ?>"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent transition"
              >
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
              <select
                name="currency"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent transition"
              >
                <option value="PHP" <?= ($settings->currency ?? 'PHP') === 'PHP' ? 'selected' : '' ?>>PHP</option>
                <option value="USD" <?= ($settings->currency ?? 'PHP') === 'USD' ? 'selected' : '' ?>>USD</option>
                <option value="EUR" <?= ($settings->currency ?? 'PHP') === 'EUR' ? 'selected' : '' ?>>EUR</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tax Rate (%)</label>
              <input
                type="number"
                name="tax_rate"
                step="0.01" min="0" max="100"
                value="<?= ($settings->tax_rate ?? 0.12) * 100 ?>"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent transition"
              >
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Service Charge (%)</label>
              <input
                type="number"
                name="service_charge_rate"
                step="0.01" min="0" max="100"
                value="<?= ($settings->service_charge_rate ?? 0.10) * 100 ?>"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent transition"
              >
            </div>

          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Theme Color</label>
            <input
              type="color"
              name="theme_color"
              value="<?= $settings->theme_color ?? '#667eea' ?>"
              class="h-10 w-20 rounded-lg border border-gray-300 cursor-pointer p-1 focus:outline-none focus:ring-2 focus:ring-red-400 transition"
            >
          </div>
        </form>
      </div>

      <div class="flex items-center justify-end gap-2 px-6 py-4 bg-gray-50 border-t border-gray-200">
        <button
          type="button"
          data-bs-dismiss="modal"
          class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50 transition-colors"
        >
          Cancel
        </button>
        <button
          type="button"
          onclick="saveProfile()"
          class="px-4 py-2 rounded-lg bg-red-500 text-white text-sm font-medium hover:bg-red-600 transition-colors"
        >
          Save Changes
        </button>
      </div>

    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    window.PROFILE_CONFIG = {
        baseUrl:    '<?= base_url() ?>',
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/profile.js') ?>"></script>
<?= $this->endSection() ?>