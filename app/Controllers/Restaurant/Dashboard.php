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
        $active_tables = 0;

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
// order Management
    public function orders()
    {
        $orders = [];
        $orderStats = [
            'total_orders' => 0,
            'pending_orders' => 0,
            'preparing_orders' => 0,
            'ready_orders' => 0,
            'completed_orders' => 0,
            'today_revenue' => 0,
        ];

        try {
            $orderModel = new \App\Models\Tenant\OrderModel();
            $orderModel->setDb($this->tenantDb);

            // GET DATA FROM REQUEST
            $search = $this->request->getGet('search');
            $todayOnly = $this->request->getGet('today'); // could be null on first load

            // Set default for initial load: checked
            $todayOnlyValue = ($todayOnly === null || $todayOnly === '1') ? '1' : '0';

            // Pagination
            $page = (int)$this->request->getGet('page') ?: 1;
            $perPage = (int)$this->request->getGet('per_page') ?: 9;
            $offset = ($page - 1) * $perPage;

            // Initialize filters
            $filters = [];

            // Today-only filter: only apply if checked
            if ($todayOnlyValue === '1') {
                $filters['date_from'] = date('Y-m-d 00:00:00');
                $filters['date_to']   = date('Y-m-d 23:59:59');
            }

            // Search filter
            if ($search) {
                $filters['search'] = trim($search);
            }

            // Sort filter
            $sort = $this->request->getGet('sort') ?? 'newest';
            $filters['sort'] = $sort;

            // Status filter: default to 'all'
            $status = $this->request->getGet('status') ?? 'all';
            if ($status !== 'all') {
                $filters['status'] = $status;
            }

            // Fetch orders and count
            $orders = $orderModel->getOrdersWithItems($filters, $perPage, $offset);
            $total  = $orderModel->getOrdersCount($filters);

            // Calculate small stats for this page
            $today = date('Y-m-d');
            foreach ($orders as $order) {
                $orderStats['total_orders']++;
                switch ($order->status) {
                    case 'pending': $orderStats['pending_orders']++; break;
                    case 'preparing': $orderStats['preparing_orders']++; break;
                    case 'ready': $orderStats['ready_orders']++; break;
                    case 'completed':
                        $orderStats['completed_orders']++;
                        if (date('Y-m-d', strtotime($order->created_at ?? '')) === $today) {
                            $orderStats['today_revenue'] += $order->total_amount;
                        }
                        break;
                }
            }

        } catch (\Exception $e) {
            log_message('error', 'Failed to get orders: ' . $e->getMessage());
            $total = 0;
        }

        // Prepare view data
        $data = [
            'title'       => 'Orders - ' . $this->tenantConfig->restaurant_name,
            'page_title'  => 'Orders',
            'tenant'      => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user'=> $this->currentUser,
            'orders'      => $orders,
            'order_stats' => $orderStats,
            'page'        => $page,
            'perPage'     => $perPage,
            'total'       => $total,
            'todayOnly'   => $todayOnlyValue
        ];

        return $this->loadTenantView('restaurant/orders', $data);
    }
    /**
     * ✅ NEW: AJAX endpoint for live search
     * Called dynamically as user types
     * Returns JSON with filtered results
     */
    // In Controller
    public function search() {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        try {
            $orderModel = new \App\Models\Tenant\OrderModel();
            $orderModel->setDb($this->tenantDb);

            $search = $this->request->getGet('search');
            $sort = $this->request->getGet('sort') ?? 'newest';
            $status = $this->request->getGet('status');
            $today = $this->request->getGet('today') ?? '0';

            $filters = [];
            
            if ($search) {
                $filters['search'] = trim($search);
            }
            
            $filters['sort'] = $sort;

            if ($today === '1') {
                $filters['date_from'] = date('Y-m-d 00:00:00');
                $filters['date_to'] = date('Y-m-d 23:59:59');
            }

            if ($status && $status !== 'all') {
                $filters['status'] = $status;
            }

            $page = (int)$this->request->getGet('page') ?: 1;
            $perPage = (int)$this->request->getGet('per_page') ?: 9;
            $offset = ($page - 1) * $perPage;

            $orders = $orderModel->getOrdersWithItems($filters, $perPage, $offset);
            $total = $orderModel->getOrdersCount($filters);

            return $this->response->setJSON([
                'success' => true,
                'count' => count($orders),
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'data' => $orders
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Search error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Search failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    
    // Reports redirection~
    public function reports()
    {
         return redirect()->to(
        base_url("restaurant/{$this->tenantId}/reports")
        );
    }
}