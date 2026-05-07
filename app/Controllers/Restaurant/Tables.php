<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Tables extends BaseRestaurantController {

    public function tables()
    {
        $tables = $this->tenantDb->table('restaurant_tables')
                                ->where('is_active', 1)
                                ->orderBy('table_number', 'ASC')
                                ->get()
                                ->getResult();
        
        usort($tables, function($a, $b) {
            return (int)$a->table_number - (int)$b->table_number;
        });

        $totalTables      = count($tables);
        $availableTables  = 0;
        $occupiedTables   = 0;
        $reservedTables   = 0;
        $cleaningTables   = 0;
        $totalCapacity    = 0;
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
            }
        }

        $occupiedIds = array_map('intval', array_column($tables, 'id'));
        $latestOrders = [];
        if (!empty($occupiedIds)) {
            $rows = $this->tenantDb->query(
                "SELECT o.table_id, o.order_number
                 FROM orders o
                 INNER JOIN (
                     SELECT table_id, MAX(id) AS max_id
                     FROM orders
                     WHERE table_id IN (" . implode(',', $occupiedIds) . ")
                     AND status != 'cancelled'
                     GROUP BY table_id
                 ) latest ON o.id = latest.max_id"
            )->getResult();
            foreach ($rows as $row) {
                $latestOrders[$row->table_id] = $row->order_number;
            }
        }
        foreach ($tables as $table) {
            $table->latest_order_id = $latestOrders[$table->id] ?? null;
        }

        // Next available table number (skips used ones)
        $allTables = $this->tenantDb->table('restaurant_tables')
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

        // Soft-deleted tables for restore feature
        $deletedTables = $this->tenantDb->table('restaurant_tables')
                                    ->where('is_active', 0)
                                    ->orderBy('table_number', 'ASC')
                                    ->get()
                                    ->getResult();
        
        usort($deletedTables, function($a, $b) {
            return (int)$a->table_number - (int)$b->table_number;
        });

        $data = [
            'title'             => 'Table Management - ' . $this->tenantConfig->restaurant_name,
            'page_title'        => 'Table Management',
            'tenant'            => $this->tenantConfig,
            'tenant_slug'       => $this->tenantId,
            'current_user'      => $this->currentUser,
            'restaurant_tables' => $tables,
            'deleted_tables'    => $deletedTables,
            'next_table_number' => $nextTableNumber,
            'current_date'      => date('Y-m-d'),
            'current_time'      => date('H:i'),
            'stats' => [
                'total_tables'     => $totalTables,
                'available_tables' => $availableTables,
                'occupied_tables'  => $occupiedTables,
                'reserved_tables'  => $reservedTables,
                'cleaning_tables'  => $cleaningTables,
                'total_capacity'   => $totalCapacity,
                'available_capacity' => $availableCapacity,
                'occupancy_rate'   => $totalTables > 0
                    ? round(($occupiedTables / $totalTables) * 100, 1)
                    : 0,
            ],
        ];

        return $this->loadTenantView('restaurant/tables', $data);
    }

    public function saveTable()
    {
        $tableId     = $this->request->getPost('table_id');
        $tableNumber = (int)$this->request->getPost('table_number');
        $status      = $this->request->getPost('status');

        // Prevent duplicate table numbers on create
        if (!$tableId) {
            $existingTable = $this->tenantDb->table('restaurant_tables')
                                        ->where('table_number', $tableNumber)
                                        ->where('is_active', 1)
                                        ->get()
                                        ->getRow();
            
            if ($existingTable) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Table number ' . $tableNumber . ' already exists. Use a different number or restore the deleted table.',
                ]);
            }
        }

        // Combine reservation date + time into datetime string
        $reservationDateTime = null;
        if ($status === 'reserved') {
            $resDate = $this->request->getPost('reservation_date');
            $resTime = $this->request->getPost('reservation_time');
            if (!empty($resDate) && !empty($resTime)) {
                $reservationDateTime = $resDate . ' ' . $resTime . ':00';
            }
        }

        $data = [
            'table_number'     => $tableNumber,
            'capacity'         => $this->request->getPost('capacity'),
            'location'         => $this->request->getPost('location'),
            'status'           => $status,
            'is_active'        => 1,
            'customer_name'    => ($status === 'reserved')
                                    ? $this->request->getPost('customer_name')
                                    : null,
            'reservation_time' => $reservationDateTime,
        ];

        try {
            if ($tableId) {
                $this->tenantDb->table('restaurant_tables')
                            ->where('id', $tableId)
                            ->update($data);
                $message = 'Table #' . $tableNumber . ' updated successfully!';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->tenantDb->table('restaurant_tables')->insert($data);
                $message = 'Table #' . $tableNumber . ' created successfully!';
            }

            return $this->response->setJSON(['success' => true, 'message' => $message]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deleteTable()
    {
        $tableId = $this->request->getPost('table_id');

        try {
            $this->tenantDb->table('restaurant_tables')
                        ->where('id', $tableId)
                        ->update(['is_active' => 0]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table deleted successfully',
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    public function restoreTable()
    {
        $tableId = $this->request->getPost('table_id');

        try {
            $this->tenantDb->table('restaurant_tables')
                        ->where('id', $tableId)
                        ->update(['is_active' => 1]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table restored successfully',
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    public function updateTableStatus()
    {
        log_message('debug', 'updateTableStatus called');
        log_message('debug', 'Post data: ' . json_encode($this->request->getPost()));

        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $tableId = $this->request->getPost('table_id');
        $status  = $this->request->getPost('status');

        if (!$tableId || !$status) {
            return $this->response->setJSON(['error' => 'Missing required parameters'])->setStatusCode(400);
        }

        try {
            $updateData = ['status' => $status];

            if ($status === 'reserved') {
                $reservationTime = $this->request->getPost('reservation_time') ?: null;
                $customerName    = $this->request->getPost('customer_name') ?: 'Guest';
                $updateData['reservation_time'] = !empty($reservationTime) ? $reservationTime : null;
                $updateData['customer_name']    = $customerName;
            } else {
                // Clear reservation data when status is not reserved
                $updateData['reservation_time'] = null;
                $updateData['customer_name']    = null;
            }

            $this->tenantDb->table('restaurant_tables')
                          ->where('id', $tableId)
                          ->update($updateData);

            return $this->response->setJSON([
                'success'    => true,
                'message'    => 'Table status updated successfully',
                'table_id'   => $tableId,
                'new_status' => $status,
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Exception in updateTableStatus: ' . $e->getMessage());
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }
}