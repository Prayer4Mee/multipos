<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Master\TenantModel;

class Tenants extends BaseController  // ✅ Renamed from Tenant to Tenants (matches routes)
{
    protected $tenantModel;
    protected $session;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
        $this->session     = \Config\Services::session();
    }

    // ============================================================
    // AUTH GUARD (called at top of every method)
    // ============================================================

    private function authCheck(): bool
    {
        if (!$this->session->get('user_id')) {
            return false;
        }

        $role     = $this->session->get('role');
        $tenantId = $this->session->get('tenant_id');

        // Must be admin/manager with no tenant
        return in_array($role, ['admin', 'manager']) && empty($tenantId);
    }

    private function denyAccess(string $message = 'Admin access required.')
    {
        return redirect()->to('/auth/login')->with('error', $message);
    }

    // ============================================================
    // LIST ALL TENANTS
    // ============================================================

    public function index()
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenants = $this->tenantModel->findAll();

        return view('admin/tenants/index', [
            'title'        => 'Tenant Management - MultiPOS',
            'page_title'   => 'Tenant Management',
            'tenants'      => $tenants,
            'current_user' => [
                'username' => $this->session->get('username') ?? 'Admin',
                'role'     => $this->session->get('role')     ?? 'manager',
            ],
        ]);
    }

    // ============================================================
    // CREATE TENANT — GET (show form) + POST (process)
    // ============================================================

    public function create()
    {
        if (!$this->authCheck()) return $this->denyAccess();

        // Handle POST submission
        if ($this->request->getMethod() === 'post') {
            return $this->store();
        }

        // Show create form
        return view('admin/tenants/create', [
            'title'        => 'Create Tenant - MultiPOS',
            'page_title'   => 'Create New Tenant',
            'current_user' => [
                'username' => $this->session->get('username') ?? 'Admin',
                'role'     => $this->session->get('role')     ?? 'manager',
            ],
        ]);
    }

    private function store()
    {
        $rules = [
            'slug'            => 'required|min_length[3]|max_length[50]|alpha_dash|is_unique[tenants.slug]',
            'restaurant_name' => 'required|min_length[3]|max_length[100]',
            'owner_name'      => 'required|min_length[3]|max_length[100]',
            'owner_email'     => 'required|valid_email|is_unique[tenants.owner_email]',
            'business_type'   => 'required|in_list[restaurant,cafe,retail,medical,automotive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('errors', $this->validator->getErrors());
        }

        $data = [
            'slug'                => $this->request->getPost('slug'),
            'restaurant_name'     => $this->request->getPost('restaurant_name'),
            'business_type'       => $this->request->getPost('business_type'),
            'owner_name'          => $this->request->getPost('owner_name'),
            'owner_email'         => $this->request->getPost('owner_email'),
            'owner_phone'         => $this->request->getPost('owner_phone'),
            'business_address'    => $this->request->getPost('business_address'),
            'subscription_plan'   => $this->request->getPost('subscription_plan') ?: 'startup',
            'subscription_status' => 'active',
            'status'              => 'active',
        ];

        try {
            $this->tenantModel->insert($data);
            return redirect()->to('/admin/tenants')
                             ->with('success', 'Tenant created successfully.');
        } catch (\Exception $e) {
            log_message('error', 'Create tenant error: ' . $e->getMessage());
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Failed to create tenant: ' . $e->getMessage());
        }
    }

    // ============================================================
    // EDIT TENANT — GET (show form) + POST (process)
    // ============================================================

    public function edit(int $id)
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant not found.');
        }

        return view('admin/tenants/edit', [
            'title'        => 'Edit Tenant - MultiPOS',
            'page_title'   => 'Edit Tenant',
            'tenant'       => $tenant,
            'current_user' => [
                'username' => $this->session->get('username') ?? 'Admin',
                'role'     => $this->session->get('role')     ?? 'manager',
            ],
        ]);
    }

    public function update(int $id)
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant not found.');
        }

        $rules = [
            'restaurant_name' => 'required|min_length[3]|max_length[100]',
            'owner_name'      => 'required|min_length[3]|max_length[100]',
            'owner_email'     => "required|valid_email|is_unique[tenants.owner_email,id,{$id}]",
            'business_type'   => 'required|in_list[restaurant,cafe,retail,medical,automotive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('errors', $this->validator->getErrors());
        }

        $data = [
            'restaurant_name'     => $this->request->getPost('restaurant_name'),
            'business_type'       => $this->request->getPost('business_type'),
            'owner_name'          => $this->request->getPost('owner_name'),
            'owner_email'         => $this->request->getPost('owner_email'),
            'owner_phone'         => $this->request->getPost('owner_phone'),
            'business_address'    => $this->request->getPost('business_address'),
            'subscription_plan'   => $this->request->getPost('subscription_plan'),
            'subscription_status' => $this->request->getPost('subscription_status'),
            'status'              => $this->request->getPost('status'),
        ];

        if ($this->tenantModel->update($id, $data)) {
            return redirect()->to('/admin/tenants')->with('success', 'Tenant updated successfully.');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to update tenant.');
    }

    // ============================================================
    // DELETE TENANT
    // ============================================================

    public function delete(int $id)
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant not found.');
        }

        if ($this->tenantModel->delete($id)) {
            return redirect()->to('/admin/tenants')->with('success', 'Tenant deleted successfully.');
        }

        return redirect()->to('/admin/tenants')->with('error', 'Failed to delete tenant.');
    }

    // ============================================================
    // SUSPEND / ACTIVATE TENANT
    // ============================================================

    public function suspend(int $id)
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant not found.');
        }

        if ($this->tenantModel->update($id, ['status' => 'suspended'])) {
            return redirect()->to('/admin/tenants')->with('success', 'Tenant suspended.');
        }

        return redirect()->to('/admin/tenants')->with('error', 'Failed to suspend tenant.');
    }

    public function activate(int $id)
    {
        if (!$this->authCheck()) return $this->denyAccess();

        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant not found.');
        }

        if ($this->tenantModel->update($id, ['status' => 'active'])) {
            return redirect()->to('/admin/tenants')->with('success', 'Tenant activated.');
        }

        return redirect()->to('/admin/tenants')->with('error', 'Failed to activate tenant.');
    }
}