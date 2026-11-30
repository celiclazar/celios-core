<?php

use Celios\Core\Services\Security\HtmlSanitizer;

if (! function_exists('csp_nonce')) {
    /**
     * Get the current Content Security Policy cryptographic nonce.
     */
    function csp_nonce(): ?string
    {
        return app()->has('csp-nonce') ? (string) app('csp-nonce') : null;
    }
}

if (! function_exists('sanitize_html')) {
    /**
     * Sanitize rich HTML content using the core allowlist sanitizer.
     */
    function sanitize_html(?string $html, bool $allowSafeInlineStyles = false): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return app(HtmlSanitizer::class)->sanitize($html, $allowSafeInlineStyles);
    }
}

if (! function_exists('sanitize_header_filename')) {
    /**
     * Strip quotes, path separators, and control characters from HTTP Content-Disposition filenames.
     */
    function sanitize_header_filename(string $filename): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F"\\\\\/;]+/', '_', basename($filename));
        $clean = trim((string) $clean, " ._\t\n\r");

        return $clean !== '' ? $clean : 'download';
    }
}

if (! function_exists('is_safe_inline_preview_mime')) {
    /**
     * Determine whether a MIME type is safe to stream inline without risking same-origin XSS.
     */
    function is_safe_inline_preview_mime(?string $mime): bool
    {
        if (! is_string($mime) || $mime === '') {
            return false;
        }

        $normalized = strtolower(trim(explode(';', $mime)[0]));

        return in_array($normalized, [
            'application/pdf',
            'image/png',
            'image/jpeg',
            'image/gif',
            'image/webp',
            'image/avif',
            'text/plain',
        ], true);
    }
}

if (! function_exists('safe_url')) {
    /**
     * Validate and normalize a URL for safe use in HTML href/src attributes.
     * Rejects control-character obfuscated schemes, javascript:/vbscript:/data: URIs,
     * and protocol-relative URLs (//host).
     */
    function safe_url(?string $url, bool $allowMailtoTel = true, string $fallback = '#'): string
    {
        if ($url === null) {
            return $fallback;
        }

        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/', '', $url);
        $cleaned = trim((string) $cleaned);

        if ($cleaned === '') {
            return $fallback;
        }

        // Same-page fragment anchors (#section)
        if (str_starts_with($cleaned, '#')) {
            return $cleaned;
        }

        // Reject protocol-relative URLs (//evil.example)
        if (str_starts_with($cleaned, '//')) {
            return $fallback;
        }

        // Root-relative internal paths (/about, /sr/contact)
        if (str_starts_with($cleaned, '/')) {
            return $cleaned;
        }

        // Probe scheme with all whitespace stripped to defeat obfuscated schemes
        $schemeProbe = preg_replace('/\s+/', '', $cleaned);
        if (is_string($schemeProbe) && preg_match('/^([a-z][a-z0-9+.\-]*):/i', $schemeProbe, $matches)) {
            $scheme = strtolower($matches[1]);
            $allowed = ['http', 'https'];
            if ($allowMailtoTel) {
                $allowed[] = 'mailto';
                $allowed[] = 'tel';
            }

            return in_array($scheme, $allowed, true) ? $cleaned : $fallback;
        }

        // Reject any colon before the first path/query/fragment delimiter
        $beforeDelimiter = strcspn($cleaned, '/?#');
        if (str_contains(substr($cleaned, 0, $beforeDelimiter), ':')) {
            return $fallback;
        }

        return $cleaned;
    }
}
