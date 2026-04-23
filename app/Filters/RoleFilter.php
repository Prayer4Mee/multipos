<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session  = session();
        $userId   = $session->get('user_id');
        $role     = $session->get('role');
        $tenantId = $session->get('tenant_id');

        // Must be logged in
        if (!$userId) {
            return redirect()->to(base_url('auth/login'))
                             ->with('error', 'Please login to continue.');
        }

        // Check allowed roles if specified
        if (!empty($arguments)) {
            if (!in_array($role, $arguments)) {
                return $this->denyAccess($tenantId);
            }
        }

        // --------------------------------------------------------
        // Tenant isolation check
        // Find 'restaurant' in the URL regardless of subfolder depth
        // Works for: localhost/restaurant/jollibee
        //        and: localhost/multipos/public/restaurant/jollibee
        // --------------------------------------------------------
        $uri      = $request->getUri()->getPath();
        $segments = explode('/', trim($uri, '/'));

        $restaurantIndex = array_search('restaurant', $segments);

        if ($restaurantIndex !== false && isset($segments[$restaurantIndex + 1])) {
            $urlTenantSlug     = $segments[$restaurantIndex + 1];
            $sessionTenantSlug = $session->get('tenant_slug');

            // System admins (no tenant) bypass isolation
            $isSystemAdmin = in_array($role, ['admin', 'manager']) && empty($tenantId);

            if (!$isSystemAdmin && $urlTenantSlug !== $sessionTenantSlug) {
                log_message('warning', "User [{$userId}] tried to access tenant [{$urlTenantSlug}] but belongs to [{$sessionTenantSlug}]");

                return redirect()->to(base_url('auth/login'))
                                 ->with('error', 'Access denied: You do not have permission to access this restaurant.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing needed
    }

    private function denyAccess($tenantId)
    {
        $tenantSlug = session()->get('tenant_slug');

        if ($tenantSlug) {
            return redirect()->to(base_url("restaurant/{$tenantSlug}/dashboard"))
                             ->with('error', 'You do not have permission to access that page.');
        }

        return redirect()->to(base_url('auth/login'))
                         ->with('error', 'Access denied.');
    }
}