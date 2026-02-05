<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Pos extends BaseRestaurantController
{
    /**
     * POS main interface
     */
    public function index()
    {
        $this->requireRole(['manager', 'cashier', 'waiter']);

        $data = [
            'title' => 'Point of Sale',
            'tenant' => (object) [
                'tenant_slug' => $this->tenantId,
                'restaurant_name' => $this->tenantConfig->restaurant_name ?? 'Restaurant'
            ],
            'current_user' => $this->currentUser
        ];

        return view('restaurant/pos', $data);
    }
    // From Dashboard
    public function pos()
    {
        // Get menu categories from database
        $menuCategories = $this->tenantDb->table('menu_categories')
                                        ->where('is_active', 1)
                                        ->orderBy('display_order')
                                        ->get()
                                        ->getResult();
        
        // Get menu items from database
        $menuItems = $this->tenantDb->table('menu_items mi')
                                   ->select('mi.*, mc.name as category_name')
                                   ->join('menu_categories mc', 'mi.category_id = mc.id')
                                   ->where('mi.is_available', 1)
                                   ->orderBy('mc.display_order, mi.display_order')
                                   ->get()
                                   ->getResult();
        
        // Get available tables
        $tables = $this->tenantDb->table('restaurant_tables')
                                ->where('status', 'available')
                                ->orderBy('table_number', 'ASC')
                                ->get()
                                ->getResult();

        $data = [
            'title' => 'POS Terminal - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'POS Terminal',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'menu_categories' => $menuCategories,
            'menu_items' => $menuItems,
            'restaurant_tables' => $tables
        ];
        return view('restaurant/pos', $data);
    }


    // /**
    //  * New Order page
    //  */
    // public function newOrder()
    // {
    //     // 임시로 인증 체크 우회
    //     $this->requireRole(['manager', 'cashier', 'waiter']);

    //     $data = [
    //         'title' => 'New Order',
    //         'tenant' => $this->tenantConfig, 
    //         'current_user' => $this->currentUser
    //         ];
    //     return $this->loadTenantView('new_order', $data);
    // }

    // /**
    //  * Create new order
    //  */
    // public function createOrder()
    // {
    //     $this->requireRole(['manager', 'cashier', 'waiter']);

    //     $rules = [
    //         'table_id' => 'required|integer',
    //         'items' => 'required',
    //         'total_amount' => 'required|decimal',
    //         'customer_name' => 'permit_empty',
    //         'order_type' => 'permit_empty'
    //     ];

    //     if (!$this->validate($rules)) {
    //         return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
    //     }

    //     try {
    //         $this->tenantDb->transStart();

    //         // Generate order number
    //         $orderNumber = $this->generateOrderNumber();

    //         // Create order
    //         $orderData = [
    //             'order_number' => $orderNumber,
    //             'table_id' => $this->request->getPost('table_id'),
    //             'customer_name' => $this->request->getPost('customer_name'),
    //             'order_type' => $this->request->getPost('order_type') ?? 'dine_in',
    //             'order_source' => 'pos',
    //             'guest_count' => $this->request->getPost('guest_count') ?? 1,
    //             'waiter_id' => $this->request->getPost('waiter_id') ?? $this->currentUser->id,
    //             'cashier_id' => $this->currentUser->id,
    //             'special_instructions' => $this->request->getPost('special_instructions'),
    //             'subtotal' => $this->request->getPost('subtotal'),
    //             'service_charge' => $this->request->getPost('service_charge'),
    //             'vat_amount' => $this->request->getPost('vat_amount'),
    //             'total_amount' => $this->request->getPost('total_amount'),  // Match the database column
    //             'status' => 'confirmed',
    //             'ordered_at' => date('Y-m-d H:i:s')
    //         ];

    //         $orderId = $this->tenantDb->table('orders')->insert($orderData, true);

    //         // Add order items
    //         $items = json_decode($this->request->getPost('items'), true);
    //         foreach ($items as $item) {
    //             $orderItemData = [
    //                 'order_id' => $orderId,
    //                 'menu_item_id' => $item['id'],
    //                 'quantity' => $item['quantity'],
    //                 'unit_price' => $item['price'],  // Added
    //                 'subtotal' => $item['price'] * $item['quantity'],  // Added
    //                 'special_instructions' => $item['special_instructions'] ?? null
    //             ];

    //             $this->tenantDb->table('order_items')->insert($orderItemData);
    //         }

    //         // Update table status
    //         // Change 'tables' to 'restaurant_tables' because that's the correct name of the db
    //         $this->tenantDb->table('restaurant_tables')
    //                       ->where('id', $orderData['table_id'])
    //                       ->update([
    //                           'current_order_id' => $orderId
    //                       ]);

    //         $this->tenantDb->transComplete();

    //         if ($this->tenantDb->transStatus() === false) {
    //             throw new \Exception('Transaction failed');
    //         }

    //         // Print to kitchen
    //         $this->printToKitchen($orderId);

    //         return $this->jsonResponse([
    //             'success' => true,
    //             'order_id' => $orderId,
    //             'order_number' => $orderNumber,
    //             'message' => 'Order created successfully'
    //         ]);


    //     } catch (\Exception $e) {
    //         $this->tenantDb->transRollback();
    //         return $this->jsonResponse(['error' => $e->getMessage()], 500);
    //     }
    // }
    /**
     * Create new order via AJAX
     */
    public function createOrder()
    {
        // 임시로 CSRF 검증 비활성화
        // if (!$this->request->isAJAX()) {
        //     return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        // }

        try {
            // 데이터베이스 연결 확인
            if (!$this->tenantDb) {
                return $this->response->setJSON(['error' => 'Database connection failed'])->setStatusCode(500);
            }
            
            $this->tenantDb->transStart();

            // Get form data
            $tableId = $this->request->getPost('table_id') ?: $this->request->getGet('table_id');
            $customerName = $this->request->getPost('customer_name') ?: $this->request->getGet('customer_name');
            $items = $this->request->getPost('items') ?: $this->request->getGet('items');
            $subtotal = $this->request->getPost('subtotal') ?: $this->request->getGet('subtotal');
            $serviceCharge = $this->request->getPost('service_charge') ?: $this->request->getGet('service_charge');
            $vat = $this->request->getPost('vat_amount') ?: $this->request->getGet('vat_amount');
            $total = $this->request->getPost('total_amount') ?: $this->request->getGet('total_amount');
            $paymentMethod = $this->request->getPost('payment_method') ?: 'cash';
            
            // Get form data v2 - getVar method
            // $requestMethod = $this->request->getMethod();
            // $tableId = $this->request->getVar('customer_name');
            // $items = $this->request->getVar('items');
            // $subtotal = $this->request->getVar('subtotal');
            // $serviceCharge = $this->request->getVar('service_charge');
            // $vat = $this->request->getVar('vat_amount');
            // $total = $this->request->getVar('total_amount');
            //$paymentMethod = $this->request->getVar('payment_method');

            // 디버깅을 위한 로그
            log_message('info', 'Creating order with data: ' . json_encode([
                'table_id' => $tableId,
                'customer_name' => $customerName,
                'items' => $items,
                'subtotal' => $subtotal,
                'total' => $total,
                'payment_method' => $paymentMethod
            ]));

            // Generate order number
            $orderNumber = 'ORD' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                        
            // Create order
            $orderData = [
                'order_number' => $orderNumber,
                'order_type' => 'dine_in',
                'order_source' => 'pos',
                'table_id' => !empty($tableId) ? $tableId : null,
                'customer_name' => $customerName,
                'subtotal' => (float)$subtotal,
                'service_charge' => (float)$serviceCharge,
                'vat_amount' => (float)$vat, // formerly vat but in db vat_amount
                'total_amount' => (float)$total,
                'status' => 'created',
                'payment_method' => $paymentMethod,  // ✅ ADD THIS LINE
                'payment_status' => 'pending',
                'ordered_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')

            ];
            // Safeguard: Check if table exists
            $currentTable = $this->tenantDb->table('restaurant_tables')
                                        ->where('id', $tableId)
                                        ->get()
                                        ->getRow();
            // Added this for safeguarding multiple inserts of tables
            if (!$currentTable) {
                return $this->response->setJSON([
                    'error' => 'Table not Found'
                ])->setStatusCode(404);
            }
            if ($currentTable->status !== 'available') {
                return $this->response->setJSON([
                    'error' => 'Table is already '. $currentTable->status,
                    'message' => 'Please select another table or update its status to available.'
                ])->setStatusCode(400);
            }

            // Change this to the other method
            // $orderId = $this->tenantDb->table('orders')->insert($orderData);
            // New method is this:
            $this->tenantDb->table('orders')->insert($orderData);
            $orderId = $this->tenantDb->insertID();
            // ADD THIS: Link the order to the table in the bridge table
            if (!empty($tableId)) {
                $this->tenantDb->table('order_tables')->insert([
                    'order_id' => $orderId,
                    'table_id' => $tableId,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            // Add order items
            // Problem Here: The JS sends an array but the code is trying to use json_decode
            // json_decode expects a string. so we need to fix that. From:
            // $itemsArray = json_decode($items, true);
            // To:
            $itemsArray = is_array($items) ? $items : json_decode($items, true);
            if ($itemsArray) {
                foreach ($itemsArray as $item) {
                    $itemData = [
                        'order_id' => $orderId,
                        'menu_item_id' => $item['id'],
                        'item_name' => $item['name'],
                        'unit_price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'total_price' => round($item['price'] * $item['quantity'], 2),
                        'kitchen_status' => 'pending'
                    ];
                    $this->tenantDb->table('order_items')->insert($itemData);
                }
            }

            // Get table number for kitchen orders
            $table = $this->tenantDb->table('restaurant_tables')
                                  ->where('id', $tableId)
                                  ->get()
                                  ->getRow();

            // Add to kitchen orders
            $kitchenOrderData = [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'table_number' => $table ? $table->table_number : null,
                'customer_name' => $customerName,
                'status' => 'pending',
                'priority' => 'normal',
                'estimated_time' => 15
            ];
            $this->tenantDb->table('kitchen_orders')->insert($kitchenOrderData);

            // Update table status
            $this->tenantDb->table('restaurant_tables')
                          ->where('id', $tableId)
                          ->update(['status' => 'occupied']);

            $this->tenantDb->transComplete();

            if ($this->tenantDb->transStatus() === false) {
                return $this->response->setJSON(['error' => 'Transaction failed'])
                ->setStatusCode(500);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Order created successfully',
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                // Redirecting
                'redirect_url' => base_url("restaurant/" . ($this->tenantConfig->tenant_slug ?? 'default'). "/payment" . $orderId)
            ]);

        } // Inside your Controller's create-order method catch block:
        catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Transaction failed',
                'debug' => $e->getMessage(), // See the actual error (e.g., "Column 'X' not found")
                'db_error' => $this->tenantDb->error() // See the specific SQL error
            ]);
        }
    }
    /**
     * Add new order
     */
    public function newOrder()
    {

        // Get menu categories
        $menuCategories = $this->tenantDb->table('menu_categories')
                                        ->where('tenant_id', $this->tenantId)
                                        ->where('is_active', 1)
                                        ->orderBy('display_order')
                                        ->get()
                                        ->getResult();
        
        // Get menu items
        $menuItems = $this->tenantDb->table('menu_items as mi')
                                ->select('mi.*, mc.name as category_name')
                                ->join('menu_categories as mc', 'mi.category_id = mc.id')
                                ->where('mi.tenant_id', $this->tenantId)
                                ->where('mi.is_available', 1)
                                ->orderBy('mc.display_order, mi.display_order')
                                ->get()
                                ->getResult();
        
        // Get tables
        $tables = $this->tenantDb->table('restaurant_tables')
                                ->where('tenant_id', $this->tenantId)
                                ->where('is_active', 1)
                                ->orderBy('table_number', 'ASC')
                                ->get()
                                ->getResult();

        // Get tables from database
        $tables = $this->tenantDb->table('restaurant_tables')
                                ->where('tenant_id', $this->tenantId)
                                ->where('is_active', 1)
                                ->orderBy('table_number', 'ASC')
                                ->get()
                                ->getResult();
        
        // Sort numerically
        usort($tables, function($a, $b) {
            return (int)$a->table_number - (int)$b->table_number;
        });
        
        $data = [
            'title' => 'New Order',
            'page_title' => 'New Order',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'tables' => $tables,
            'menu_categories' => $menuCategories, 
            'menu_items' => $menuItems,            
            'tables' => $tables,                   
        ];
        
        return view('restaurant/new_order', $data);
    }

    /**
     * Get menu categories
     */
    private function getMenuCategories(): array
    {
        return $this->tenantDb->table('menu_categories')
                             ->where('is_active', 1)
                             ->orderBy('display_order')
                             ->get()
                             ->getResult();
    }

    /**
     * Get menu items
     */
    private function getMenuItems(): array
    {
        return $this->tenantDb->table('menu_items mi')
                             ->select('mi.*, mc.name as category_name')
                             ->join('menu_categories mc', 'mi.category_id = mc.id')
                             ->where('mi.is_active', 1)
                             ->where('mi.is_available', 1)
                             ->orderBy('mc.display_order, mi.display_order')
                             ->get()
                             ->getResult();
    }

    /**
     * Get tables
     */
    private function getTables(): array
    {
        return $this->tenantDb->table('restaurant_tables') // Change the name from 'tables to 'restaurant_tables'
                             ->where('is_active', 1)
                             ->orderBy('table_number')
                             ->get()
                             ->getResult();
    }

    /**
     * Get active orders
     */
    private function getActiveOrders(): array
    {
        return $this->tenantDb->table('orders o')
                             ->select('o.*, t.table_number')
                             ->join('restaurant_tables t', 'o.table_id = t.id', 'left')// fix tables to restaurant_tables
                             ->whereIn('o.status', ['pending', 'confirmed', 'preparing'])
                             ->orderBy('o.ordered_at', 'DESC')
                             ->get()
                             ->getResult();
    }

    /**
     * Generate order number
     */
    private function generateOrderNumber(): string
    {
        $prefix = $this->tenantConfig->order_number_prefix ?? 'TP';
        $date = date('Ymd');
        
        $lastOrder = $this->tenantDb->table('orders')
                                   ->where('order_number LIKE', "{$prefix}{$date}%")
                                   ->orderBy('order_number', 'DESC')
                                   ->limit(1)
                                   ->get()
                                   ->getRow();

        if ($lastOrder) {
            $lastNumber = intval(substr($lastOrder->order_number, -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return $prefix . $date . $newNumber;
    }
    /**
     * Get all paid orders for Print Paid Receipts feature
     */
    public function paidOrders()
    {
        $this->requireRole(['manager', 'cashier', 'waiter']);

        if (!$this->request->isAJAX()) {
            return $this->jsonResponse(['error' => 'Invalid request method'], 400);
        }

        try {
            $orders = $this->tenantDb->table('orders o')
                ->select('o.*, rt.table_number')
                ->join('restaurant_tables rt', 'o.table_id = rt.id', 'left')
                ->where('o.payment_status', 'paid')
                ->orderBy('o.completed_at', 'DESC')
                ->get()
                ->getResult();

            foreach ($orders as $order) {
                $order->items = $this->tenantDb->table('order_items oi')
                    ->select('oi.*, COALESCE(mi.name, oi.item_name) as menu_item_name')
                    ->join('menu_items mi', 'oi.menu_item_id = mi.id', 'left')
                    ->where('oi.order_id', $order->id)
                    ->get()
                    ->getResult();
            }

            log_message('info', 'Paid orders count: ' . count($orders));

            return $this->jsonResponse([
                'success' => true,
                'orders' => $orders
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Failed to get paid orders: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Test method
     */
    // public function test()
    // {
    //     return $this->jsonResponse([
    //         'success' => true,
    //         'message' => 'POS controller is working',
    //         'tenant' => $this->tenantId ?? 'unknown'
    //     ]);
    // }
    /**
     * Get current active orders for POS
     */
    // public function currentOrders()
    // {
    //     $this->requireRole(['manager', 'cashier', 'waiter', 'owner']);
        
    //     if ($this->request->getMethod() !== 'get') {
    //         return $this->jsonResponse(['error' => 'Invalid request method'], 405);
    //     }

    //     try {
    //         $orderModel = new \App\Models\Tenant\OrderModel();
    //         $orderModel->setDB($this->tenantDb);
    //         $orders = $orderModel->getOrdersWithDetails();

            
            
    //         return $this->jsonResponse([
    //             'success' => true,
    //             'orders' => $orders
    //         ]);

    //     } catch (\Exception $e) {
    //         log_message('error', 'Error fetching current orders: ' . $e->getMessage());
    //         return $this->jsonResponse(['error' => $e->getMessage()], 500);
    //     }
    // }
    // Take note: below is POS System - this is the left side
    public function currentOrders()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        try {
            // 통합 주문 시스템 사용
            $orderModel = new \App\Models\Tenant\OrderModel();
            // Set the database connection for the model
            $orderModel->setDB($this->tenantDb);
           
            // 활성 주문만 필터링 (완료되지 않은 주문)
            // Get ACTIVE orders only (not paid, not completed)
            $orders = $this->tenantDb->table('orders as o')
                                ->select('o.*, rt.table_number, COUNT(oi.id) as item_count')
                                ->join('restaurant_tables rt', 'o.table_id = rt.id', 'left')
                                ->join('order_items oi', 'o.id = oi.order_id', 'left')
                                ->where('o.payment_status !=', 'paid')  // Exclude paid orders
                                ->where('o.status !=', 'completed')     // Exclude completed orders
                                ->where('o.status !=', 'cancelled')     // Exclude cancelled orders
                                ->groupBy('o.id')
                                ->orderBy('o.created_at', 'DESC')
                                ->get()
                                ->getResult();
            
            // Add guest count and items for each order
            foreach ($orders as $order) {
                $order->guest_count = $order->guest_count ?? null;
                $order->items = $this->tenantDb->table('order_items as oi')
                                            ->select('oi.*, mi.name as menu_item_name')
                                            ->join('menu_items mi', 'oi.menu_item_id = mi.id', 'left')
                                            ->where('oi.order_id', $order->id)
                                            ->get()
                                            ->getResult();
            }
            // // Filter out orders that are already paid
            // $orders = array_filter($orders, function($order) {
            //     $status = property_exists($order, 'payment_status') ? strtolower($order->payment_status) : '';
            //     return $status !== 'paid';
            // });

            return $this->response->setJSON([
                'success' => true,
                'orders' => $orders
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Failed to get current orders: ' . $e->getMessage());
            return $this->response->setJSON(['error' => 'Failed to load orders'])->setStatusCode(500);
        }
    }
    /**
     * Get order details
     */
    // public function orderDetails($orderId)
    // {

    //     $this->requireRole(['manager', 'cashier', 'waiter']);

    //     try {
    //         // Get order details
    //         $order = $this->tenantDb->table('orders o')
    //                                ->select('o.*, t.table_number')
    //                                ->join('restaurant_tables rt', 'o.table_id = rt.id', 'left') //fix tables to restaurant_tables
    //                                ->where('o.id', $orderId)
    //                                ->get()
    //                                ->getRow();
                                   

            
    //         if (!$order) {
    //             return $this->jsonResponse(['error' => 'Order not found'], 404);
    //         }
            

    //         // Get order items with fallback to item_name
    //         $orderItems = $this->tenantDb->table('order_items as oi')
    //                                     ->select('oi.*, mi.name as menu_item_name, mi.unit_price as menu_item_price')
    //                                     ->join('menu_items mi', 'oi.menu_item_id = mi.id', 'left')
    //                                     ->where('oi.order_id', $orderId)
    //                                     ->get()
    //                                     ->getResult();

    //         // Use item_name if menu_item_name is null
    //         foreach ($orderItems as $item) {
    //             if (empty($item->menu_item_name)) {
    //                 $item->menu_item_name = $item->item_name; // fallback if menu_item missing
    //             }
    //         }

    //         // Format the response
    //         $order->items = $orderItems;

    //         return $this->jsonResponse([
    //             'success' => true,
    //             'order' => $order
    //         ]);

    //     } catch (\Exception $e) {
    //         log_message('error', 'Error fetching order details: ' . $e->getMessage());
    //         return $this->jsonResponse(['error' => $e->getMessage()], 500);
    //     }
    // }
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
     * Print order to kitchen
     */
    private function printToKitchen(int $orderId): void
    {
        // Get kitchen printers
        $printers = $this->tenantDb->table('printers')
                                  ->where('type', 'kitchen')
                                  ->where('is_active', 1)
                                  ->get()
                                  ->getResult();

        // Get order details
        $order = $this->tenantDb->table('orders o')
                               ->select('o.*, t.table_number')
                               ->join('restaurant_tables t', 'o.table_id = t.id', 'left') //fix tables to restaurant_tables
                               ->where('o.id', $orderId)
                               ->get()
                               ->getRow();

        $orderItems = $this->tenantDb->table('order_items oi')
                                    ->select('oi.*, mi.kitchen_station')
                                    ->join('menu_items mi', 'oi.menu_item_id = mi.id')
                                    ->where('oi.order_id', $orderId)
                                    ->get()
                                    ->getResult();

        foreach ($printers as $printer) {
            // Filter items by kitchen station if configured
            $stationsToProcess = json_decode($printer->kitchen_stations ?? '[]', true);
            
            if (empty($stationsToProcess)) {
                // Print all items if no station filter
                $itemsToPrint = $orderItems;
            } else {
                // Filter items by station
                $itemsToPrint = array_filter($orderItems, function($item) use ($stationsToProcess) {
                    return in_array($item->kitchen_station, $stationsToProcess);
                });
            }

            if (!empty($itemsToPrint)) {
                $this->sendToKitchenPrinter($printer, $order, $itemsToPrint);
            }
        }
    }

    /**
     * Send order to kitchen printer
     */
    private function sendToKitchenPrinter(object $printer, object $order, array $items): void
    {
        // Kitchen printer implementation would go here
        // This could use ESC/POS commands or a printing service
        
        // Log the print job
        log_message('info', "Kitchen order printed for Order #{$order->order_number} to printer {$printer->name}");
    }
}