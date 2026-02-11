<?php

namespace App\Filters;
// app/Filters/TenantFilter.php
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\Master\TenantModel;

class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $segments = $request->getUri()->getSegments();

        // Only apply to /restaurant/{slug}
        if (!isset($segments[0], $segments[1]) || $segments[0] !== 'restaurant') {
            return;
        }

        $tenantSlug = $segments[1];

        $tenant = (new TenantModel())
            ->where('tenant_slug', $tenantSlug)
            ->where('status', 'active')
            ->first();

        if (!$tenant) {
            return response()
                ->setStatusCode(404)
                ->setBody('Restaurant not found');
        }

        // Attach tenant to request (NO SESSION)
        $request->tenant = $tenant;
        // $request->tenantId = $tenant['id'];
        // $request->tenantSlug = $tenant['tenant_slug'];
    // ✅ STORE IN SESSION (not on request object)
        session()->set([
            'tenant_id' => $tenant['id'],
            'tenant_slug' => $tenant['tenant_slug'],
        ]);

        log_message('info', "✓ Tenant set in session: {$tenant['tenant_slug']}");
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
