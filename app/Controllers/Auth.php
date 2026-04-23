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

    // ============================================================
    // LOGIN PAGE
    // ============================================================

    public function index()
    {
        return $this->login();
    }

    public function login()
    {
        // Already logged in — send to correct dashboard
        if ($this->session->get('user_id')) {
            return $this->redirectByRole(
                $this->session->get('role'),
                $this->session->get('tenant_id'),
                $this->session->get('tenant_slug')
            );
        }

        return view('auth/login', [
            'title' => 'Login - MultiPOS'
        ]);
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

        // Find active user
        $user = $this->db->table('users')
                         ->where('username', $username)
                         ->where('is_active', 1)
                         ->where('employment_status', 'active')
                         ->get()
                         ->getRow();

        if (!$user) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Invalid username or password.');
        }

        if (!password_verify($password, $user->password_hash)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Invalid username or password.');
        }

        // --------------------------------------------------------
        // Resolve tenant slug
        //
        // IMPORTANT: In this app, users.tenant_id stores the slug
        // string (e.g. 'jollibee'), NOT a numeric foreign key.
        // So we use it directly as the slug — no tenants lookup needed
        // for routing. We only query tenants to check active status.
        // --------------------------------------------------------
        $tenantSlug = null;

        if (!empty($user->tenant_id)) {
            // users.tenant_id IS the slug (e.g. 'jollibee')
            $tenantSlug = $user->tenant_id;

            // Verify the tenant exists and is active
            $tenant = $this->db->table('tenants')
                               ->where('tenant_slug', $tenantSlug)
                               ->get()
                               ->getRow();

            if (!$tenant) {
                return redirect()->back()
                                 ->withInput()
                                 ->with('error', 'Your account is not linked to a valid restaurant.');
            }

            if ($tenant->status !== 'active') {
                return redirect()->back()
                                 ->withInput()
                                 ->with('error', 'This restaurant account is currently suspended.');
            }
        }

        // --------------------------------------------------------
        // Update last login
        // --------------------------------------------------------
        $this->db->table('users')
                 ->where('id', $user->id)
                 ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        // --------------------------------------------------------
        // Save session
        // tenant_slug = same as tenant_id in this app (both are 'jollibee')
        // but stored separately so controllers can use either
        // --------------------------------------------------------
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
        ]);

        log_message('info', "User [{$username}] logged in. Role: {$user->role}, Tenant: " . ($tenantSlug ?? 'none'));

        return $this->redirectByRole($user->role, $user->tenant_id ?? null, $tenantSlug);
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
    // HELPER: Redirect based on role
    // ============================================================

    private function redirectByRole(string $role, $tenantId, ?string $tenantSlug)
    {
        // System admin: manager or admin with NO tenant
        if (in_array($role, ['admin', 'manager']) && empty($tenantId)) {
            return redirect()->to(base_url('admin/dashboard'));
        }

        // Restaurant user: has a tenant slug
        if (!empty($tenantSlug)) {
            return redirect()->to(base_url("restaurant/{$tenantSlug}/dashboard"));
        }

        // Misconfigured account — destroy session and send back to login
        $this->session->destroy();
        return redirect()->to(base_url('auth/login'))
                         ->with('error', 'Your account has no valid role or restaurant assigned. Contact your administrator.');
    }
}