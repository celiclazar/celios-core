<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Health checks (spatie/laravel-health)
    |--------------------------------------------------------------------------
    |
    | Default checks registered by Celios core. Set `enabled` to false to
    | register your own checks in the application instead.
    |
    */

    'health' => [
        'enabled' => env('CELIOS_HEALTH_ENABLED', true),

        'disk_warn_percentage' => 70,
        'disk_fail_percentage' => 90,

        // Optional connectivity check, e.g. https://example.com (disabled when empty).
        'ping_url' => env('CELIOS_HEALTH_PING_URL'),

        // CPU load check (Linux only, requires spatie/cpu-load-health-check).
        'cpu_load_max_15m' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Model observers
    |--------------------------------------------------------------------------
    |
    | Sitemap regeneration and menu cache observers for core models.
    |
    */

    'observers' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Access Control (Explicit Allowlist / Filament Shield)
    |--------------------------------------------------------------------------
    |
    | Only active users holding one of these roles OR the Shield panel access
    | permission may access the Filament admin panel and admin API routes.
    |
    */

    'panel_roles' => [
        'super_admin',
        'super-admin',
        'admin',
        'panel_user',
    ],

    'panel_access_permission' => 'Access:AdminPanel',

    /*
    |--------------------------------------------------------------------------
    | CMS Content Rendering Cache
    |--------------------------------------------------------------------------
    |
    | Two-level versioned cache for rendered CMS pages and individual block
    | fragments. Dynamic blocks (forms, newsletters, bookings, auth-scoped
    | documents) automatically bypass caching while surrounding static blocks
    | remain cached.
    |
    */

    'content_cache' => [
        'enabled' => env('CELIOS_CONTENT_CACHE_ENABLED', true),
        'page_ttl' => (int) env('CELIOS_CONTENT_CACHE_PAGE_TTL', 3600),
        'block_ttl' => (int) env('CELIOS_CONTENT_CACHE_BLOCK_TTL', 3600),
    ],

];
