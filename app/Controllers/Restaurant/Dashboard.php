<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;
use App\Models\Master\TenantModel;

class Dashboard extends BaseRestaurantController
{
    protected $tenantModel;
    protected $tenant;

    public function __construct()
    {
        $this->tenantModel = new TenantModel();
    }
    /**
     * Dashboard System - full
     */
    public function index()
    {
        // Get employee statistics
        $totalEmployees = 0;
        $activeEmployees = 0;
        $employeesByRole = [];

        try {
            // Get employees from main database for this tenant
            $db = \Config\Database::connect('default');
            $employees = $db->table('users')
                           ->where('tenant_id', $this->tenantId)
                           ->where('is_active', 1)
                           ->get()
                           ->getResult();

            $totalEmployees = count($employees);
            $activeEmployees = count(array_filter($employees, function($emp) {
                return $emp->employment_status === 'active';
            }));

            // Group by role
            foreach ($employees as $employee) {
                $role = $employee->role;
                if (!isset($employeesByRole[$role])) {
                    $employeesByRole[$role] = 0;
                }
                $employeesByRole[$role]++;
            }
        } catch (\Exception $e) {
            log_message('error', 'Failed to get employee statistics: ' . $e->getMessage());
        }

        // Get order statistics
        $orderStats = [
            'pending_orders' => 0,
            'preparing_orders' => 0,
            'completed_orders' => 0,
            'today_revenue' => 0
        ];

        $recentOrders = [];

        try {
            // Get order statistics
            $today = date('Y-m-d');
            // Orders today excluding created and cancelled
            $orderStats['orders_today'] = $this->tenantDb->table('orders')
                                                ->where('DATE(ordered_at)', $today)
                                                ->whereNotIn('status', ['created', 'cancelled'])
                                                ->countAllResults();
            // Pending Orders
            $orderStats['pending_orders'] = $this->tenantDb->table('orders')
                                                         ->where('status', 'pending')
                                                         ->where('DATE(ordered_at)', $today)
                                                         ->countAllResults();
            // Preparing Orders
            $orderStats['preparing_orders'] = $this->tenantDb->table('orders')
                                                           ->where('status', 'preparing')
                                                           ->where('DATE(ordered_at)', $today)
                                                           ->countAllResults();
            // Completed Orders - served + paid
            $orderStats['completed_orders'] = $this->tenantDb->table('orders')
                                                           ->where('status', 'completed')
                                                           ->where('payment_status', 'paid') // if needed along with completed status
                                                           ->where('DATE(ordered_at)', $today)
                                                           ->countAllResults();

            // Get active tables available, but not including unavailable
            $active_tables = $this->tenantDb->table('restaurant_tables')
                    ->where('tenant_id', $this->tenantId)
                    ->whereIn('status', ['available','occupied','reserved','cleaning'])
                    ->where('is_active', 1)
                    ->countAllResults();
                    
            // Let's use the one from the BaseRestaurantController.php
            // Get today's revenue
            // $revenueResult = $this->tenantDb->table('orders')
            //                               ->select('SUM(total_amount) as total_revenue')
            //                               ->where('payment_status', 'paid')
            //                               ->where('DATE(ordered_at)', $today)
            //                               ->get()
            //                               ->getRow();
            
            

            // Old Code: Uses inline 
            // $orderStats['today_revenue'] = $revenueResult->total_revenue ?? 0;
            $orderStats['today_revenue'] = $this->getTodayRevenue();

            // Get recent orders with table information
            $recentOrders = $this->tenantDb->table('orders as o')
                                         ->select('o.*, rt.table_number, COUNT(oi.id) as item_count')
                                         ->join('restaurant_tables rt', 'o.table_id = rt.id', 'left')
                                         ->join('order_items oi', 'o.id = oi.order_id', 'left')
                                         ->groupBy('o.id')
                                         ->orderBy('o.created_at', 'DESC')
                                         ->limit(10)
                                         ->get()
                                         ->getResult();

            // Get Employees stats
            $staffMembers = $this->tenantDb->table('staff')
                         ->where('tenant_id', $this->tenantId)
                         ->orderBy('role, first_name')
                         ->get()
                         ->getResult();

            $totalEmployees = count($staffMembers);
            $activeEmployees = count(array_filter($staffMembers, function($staff) {
                return $staff->employment_status === 'active';
            }));

            // Group by role
            $employeesByRole = [];
            foreach ($staffMembers as $staff) {
                $role = $staff->role;
                if (!isset($employeesByRole[$role])) {
                    $employeesByRole[$role] = 0;
                }
                $employeesByRole[$role]++;
            }

        } catch (\Exception $e) {
            log_message('error', 'Failed to get order statistics: ' . $e->getMessage());
            $totalEmployees = 0;
            $activeEmployees = 0;
            $employeesByRole = [];
        }
        
        $data = [
            'title' => 'Restaurant Dashboard - MultiPOS',
            'page_title' => 'Dashboard',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser ?? (object)['role' => 'staff', 'name' => 'Demo User'],
            'employee_stats' => [
                'total_employees' => $totalEmployees,
                'active_employees' => $activeEmployees,
                'employees_by_role' => $employeesByRole
            ],
            'order_stats' => $orderStats,
            'active_tables' => $active_tables,
            'recent_orders' => $recentOrders
        ];

        return $this->loadTenantView('restaurant/dashboard', $data);
    }

    public function orders()
    {
        // 통합 주문 시스템 사용
        $orderModel = new \App\Models\Tenant\OrderModel();
        $orderModel->setDB($this->tenantDb);
        
        // Added this
        $orders = [];
        $orderStats = [
            'total_orders' => 0,
            'pending_orders' => 0,
            'preparing_orders' => 0,
            'ready_orders' => 0,
            'completed_orders' => 0,
            'today_revenue' => 0
        ];

        try {
            // 통합 시스템으로 주문 데이터 가져오기
            $orders = $orderModel->getOrdersWithDetails();

            // Get order items for each order
            foreach ($orders as $order) {
                $order->guest_count = $order->guest_count ?? null; // add this line for guest count for which doesn't exist in the db
                $order->items = $this->tenantDb->table('order_items as oi')
                                              ->select('oi.*, mi.name as menu_item_name')
                                              ->join('menu_items mi', 'oi.menu_item_id = mi.id', 'left')
                                              ->where('oi.order_id', $order->id)
                                              ->get()
                                              ->getResult();
            }

            // Calculate order statistics
            $today = date('Y-m-d');
            $orderStats['total_orders'] = count($orders);
            
            foreach ($orders as $order) {
                switch($order->status) {
                    case 'pending': $orderStats['pending_orders']++; break;
                    case 'preparing': $orderStats['preparing_orders']++; break;
                    case 'ready': $orderStats['ready_orders']++; break;
                    case 'completed': 
                        $orderStats['completed_orders']++;
                        if (date('Y-m-d', strtotime($order->created_at)) === $today) {
                            $orderStats['today_revenue'] += $order->total_amount;
                        }
                        break;
                }
            }

        } catch (\Exception $e) {
            log_message('error', 'Failed to get orders: ' . $e->getMessage());
        }

        $data = [
            'title' => 'Orders - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Orders',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'orders' => $orders,
            'order_stats' => $orderStats
        ];
        return $this->loadTenantView('restaurant/orders', $data);
    }

    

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

            $updateData = ['status' => $status];
            
            if ($status === 'completed') {
                $updateData['completed_at'] = date('Y-m-d H:i:s');
            } elseif ($status === 'ready') {
                $updateData['ready_at'] = date('Y-m-d H:i:s');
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

            // If order is completed, update table status to available
            if ($status === 'completed') {
                $order = $this->tenantDb->table('orders')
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
                // whenever I tried to use csrf_token() here, it will renew it
                csrf_token() => csrf_hash() // ← Return new token
            ]);

        } catch (\Exception $e) {
            $this->tenantDb->transRollback();
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    public function reports()
    {
         return redirect()->to(
        base_url("restaurant/{$this->tenantId}/reports")
        );
    }
}