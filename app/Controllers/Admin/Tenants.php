<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Master\TenantModel;
use App\Services\TenantProvisioner;

/**
 * Admin\Tenants
 * Place at: app/Controllers/Admin/Tenants.php
 */
class Tenants extends BaseController
{
    protected TenantModel       $tenantModel;
    protected TenantProvisioner $provisioner;
    protected $db;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
        $this->provisioner = new TenantProvisioner();
        $this->db          = \Config\Database::connect('default');
    }

    // ============================================================
    // INDEX — list all tenants
    // ============================================================
    public function index()
    {
        $tenants = $this->tenantModel->orderBy('id', 'DESC')->findAll();

        return view('admin/tenants/index', [
            'title'        => 'Tenants — MultiPOS',
            'page_title'   => 'Tenants',
            'tenants'      => $tenants,
            'current_user' => $this->currentUser(),
        ]);
    }

    // ============================================================
    // CREATE — GET show form / POST handle submission
    // ============================================================
    public function create()
    {
        if ($this->request->getMethod() === 'get') {
            return view('admin/tenants/create', [
                'title'        => 'New Tenant — MultiPOS',
                'page_title'   => 'Create Tenant',
                'current_user' => $this->currentUser(),
                'errors'       => [],
                'old'          => [],
            ]);
        }

        $rules = [
            'restaurant_name'        => 'required|min_length[2]|max_length[200]',
            'tenant_slug'            => 'required|min_length[2]|max_length[60]|alpha_dash|is_unique[tenants.tenant_slug]',
            'business_type'          => 'required|in_list[restaurant,cafe,bar,fastfood,cloud_kitchen,other]',
            'subscription_plan'      => 'required|in_list[startup,sme,enterprise]',
            'owner_name'             => 'required|min_length[2]|max_length[200]',
            'owner_email'            => 'required|valid_email',
            'owner_username'         => 'required|min_length[3]|max_length[100]|alpha_dash|is_unique[users.username]',
            'owner_password'         => 'required|min_length[8]',
            'owner_password_confirm' => 'required|matches[owner_password]',
        ];

        $messages = [
            'tenant_slug'            => ['is_unique' => 'This slug is already taken.'],
            'owner_username'         => ['is_unique' => 'This username already exists.'],
            'owner_password_confirm' => ['matches'   => 'Passwords do not match.'],
        ];

        $post = $this->request->getPost();

        if (!$this->validate($rules, $messages)) {
            return view('admin/tenants/create', [
                'title'        => 'New Tenant — MultiPOS',
                'page_title'   => 'Create Tenant',
                'current_user' => $this->currentUser(),
                'errors'       => $this->validator->getErrors(),
                'old'          => $post,
            ]);
        }

        $slug = strtolower(trim($post['tenant_slug']));

        $tenantData = [
            'tenant_slug'       => $slug,
            'restaurant_name'   => trim($post['restaurant_name']),
            'business_type'     => $post['business_type'],
            'subscription_plan' => $post['subscription_plan'],
            'owner_name'        => trim($post['owner_name']),
            'owner_email'       => strtolower(trim($post['owner_email'])),
        ];

        $ownerData = [
            'owner_name'     => trim($post['owner_name']),
            'owner_email'    => strtolower(trim($post['owner_email'])),
            'owner_username' => trim($post['owner_username']),
            'owner_password' => $post['owner_password'],
        ];

        // Step 1 — Provision (unchanged)
        $result = $this->provisioner->provision($tenantData, $ownerData);

        if (!$result['success']) {
            return view('admin/tenants/create', [
                'title'        => 'New Tenant — MultiPOS',
                'page_title'   => 'Create Tenant',
                'current_user' => $this->currentUser(),
                'errors'       => ['provisioning' => $result['error']],
                'old'          => $post,
            ]);
        }

        // Step 2 — Insert with error handling
        $now = date('Y-m-d H:i:s');

        $inserted = $this->tenantModel->insert([
            'tenant_slug'         => $slug,
            'restaurant_name'     => $tenantData['restaurant_name'],
            'business_type'       => $tenantData['business_type'],
            'subscription_plan'   => $tenantData['subscription_plan'],
            'subscription_status' => 'active',
            'owner_name'          => $tenantData['owner_name'],
            'owner_email'         => $tenantData['owner_email'],
            'database_name'       => $result['database_name'],
            'status'              => 'active',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        // Step 3 — Check if it actually saved
        if (!$inserted) {
            // Rollback: remove the DB and user that were already created
            $dbName = $result['database_name'];
            $this->db->query("DROP DATABASE IF EXISTS `{$dbName}`");
            $this->db->table('users')
                    ->where('username', $ownerData['owner_username'])
                    ->delete();

            $modelErrors = $this->tenantModel->errors();
            log_message('error', '[Tenants::create] insert failed: ' . json_encode($modelErrors));

            return view('admin/tenants/create', [
                'title'        => 'New Tenant — MultiPOS',
                'page_title'   => 'Create Tenant',
                'current_user' => $this->currentUser(),
                'errors'       => ['provisioning' => 'Failed to save tenant: ' . implode(', ', $modelErrors)],
                'old'          => $post,
            ]);
        }

        // Step 4 — Link user to tenant (only runs if insert succeeded)
        $this->db->table('users')
                ->where('username', $ownerData['owner_username'])
                ->update(['tenant_id' => $slug]);

        return redirect()->to(base_url('admin/tenants'))
                        ->with('success', "Tenant \"{$tenantData['restaurant_name']}\" created! Database: {$result['database_name']}");
    }

    // ============================================================
    // EDIT — show edit form
    // ============================================================
    public function edit(int $id)
    {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to(base_url('admin/tenants'))->with('error', 'Tenant not found.');
        }

        return view('admin/tenants/edit', [
            'title'        => 'Edit Tenant — MultiPOS',
            'page_title'   => 'Edit Tenant',
            'current_user' => $this->currentUser(),
            'tenant'       => (array) $tenant,
            'errors'       => [],
        ]);
    }

    // ============================================================
    // UPDATE — handle edit form POST
    // ============================================================
    public function update(int $id)
    {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to(base_url('admin/tenants'))->with('error', 'Tenant not found.');
        }

        $rules = [
            'restaurant_name'   => 'required|min_length[2]|max_length[200]',
            'business_type'     => 'required|in_list[restaurant,cafe,bar,fastfood,cloud_kitchen,other]',
            'subscription_plan' => 'required|in_list[startup,sme,enterprise]',
            'owner_name'        => 'required|min_length[2]|max_length[200]',
            'owner_email'       => 'required|valid_email',
        ];

        $post = $this->request->getPost();

        if (!$this->validate($rules)) {
            return view('admin/tenants/edit', [
                'title'        => 'Edit Tenant — MultiPOS',
                'page_title'   => 'Edit Tenant',
                'current_user' => $this->currentUser(),
                'tenant'       => array_merge((array) $tenant, $post),
                'errors'       => $this->validator->getErrors(),
            ]);
        }

        $this->tenantModel->update($id, [
            'restaurant_name'   => trim($post['restaurant_name']),
            'business_type'     => $post['business_type'],
            'subscription_plan' => $post['subscription_plan'],
            'owner_name'        => trim($post['owner_name']),
            'owner_email'       => strtolower(trim($post['owner_email'])),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('admin/tenants'))
                         ->with('success', 'Tenant updated successfully.');
    }

    // ============================================================
    // STATUS ACTIONS
    // ============================================================
    public function suspend(int $id)
    {
        return $this->setStatus($id, 'inactive', 'Tenant deactivated.');
    }

    public function activate(int $id)
    {
        return $this->setStatus($id, 'active', 'Tenant activated.');
    }

    public function delete(int $id)
    {
        $result = $this->provisioner->deprovision($id);

        if (!$result['success']) {
            return redirect()->to(base_url('admin/tenants'))
                            ->with('error', 'Delete failed: ' . $result['error']);
        }

        return redirect()->to(base_url('admin/tenants'))
                        ->with('success', 'Tenant, its database, and owner account have been permanently deleted.');
    }


    private function setStatus(int $id, string $status, string $msg)
    {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            return redirect()->to(base_url('admin/tenants'))->with('error', 'Tenant not found.');
        }

        $this->tenantModel->update($id, [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('admin/tenants'))->with('success', $msg);
    }

    // ============================================================
    // HELPER
    // ============================================================
    private function currentUser(): array
    {
        return [
            'username' => session()->get('username') ?? 'Admin',
            'role'     => session()->get('role')     ?? 'admin',
        ];
    }
}