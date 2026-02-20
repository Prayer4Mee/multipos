<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Tables extends BaseRestaurantController {

// Table Management Module!
    public function tables()
    {
        $tables = $this->tenantDb->table('restaurant_tables')
                                ->where('tenant_id', $this->tenantId) // <- Ensures tenant isolation
                                ->where('is_active', 1)  // <- ADD THIS: Only show active tables
                                ->orderBy('table_number', 'ASC')  // <- FIXED: Sort by table_number in ascending order
                                ->get()
                                ->getResult();
        
        // Sort numerically in PHP (handles text table_number)
        usort($tables, function($a, $b) {
            return (int)$a->table_number - (int)$b->table_number;
        });

        // Calculate table statistics
        $totalTables = count($tables);
        $availableTables = 0;
        $occupiedTables = 0;
        $reservedTables = 0;
        $cleaningTables = 0;
        $totalCapacity = 0;
        $availableCapacity = 0;

        foreach ($tables as $table) {
            $totalCapacity += $table->capacity;
            
            switch ($table->status) {
                case 'available':
                    $availableTables++;
                    $availableCapacity += $table->capacity;
                    break;
                case 'occupied':
                    $occupiedTables++;
                    break;
                case 'reserved':
                    $reservedTables++;
                    break;
                case 'cleaning':
                    $cleaningTables++;
                    break;
                case 'unavailable':
                    // We just let totalCapacity count it, but not availableCapacity
                    break;
            }
        }

        // Find the next available table number (1-100)
        // Include BOTH active AND deleted tables to avoid suggesting deleted numbers
        $allTables = $this->tenantDb->table('restaurant_tables')
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getResult();
        $allUsedNumbers = array_column($allTables, 'table_number');
        $nextTableNumber = 1;
        for ($i = 1; $i <= 100; $i++) {
            if (!in_array($i, $allUsedNumbers)) {
                $nextTableNumber = $i;
                break;
            }
        }

        // Get Deleted Tables(Soft Deleted Tables) (Restore Feature only)
        $deletedTables = $this->tenantDb->table('restaurant_tables')
                                    ->where('tenant_id', $this->tenantId)
                                    ->where('is_active', 0)
                                    ->orderBy('table_number', 'ASC')
                                    ->get()
                                    ->getResult();
        
        // Sort deleted tables numerically in PHP
        usort($deletedTables, function($a, $b) {
            return (int)$a->table_number - (int)$b->table_number;
        });

        // Get current date and time separately
        $currentDate = date('Y-m-d');      // Format: YYYY-MM-DD (for date input)
        $currentTime = date('H:i');        // Format: HH:mm (for time input)


        $data = [
            'title' => 'Table Management - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Table Management',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'restaurant_tables' => $tables,
            'deleted_tables' => $deletedTables,  // Note: For restore deleted feature
            'next_table_number' => $nextTableNumber,  // Note: Pass next available number to view
            'current_date' => $currentDate, // Seperate Date
            'current_time' => $currentTime, // Seperate Time
            'stats' => [
                'total_tables' => $totalTables,
                'available_tables' => $availableTables,
                'occupied_tables' => $occupiedTables,
                'reserved_tables' => $reservedTables,
                'cleaning_tables' => $cleaningTables,
                'total_capacity' => $totalCapacity,
                'available_capacity' => $availableCapacity,
                'occupancy_rate' => $totalTables > 0 ? round(($occupiedTables / $totalTables) * 100, 1) : 0
            ]
        ];
        return $this->loadTenantView('restaurant/tables', $data);
    }
    
    public function saveTable()
    {
        $tableId = $this->request->getPost('table_id'); // Hidden field for edits
        $tableNumber = (int)$this->request->getPost('table_number');
        $status = $this->request->getPost('status');
        
        // Prevent Duplicate table numbers when creating
        if (!$tableId) {
            $existingTable = $this->tenantDb->table('restaurant_tables')
                                        ->where('tenant_id', $this->tenantId)
                                        ->where('table_number', $tableNumber)
                                        ->where('is_active', 1)
                                        ->get()
                                        ->getRow();
            
            if ($existingTable) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Table number ' . $tableNumber . ' already exists, Please use a different number or restore the deleted table'                   
                ]);
            }
        }
        // 2. Combine date and time into a datetime string if reserved
        $reservationDateTime = null;
        if ($status === 'reserved') {
            $resDate = $this->request->getPost('reservation_date');
            $resTime = $this->request->getPost('reservation_time');
            
            if (!empty($resDate) && !empty($resTime)) {
                // Combine into YYYY-MM-DD HH:mm:ss format for TIMESTAMP column
                $reservationDateTime = $resDate . ' ' . $resTime . ':00';
            }
        }
        
        // 3. Prepare Data
        $data = [
            'tenant_id' => $this->tenantId,
            'table_number' => (int)$this->request->getPost('table_number'),
            'capacity' => $this->request->getPost('capacity'),
            'location' => $this->request->getPost('location'),
            'status' => $status,
            'is_active' => 1,  // Always set to active when creating/updating
            // Add reservation data (only if reserved)
            'customer_name'    => ($status === 'reserved') ? $this->request->getPost('customer_name') : null,
            'reservation_time' => $reservationDateTime,
        ];
        
        try {
            if ($tableId) {
                // EDIT EXISTING - Security: ensure table belongs to tenant
                $this->tenantDb->table('restaurant_tables')
                            ->where('id', $tableId)
                            ->where('tenant_id', $this->tenantId)
                            ->update($data);
                 $message = '✅ Table #' . $tableNumber . ' updated successfully!';
            } 
            else {
                // CREATE NEW
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->tenantDb->table('restaurant_tables')->insert($data);
                $message = '✅ Table #' . $tableNumber . ' created successfully!';
            }
            
            return $this->response->setJSON(['success' => true, 'message' => $message]);
        } 
        catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    public function deleteTable() {
        $tableId = $this->request->getPost('table_id');
        try {
            // Security: ensure table belongs to tenant before deleting
            // Soft delete: set is_active to 0
            $this->tenantDb->table('restaurant_tables')
                        ->where('id', $tableId)
                        ->where('tenant_id', $this->tenantId)
                        ->update(['is_active' => 0]);

           return $this->response->setJSON([
            'success' => true,
            'message' => 'Table deleted successfully'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

    }
    // restore feature only
    public function restoreTable() {
        $tableId = $this->request->getPost('table_id');

        try {
            // Restore table: set is_active back to 1
            $this->tenantDb->table('restaurant_tables')
                        ->where('id', $tableId)
                        ->where('tenant_id', $this->tenantId)
                        ->update(['is_active' => 1]);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table restored successfully'
            ]);
        } 
        catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    /**
     * Update table status via AJAX
     */
    public function updateTableStatus()
    {
        log_message('debug', 'updateTableStatus called');
        log_message('debug', 'Request method: ' . $this->request->getMethod());
        log_message('debug', 'Is AJAX: ' . ($this->request->isAJAX() ? 'true' : 'false'));
        log_message('debug', 'Post data: ' . json_encode($this->request->getPost()));
                        
        if (!$this->request->isAJAX()) {
            log_message('error', 'Non-AJAX request to updateTableStatus');
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $tableId = $this->request->getPost('table_id');
        $status = $this->request->getPost('status');

        log_message('debug', "Updating table {$tableId} to status {$status}");
        
        if (!$tableId || !$status) {
            log_message('error', 'Missing table_id or status');
            return $this->response->setJSON(['error' => 'Missing required parameters'])->setStatusCode(400);
        }

        try {
            // 1. Prepare the basic update for date and time
            $updateData = ['status' => $status];
            
            // Add reservation details if status is reserved
            if ($status === 'reserved') {
                $reservationTime = $this->request->getPost('reservation_time') ?: null;
                $customerName = $this->request->getPost('customer_name') ?: '';
                
                // 2. Save time if provided, otherwise null
                $updateData['reservation_time'] = !empty($reservationTime) ? $reservationTime : null;
                // 3. Save Name OR 'Guest' if empty
                $updateData['customer_name'] = !empty($customerName) ? $customerName : 'Guest';
            }
            else{
                // 4. AUTO-CLEAR: If status is NOT reserved, wipe the old data
                $updateData['reservation_time'] = null;
                $updateData['customer_name'] = null;
            }

            log_message('debug', 'Update data: ' . json_encode($updateData));

            $result = $this->tenantDb->table('restaurant_tables')
                          ->where('id', $tableId)
                          ->update($updateData);
            // $affectedRows = $this->tenantDb->affectedRows();
            // log_message('debug', "Affected rows AFTER update: {$affectedRows}");
            // log_message('debug', "Table ID: {$tableId}, Tenant ID: {$this->tenantId}");              

            log_message('debug', 'Database update result: ' . ($result ? 'success' : 'failed'));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table status updated successfully',
                'table_id' => $tableId,
                'new_status' => $status
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Exception in updateTableStatus: ' . $e->getMessage());
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }
}