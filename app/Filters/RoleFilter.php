<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class RoleFilter implements FilterInterface
{
    // Roles that can manage a restaurant (owner-level access)
    private const MANAGER_ROLES = ['owner', 'manager'];

    // All valid restaurant roles
    private const RESTAURANT_ROLES = ['owner', 'manager', 'cashier', 'kitchen_staff', 'waiter', 'staff'];

    public function before(RequestInterface $request, $arguments = null)
    {
        $session  = session();
        $userId   = $session->get('user_id');
        $role     = $session->get('role');
        $tenantId = $session->get('tenant_id');

        // ── 1. Must be logged in ─────────────────────────────────
        if (!$userId) {
            $session->set('redirect_url', current_url());
            return redirect()->to(base_url('auth/login'))
                             ->with('error', 'Please login to continue.');
        }

        // ── 2. Role whitelist check ──────────────────────────────
        // $arguments comes from the route filter, e.g. ['owner','manager']
        if (!empty($arguments)) {
            if (!in_array($role, $arguments)) {
                return $this->denyAccess($role, $tenantId);
            }
        }

        // ── 3. Tenant isolation ──────────────────────────────────
        $uri      = $request->getUri()->getPath();
        $segments = explode('/', trim($uri, '/'));

        $restaurantIndex = array_search('restaurant', $segments);

        if ($restaurantIndex !== false && isset($segments[$restaurantIndex + 1])) {
            $urlTenantSlug     = $segments[$restaurantIndex + 1];
            $sessionTenantSlug = $session->get('tenant_slug');

            // System admin (manager with no tenant) bypasses isolation
            $isSystemAdmin = ($role === 'manager') && empty($tenantId);

            if (!$isSystemAdmin && $urlTenantSlug !== $sessionTenantSlug) {
                log_message('warning',
                    "Tenant isolation: user [{$userId}] role [{$role}] tried " .
                    "[{$urlTenantSlug}] but belongs to [{$sessionTenantSlug}]"
                );
                return redirect()->to(base_url('auth/login'))
                                 ->with('error', 'Access denied: wrong restaurant.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // nothing
    }

    // ─────────────────────────────────────────────────────────────
    // Deny access — redirect to the right place based on role
    // ─────────────────────────────────────────────────────────────
    private function denyAccess(string $role, ?string $tenantId): \CodeIgniter\HTTP\RedirectResponse
    {
        $tenantSlug = session()->get('tenant_slug');

        // Restaurant user — send back to their dashboard
        if ($tenantSlug && in_array($role, self::RESTAURANT_ROLES)) {
            return redirect()->to(base_url("restaurant/{$tenantSlug}/dashboard"))
                             ->with('error', 'You do not have permission to access that page.');
        }

        // System admin — send back to admin dashboard
        if ($role === 'manager' && empty($tenantId)) {
            return redirect()->to(base_url('admin/dashboard'))
                             ->with('error', 'You do not have permission to access that page.');
        }

        return redirect()->to(base_url('auth/login'))
                         ->with('error', 'Access denied.');
    }
}