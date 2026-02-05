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
        $staffStats = [
            'total_staff' => 0,
            'active_staff' => 0,
            'by_role' => []
        ];

        try {
            $staffMembers = $this->tenantDb->table('staff')
                                         ->where('tenant_id', $this->tenantId)
                                         ->where('employment_status', 'active')
                                         ->orderBy('role, first_name')
                                         ->get()
                                         ->getResult();

            // Calculate statistics
            $staffStats['total_staff'] = count($staffMembers);
            $staffStats['active_staff'] = count(array_filter($staffMembers, function($staff) {
                return $staff->employment_status === 'active';
            }));

            // Group by role
            foreach ($staffMembers as $staff) {
                $role = $staff->role;
                if (!isset($staffStats['by_role'][$role])) {
                    $staffStats['by_role'][$role] = 0;
                }
                $staffStats['by_role'][$role]++;
            }
        } catch (\Exception $e) {
            log_message('error', "Error loading staff data: " . $e->getMessage());
            $staffMembers = [];
        }

        $data = [
            'title' => 'Staff Management - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Staff Management',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'staff_members' => $staffMembers,
            'staff_stats' => $staffStats
        ];
        return view('restaurant/staff', $data);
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
            'role' => 'required|in_list[manager, cashier, kitchen staff, waiter, staff]',
            'employee_id' => 'required|min_length[2]|max_length[50]',
            'password' => 'required|min_length[2]|max_length[50]',
            'employment_status' => 'required|in_list[active, inactive]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'error' => $this->validator
                            ->getErrors()
            ])->setStatusCode(400);
        }
        try {
            $password = $this->request->getPost('password');
            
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
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')          
            ];

            // Check for duplicates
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
            log_message('info', "Looking for staff ID: $staffId in tenant: $this->tenantId");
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
            'employment_status' => 'required|in_list[active,inactive,terminated]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            $staffId = $this->request->getPost('staff_id');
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

            // Check for duplicate username/email (excluding current staff)
            $duplicateCheck = $this->tenantDb->table('staff')
                                           ->where('id !=', $staffId)
                                           ->where('tenant_id', $this->tenantId)
                                           ->groupStart()
                                           ->where('username', $updateData['username'])
                                           ->orWhere('email', $updateData['email'])
                                           ->orWhere('employee_id', $updateData['employee_id'])
                                           ->groupEnd()
                                           ->get()
                                           ->getRow();

            if ($duplicateCheck) {
                return $this->response->setJSON(['error' => 'Username, email, or employee ID already exists'])->setStatusCode(400);
            }

            // Update staff member
            $result = $this->tenantDb->table('staff')
                                   ->where('id', $staffId)
                                   ->where('tenant_id', $this->tenantId)
                                   ->update($updateData);

            if ($result) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Staff member updated successfully'
                ]);
            } else {
                return $this->response->setJSON(['error' => 'Failed to update staff member'])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', 'Staff update error: ' . $e->getMessage());
            return $this->response->setJSON(['error' => 'An error occurred while updating staff member'])->setStatusCode(500);
        }
    }

    /**
    * Delete a staff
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
                        ->delete();
            return $this->response->setJSON([
                'success' => true,
                'message' => "Staff member {$staff->first_name} {$staff->last_name} deleted successfully"
                ]);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

}
