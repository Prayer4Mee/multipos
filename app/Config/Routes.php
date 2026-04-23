<?php
// app/Config/Routes.php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================================
// TOUCHPOINT POS MULTI-TENANT ROUTING SYSTEM
// NTEKSYSTEMS Inc.
// ============================================================

// Default route - redirect to login
$routes->get('/', 'Auth::index');
$routes->get('multipos', 'Auth::index');
$routes->get('welcome', function() {
    return view('welcome_message');
});


// ============================================================
// MULTI-TENANT RESTAURANT ROUTES
// URL Pattern: /restaurant/{tenant_slug}/...
// ============================================================

$routes->group('restaurant/(:segment)', function($routes) {

    // Dashboard (Manager)
    $routes->get('/', 'Restaurant\Dashboard::index');
    $routes->get('dashboard', 'Restaurant\Dashboard::index');
    // Additional Dashboard routes
    // Segregating for cleaner structure
    // Kitchen
    $routes->get('kitchen', 'Restaurant\Kitchen::index');
    $routes->get('kitchen/ajaxOrders', 'Restaurant\Kitchen::ajaxOrders');
    $routes->post('kitchen/updateOrderStatus', 'Restaurant\Kitchen::updateOrderStatus');
    $routes->get('kitchen/orders', 'Restaurant\Kitchen::orders'); // new?
    //other plain dashboard routes
    
    $routes->get('orders', 'Restaurant\Dashboard::orders');
    
    // Inventory
    $routes->get('inventory', 'Restaurant\Inventory::inventory');
    $routes->post('add-inventory-item', 'Restaurant\Inventory::addInventoryItem');
    $routes->post('update-inventory-stock/(:num)', 'Restaurant\Inventory::updateInventoryStock/$1'
    );
    $routes->post('delete-inventory-item/(:num)', 'Restaurant\Inventory::deleteInventoryItem/$2');
    
    // Staff
    $routes->get('staff', 'Restaurant\Staff::staff');
    $routes->post('add-staff', 'Restaurant\Staff::addStaff');
    // get-staff is used for everything!
    $routes->get('get-staff/(:num)', 'Restaurant\Staff::getStaff/$2');
    $routes->post('update-staff', 'Restaurant\Staff::updateStaff');
    $routes->post('delete-staff/(:num)', 'Restaurant\Staff::deleteStaff/$2');
    $routes->post('restore-staff', 'Restaurant\Staff::restoreStaff');
    
    // Reports and Analytics
    $routes->get('reports', 'Restaurant\Reports::index');
    $routes->get('reports/bir', 'Restaurant\Reports::birReports');
    $routes->post('reports-filter', 'Restaurant\Reports::filter');
    $routes->get('reports/export', 'Restaurant\Reports::export/$1');
    // Settings and Profile
    $routes->get('profile', 'Restaurant\Profile::profile');
    $routes->post('update-profile', 'Restaurant\Profile::updateProfile');
    $routes->get('settings', 'Restaurant\Settings::settings');
    $routes->post('save-settings', 'Restaurant\Settings::saveSettings');

    // Help route debugging
    $routes->get('help', 'Restaurant\Dashboard::help');

    // Menu Category - FIXED: Removed the extra 'restaurant/(:segment)' prefix
    $routes->get('menu', 'Restaurant\Menu::menu');
    $routes->post('add-menu-category', 'Restaurant\Menu::addMenuCategory');
    $routes->post('add-menu-item', 'Restaurant\Menu::addMenuItem');
    $routes->get('get-menu-item/(:num)', 'Restaurant\Menu::getMenuItem/$2');
    $routes->post('update-menu-item', 'Restaurant\Menu::updateMenuItem');
    $routes->post('delete-menu-item/(:num)', 'Restaurant\Menu::deleteMenuItem/$2');
    
    // API endpoints
    // Tables
    $routes->get('tables', 'Restaurant\Tables::tables');
    $routes->post('save-table', 'Restaurant\Tables::saveTable');
    $routes->post('delete-table', 'Restaurant\Tables::deleteTable');
    $routes->post('restore-table', 'Restaurant\Tables::restoreTable');
    $routes->post('update-table-status', 'Restaurant\Tables::updateTableStatus');
    
    // Changed from :any to :num
    // $routes->get('order-details/(:num)', 'OrderApi::orderDetails/$1');
    $routes->get('order-api-test', 'OrderApi::test');

    
    

    // Payment routes
    // Added this:
    $routes->match(['GET', 'POST'], 'payment/(:num)', 'Restaurant\Payment::index/$2');
    $routes->post('process-payment', 'Restaurant\Payment::processPayment');
    $routes->get('check-payment', 'Restaurant\Payment::checkPaymentStatus');
    // Xendit
    // $routes->post('payment/xendit-callback', 'Restaurant\Payment::xenditCallback');
    $routes->post('payment/test-webhook', 'Restaurant\Payment::testWebhook');
    $routes->get('print-receipt/(:num)', 'Restaurant\Payment::printReceipt/$2');
    $routes->get('payment/success/(:num)', 'Restaurant\Payment::paymentSuccess/$2');
    $routes->get('payment/failed/(:num)', 'Restaurant\Payment::paymentFailed/$2');
    
    // POS related routes
    $routes->get('pos', 'Restaurant\Pos::pos');
    $routes->get('new-order', 'Restaurant\Pos::newOrder'); // New Order page
    $routes->post('create-order', 'Restaurant\Pos::createOrder');
    $routes->get('paid-orders', 'Restaurant\Pos::paidOrders');  // Print Receipt button
    // Left Side of the POS System
    $routes->get('current-orders', 'Restaurant\Pos::currentOrders/$1'); // Current Orders API
    
    // $routes->post('update-order-status', 'OrderApi::updateOrderStatus');
    // Ito yung sa POS System na makikita mo yung details! Ito rin responsible for editing!
    // Update Order Details with new menu items or delete menu items
    // OrderController.php route - updating current order!
    $routes->post('menu-items', 'Restaurant\OrderController::getMenuItems');
    $routes->post('add-order-item', 'Restaurant\OrderController::addOrderItem');
    $routes->post('delete-order-item', 'Restaurant\OrderController::deleteOrderItem');
    $routes->post('update-order-status', 'Restaurant\OrderController::updateOrderStatus');
    $routes->post('update-order-type', 'Restaurant\OrderController::updateOrderType');
    $routes->post('new-order', 'Restaurant\OrderController::createOrder/$1'); // Create Order
    $routes->get('available-tables', 'Restaurant\OrderController::getAvailableTables');
    $routes->post('update-order-table', 'Restaurant\OrderController::updateOrderTable');
    $routes->post('clear-order-table', 'Restaurant\OrderController::clearOrderTable');
    // Dashboard connection
    $routes->get('orders/search', 'Restaurant\Dashboard::search');
    
    // Right Side of the POS System
    $routes->get('order-details/(:num)', 'Restaurant\OrderController::orderDetails/$2'); // POS AJAX/API


    // Auth routes
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    
    // Tenant-specific API routes
    $routes->get('api/orders', 'OrderApi::getOrders');
    $routes->get('api/order-details/(:num)', 'OrderApi::orderDetails/$1');
    $routes->post('api/update-order-status', 'OrderApi::updateOrderStatus');
    $routes->get('api/menu-items', 'OrderApi::getMenuItems');
    $routes->get('api/tables', 'OrderApi::getTables');
    
});

// ============================================================
// API ROUTES (Global - Outside tenant group)
// ============================================================


// ============================================================
// AUTHENTICATION ROUTES (Global)
// ============================================================
$routes->get ('auth/login',  'Auth::index');
$routes->post('auth/login',  'Auth::attemptLogin');
$routes->get ('auth/logout', 'Auth::logout');

// ============================================================
// ADMIN ROUTES (Super Admin)
// ============================================================
$routes->group('admin', function($routes) {

    // Dashboard
    $routes->get('/',         'Admin\Dashboard::index');
    $routes->get('dashboard', 'Admin\Dashboard::index');

    // Tenants — list
    $routes->get('tenants', 'Admin\Tenants::index');

    // Tenants — create (GET = show form, POST = submit)
    $routes->get ('tenants/create', 'Admin\Tenants::create');
    $routes->post('tenants/create', 'Admin\Tenants::create');

    // Tenants — edit / update
    $routes->get ('tenants/edit/(:num)',   'Admin\Tenants::edit/$1');
    $routes->post('tenants/update/(:num)', 'Admin\Tenants::update/$1');

    // Tenants — status actions
    $routes->get('tenants/suspend/(:num)',  'Admin\Tenants::suspend/$1');
    $routes->get('tenants/activate/(:num)', 'Admin\Tenants::activate/$1');
    $routes->get('tenants/delete/(:num)',   'Admin\Tenants::delete/$1');

    // Users
    $routes->get ('users',              'Admin\Users::index');
    $routes->post('create-user',        'Admin\Users::create');
    $routes->post('update-user/(:num)', 'Admin\Users::update/$1');
    $routes->post('delete-user/(:num)', 'Admin\Users::delete/$1');

    // Employees
    $routes->get('employees', 'Admin\Employees::index');

    // Settings
    $routes->get('settings', 'Admin\Settings::index');
});

// ============================================================
// MULTI-TENANT RESTAURANT ROUTES
// URL Pattern: /restaurant/{tenant_slug}/...
// (:segment) = $1 (tenant slug)
// (:num)     = $2 (numeric ID)
// ============================================================
$routes->group('restaurant/(:segment)', function($routes) {

    // Dashboard
    $routes->get('/',         'Restaurant\Dashboard::index');
    $routes->get('dashboard', 'Restaurant\Dashboard::index');
    $routes->get('orders',    'Restaurant\Dashboard::orders');
    $routes->get('help',      'Restaurant\Dashboard::help');

    // Kitchen
    $routes->get ('kitchen',                    'Restaurant\Kitchen::index');
    $routes->get ('kitchen/ajaxOrders',         'Restaurant\Kitchen::ajaxOrders');
    $routes->post('kitchen/updateOrderStatus',  'Restaurant\Kitchen::updateOrderStatus');

    // Inventory
    $routes->get ('inventory',                          'Restaurant\Inventory::inventory');
    $routes->post('add-inventory-item',                 'Restaurant\Inventory::addInventoryItem');
    $routes->post('update-inventory-stock/(:num)',      'Restaurant\Inventory::updateInventoryStock/$2');
    $routes->post('delete-inventory-item/(:num)',       'Restaurant\Inventory::deleteInventoryItem/$2');

    // Staff
    $routes->get ('staff',              'Restaurant\Staff::staff');
    $routes->get ('get-staff/(:num)',   'Restaurant\Staff::getStaff/$2');
    $routes->post('add-staff',          'Restaurant\Staff::addStaff');
    $routes->post('update-staff',       'Restaurant\Staff::updateStaff');
    $routes->post('delete-staff/(:num)','Restaurant\Staff::deleteStaff/$2');
    $routes->post('restore-staff',      'Restaurant\Staff::restoreStaff');

    // Reports
    $routes->get ('reports',        'Restaurant\Reports::index');
    $routes->get ('reports/bir',    'Restaurant\Reports::birReports');
    $routes->get ('reports/export', 'Restaurant\Reports::export/$1');
    $routes->post('reports-filter', 'Restaurant\Reports::filter');

    // Profile
    $routes->get ('profile',        'Restaurant\Profile::profile');
    $routes->post('update-profile', 'Restaurant\Profile::updateProfile');

    // Settings
    $routes->get ('settings',       'Restaurant\Settings::settings');
    $routes->post('save-settings',  'Restaurant\Settings::saveSettings');

    // Menu
    $routes->get ('menu',                       'Restaurant\Menu::menu');
    $routes->get ('get-menu-item/(:num)',        'Restaurant\Menu::getMenuItem/$2');
    $routes->post('add-menu-category',          'Restaurant\Menu::addMenuCategory');
    $routes->post('add-menu-item',              'Restaurant\Menu::addMenuItem');
    $routes->post('update-menu-item',           'Restaurant\Menu::updateMenuItem');
    $routes->post('delete-menu-item/(:num)',    'Restaurant\Menu::deleteMenuItem/$2');

    // Tables
    $routes->get ('tables',               'Restaurant\Tables::tables');
    $routes->post('save-table',           'Restaurant\Tables::saveTable');
    $routes->post('delete-table',         'Restaurant\Tables::deleteTable');
    $routes->post('restore-table',        'Restaurant\Tables::restoreTable');
    $routes->post('update-table-status',  'Restaurant\Tables::updateTableStatus');

    // Orders (OrderController)
    $routes->get ('available-tables',       'Restaurant\OrderController::getAvailableTables');
    $routes->post('menu-items',             'Restaurant\OrderController::getMenuItems');
    $routes->post('add-order-item',         'Restaurant\OrderController::addOrderItem');
    $routes->post('delete-order-item',      'Restaurant\OrderController::deleteOrderItem');
    $routes->post('update-order-status',    'Restaurant\OrderController::updateOrderStatus');
    $routes->post('update-order-type',      'Restaurant\OrderController::updateOrderType');
    $routes->post('new-order',              'Restaurant\OrderController::createOrder/$1');
    $routes->post('update-order-table',     'Restaurant\OrderController::updateOrderTable');
    $routes->post('clear-order-table',      'Restaurant\OrderController::clearOrderTable');

    // Payment
    $routes->match(['get', 'post'], 'payment/(:num)',            'Restaurant\Payment::index/$2');
    $routes->post('process-payment',                             'Restaurant\Payment::processPayment');
    $routes->get ('check-payment',                               'Restaurant\Payment::checkPaymentStatus');
    $routes->post('payment/test-webhook',                        'Restaurant\Payment::testWebhook');
    $routes->get ('print-receipt/(:num)',                        'Restaurant\Payment::printReceipt/$2');
    $routes->get ('payment/success/(:num)',                      'Restaurant\Payment::paymentSuccess/$2');
    $routes->get ('payment/failed/(:num)',                       'Restaurant\Payment::paymentFailed/$2');

    // POS
    $routes->get ('pos',                    'Restaurant\Pos::pos');
    $routes->get ('new-order',              'Restaurant\Pos::newOrder');
    $routes->get ('current-orders',         'Restaurant\Pos::currentOrders');
    $routes->get ('order-details/(:num)',   'Restaurant\Pos::orderDetails/$2');
    $routes->get ('paid-orders',            'Restaurant\Pos::paidOrders');
    $routes->post('create-order',           'Restaurant\Pos::createOrder');

    // Auth (tenant-level login/logout)
    $routes->get ('login',  'Auth::login');
    $routes->post('login',  'Auth::attemptLogin');
    $routes->get ('logout', 'Auth::logout');

    // Tenant API
    $routes->get ('api/orders',                     'OrderApi::getOrders');
    $routes->get ('api/order-details/(:num)',        'OrderApi::orderDetails/$2');
    $routes->get ('api/menu-items',                 'OrderApi::getMenuItems');
    $routes->get ('api/tables',                     'OrderApi::getTables');
    $routes->get ('order-api-test',                 'OrderApi::test');
    $routes->post('api/update-order-status',        'OrderApi::updateOrderStatus');
});

// ============================================================
// XENDIT WEBHOOK (outside group — Xendit calls this directly)
// ============================================================
$routes->post(
    'restaurant/(:segment)/payment/xendit-callback',
    'Restaurant\Payment::xenditCallback/$1'
);