<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', 'Auth::index');
$routes->get('multipos', 'Auth::index');
$routes->get('welcome', function () {
    return view('welcome_message');
});

// ============================================================
// AUTH — public
// ============================================================
$routes->get ('auth/login',  'Auth::index');
$routes->post('auth/login',  'Auth::attemptLogin');
$routes->get ('auth/logout', 'Auth::logout');
// ============================================================
// ADMIN — system admin only (manager role + no tenant)
// ============================================================
$routes->group('admin', ['filter' => 'role:manager'], function ($routes) {

    $routes->get('/',          'Admin\Dashboard::index');
    $routes->get('dashboard',  'Admin\Dashboard::index');

    $routes->get ('tenants',                 'Admin\Tenants::index');
    $routes->get ('tenants/create',          'Admin\Tenants::create');
    $routes->post('tenants/create',          'Admin\Tenants::create');
    $routes->get ('tenants/edit/(:num)',     'Admin\Tenants::edit/$1');
    $routes->post('tenants/update/(:num)',   'Admin\Tenants::update/$1');
    $routes->get ('tenants/suspend/(:num)',  'Admin\Tenants::suspend/$1');
    $routes->get ('tenants/activate/(:num)', 'Admin\Tenants::activate/$1');
    $routes->get('tenants/delete/(:num)', 'Admin\Tenants::delete/$1');

    $routes->get ('users',              'Admin\Users::index');
    $routes->post('create-user',        'Admin\Users::create');
    $routes->post('update-user/(:num)', 'Admin\Users::update/$1');
    $routes->post('delete-user/(:num)', 'Admin\Users::delete/$1');

    $routes->get('employees', 'Admin\Employees::index');
    $routes->get('settings',  'Admin\Settings::index');
});

// ============================================================
// RESTAURANT — role-based access per route
// All routes also pass through 'auth' + 'tenant' filters
// via Filters.php $filters array (global backstop)
// ============================================================
$routes->group('restaurant/(:segment)', function ($routes) {

    // ── Dashboard — all roles ─────────────────────────────────
    $routes->get('/',         'Restaurant\Dashboard::index',  ['filter' => 'role:owner,manager,cashier,kitchen_staff,waiter,staff']);
    $routes->get('dashboard', 'Restaurant\Dashboard::index',  ['filter' => 'role:owner,manager,cashier,kitchen_staff,waiter,staff']);
    $routes->get('help',      'Restaurant\Dashboard::help',   ['filter' => 'role:owner,manager,cashier,kitchen_staff,waiter,staff']);

    // ── Kitchen Display — kitchen_staff + management ──────────
    $routes->get ('kitchen',                   'Restaurant\Kitchen::index',             ['filter' => 'role:owner,manager,kitchen_staff']);
    $routes->get ('kitchen/ajaxOrders',        'Restaurant\Kitchen::ajaxOrders',        ['filter' => 'role:owner,manager,kitchen_staff']);
    $routes->post('kitchen/updateOrderStatus', 'Restaurant\Kitchen::updateOrderStatus', ['filter' => 'role:owner,manager,kitchen_staff']);

    // ── Inventory — management + kitchen can view/update stock
    $routes->get ('inventory',                     'Restaurant\Inventory::inventory',               ['filter' => 'role:owner,manager,kitchen_staff']);
    $routes->post('add-inventory-item',            'Restaurant\Inventory::addInventoryItem',        ['filter' => 'role:owner,manager']);
    $routes->post('update-inventory-stock/(:num)', 'Restaurant\Inventory::updateInventoryStock/$2', ['filter' => 'role:owner,manager,kitchen_staff']);
    $routes->post('delete-inventory-item/(:num)',  'Restaurant\Inventory::deleteInventoryItem/$2',  ['filter' => 'role:owner,manager']);

    // ── Staff — management only ───────────────────────────────
    $routes->get ('staff',               'Restaurant\Staff::staff',          ['filter' => 'role:owner,manager']);
    $routes->get ('get-staff/(:num)',    'Restaurant\Staff::getStaff/$2',    ['filter' => 'role:owner,manager']);
    $routes->post('add-staff',           'Restaurant\Staff::addStaff',       ['filter' => 'role:owner,manager']);
    $routes->post('update-staff',        'Restaurant\Staff::updateStaff',    ['filter' => 'role:owner,manager']);
    $routes->post('delete-staff/(:num)', 'Restaurant\Staff::deleteStaff/$2', ['filter' => 'role:owner,manager']);
    $routes->post('restore-staff',       'Restaurant\Staff::restoreStaff',   ['filter' => 'role:owner,manager']);

    // ── Reports — management only ─────────────────────────────
    $routes->get ('reports',        'Restaurant\Reports::index',      ['filter' => 'role:owner,manager']);
    $routes->get ('reports/bir',    'Restaurant\Reports::birReports', ['filter' => 'role:owner,manager']);
    $routes->get ('reports/export', 'Restaurant\Reports::export/$1',  ['filter' => 'role:owner,manager']);
    $routes->post('reports-filter', 'Restaurant\Reports::filter',     ['filter' => 'role:owner,manager']);

    // ── Profile — all roles ───────────────────────────────────
    $routes->get ('profile',        'Restaurant\Profile::profile',       ['filter' => 'role:owner,manager,cashier,kitchen_staff,waiter,staff']);
    $routes->post('update-profile', 'Restaurant\Profile::updateProfile', ['filter' => 'role:owner,manager,cashier,kitchen_staff,waiter,staff']);

    // ── Settings — management only ────────────────────────────
    $routes->get ('settings',      'Restaurant\Settings::settings',    ['filter' => 'role:owner,manager']);
    $routes->post('save-settings', 'Restaurant\Settings::saveSettings', ['filter' => 'role:owner,manager']);

    // ── Menu — management only ────────────────────────────────
    $routes->get ('menu',                    'Restaurant\Menu::menu',              ['filter' => 'role:owner,manager']);
    $routes->get ('get-menu-item/(:num)',     'Restaurant\Menu::getMenuItem/$2',    ['filter' => 'role:owner,manager']);
    $routes->post('add-menu-category',       'Restaurant\Menu::addMenuCategory',   ['filter' => 'role:owner,manager']);
    $routes->post('add-menu-item',           'Restaurant\Menu::addMenuItem',       ['filter' => 'role:owner,manager']);
    $routes->post('update-menu-item',        'Restaurant\Menu::updateMenuItem',    ['filter' => 'role:owner,manager']);
    $routes->post('delete-menu-item/(:num)', 'Restaurant\Menu::deleteMenuItem/$2', ['filter' => 'role:owner,manager']);
    $routes->get('get-menu-category/(:num)',  'Restaurant\Menu::getMenuCategory/$2');
    $routes->post('update-menu-category',     'Restaurant\Menu::updateMenuCategory');
    $routes->post('delete-menu-category',     'Restaurant\Menu::deleteMenuCategory');

    // ── Tables — management + floor staff ────────────────────
    $routes->get ('tables',              'Restaurant\Tables::tables',            ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->post('save-table',          'Restaurant\Tables::saveTable',         ['filter' => 'role:owner,manager']);
    $routes->post('delete-table',        'Restaurant\Tables::deleteTable',       ['filter' => 'role:owner,manager']);
    $routes->post('restore-table',       'Restaurant\Tables::restoreTable',      ['filter' => 'role:owner,manager']);
    $routes->post('update-table-status', 'Restaurant\Tables::updateTableStatus', ['filter' => 'role:owner,manager,cashier,waiter']);

    // ── Orders — front of house ───────────────────────────────
    $routes->get ('available-tables',     'Restaurant\OrderController::getAvailableTables', ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->get ('order-details/(:num)', 'Restaurant\OrderController::orderDetails/$2',    ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->post('menu-items',           'Restaurant\OrderController::getMenuItems',        ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->post('add-order-item',       'Restaurant\OrderController::addOrderItem',        ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->post('delete-order-item',    'Restaurant\OrderController::deleteOrderItem',     ['filter' => 'role:owner,manager,cashier']);
    $routes->post('update-order-status',  'Restaurant\OrderController::updateOrderStatus',   ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->post('update-order-type',    'Restaurant\OrderController::updateOrderType',     ['filter' => 'role:owner,manager,cashier']);
    $routes->post('new-order',            'Restaurant\OrderController::createOrder/$1',      ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->post('update-order-table',   'Restaurant\OrderController::updateOrderTable',    ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->post('clear-order-table',    'Restaurant\OrderController::clearOrderTable',     ['filter' => 'role:owner,manager,cashier']);
    $routes->get ('orders/search',        'Restaurant\Dashboard::search',                    ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->get ('orders',               'Restaurant\Dashboard::orders',                    ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);

    // ── POS — cashier + floor staff + management ──────────────
    // NOTE: Pos::pos() is the real method (not index())
    $routes->get ('pos',            'Restaurant\Pos::pos',           ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->get ('new-order',      'Restaurant\Pos::newOrder',      ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->get ('current-orders', 'Restaurant\Pos::currentOrders', ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->get ('paid-orders',    'Restaurant\Pos::paidOrders',    ['filter' => 'role:owner,manager,cashier']);
    $routes->post('create-order',   'Restaurant\Pos::createOrder',   ['filter' => 'role:owner,manager,cashier,waiter']);

    // ── Payment — cashier + management ───────────────────────
    $routes->match(['get', 'post'], 'payment/(:num)', 'Restaurant\Payment::index/$2',          ['filter' => 'role:owner,manager,cashier']);
    $routes->post('process-payment',                  'Restaurant\Payment::processPayment',     ['filter' => 'role:owner,manager,cashier']);
    $routes->get ('check-payment',                    'Restaurant\Payment::checkPaymentStatus', ['filter' => 'role:owner,manager,cashier']);
    $routes->post('payment/test-webhook',             'Restaurant\Payment::testWebhook',        ['filter' => 'role:owner,manager']);
    $routes->get ('print-receipt/(:num)',             'Restaurant\Payment::printReceipt/$2',    ['filter' => 'role:owner,manager,cashier']);
    $routes->get ('payment/success/(:num)',           'Restaurant\Payment::paymentSuccess/$2',  ['filter' => 'role:owner,manager,cashier']);
    $routes->get ('payment/failed/(:num)',            'Restaurant\Payment::paymentFailed/$2',   ['filter' => 'role:owner,manager,cashier']);

    // ── Auth (tenant-level login page) — public ───────────────
    $routes->get ('login',  'Auth::login');
    $routes->post('login',  'Auth::attemptLogin');
    $routes->get ('logout', 'Auth::logout');

    // ── Tenant API ────────────────────────────────────────────
    $routes->get ('api/orders',               'Restaurant\Api::getOrders',         ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->get ('api/order-details/(:num)', 'Restaurant\Api::orderDetails/$2',   ['filter' => 'role:owner,manager,cashier,waiter,kitchen_staff']);
    $routes->get ('api/menu-items',           'Restaurant\Api::getMenuItems',       ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->get ('api/tables',               'Restaurant\Api::getTables',          ['filter' => 'role:owner,manager,cashier,waiter']);
    $routes->get ('order-api-test',           'Restaurant\Api::test',               ['filter' => 'role:owner,manager']);
    $routes->post('api/update-order-status',  'Restaurant\Api::updateOrderStatus',  ['filter' => 'role:owner,manager,cashier,kitchen_staff']);
});

// ============================================================
// XENDIT WEBHOOK — no auth, called externally
// ============================================================
$routes->post(
    'restaurant/(:segment)/payment/xendit-callback',
    'Restaurant\Payment::xenditCallback/$1'
);