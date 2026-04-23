<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Master\TenantModel;

class Dashboard extends BaseController
{
    protected $tenantModel;
    protected $session;
    protected $db;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
        $this->session     = \Config\Services::session();
        $this->db          = \Config\Database::connect('default');
    }

    // ============================================================
    // MAIN DASHBOARD
    // ============================================================

    public function index()
    {
        // Auth check
        if (!$this->session->get('user_id')) {
            return redirect()->to('/auth/login')->with('error', 'Please login first.');
        }

        $role     = $this->session->get('role');
        $tenantId = $this->session->get('tenant_id');

        // Only system admins (manager/admin with no tenant) can access this
        if (!in_array($role, ['admin', 'manager']) || !empty($tenantId)) {
            return redirect()->to('/auth/login')->with('error', 'Admin access required.');
        }

        // Tenant statistics
        $totalTenants     = 0;
        $activeTenants    = 0;
        $suspendedTenants = 0;

        try {
            $totalTenants     = $this->tenantModel->countAllResults();
            $activeTenants    = $this->tenantModel->where('status', 'active')->countAllResults();
            $suspendedTenants = $this->tenantModel->where('status', 'suspended')->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'Tenant stats error: ' . $e->getMessage());
        }

        // Employee statistics
        $totalEmployees    = 0;
        $activeEmployees   = 0;
        $employeesByTenant = [];

        try {
            $employees = $this->db->table('users')
                                  ->where('is_active', 1)
                                  ->get()
                                  ->getResult();

            $totalEmployees  = count($employees);
            $activeEmployees = count(array_filter($employees, fn($e) => $e->employment_status === 'active'));

            // Group by tenant — use a different variable name to avoid shadowing $tenantId
            foreach ($employees as $employee) {
                $empTenantId = $employee->tenant_id ?: 'System';
                $employeesByTenant[$empTenantId] = ($employeesByTenant[$empTenantId] ?? 0) + 1;
            }
        } catch (\Exception $e) {
            log_message('error', 'Employee stats error: ' . $e->getMessage());
        }

        // Revenue (placeholder — replace with real sales query later)
        $totalRevenue = $this->calculateTotalRevenue();

        $data = [
            'title'            => 'Admin Dashboard - MultiPOS',
            'page_title'       => 'Admin Dashboard',
            'total_tenants'    => $totalTenants,
            'active_tenants'   => $activeTenants,
            'suspended_tenants'=> $suspendedTenants,
            'total_revenue'    => $totalRevenue,
            'employee_stats'   => [
                'total_employees'    => $totalEmployees,
                'active_employees'   => $activeEmployees,
                'employees_by_tenant'=> $employeesByTenant,
            ],
            'current_user'     => [
                'username' => $this->session->get('username') ?? 'Admin',
                'role'     => $this->session->get('role')     ?? 'manager',
            ],
        ];

        return view('admin/dashboard', $data);
    }

    // ============================================================
    // HELPERS
    // ============================================================

    private function calculateTotalRevenue(): float
    {
        // TODO: Replace with real sales sum query
        // e.g. SELECT SUM(total_amount) FROM orders WHERE status = 'paid'
        try {
            $activeTenants = $this->tenantModel->where('status', 'active')->findAll();
            return count($activeTenants) * 50000; // placeholder per tenant
        } catch (\Exception $e) {
            log_message('error', 'Revenue calc error: ' . $e->getMessage());
            return 0;
        }
    }

    // Quick health check
    public function test()
    {
        return $this->response->setJSON([
            'status'    => 'success',
            'message'   => 'Admin Dashboard is working!',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }
}