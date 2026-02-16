<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var list<string>
     */
    protected $helpers = [];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * Tenant-related properties
     * These are shared across all tenant-aware controllers
     */
    protected $tenantId;
    protected $tenantSlug;
    protected $tenantConfig;
    protected $tenantDb;

    /**
     * Currently logged-in user (session-based auth)
     */
    protected $currentUser;

    /**
     * @return void
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ) {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // -------------------------------------------------
        // Preload any models, libraries, etc, here.
        // -------------------------------------------------

        /**
         * Tenant data is injected by TenantFilter
         * Stored in session (CI4-safe lifecycle)
         */
        $this->tenantId   = session('tenant_id');
        $this->tenantSlug = session('tenant_slug');

        /**
         * BACKWARD COMPATIBILITY (temporary)
         * If tenant was not injected (older routes / legacy pages),
         * fallback to session-based tenant values.
         *
         * This prevents breaking existing pages while migrating.
         */
        if (!$this->tenantId || !$this->tenantSlug) {
            $this->tenantId   = session('tenant_id');
            $this->tenantSlug = session('tenant_slug');
        }

        /**
         * Load tenant-specific database connection
         * Only runs when a valid tenantId exists
         */
        if ($this->tenantId) {
            try {
                $this->tenantDb = \Config\Database::connect(
                    "restaurant_{$this->tenantId}_db"
                );
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Tenant DB connection failed for tenant: ' . $this->tenantId
                );
            }
        }

        /**
         * Optional: load tenant config if needed
         * Example location: app/Config/tenants/{tenant_slug}.php
         */
        if ($this->tenantSlug) {
            $configFile = APPPATH . "Config/tenants/{$this->tenantSlug}.php";
            if (file_exists($configFile)) {
                $this->tenantConfig = require $configFile;
            }
        }

        /**
         * Load current authenticated user from session
         * (Auth is still session-based, which is OK)
         */
        $this->currentUser = session('user');

        // E.g.: $this->session = service('session');
    }

    /**
     * Simple role check example
     * Ensures the current user has one of the allowed roles
     */
    protected function requireRole(array $roles)
    {
        $userRole = $this->currentUser->role ?? null;

        if (!$userRole || !in_array($userRole, $roles)) {
            // redirect to unauthorized page or show error
            throw new \CodeIgniter\Exceptions\PageForbiddenException(
                'Unauthorized access'
            );
        }
    }
    
}
