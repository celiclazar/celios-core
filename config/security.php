<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Anti-Spam & Bot Mitigation (Cloudflare Turnstile / Google reCAPTCHA)
    |--------------------------------------------------------------------------
    |
    | Supported drivers: 'auto', 'turnstile', 'recaptcha', 'none'
    | If 'auto', the driver is selected based on which secret key is present.
    |
    */
    'captcha' => [
        'driver' => env('SECURITY_CAPTCHA_DRIVER', 'auto'),
        'turnstile' => [
            'site_key' => env('TURNSTILE_SITE_KEY', ''),
            'secret_key' => env('TURNSTILE_SECRET_KEY', ''),
            'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ],
        'recaptcha' => [
            'site_key' => env('RECAPTCHA_SITE_KEY', ''),
            'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
            'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
            'score_threshold' => (float) env('RECAPTCHA_SCORE_THRESHOLD', 0.5),
        ],
        'timeout' => (int) env('SECURITY_CAPTCHA_TIMEOUT', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Malware & Antivirus Scanner
    |--------------------------------------------------------------------------
    |
    | Supported drivers: 'null', 'clamav'
    | 'clamav' connects via UNIX socket or TCP socket to ClamAV daemon.
    |
    */
    'scanner' => [
        'driver' => env('SECURITY_SCANNER_DRIVER', 'null'),
        'clamav' => [
            'socket' => env('CLAMAV_SOCKET', '/var/run/clamav/clamd.ctl'),
            'host' => env('CLAMAV_HOST', '127.0.0.1'),
            'port' => (int) env('CLAMAV_PORT', 3310),
            'timeout' => (int) env('CLAMAV_TIMEOUT', 10),
            'binary_path' => env('CLAMSCAN_PATH', '/usr/bin/clamscan'),
            'allow_cli_fallback' => (bool) env('CLAMAV_ALLOW_CLI_FALLBACK', false),
        ],
        // If true, scanning failures due to connection errors will fail closed (block upload)
        'fail_closed' => (bool) env('SECURITY_SCANNER_FAIL_CLOSED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy (CSP) & Cryptographic Nonces
    |--------------------------------------------------------------------------
    */
    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
        'enable_nonce' => (bool) env('SECURITY_CSP_NONCE_ENABLED', true),
        'script_sources' => [
            'https://cdn.jsdelivr.net',
            'https://challenges.cloudflare.com',
            'https://www.google.com',
            'https://www.gstatic.com',
        ],
        'style_sources' => [
            'https://fonts.googleapis.com',
            'https://cdn.jsdelivr.net',
        ],
        'frame_sources' => [
            'https://challenges.cloudflare.com',
            'https://www.google.com',
            'https://recaptcha.google.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme ZIP Upload Hardening
    |--------------------------------------------------------------------------
    |
    | For maximum security, Blade themes should be deployed via Composer/Git.
    | Set SECURITY_THEMES_ALLOW_BLADE_UPLOADS=true only if trusted Super Admins
    | must upload Blade view templates via ZIP archives.
    |
    */
    'themes' => [
        'allow_blade_uploads' => (bool) env('SECURITY_THEMES_ALLOW_BLADE_UPLOADS', false),
        'max_files' => (int) env('SECURITY_THEMES_MAX_FILES', 200),
        'max_file_size_bytes' => (int) env('SECURITY_THEMES_MAX_FILE_SIZE', 5 * 1024 * 1024),
        'max_total_size_bytes' => (int) env('SECURITY_THEMES_MAX_TOTAL_SIZE', 25 * 1024 * 1024),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public API Authentication Controls
    |--------------------------------------------------------------------------
    */
    'api' => [
        'allow_registration' => (bool) env('SECURITY_API_ALLOW_REGISTRATION', true),
        // Default Sanctum personal access token TTL in minutes (10080 = 7 days).
        'token_expiration' => env('SANCTUM_EXPIRATION', 10080),
    ],

    /*
    |--------------------------------------------------------------------------
    | Social OAuth Authentication Controls
    |--------------------------------------------------------------------------
    |
    | Disabled by default so enabling OAuth for admin SSO does not allow
    | arbitrary public account provisioning.
    |
    */
    'social' => [
        'allow_registration' => (bool) env('SECURITY_SOCIAL_ALLOW_REGISTRATION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Additional Public Setting Keys for GET /api/v1/settings
    |--------------------------------------------------------------------------
    */
    'public_setting_keys' => [],
];
