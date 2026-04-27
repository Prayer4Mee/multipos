<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Master\TenantModel;

/**
 * Admin\Dashboard
 * Place at: app/Controllers/Admin/Dashboard.php
 */
class Dashboard extends BaseController
{
    protected TenantModel $tenantModel;
    protected $db;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
        $this->db          = \Config\Database::connect('default');
    }

    public function index()
    {
        // Auth is handled by Filters — no manual check needed here

        // ── Tenant stats ─────────────────────────────────────────
        // NOTE: your tenants.status enum is: active, inactive, maintenance
        $totalTenants        = $this->tenantModel->countAllResults();
        $activeTenants       = $this->tenantModel->where('status', 'active')->countAllResults();
        $inactiveTenants     = $this->tenantModel->where('status', 'inactive')->countAllResults();
        $maintenanceTenants  = $this->tenantModel->where('status', 'maintenance')->countAllResults();

        // ── Employee stats from multiposdb.users ─────────────────
        // FIX: whereNotNull() does not exist in CI4 — use where() with IS NOT NULL
        $employees = $this->db->table('users')
                              ->where('is_active', 1)
                              ->where('tenant_id IS NOT NULL')
                              ->get()
                              ->getResult();

        $totalEmployees    = count($employees);
        $activeEmployees   = count(array_filter(
            $employees,
            fn($e) => ($e->employment_status ?? '') === 'active'
        ));

        $employeesByTenant = [];
        foreach ($employees as $emp) {
            $key = $emp->tenant_id ?: 'System';
            $employeesByTenant[$key] = ($employeesByTenant[$key] ?? 0) + 1;
        }

        return view('admin/dashboard', [
            'title'             => 'Admin Dashboard — MultiPOS',
            'page_title'        => 'Dashboard',
            'total_tenants'     => $totalTenants,
            'active_tenants'    => $activeTenants,
            'suspended_tenants' => $inactiveTenants + $maintenanceTenants, // view uses this key
            'total_revenue'     => 0, // TODO: query real sales
            'employee_stats'    => [
                'total_employees'     => $totalEmployees,
                'active_employees'    => $activeEmployees,
                'employees_by_tenant' => $employeesByTenant,
            ],
            'current_user' => [
                'username' => session()->get('username') ?? 'Admin',
                'role'     => session()->get('role')     ?? 'admin',
            ],
        ]);
    }
}