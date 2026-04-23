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
    // ============================================================
    // REGISTERED FILTER ALIASES
    // ============================================================
    public array $aliases = [
        // CI4 built-in — ALL of them must be listed here
        'csrf'             => CSRF::class,
        'toolbar'          => DebugToolbar::class,
        'honeypot'         => Honeypot::class,
        'invalidchars'     => InvalidChars::class,
        'secureheaders'    => SecureHeaders::class,
        'forcehttps'       => ForceHTTPS::class,       // ✅ was missing
        'pagecache'        => PageCache::class,         // ✅ was missing
        'performance'      => PerformanceMetrics::class,// ✅ was missing

        // Custom filters
        'tenant'           => \App\Filters\TenantFilter::class,
        'admin'            => \App\Filters\AdminFilter::class,
        'api'              => \App\Filters\ApiFilter::class,
        'auth'             => \App\Filters\AuthFilter::class,
        'role'             => \App\Filters\RoleFilter::class,
    ];

    // ============================================================
    // GLOBAL FILTERS — run on every request
    // ============================================================
    public array $globals = [
        'before' => [
            'honeypot',
            'invalidchars',
            'csrf' => ['except' => [
                // Xendit webhooks — called externally, no CSRF token
                'restaurant/*/payment/xendit-callback',
                'payment/xendit-callback',
                'webhook/*',

                // AJAX/API endpoints
                'restaurant/*/api/*',
                'restaurant/*/kitchen/ajaxOrders',
                'restaurant/*/kitchen/updateOrderStatus',
                'restaurant/*/update-order-status',
                'restaurant/*/update-table-status',
                'restaurant/*/current-orders',

                // POS order creation
                'restaurant/*/create-order',
                'restaurant/*/new-order',
                'restaurant/*/place-order',

                // Payment processing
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

    // ============================================================
    // METHOD FILTERS — not used, handled per-route in Routes.php
    // ============================================================
    public array $methods = [];

    // ============================================================
    // ROUTE-LEVEL FILTERS
    // ============================================================
    public array $filters = [
        // TenantFilter extracts and validates tenant slug from URL
        'tenant' => [
            'before' => [
                'restaurant/*',
            ],
        ],

        // AuthFilter protects all admin and restaurant routes
        'auth' => [
            'before' => [
                'admin',
                'admin/*',
                'restaurant/*',
            ],
        ],
    ];
}