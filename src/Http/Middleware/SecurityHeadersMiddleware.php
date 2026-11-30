<?php

namespace Celios\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request and attach OWASP recommended HTTP security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Generate and bind dynamic CSP nonce before processing request
        $nonce = base64_encode(random_bytes(16));
        app()->instance('csp-nonce', $nonce);

        if (class_exists(Vite::class)) {
            Vite::useCspNonce($nonce);
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // 2. Add Content-Security-Policy header if enabled and not already present
        if (config('security.csp.enabled', true) && ! $response->headers->has('Content-Security-Policy')) {
            $isAdminOrDocs = $request->is('admin', 'admin/*', 'docs/*')
                || str_starts_with((string) $request->segment(1), 'livewire');
            $useNonce = config('security.csp.enable_nonce', true) && ! $isAdminOrDocs;

            $trustedScripts = implode(' ', array_filter((array) config('security.csp.script_sources', [
                'https://cdn.jsdelivr.net',
                'https://challenges.cloudflare.com',
                'https://www.google.com',
                'https://www.gstatic.com',
            ])));

            $trustedStyles = implode(' ', array_filter((array) config('security.csp.style_sources', [
                'https://fonts.googleapis.com',
                'https://cdn.jsdelivr.net',
            ])));

            $trustedFrames = implode(' ', array_filter((array) config('security.csp.frame_sources', [
                'https://challenges.cloudflare.com',
                'https://www.google.com',
                'https://recaptcha.google.com',
            ])));

            // Avoid combining nonce + unsafe-inline in the same directive (browsers ignore unsafe-inline when a nonce is present).
            // Public pages use cryptographic nonces on scripts (with unsafe-eval only for Alpine expressions) and strict allowlisted hosts.
            // Filament/Livewire admin panels require unsafe-inline for inline Livewire/Alpine attributes.
            $scriptSrc = $useNonce
                ? trim("script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' {$trustedScripts}")
                : trim("script-src 'self' 'unsafe-inline' 'unsafe-eval' {$trustedScripts}");

            $styleSrc = trim("style-src 'self' 'unsafe-inline' {$trustedStyles}");
            $frameSrc = trim("frame-src 'self' {$trustedFrames}");

            $csp = [
                "default-src 'self'",
                $scriptSrc,
                $styleSrc,
                $frameSrc,
                "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
                "img-src 'self' data: https: blob:",
                "connect-src 'self' https: wss:",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "base-uri 'self'",
            ];

            $response->headers->set('Content-Security-Policy', implode('; ', $csp));
        }

        return $response;
    }
}
