<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class Auth extends BaseController
{
    protected $session;
    protected $db;

    public function __construct()
    {
        $this->session = \Config\Services::session();
        $this->db      = \Config\Database::connect('default');
    }

    public function index()
    {
        return $this->login();
    }

    public function login()
    {
        if ($this->session->get('user_id')) {
            return $this->redirectByRole(
                $this->session->get('role'),
                $this->session->get('tenant_id'),
                $this->session->get('tenant_slug')
            );
        }

        return view('auth/login', ['title' => 'Login - MultiPOS']);
    }

    // ============================================================
    // PROCESS LOGIN
    // ============================================================
    public function attemptLogin()
    {
        $rules = [
            'username' => 'required|min_length[3]',
            'password' => 'required|min_length[6]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('errors', $this->validator->getErrors());
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        // ── Stage 1: Check multiposdb.users (admin, owner, manager) ──
        $result = $this->attemptMasterLogin($username, $password);
        if ($result) return $result;

        // ── Stage 2: Check restaurant staff tables ────────────────────
        $result = $this->attemptStaffLogin($username, $password);
        if ($result) return $result;

        // ── Not found anywhere ────────────────────────────────────────
        return redirect()->back()
                         ->withInput()
                         ->with('error', 'Invalid username or password.');
    }

    // ============================================================
    // STAGE 1 — multiposdb.users (admin / owner / manager)
    // ============================================================
    private function attemptMasterLogin(string $username, string $password)
    {
        $user = $this->db->table('users')
                         ->where('username', $username)
                         ->where('is_active', 1)
                         ->where('employment_status', 'active')
                         ->get()
                         ->getRow();

        if (!$user) return null;
        if (!password_verify($password, $user->password_hash)) return null;

        // Resolve tenant
        $tenantSlug = null;
        if (!empty($user->tenant_id)) {
            $tenantSlug = $user->tenant_id;

            $tenant = $this->db->table('tenants')
                               ->where('tenant_slug', $tenantSlug)
                               ->get()
                               ->getRow();

            if (!$tenant) {
                return redirect()->back()->withInput()
                                 ->with('error', 'Your account is not linked to a valid restaurant.');
            }
            if ($tenant->status !== 'active') {
                return redirect()->back()->withInput()
                                 ->with('error', 'This restaurant account is currently suspended.');
            }
        }

        // Update last login
        $this->db->table('users')
                 ->where('id', $user->id)
                 ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        // Set session
        $this->session->set([
            'user_id'         => $user->id,
            'username'        => $user->username,
            'email'           => $user->email           ?? null,
            'full_name'       => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
            'role'            => $user->role,
            'tenant_id'       => $user->tenant_id       ?? null,
            'tenant_slug'     => $tenantSlug,
            'restaurant_name' => $user->restaurant_name ?? null,
            'employee_id'     => $user->employee_id     ?? null,
            'auth_source'     => 'master',  // track where auth came from
        ]);

        log_message('info', "Master login: [{$username}] role:[{$user->role}] tenant:[" . ($tenantSlug ?? 'none') . "]");

        return $this->redirectByRole($user->role, $user->tenant_id ?? null, $tenantSlug);
    }

    // ============================================================
    // STAGE 2 — restaurant_{slug}_db.staff (cashier, waiter, etc.)
    // ============================================================
    private function attemptStaffLogin(string $username, string $password)
    {
        // Get all active tenants so we know which DBs to search
        $tenants = $this->db->table('tenants')
                            ->where('status', 'active')
                            ->get()
                            ->getResult();

        if (empty($tenants)) return null;

        $dbConfig = config('Database')->default;

        foreach ($tenants as $tenant) {
            $dbName = 'restaurant_' . str_replace('-', '_', $tenant->tenant_slug) . '_db';

            try {
                // Connect to this tenant's DB
                $tenantDb = \Config\Database::connect(array_merge($dbConfig, [
                    'database' => $dbName,
                    'DBDebug'  => false, // suppress errors for missing DBs
                ]));

                // Search staff table
                $staff = $tenantDb->table('staff')
                                  ->where('username', $username)
                                  ->where('is_active', 1)
                                  ->where('employment_status', 'active')
                                  ->get()
                                  ->getRow();

                if (!$staff) continue;
                if (!password_verify($password, $staff->password_hash)) {
                    // Username found but wrong password — stop searching
                    return redirect()->back()->withInput()
                                     ->with('error', 'Invalid username or password.');
                }

                // ✅ Found — update last login
                $tenantDb->table('staff')
                         ->where('id', $staff->id)
                         ->update(['last_login_at' => date('Y-m-d H:i:s')]);

                // Set session — same structure as master login
                $this->session->set([
                    'user_id'         => 'staff_' . $staff->id, // prefix to avoid ID clash with users table
                    'staff_id'        => $staff->id,
                    'username'        => $staff->username,
                    'email'           => $staff->email          ?? null,
                    'full_name'       => trim($staff->first_name . ' ' . $staff->last_name),
                    'role'            => $staff->role,
                    'tenant_id'       => $tenant->tenant_slug,
                    'tenant_slug'     => $tenant->tenant_slug,
                    'restaurant_name' => $tenant->restaurant_name,
                    'employee_id'     => $staff->employee_id    ?? null,
                    'auth_source'     => 'staff', // track where auth came from
                ]);

                log_message('info', "Staff login: [{$username}] role:[{$staff->role}] tenant:[{$tenant->tenant_slug}]");

                return $this->redirectByRole($staff->role, $tenant->tenant_slug, $tenant->tenant_slug);

            } catch (\Throwable $e) {
                // DB doesn't exist yet or connection failed — skip silently
                log_message('debug', "Staff login: skipped DB [{$dbName}]: " . $e->getMessage());
                continue;
            }
        }

        return null; // not found in any tenant DB
    }

    // ============================================================
    // LOGOUT
    // ============================================================
    public function logout()
    {
        $username = $this->session->get('username') ?? 'unknown';
        $this->session->destroy();
        log_message('info', "User [{$username}] logged out.");

        return redirect()->to(base_url('auth/login'))
                         ->with('message', 'You have been logged out successfully.');
    }

    // ============================================================
    // REDIRECT based on role
    // ============================================================
    private function redirectByRole(string $role, $tenantId, ?string $tenantSlug)
    {
        // System admin — manager with no tenant
        if ($role === 'manager' && empty($tenantId)) {
            return redirect()->to(base_url('admin/dashboard'));
        }

        // All restaurant roles — go to their tenant dashboard
        if (!empty($tenantSlug)) {
            return redirect()->to(base_url("restaurant/{$tenantSlug}/dashboard"));
        }

        // Misconfigured
        $this->session->destroy();
        return redirect()->to(base_url('auth/login'))
                         ->with('error', 'Your account has no valid role or restaurant assigned. Contact your administrator.');
    }
}