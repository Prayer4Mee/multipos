<?php
 
namespace Config;
 
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
 
class Filters extends BaseFilters
{
    public array $aliases = [
        // CI4 built-ins
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
 
        // Custom
        'tenant'        => \App\Filters\TenantFilter::class,
        'admin'         => \App\Filters\AdminFilter::class,
        'api'           => \App\Filters\ApiFilter::class,
        'auth'          => \App\Filters\AuthFilter::class,
        'role'          => \App\Filters\RoleFilter::class,
    ];
 
    public array $globals = [
        'before' => [
            'honeypot',
            'invalidchars',
            'csrf' => ['except' => [
                // Xendit webhooks
                'restaurant/*/payment/xendit-callback',
                'payment/xendit-callback',
                'webhook/*',
                // AJAX/API
                'restaurant/*/api/*',
                'restaurant/*/kitchen/ajaxOrders',
                'restaurant/*/kitchen/updateOrderStatus',
                'restaurant/*/update-order-status',
                'restaurant/*/update-table-status',
                'restaurant/*/current-orders',
                // POS
                'restaurant/*/create-order',
                'restaurant/*/new-order',
                'restaurant/*/place-order',
                'restaurant/*/paid-orders',
                // Payment
                'restaurant/*/payment/*',
                'restaurant/*/payment/test-webhook',
                'restaurant/*/process-payment',
            ]],
        ],
        'after' => [
            'toolbar',
            'secureheaders',
        ],
    ];
 
    public array $methods = [];
 
    public array $filters = [
        // TenantFilter runs on ALL restaurant routes
        // It validates the slug and loads tenant context into session
        'tenant' => [
            'before' => ['restaurant/*'],
        ],
 
        // Auth guard — covers admin and restaurant routes globally
        // Individual route filters (role:...) handle role checks on top of this
        'auth' => [
            'before' => [
                'admin',
                'admin/*',
                'restaurant/*',
            ],
        ],
 
        // ── Admin access: manager role only (no tenant = system admin) ──
        // This is a backstop. Per-route 'role:manager' filters in Routes.php
        // already handle this, but having it here means even undeclared
        // admin sub-routes are protected.
        'role:manager' => [
            'before' => [
                'admin',
                'admin/*',
            ],
        ],
    ];
}