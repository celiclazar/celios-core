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
