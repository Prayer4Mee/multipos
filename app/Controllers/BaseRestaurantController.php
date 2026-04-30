<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class BaseRestaurantController extends Controller
{
    protected $request;
    protected $helpers = ['url', 'form', 'session', 'cookie'];

    protected $tenantId;
    protected $tenantConfig;
    protected $tenantDb;
    protected $currentUser;
    protected $userRole;
    protected $session;
    protected array $data = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->session = \Config\Services::session();

        $this->extractTenantFromUrl();

        if (!$this->validateTenant()) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Restaurant not found');
        }

        $this->setupTenantDatabase();
        $this->loadTenantConfiguration();
        $this->loadCurrentUser();
        $this->setGlobalViewData();
    }

    // ============================================================
    // LOAD CURRENT USER FROM SESSION
    // Handles both auth sources:
    //   'master' → admin/owner/manager from multiposdb.users
    //   'staff'  → cashier/waiter/kitchen from restaurant_{slug}_db.staff
    // ============================================================
    protected function loadCurrentUser(): void
    {
        $userId     = $this->session->get('user_id');
        $authSource = $this->session->get('auth_source') ?? 'master';

        if (!$userId) {
            $this->currentUser = null;
            $this->userRole    = null;
            return;
        }

        if ($authSource === 'staff') {
            // Staff login — ID is the staff table primary key
            $this->currentUser = (object) [
                'id'              => $this->session->get('staff_id'),
                'user_id'         => $userId,  // 'staff_1', 'staff_2', etc.
                'username'        => $this->session->get('username'),
                'name'            => $this->session->get('full_name'),
                'email'           => $this->session->get('email'),
                'role'            => $this->session->get('role'),
                'tenant_id'       => $this->session->get('tenant_id'),
                'restaurant_name' => $this->session->get('restaurant_name'),
                'employee_id'     => $this->session->get('employee_id'),
                'auth_source'     => 'staff',
            ];
        } else {
            // Master login — admin/owner/manager from multiposdb.users
            $this->currentUser = (object) [
                'id'              => $userId,
                'user_id'         => $userId,
                'username'        => $this->session->get('username'),
                'name'            => $this->session->get('full_name'),
                'email'           => $this->session->get('email'),
                'role'            => $this->session->get('role'),
                'tenant_id'       => $this->session->get('tenant_id'),
                'restaurant_name' => $this->session->get('restaurant_name'),
                'employee_id'     => $this->session->get('employee_id'),
                'auth_source'     => 'master',
            ];
        }

        $this->userRole = $this->currentUser->role;

        // ── Tenant isolation check ────────────────────────────────
        // Staff can only access their own tenant's pages
        // System admin (manager + no tenant_id) can access any tenant
        $sessionTenantSlug = $this->session->get('tenant_slug');
        $isSystemAdmin     = ($this->userRole === 'manager')
                             && empty($this->session->get('tenant_id'));

        if (!$isSystemAdmin && $sessionTenantSlug !== $this->tenantId) {
            log_message('warning',
                "Tenant mismatch: user [{$this->session->get('username')}] " .
                "belongs to [{$sessionTenantSlug}] tried to access [{$this->tenantId}]"
            );
            // Don't throw here — RoleFilter already handles this.
            // Just null out the user so views don't show wrong data.
            $this->currentUser = null;
            $this->userRole    = null;
        }
    }

    // ============================================================
    // EXTRACT TENANT FROM URL
    // Works for both:
    //   localhost/restaurant/jollibee
    //   localhost/multipos/public/restaurant/jollibee
    // ============================================================
    protected function extractTenantFromUrl(): void
    {
        $segments        = explode('/', trim($this->request->getUri()->getPath(), '/'));
        $restaurantIndex = array_search('restaurant', $segments);

        if ($restaurantIndex !== false && isset($segments[$restaurantIndex + 1])) {
            $this->tenantId = $segments[$restaurantIndex + 1];
        } else {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid restaurant URL');
        }
    }

    // ============================================================
    // VALIDATE TENANT
    // ============================================================
    protected function validateTenant(): bool
    {
        try {
            $masterDb = \Config\Database::connect('default');
            $query    = $masterDb->table('tenants')
                                 ->where('tenant_slug', $this->tenantId)
                                 ->where('status', 'active')
                                 ->get();

            if ($query->getNumRows() === 0) {
                log_message('error', "Tenant not found or inactive: {$this->tenantId}");
                return false;
            }

            $this->tenantConfig = $query->getRow();
            return true;

        } catch (\Exception $e) {
            log_message('error', "validateTenant error: " . $e->getMessage());
            return false;
        }
    }

    // ============================================================
    // SETUP TENANT DATABASE
    // ============================================================
    // In BaseRestaurantController::setupTenantDatabase()
    protected function setupTenantDatabase(): void
    {
        try {
            $defaultConfig = config('Database')->default;
            $dbName = 'restaurant_' . str_replace('-', '_', $this->tenantId) . '_db';

            $this->tenantDb = \Config\Database::connect(array_merge($defaultConfig, [
                'database' => $dbName,
                'DBDebug'  => ENVIRONMENT !== 'production',
            ]));

            log_message('debug', "Tenant DB connected: {$dbName}");

        } catch (\Exception $e) {
            log_message('error', "setupTenantDatabase error: " . $e->getMessage());
            $this->tenantDb = \Config\Database::connect('default');
        }
    }

    // ============================================================
    // LOAD TENANT CONFIGURATION
    // Merges tenants table row with tenant's settings table
    // ============================================================
    protected function loadTenantConfiguration(): void
    {
        try {
            $settings = $this->tenantDb->table('settings')->get()->getResult();

            $config = [
                'tenant_slug'         => $this->tenantId,
                'restaurant_name'     => $this->tenantConfig->restaurant_name,
                'theme_color'         => $this->tenantConfig->theme_color         ?? '#667eea',
                'logo_url'            => $this->tenantConfig->logo_url            ?? null,
                'currency'            => $this->tenantConfig->currency            ?? 'PHP',
                'tax_rate'            => $this->tenantConfig->tax_rate            ?? 0.12,
                'service_charge_rate' => $this->tenantConfig->service_charge_rate ?? 0.10,
                'timezone'            => $this->tenantConfig->timezone            ?? 'Asia/Manila',
            ];

            foreach ($settings as $setting) {
                $config[$setting->key ?? $setting->setting_key] = $setting->value ?? $setting->setting_value;
            }

            $vatRaw = (float)($config['vat_rate'] ?? 0.12);
            $config['vat_rate'] = $vatRaw > 1 ? $vatRaw / 100 : $vatRaw;

            $scRaw = (float)($config['service_charge_rate'] ?? 0.10);
            $config['service_charge_rate'] = $scRaw > 1 ? $scRaw / 100 : $scRaw;

            // Also normalize service_charge_pct if it exists (your settings uses this key)
            if (isset($config['service_charge_pct'])) {
                $scPctRaw = (float)$config['service_charge_pct'];
                $config['service_charge_pct'] = $scPctRaw > 1 ? $scPctRaw / 100 : $scPctRaw;
                // Keep service_charge_rate in sync
                $config['service_charge_rate'] = $config['service_charge_pct'];
            }

            $this->tenantConfig = (object) $config;

        } catch (\Exception $e) {
            log_message('error', "loadTenantConfiguration error: " . $e->getMessage());
            $this->tenantConfig = (object) [
                'tenant_slug'         => $this->tenantId,
                'restaurant_name'     => $this->tenantConfig->restaurant_name ?? 'Restaurant',
                'theme_color'         => '#667eea',
                'logo_url'            => null,
                'currency'            => 'PHP',
                'tax_rate'            => 0.12,
                'service_charge_rate' => 0.10,
                'timezone'            => 'Asia/Manila',
            ];
        }
    }

    // ============================================================
    // SET GLOBAL VIEW DATA
    // Available in all views that extend this controller
    // ============================================================
    protected function setGlobalViewData(): void
    {
        $this->data = [
            'tenant_id'             => $this->tenantId,
            'tenant_slug'           => $this->tenantId,
            'tenant'                => $this->tenantConfig,
            'tenant_config'         => $this->tenantConfig,
            'current_user'          => $this->currentUser,
            'user_role'             => $this->userRole,
            'base_url'              => base_url("restaurant/{$this->tenantId}"),
            'kitchen_orders_count'  => $this->getKitchenOrdersCount(),
            'low_stock_count'       => $this->getLowStockCount(),
        ];
    }

    // ============================================================
    // ROLE CHECK HELPER
    // Use in controllers that need extra per-method role checks
    // beyond what the route filter already enforces
    // ============================================================
    protected function requireRole(array $allowedRoles): bool
    {
        if (!in_array($this->userRole, $allowedRoles)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Access denied');
        }
        return true;
    }

    // ============================================================
    // HELPERS
    // ============================================================
    protected function jsonResponse($data, int $statusCode = 200): ResponseInterface
    {
        return $this->response->setJSON($data)->setStatusCode($statusCode);
    }

    protected function loadTenantView(string $view, array $data = []): string
    {
        $data = array_merge($this->data, $data);

        $tenantView = "tenants/{$this->tenantId}/{$view}";
        if (is_file(APPPATH . "Views/{$tenantView}.php")) {
            return view($tenantView, $data);
        }

        return view($view, $data);
    }

    protected function getTodayRevenue(): float
    {
        $result = $this->tenantDb->table('orders')
                                 ->select('SUM(total_amount) as total_revenue')
                                 ->where('DATE(ordered_at)', date('Y-m-d'))
                                 ->where('payment_status', 'paid')
                                 ->get()
                                 ->getRow();

        return (float) ($result->total_revenue ?? 0);
    }

    protected function getKitchenOrdersCount(): int
    {
        try {
            return (int) $this->tenantDb->table('orders')
                                        ->whereIn('status', ['pending', 'preparing', 'ready'])
                                        ->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'getKitchenOrdersCount: ' . $e->getMessage());
            return 0;
        }
    }

    protected function getLowStockCount(): int
    {
        try {
            return (int) $this->tenantDb->table('inventory_items')
                                        ->where('quantity <=', 0) // was: current_stock
                                        ->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'getLowStockCount: ' . $e->getMessage());
            return 0;
        }
    }

    protected function bindTenantDBToModels(): void
    {
        foreach (get_object_vars($this) as $property) {
            if ($property instanceof \App\Models\BaseModel) {
                $property->setDB($this->tenantDb);
            }
        }
    }

    // ============================================================
    // DEPRECATED — kept for backward compat, no longer called
    // ============================================================
    // protected function checkAuthentication() {}
    // protected function isPublicEndpoint(): bool { return false; }
}