<?php

namespace App\Traits;

/**
 * TenantConnectionTrait
 *
 * Include this in any Restaurant controller that needs to
 * query the tenant's own database instead of multiposdb.
 *
 * Usage in controller:
 *
 *   use App\Traits\TenantConnectionTrait;
 *
 *   class Dashboard extends BaseController
 *   {
 *       use TenantConnectionTrait;
 *
 *       public function index()
 *       {
 *           $tenantDb = $this->getTenantDB();  // connects to restaurant_jollibee_db
 *           $orders   = $tenantDb->table('orders')->get()->getResult();
 *       }
 *   }
 *
 * Or pass the database name explicitly:
 *   $tenantDb = $this->getTenantDB('restaurant_jollibee_db');
 */
trait TenantConnectionTrait
{
    /**
     * Get a database connection to the tenant's own database.
     *
     * Reads `tenant_db_name` from session (set by TenantFilter).
     * Falls back to deriving from `tenant_slug` if not set.
     *
     * @param  string|null $databaseName  Override with explicit DB name
     * @return \CodeIgniter\Database\ConnectionInterface
     * @throws \RuntimeException if no tenant context found
     */
    protected function getTenantDB(?string $databaseName = null): \CodeIgniter\Database\BaseConnection
    {
        if (!$databaseName) {
            // Try session first (set by TenantFilter)
            $databaseName = session()->get('tenant_db_name');

            // Fallback: derive from slug
            if (!$databaseName) {
                $slug = session()->get('tenant_slug');
                if (!$slug) {
                    throw new \RuntimeException('No tenant context found in session. Make sure TenantFilter is applied.');
                }
                $databaseName = 'restaurant_' . str_replace('-', '_', $slug) . '_db';
            }
        }

        // Use a cached connection if we already opened it this request
        static $connections = [];

        if (isset($connections[$databaseName])) {
            return $connections[$databaseName];
        }

        $defaultConfig = config('Database')->default;

        $tenantDb = \Config\Database::connect([
            'DSN'      => '',
            'hostname' => $defaultConfig['hostname'],
            'username' => $defaultConfig['username'],
            'password' => $defaultConfig['password'],
            'database' => $databaseName,
            'DBDriver' => $defaultConfig['DBDriver'] ?? 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => 'utf8',
            'DBCollat' => 'utf8_general_ci',
        ]);

        $connections[$databaseName] = $tenantDb;

        log_message('debug', "TenantConnectionTrait: connected to [{$databaseName}]");

        return $tenantDb;
    }

    /**
     * Get tenant slug from URL segment or session
     */
    protected function getTenantSlug(): string
    {
        // Try from URL segment first (most reliable in restaurant group)
        $uri      = service('request')->getUri()->getSegments();
        $resIndex = array_search('restaurant', $uri);

        if ($resIndex !== false && isset($uri[$resIndex + 1])) {
            return $uri[$resIndex + 1];
        }

        // Fallback to session
        return session()->get('tenant_slug') ?? '';
    }
}