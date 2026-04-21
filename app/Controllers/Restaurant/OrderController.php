<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;
use App\Models\Tenant\OrderModel;

/**
 * 통합 주문 관리 컨트롤러
 * 모든 페이지에서 동일한 주문 데이터를 제공
 */
class OrderController extends BaseRestaurantController
{    
    /**
     * 주문 목록 조회 (모든 페이지에서 사용)
     */
    public function getOrders()
    {
        try {
            $filters = [
                'status' => $this->request->getGet('status'),
                'order_type' => $this->request->getGet('order_type'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
                'table_id' => $this->request->getGet('table_id'),
                'waiter_id' => $this->request->getGet('waiter_id')
            ];
            
            // 빈 값 제거
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });
            
            $orders = $this->orderModel->getOrdersWithDetails($filters);
            
            return $this->jsonResponse([
                'success' => true,
                'orders' => $orders,
                'total' => count($orders)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController getOrders error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    // To check Order Details when you click and show you the details on the right side
    public function orderDetails($orderId)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        
        try {
            // Get order details
            $order = $this->tenantDb->table('orders')
                            ->where('id', $orderId)
                            ->get()
                            ->getRow();

            log_message('info', "Order found: " . ($order ? "YES" : "NO"));
            if (!$order) {
                return $this->response->setJSON(['error' => 'Order not found'])->setStatusCode(404);
            }

            // ============================================
            // Get table number separately (if table_id exists)
            // ============================================
            if ($order->table_id) {
                $table = $this->tenantDb->table('restaurant_tables')
                                    ->where('id', $order->table_id)
                                    ->get()
                                    ->getRow();
                
                if ($table) {
                    $order->table_number = $table->table_number;
                } else {
                    $order->table_number = null;
                }
            } else {
                $order->table_number = null;
            }
            log_message('info', "Table number: " . ($order->table_number ?? 'NULL'));

            // ============================================
            // Get order items
            // ============================================
            $order->items = $this->tenantDb->table('order_items as oi')
                                    ->select('oi.*, mi.name as menu_item_name')
                                    ->join('menu_items mi', 'oi.menu_item_id = mi.id', 'left')
                                    ->where('oi.order_id', $orderId)
                                    ->get()
                                    ->getResult();
            
            // DEBUG LOGS (BEFORE return!)
            log_message('info', "Items Count: " . count($order->items));
            log_message('info', "Items Data: " . json_encode($order->items));

            // RETURN (after all logs!)
            return $this->response->setJSON([
                'success' => true,
                'order' => $order
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Failed to get order details: ' . $e->getMessage());
            log_message('error', 'Exception trace: ' . $e->getTraceAsString());
            return $this->response->setJSON(['error' => 'Failed to load order details'])->setStatusCode(500);
        }
    }
    /**
     * 주문 상세 조회
     */
    public function getOrderDetails($orderId)
    {
        try {
            $order = $this->orderModel->getOrderWithItems($orderId);
            
            if (!$order) {
                return $this->jsonResponse(['error' => 'Order not found'], 404);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'order' => $order
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController getOrderDetails error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    /**
     * Update order type (Dine In, Takeout, Delivery, Drive Through)
     */
    public function updateOrderType()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        
        try {
            $orderId = $this->request->getPost('order_id');
            $newOrderType = $this->request->getPost('order_type');
            
            // Get current order
            $currentOrder = $this->tenantDb->table('orders')
                                        ->where('id', $orderId)
                                        ->get()
                                        ->getRow();

            if (!$currentOrder) {
                return $this->response->setJSON(['error' => 'Order not found'])->setStatusCode(404);
            }
            // Validate order type
            $validTypes = ['dine_in', 'takeout', 'delivery', 'drive_through'];
            if (!in_array($newOrderType, $validTypes)) {
                return $this->response->setJSON(['error' => 'Invalid order type'])->setStatusCode(400);
            }
            
            // If changing FROM dine_in to another type, release the table
            if ($currentOrder->order_type === 'dine_in' && $newOrderType !== 'dine_in') {
                if ($currentOrder->table_id) {
                    // Mark old table as available
                    $this->tenantDb->table('restaurant_tables')
                        ->where('id', $currentOrder->table_id)
                        ->update(['status' => 'available']);
                    
                    // Remove from order_tables bridge
                    $this->tenantDb->table('order_tables')
                        ->where('order_id', $orderId)
                        ->delete();
                }
            }

            // Update ONLY the order type (table is updated separately via updateOrderTable)
            $updated = $this->tenantDb->table('orders')
                        ->where('id', $orderId)
                        ->update(['order_type' => $newOrderType]);

            if ($updated) {
            log_message('info', "Order {$orderId} type updated to {$newOrderType}");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Order type updated successfully',
                'order_type' => $newOrderType
            ]);
            } else {
                return $this->response->setJSON(['error' => 'Failed to update order type'])->setStatusCode(500);
            }
            
            
        } catch (\Exception $e) {
            log_message('error', 'Failed to update order table: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to update table',
                'debug' => $e->getMessage()
            ]);
        }
    }
    /**
 * Update order's table assignment (for Dine In orders)
 */
    public function updateOrderTable()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        
        try {
            $orderId = $this->request->getPost('order_id');
            $newTableId = $this->request->getPost('table_id');
            
            // Get current order
            $currentOrder = $this->tenantDb->table('orders')
                                        ->where('id', $orderId)
                                        ->get()
                                        ->getRow();
            
            if (!$currentOrder) {
                return $this->response->setJSON(['error' => 'Order not found'])->setStatusCode(404);
            }
            
            // If order had a table before, mark it as available
            if ($currentOrder->table_id) {
                $this->tenantDb->table('restaurant_tables')
                    ->where('id', $currentOrder->table_id)
                    ->update(['status' => 'available']);
                
                // Remove from order_tables bridge
                $this->tenantDb->table('order_tables')
                    ->where('order_id', $orderId)
                    ->delete();
            }
            
            // Assign new table
            $this->tenantDb->table('orders')
                        ->where('id', $orderId)
                        ->update(['table_id' => $newTableId]);
        
            // Add to order_tables bridge
            $this->tenantDb->table('order_tables')->insert([
                'order_id' => $orderId,
                'table_id' => $newTableId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Mark table as occupied
            $this->tenantDb->table('restaurant_tables')
                ->where('id', $newTableId)
                ->update(['status' => 'occupied']);
            
            log_message('info', "Order {$orderId} table updated to {$newTableId}");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table updated successfully'
            ]);
        
        } catch (\Exception $e) {
            log_message('error', 'Failed to update order table: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to update table',
                'debug' => $e->getMessage()
            ]);
        }
    }

    /**
    * Get available tables for selection
    */
    public function getAvailableTables()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        
        try {
            $tables = $this->tenantDb->table('restaurant_tables')
                ->where('status', 'available')
                ->orderBy('table_number', 'ASC')
                ->get()
                ->getResult();
            
            return $this->response->setJSON([
                'success' => true,
                'tables' => $tables
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get available tables: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to load tables'
            ]);
        }
    }
    /**
     * Clear order's table assignment (set to NULL for delivery/drive-through)
     */
    public function clearOrderTable()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        
        try {
            $orderId = $this->request->getPost('order_id');
            
            // Get current order
            $currentOrder = $this->tenantDb->table('orders')
                                        ->where('id', $orderId)
                                        ->get()
                                        ->getRow();
            
            if (!$currentOrder) {
                return $this->response->setJSON(['error' => 'Order not found'])->setStatusCode(404);
            }
            
            // If order has a table, release it
            if ($currentOrder->table_id) {
                // Mark table as available
                $this->tenantDb->table('restaurant_tables')
                    ->where('id', $currentOrder->table_id)
                    ->update(['status' => 'available']);
                
                // Remove from order_tables bridge
                $this->tenantDb->table('order_tables')
                    ->where('order_id', $orderId)
                    ->delete();
            }
            
            // Set order's table to NULL
            $this->tenantDb->table('orders')
                        ->where('id', $orderId)
                        ->update(['table_id' => null]);
            
            log_message('info', "Order {$orderId} table cleared");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Table cleared successfully'
            ]);
        
        } catch (\Exception $e) {
            log_message('error', 'Failed to clear order table: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to clear table',
                'debug' => $e->getMessage()
            ]);
        }
    }
    
    // /**
    //  * 주문 생성
    //  */
    // public function createOrder($slug = null)
    // {
    //     try {
    //         $rules = [
    //             'order_type' => 'required|in_list[dine_in,takeout,delivery,drive_through]',
    //             'customer_name' => 'permit_empty|max_length[100]',
    //             'table_ids' => 'permit_empty',
    //             'waiter_id' => 'permit_empty|integer',
    //             'items' => 'permit_empty'
    //         ];
            
    //         if (!$this->validate($rules)) {
    //             return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
    //         }
            
    //         $this->tenantDb->transStart();
            
    //         // 주문 번호 생성
    //         $orderNumber = $this->orderModel->generateOrderNumber();
            
    //         // 주문 기본 정보
    //         $orderData = [
    //             'order_number' => $orderNumber,
    //             'order_type' => $this->request->getPost('order_type'),
    //             'order_source' => 'pos',
    //             'customer_name' => $this->request->getPost('customer_name'),
    //             'customer_phone' => $this->request->getPost('customer_phone'),
    //             'customer_email' => $this->request->getPost('customer_email'),
    //             'waiter_id' => $this->request->getPost('waiter_id'),
    //             'cashier_id' => ($this->currentUser) ? $this->currentUser->id : 0,
    //             'special_instructions' => $this->request->getPost('special_instructions'),
    //             'status' => 'created',
    //             'priority_level' => 'normal',
    //             'payment_status' => 'pending',
    //             'payment_method' => 'cash'
    //         ];
            
    //         $orderId = $this->orderModel->insert($orderData);
            
    //         // 테이블 배정 (다중 테이블 지원)
    //         $tableIds = $this->request->getPost('table_ids');
    //         if ($tableIds) {
    //             if (is_string($tableIds)) {
    //                 $tableIds = json_decode($tableIds, true);
    //             }
    //             foreach ($tableIds as $tableId) {
    //                 $this->orderModel->addTableToOrder($orderId, $tableId);
    //             }
    //         }
            
    //         // 주문 아이템 추가
    //         $items = $this->request->getPost('items');
    //         if (is_string($items)) {
    //             $items = json_decode($items, true);
    //         }
            
    //         $subtotal = 0;
    //         foreach ($items as $item) {
    //             $itemTotal = $item['quantity'] * $item['price'];
    //             $subtotal += $itemTotal;
                
    //             $this->orderModel->addItemToOrder(
    //                 $orderId,
    //                 $item['id'],
    //                 $item['quantity'],
    //                 $item['price'],
    //                 $item['special_instructions'] ?? null
    //             );
    //         }
            
    //         // 주문 총액 계산
    //         $totalAmount = $subtotal; // 서비스 차지, 할인, VAT는 나중에 추가
    //         $this->orderModel->update($orderId, [
    //             'subtotal' => $subtotal,
    //             'total_amount' => $totalAmount
    //         ]);
            
    //         $this->tenantDb->transComplete();
            
    //         if ($this->tenantDb->transStatus() === false) {
    //             throw new \Exception('Transaction failed');
    //         }
            
    //         return $this->jsonResponse([
    //             'success' => true,
    //             'order_id' => $orderId,
    //             'order_number' => $orderNumber,
    //             'message' => 'Order created successfully',
    //             // Added this line
    //             'redirect_url' => base_url("restaurant/{$this->tenantSlug}/payment/{$orderId}")

    //         ]);
            
    //     } catch (\Exception $e) {
    //         $this->tenantDb->transRollback();
    //         log_message('error', 'OrderController createOrder error: ' . $e->getMessage());
    //         return $this->jsonResponse(['error' => $e->getMessage()], 500);
    //     }
    // }
    // /**
    //  * 주문 상태 업데이트
    //  */
    /**
     * Update order status via AJAX
     */
    public function updateOrderStatus()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $orderId = $this->request->getPost('order_id');
        $status = $this->request->getPost('status');

        try {
            $this->tenantDb->transStart();

             // make use of the timestamps in the db
            $timestampMap = [
                'ready'     => 'ready_at',
                'served'    => 'served_at',
                'completed' => 'completed_at',
            ];

            $updateData = ['status' => $status];
            
            if (isset($timestampMap[$status])) {
                $updateData[$timestampMap[$status]] = date('Y-m-d H:i:s');
            }
            
            // Auto-complete: being marked served but payment already done
            if ($status === 'served') {
                $order = $this->tenantDb->table('orders')
                    ->where('id', $orderId)
                    ->get()
                    ->getRow();

                if ($order && $order->payment_status === 'paid') {
                    $updateData['status']       = 'completed';
                    $updateData['completed_at'] = date('Y-m-d H:i:s');
                }
            }

            // Update orders table
            $this->tenantDb->table('orders')
                          ->where('id', $orderId)
                          ->update($updateData);

            // Update kitchen_orders table
            $this->tenantDb->table('kitchen_orders')
                          ->where('order_id', $orderId)
                          ->update(['status' => $status]);

            // Update order_items kitchen_status
            $this->tenantDb->table('order_items')
                          ->where('order_id', $orderId)
                          ->update(['kitchen_status' => $status]);

            // ✅ Release table when order is completed
            if ($updateData['status'] === 'completed') {
                $order = $order ?? $this->tenantDb->table('orders')
                    ->where('id', $orderId)
                    ->get()
                    ->getRow();

                if ($order && $order->table_id) {
                    $this->tenantDb->table('restaurant_tables')
                                ->where('id', $order->table_id)
                                ->update(['status' => 'available']);
                }
            }

            $this->tenantDb->transComplete();

            if ($this->tenantDb->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Order status updated successfully',
                'new_status' => $updateData['status'],
                // whenever I tried to use csrf_token() here, it will renew it
                csrf_token() => csrf_hash() // ← Return new token
            ]);

        } catch (\Exception $e) {
            $this->tenantDb->transRollback();
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }
    
    /**
     * Helper function to recalculate order totals
     */
    private function recalculateOrderTotals($orderId) {
        // Get all items for the order
        $orderItems = $this->tenantDb->table('order_items')
                                        ->where('order_id', $orderId)
                                        ->get()
                                        ->getResult();

        // Calculate subtotal
        $subtotal = 0;
        foreach ($orderItems as $item) {
            $subtotal += $item->total_price;
        }
        
        // Get Service Charge and VAT Rates
        $serviceChargeRate = 0.10; // 10%
        $vatRate = 0.12; // 12%

        $serviceCharge = $subtotal * $serviceChargeRate;
        $vat = ($subtotal + $serviceCharge) * $vatRate;
        $total = $subtotal + $serviceCharge + $vat;

        // Update order totals
        $this->tenantDb->table('orders')
                        ->where('id', $orderId)
                        ->update([
                            'subtotal' => round($subtotal, 2),
                            'service_charge' => round($serviceCharge, 2),
                            'vat_amount' => round($vat, 2),
                            'total_amount' => round($total, 2)
                        ]);
    }
    
    /**
     * 주문 아이템 추가
     */
    /**
     * Add item to existing order via AJAX
     */
    public function addOrderItem() {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request'
            ])->setStatusCode(400);
        }
        
        try {
            $this->tenantDb->transStart();

            $orderId = $this->request->getPost('order_id');
            $menuItemId = $this->request->getPost('menu_item_id');
            $quantity = $this->request->getPost('quantity') ?? 1;

            // Get Menu Item Details
            $menuItem = $this->tenantDb->table('menu_items')
                                        ->where('id', $menuItemId)
                                        ->where('tenant_id', $this->tenantId)
                                        ->get()
                                        ->getRow();
            
            if (!$menuItem) {
                return $this->response->setJSON([
                    'error' => 'Menu item not found!'
                ])->setStatusCode(404);
            }
            
            // Check if the item already exists
            $existingItem = $this->tenantDb->table('order_items')
                                            ->where('order_id', $orderId)
                                            ->where('menu_item_id', $menuItemId)
                                            ->get()
                                            ->getRow();
            
            if ($existingItem) {
                // Update the quantity
                $newQuantity = $existingItem->quantity + (int)$quantity;
                $this->tenantDb->table('order_items')
                                ->where('id', $existingItem->id)
                                ->update([
                                    'quantity' => $newQuantity,
                                    'total_price' => round($existingItem->unit_price * $newQuantity, 2)
                                ]);
                $itemId = $existingItem->id;
            } else {
                // Insert new item data
                $itemData = [
                    'order_id' => $orderId,
                    'menu_item_id' => $menuItemId,
                    'item_name' => $menuItem->name,
                    'unit_price' => $menuItem->price,
                    'quantity' => (int)$quantity,
                    'total_price' => round($menuItem->price * $quantity, 2),
                    'kitchen_status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                $this->tenantDb->table('order_items')->insert($itemData);
                $itemId = $this->tenantDb->insertID();
            }
            
            // Update the Order Totals
            $this->recalculateOrderTotals($orderId);
            
            $this->tenantDb->transComplete();

            if ($this->tenantDb->transStatus() === false) {
                throw new \Exception('Transaction Failed');
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Item added successfully',
                'item_id' => $itemId
            ]);
        }
        catch (\Exception $e) {
            // Prevent partial data updates
            $this->tenantDb->transRollBack();
            return $this->response->setJSON([
                'error' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * 주문 아이템 수량 변경
     */
    public function updateOrderItemQuantity()
    {
        try {
            $rules = [
                'item_id' => 'required|integer',
                'quantity' => 'required|integer|greater_than[0]'
            ];
            
            if (!$this->validate($rules)) {
                return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
            }
            
            $itemId = $this->request->getPost('item_id');
            $quantity = $this->request->getPost('quantity');
            
            $result = $this->orderModel->updateItemQuantity($itemId, $quantity);
            
            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Item quantity updated successfully'
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to update item quantity'], 500);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController updateOrderItemQuantity error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * 주문 아이템 삭제
     */
    public function removeOrderItem()
    {
        try {
            $rules = [
                'item_id' => 'required|integer'
            ];
            
            if (!$this->validate($rules)) {
                return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
            }
            
            $itemId = $this->request->getPost('item_id');
            
            $result = $this->orderModel->removeItemFromOrder($itemId);
            
            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Item removed from order successfully'
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to remove item from order'], 500);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController removeOrderItem error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * 주문에 테이블 추가
     */
    public function addTableToOrder()
    {
        try {
            $rules = [
                'order_id' => 'required|integer',
                'table_id' => 'required|integer'
            ];
            
            if (!$this->validate($rules)) {
                return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
            }
            
            $orderId = $this->request->getPost('order_id');
            $tableId = $this->request->getPost('table_id');
            
            $result = $this->orderModel->addTableToOrder($orderId, $tableId);
            
            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Table added to order successfully'
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to add table to order'], 500);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController addTableToOrder error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * 주문에서 테이블 제거
     */
    public function removeTableFromOrder()
    {
        try {
            $rules = [
                'order_id' => 'required|integer',
                'table_id' => 'required|integer'
            ];
            
            if (!$this->validate($rules)) {
                return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
            }
            
            $orderId = $this->request->getPost('order_id');
            $tableId = $this->request->getPost('table_id');
            
            $result = $this->orderModel->removeTableFromOrder($orderId, $tableId);
            
            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Table removed from order successfully'
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to remove table from order'], 500);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'OrderController removeTableFromOrder error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }


    // Added from the Dashboard.php
    
    /**
     * Get available menu items for adding to order (AJAX)
     */
    public function getMenuItems() {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid Request'
            ])->setStatusCode(400);
        }
        
        try {
            $menuItems = $this->tenantDb->table('menu_items as mi')
                                        ->select('mi.id, mi.name, mi.price, mc.name as category_name')
                                        ->join('menu_categories as mc', 'mi.category_id = mc.id')
                                        ->where('mi.tenant_id', $this->tenantId)
                                        ->where('mi.is_available', 1)
                                        ->orderBy('mc.display_order, mi.display_order')
                                        ->get()
                                        ->getResult();
            
            return $this->response->setJSON([
                'success' => true,
                'items' => $menuItems
            ]);
        } 
        catch (\Exception $e) {
            return $this->response->setJSON([
                'error' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    /**
     * Delete item from order via AJAX
     */
    public function deleteOrderItem() {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request'
            ])->setStatusCode(400);
        }

        try {
            $this->tenantDb->transStart();

            $orderItemId = $this->request->getPost('order_item_id');

            // Get the order item details before deletion
            $orderItem = $this->tenantDb->table('order_items')
                                        ->where('id', $orderItemId)
                                        ->get()
                                        ->getRow();
            
            if (!$orderItem) {
                return $this->response->setJSON([
                    'error' => 'Order item not found'
                ])->setStatusCode(404);
            }
            
            $orderId = $orderItem->order_id;

            // Delete the item
            $this->tenantDb->table('order_items')
                            ->where('id', $orderItemId)
                            ->delete();

            // Recalculate order totals
            $this->recalculateOrderTotals($orderId);
            
            $this->tenantDb->transComplete();

            if ($this->tenantDb->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Item deleted successfully'
            ]);
        } 
        catch (\Exception $e) {
            // Prevent partial data updates
            $this->tenantDb->transRollBack();
            return $this->response->setJSON([
                'error' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    
}
