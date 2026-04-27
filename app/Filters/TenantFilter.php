<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\Master\TenantModel;

/**
 * TenantFilter
 *
 * Validates that the tenant slug in the URL exists and is active.
 *
 * FIX: No longer overwrites session['tenant_id'] with the numeric DB id,
 * because Auth stores the slug string there. We only store the
 * numeric tenant DB id under a SEPARATE key: session['tenant_db_id'].
 */
class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $segments = $request->getUri()->getSegments();

        // Only apply to /restaurant/{slug}/...
        if (!isset($segments[0], $segments[1]) || $segments[0] !== 'restaurant') {
            return;
        }

        $tenantSlug = $segments[1];

        $tenant = (new TenantModel())
            ->where('tenant_slug', $tenantSlug)
            ->where('status', 'active')
            ->first();

        if (!$tenant) {
            // Return a proper 404 response
            return \Config\Services::response()
                ->setStatusCode(404)
                ->setBody(view('errors/html/error_404', [
                    'message' => 'Restaurant not found or is no longer active.'
                ]));
        }

        // Attach to request for controllers that need it
        $request->tenant = $tenant;

        // --------------------------------------------------------
        // IMPORTANT: Only set session keys that don't conflict with Auth
        //
        // Auth sets:
        //   session['tenant_id']   = slug string  (e.g. 'jollibee')
        //   session['tenant_slug'] = slug string  (e.g. 'jollibee')
        //
        // We add:
        //   session['tenant_db_id']   = numeric PK from tenants table
        //   session['tenant_db_name'] = the actual database name
        // --------------------------------------------------------
        $session = session();

        // Only update if not already set by Auth (avoid overwriting on every request)
        if ($session->get('tenant_slug') !== $tenantSlug) {
            // This handles edge case: someone hits a URL without logging in
            // (TenantFilter runs before RoleFilter/AuthFilter in some configurations)
            $session->set([
                'tenant_slug'     => $tenantSlug,
                'tenant_db_id'    => $tenant['id'],
                'tenant_db_name'  => $tenant['database_name'],
            ]);
        } else {
            // Just keep db_id and db_name in sync
            $session->set([
                'tenant_db_id'   => $tenant['id'],
                'tenant_db_name' => $tenant['database_name'],
            ]);
        }

        log_message('info', "TenantFilter: validated tenant [{$tenantSlug}]");
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing needed
    }
}