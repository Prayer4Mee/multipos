<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Inventory extends BaseRestaurantController {
// Note: You're about to go down inventory system
    public function inventory()
    {
        // Get inventory items from database
        $inventoryItems = [];
        $summaryStats = [
            'total_items' => 0,
            'in_stock' => 0,
            'low_stock' => 0,
            'out_of_stock' => 0
        ];

        try {
            $inventoryItems = $this->tenantDb->table('inventory_items')
                                           ->where('tenant_id', $this->tenantId)
                                           ->where('is_active', 1)
                                           ->orderBy('category, item_name')
                                           ->get()
                                           ->getResult();

            // Calculate summary statistics
            foreach ($inventoryItems as $item) {
                $summaryStats['total_items']++;
                if ($item->current_stock == 0) {
                    $summaryStats['out_of_stock']++;
                } elseif ($item->current_stock <= $item->reorder_level) {
                    $summaryStats['low_stock']++;
                } else {
                    $summaryStats['in_stock']++;
                }
            }
        } catch (\Exception $e) {
            log_message('error', "Error loading inventory: " . $e->getMessage());
            $inventoryItems = [];
        }

        $data = [
            'title' => 'Inventory - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Inventory',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'inventory_items' => $inventoryItems,
            'summary_stats' => $summaryStats
        ];
        return $this->loadTenantView('restaurant/inventory', $data);
    }
    /**
    * Add new inventory item via AJAX
    */
    public function addInventoryItem()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
                ])->setStatusCode(400);
        }
        // Let's update that!
        $rules = [
            'item_name' => 'required|min_length[3]|max_length[100]',
            'category' => 'required|min_length[3]|max_length[50]',
            'current_stock' => 'required|decimal',
            'reorder_level' => 'required|decimal',
            'unit_cost' => 'required|decimal'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'error' => $this->validator->getErrors()
                ])->setStatusCode(400);
        }

        try {
            // Check for duplicate item name/item_code
            $duplicateCheck = $this->tenantDb->table('inventory_items')
                                           ->where('tenant_id', $this->tenantId)
                                           ->groupStart()
                                           ->where('item_name', $this->request->getPost('item_name'))
                                           ->orWhere('item_code', $this->request->getPost('item_code'))
                                           ->groupEnd()
                                           ->get()
                                           ->getRow();

            if ($duplicateCheck) {
                return $this->response->setJSON([
                    'error' => 'item_name or item_code already exists'
                    ])->setStatusCode(400);
            }

            $inventoryItemData = [
                'tenant_id' => $this->tenantId,
                'item_name' => $this->request->getPost('item_name'),
                'item_code' => $this->request->getPost('item_code') ?: null,
                'category' => $this->request->getPost('category'),
                'unit_of_measure' => $this->request->getPost('unit_of_measure') ?: null,
                'current_stock' => $this->request->getPost('current_stock'),
                'reorder_level' => $this->request->getPost('reorder_level'),
                'unit_cost' => $this->request->getPost('unit_price'),
                'supplier_id' => $this->request->getPost('supplier_id') ?: null,
                'storage_location' => $this->request->getPost('storage_location') ?: null,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // Insert Inventory Item
            $this->tenantDb->table('inventory_items')
                        ->insert($inventoryItemData);
            $itemId = $this->tenantDb->insertID;

            // // Update inventory
            // $result = $this->tenantDb->table('inventory_items')
            //                        ->where('id', $inventoryId)
            //                        ->where('tenant_id', $this->tenantId)
            //                        ->update($updateData);
            
            // if (!$result) {
            return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Inventory item added successfully',
                    'item_id' => $itemId
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Inventory add error: ' . $e->getMessage());
            return $this->response->setJSON([
                'error' => 'An error occurred while adding inventory item'
                ])->setStatusCode(500);
        }
    }
    /**
    * Update inventory items
    */ 
    public function updateInventoryStock($inventoryId = null)
    {
        // if (!$inventoryId) {
        //     return $this->response->setJSON([
        //         'error' => 'Inventory ID is required'
        //     ])->setStatusCode(400);
        // }
         if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
                ])->setStatusCode(400);
        }
        $id = (int) $this->request->getPost('inventory_id');
        
        if (!$id) {
            return $this->response->setJSON([
                'error' => 'Inventory ID is required'
            ])->setStatusCode(400);
        }

        log_message('info', "Looking for inventory ID: $id in tenant: $this->tenantId");
        
        $rules = [
            'new_stock' => 'required|numeric|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'error' => $this->validator->getErrors()
            ])->setStatusCode(400);       
        }

        try {
            // Check if item exists - use $id not $inventoryId
            $existingItem = $this->tenantDb->table('inventory_items')
                                        ->where('id', $id)
                                        ->where('tenant_id', $this->tenantId)
                                        ->get()
                                        ->getRow();

            log_message('info', "Found item: " . json_encode($existingItem));

            if (!$existingItem) {
                return $this->response->setJSON([
                    'error' => 'Inventory item not found'
                ])->setStatusCode(404);
            }

            $newStock = $this->request->getPost('new_stock');
            $reason = $this->request->getPost('reason') ?: null;
            
            $updateData = [
                'current_stock' => $newStock,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // Update inventory item - use $id not $inventoryId
            $result = $this->tenantDb->table('inventory_items')
                                ->where('id', $id)
                                ->where('tenant_id', $this->tenantId)
                                ->update($updateData);

            if ($result) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Inventory stock updated successfully',
                    'new_stock' => $newStock,
                    'csrf' => csrf_hash()
                ]);
            } else {
                return $this->response->setJSON([
                    'error' => 'Failed to update inventory item'
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', 'Inventory update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'error' => 'An error occurred while updating inventory stock'
            ])->setStatusCode(500);
        }
    }

    /**
    * Delete inventory item
    */
    public function deleteInventoryItem($inventoryId = null){
        if (!$this->request->isAJAX()){
            return $this->response->setJSON([
                'error' => 'Invalid Request'
                ])->setStatusCode(400);
        }
        // initializes - Get ID from route parameter or POST data
        $id = $inventoryId;

        if (!$id) {
            return $this->response->setJSON
            (['success' => false, 
            'error' => 'Inventory ID is required!'
            ])->setStatusCode(400);
        }

        try {
            // Get inventory item to ensure it exists
            // Get id to ensure it exist
            $item = $this->tenantDb->table('inventory_items')
                                    ->where('id', $id)
                                    ->where('tenant_id', $this->tenantId)
                                    ->get()
                                    ->getRow();
            if (!$item) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Inventory item not found!'
                ])->setStatusCode(404); 
            }
            // Delete inventory item                        
            $this->tenantDb->table('inventory_items')
                        ->where('id', $id)
                        ->where('tenant_id', $this->tenantId)
                        ->delete();

            return $this->response->setJSON([
                'success' => true,
                'message' => "Inventory member {$item->item_name} {$item->item_code} deleted successfully"
                ]);
                
        } catch (\Exception $e) {
            log_message('error', 'Inventory deletion error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false, 
                'error' => $e->getMessage()
                ])->setStatusCode(500);
        }
    }
}