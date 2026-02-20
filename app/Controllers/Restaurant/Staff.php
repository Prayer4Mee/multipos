<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Staff extends BaseRestaurantController
{
    // You're 'bout to go down through staff section
    /**
    * Staff
    */                   
    public function staff()
    {
        // Get staff data from tenant database
        $staffMembers = [];
        $archivedStaff = [];
        $staffStats = [
            'total_staff'  => 0,
            'active_staff' => 0,
            'on_leave'     => 0,
            'inactive'     => 0,
            'by_role'      => []
        ];

        try {
            // Main view: active + inactive + on_leave (is_active = 1)
            $staffMembers = $this->tenantDb->table('staff')
                ->where('tenant_id', $this->tenantId)
                ->where('is_active', 1)
                ->orderBy('role, first_name')
                ->get()
                ->getResult();

            // Archive: soft-deleted / terminated (is_active = 0)
            $archivedStaff = $this->tenantDb->table('staff')
                ->where('tenant_id', $this->tenantId)
                ->where('is_active', 0)
                ->orderBy('updated_at', 'DESC')
                ->get()
                ->getResult();

            // Stats
            $staffStats['total_staff'] = count($staffMembers);
            foreach ($staffMembers as $staff) {
                $role = $staff->role;
                if ($staff->employment_status === 'active')    $staffStats['active_staff']++;
                if ($staff->employment_status === 'on_leave')  $staffStats['on_leave']++;
                if ($staff->employment_status === 'inactive')  $staffStats['inactive']++;
                $staffStats['by_role'][$role] = ($staffStats['by_role'][$role] ?? 0) + 1;
            }

        } catch (\Exception $e) {
            log_message('error', "Error loading staff data: " . $e->getMessage());
        }

            $data = [
            'title'         => 'Staff Management - ' . $this->tenantConfig->restaurant_name,
            'page_title'    => 'Staff Management',
            'tenant'        => $this->tenantConfig,
            'tenant_slug'   => $this->tenantId,
            'current_user'  => $this->currentUser,
            'staff_members' => $staffMembers,
            'archived_staff'=> $archivedStaff,
            'staff_stats'   => $staffStats,
        ];

        return $this->loadTenantView('restaurant/staff', $data);
    }

     /**
     * Add new staff via AJAX
     */
    public function addStaff()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
                ])->setStatusCode(400);
        }
        // Let's update that!
        $rules = [
            'first_name' => 'required|min_length[2]|max_length[50]',
            'last_name' => 'required|min_length[2]|max_length[50]',
            'username' => 'required|min_length[3]|max_length[50]',
            'email' => 'required|valid_email|max_length[100]',
            'role' => 'required|in_list[manager,cashier,kitchen_staff,waiter,staff]',
            'employee_id' => 'required|min_length[2]|max_length[50]',
            'password' => 'required|min_length[2]|max_length[50]',
            'employment_status' => 'required|in_list[active,inactive,on_leave,terminated]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'error' => $this->validator
                            ->getErrors()
            ])->setStatusCode(400);
        }
        try {
            $password = $this->request->getPost('password');
            // ✅ Fix
            $empStatus = $this->request->getPost('employment_status');
            $staffData = [
                'tenant_id' => $this->tenantId,
                'first_name' => $this->request->getPost('first_name'),
                'last_name' => $this->request->getPost('last_name'),
                'username' => $this->request->getPost('username'),
                'email' => $this->request->getPost('email'),
                'role' => $this->request->getPost('role'),
                'employee_id' => $this->request->getPost('employee_id'),
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'employment_status' => $this->request->getPost('employment_status'),
                'phone' => $this->request->getPost('phone') ?: null,
                'hire_date' => $this->request->getPost('hire_date') ?: null,
                'salary' => $this->request->getPost('salary') ?: null,
                'address' => $this->request->getPost('address') ?: null,
                'is_active' => ($empStatus === 'terminated') ? 0 : 1,  // Hardcoded daw? Pero oks naman
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')          
            ];

            // Duplicate Checker
            $duplicate = $this->tenantDb->table('staff')
                                    ->where('tenant_id', $this->tenantId)
                                    ->groupStart()
                                    ->where('username', $staffData['username'])
                                    ->orwhere('email', $staffData['email'])
                                    ->orwhere('employee_id', $staffData['employee_id'])
                                    ->groupEnd()
                                    ->get()
                                    ->getRow();
            if ($duplicate) {
                return $this->response->setJSON([
                    'error' => 'Username, email, or employee ID already exists'
                ])->setStatusCode(400);
            }
            // Time to insert staff after the validation 
            $this->tenantDb->table('staff')->insert($staffData);
            $staffId = $this->tenantDb->insertId();
            
            // Return response
            return $this->response->setJSON([
                'success' => true,
                'message' => 'staff added successfully',
                'staff_id' => $staffId
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Staff and error: ' . $e->getMessage());
            return $this->response->setJSON([
                'error' => 'Error in adding staff member: ' . $e->getMessage()
                ])->setStatusCode(500);
        }
    }

    /**
     * Get Staff so they can be processed into updateStaff function
     */  
    public function getStaff($staffId) {
        try{
            $staff =$this->tenantDb->table('staff')
                                ->where('id', $staffId)
                                ->where('tenant_id', $this->tenantId)
                                ->get()
                                ->getRow();
            if (!$staff) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Staff member not found'
                ])->setStatusCode(404);
            }

            return $this->response->setJSON([
                'success' => true,
                'staff' => $staff
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Staff fetch error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error fetching staff member'
            ])->setStatusCode(500);
        }
    }

    /**
    * Updates Staff After editStaff function
    */                   
    public function updateStaff()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $rules = [
            'staff_id' => 'required|integer',
            'first_name' => 'required|min_length[2]|max_length[50]',
            'last_name' => 'required|min_length[2]|max_length[50]',
            'username' => 'required|min_length[3]|max_length[50]',
            'email' => 'required|valid_email|max_length[100]',
            'role' => 'required|in_list[manager,cashier,kitchen_staff,waiter,staff]',
            'employee_id' => 'required|min_length[3]|max_length[20]',
            'employment_status' => 'required|in_list[active,inactive,on_leave,terminated]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            $staffId = $this->request->getPost('staff_id');
            $newStatus     = $this->request->getPost('employment_status');

            $updateData = [
                'first_name' => $this->request->getPost('first_name'),
                'last_name' => $this->request->getPost('last_name'),
                'username' => $this->request->getPost('username'),
                'email' => $this->request->getPost('email'),
                'role' => $this->request->getPost('role'),
                'employee_id' => $this->request->getPost('employee_id'),
                'phone' => $this->request->getPost('phone') ?: null,
                'employment_status' => $this->request->getPost('employment_status'),
                'hire_date' => $this->request->getPost('hire_date') ?: null,
                'salary' => $this->request->getPost('salary') ?: null,
                'address' => $this->request->getPost('address') ?: null,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // If terminating via edit form, soft-delete too
            if ($newStatus === 'terminated') {
                $updateData['is_active'] = 0;
            }

            // Update password if provided
            $password = $this->request->getPost('password');
            if (!empty($password)) {
                $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }

            // Check if staff exists and belongs to this tenant
            $existingStaff = $this->tenantDb->table('staff')
                                          ->where('id', $staffId)
                                          ->where('tenant_id', $this->tenantId)
                                          ->get()
                                          ->getRow();

            if (!$existingStaff) {
                return $this->response->setJSON(['error' => 'Staff member not found'])->setStatusCode(404);
            }

            // Duplicate check (excluding self) - username/email
            $dupe = $this->tenantDb->table('staff')
                ->where('id !=', $staffId)
                ->where('tenant_id', $this->tenantId)
                ->groupStart()
                    ->where('username', $updateData['username'])
                    ->orWhere('email', $updateData['email'])
                    ->orWhere('employee_id', $updateData['employee_id'])
                ->groupEnd()
                ->get()->getRow();

            $this->tenantDb->table('staff')
                ->where('id', $staffId)
                ->where('tenant_id', $this->tenantId)
                ->update($updateData);

            return $this->response->setJSON(['success' => true, 'message' => 'Staff member updated successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Staff update error: ' . $e->getMessage());
            return $this->response->setJSON(['error' => 'Error updating staff: ' . $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
    * Delete a staff
    * Soft delete — marks staff as terminated + is_active = 0
    * Record stays in DB, visible in Archive modal
    */
    public function deleteStaff($staffId = null){
        if (!$this->request->isAJAX()){
            return $this->response->setJSON(['error' => 'Invalid Request'])->setStatusCode(400);
        }

        $id = $staffId ?? $this->request->getPost('staff_id'); // it accepts both
        // Get staff to ensure it exist
        $staff = $this->tenantDb->table('staff')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if (!$staff){
            return $this->response->setJSON
            (['success' => false, 
            'error' => 'Staff member not found!'
            ])->setStatusCode(400);
        }
        try {
            $this->tenantDb->table('staff')
                ->where('id', $id)
                ->where('tenant_id', $this->tenantId)
                ->update([
                    'is_active'         => 0,
                    'employment_status' => 'terminated',
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => "{$staff->first_name} {$staff->last_name} has been terminated. Record is kept in the archive."
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }
    /**
     * Restore archived (terminated/soft-deleted) staff back to active
     */
    public function restoreStaff()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request'])->setStatusCode(400);
        }

        $staffId = $this->request->getPost('staff_id');

        $staff = $this->tenantDb->table('staff')
            ->where('id', $staffId)
            ->where('tenant_id', $this->tenantId)
            ->where('is_active', 0)
            ->get()->getRow();

        if (!$staff) {
            return $this->response->setJSON(['success' => false, 'error' => 'Staff member not found in archive'])->setStatusCode(404);
        }

        try {
            $this->tenantDb->table('staff')
                ->where('id', $staffId)
                ->where('tenant_id', $this->tenantId)
                ->update([
                    'is_active'         => 1,
                    'employment_status' => 'active',
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => "{$staff->first_name} {$staff->last_name} has been restored and set to Active."
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

}
