<?php

namespace Celios\Core\Http\Middleware;

use Celios\Core\Models\Redirect;
use Celios\Core\Services\Redirects\RedirectService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleCmsRedirects
{
    /**
     * Static asset extensions that bypass CMS redirect lookups.
     *
     * @var array<int, string>
     */
    protected const STATIC_EXTENSIONS = [
        'css', 'js', 'mjs', 'map',
        'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif', 'ico',
        'woff', 'woff2', 'ttf', 'eot', 'otf',
        'mp4', 'webm', 'mp3', 'wav',
    ];

    public function __construct(
        protected RedirectService $redirectService,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $normalizedPath = Redirect::normalizeSourcePath($request->getPathInfo());
        if ($normalizedPath === '' || $normalizedPath === '/' || $this->shouldSkipPath($normalizedPath)) {
            return $next($request);
        }

        $activeMap = Redirect::resolveActiveMap();
        if (! isset($activeMap[$normalizedPath])) {
            return $next($request);
        }

        $rule = $activeMap[$normalizedPath];
        $statusCode = (int) ($rule['status_code'] ?? Redirect::STATUS_PERMANENT);
        $this->redirectService->recordHit((int) ($rule['id'] ?? 0));

        if ($statusCode === Redirect::STATUS_GONE) {
            abort(410);
        }

        $targetUrl = Redirect::normalizeTargetUrl($rule['target_url'] ?? null, $statusCode);
        if ($targetUrl === null) {
            return $next($request);
        }

        // Prevent infinite loop if target resolves back to the exact current request path
        $localTargetPath = Redirect::extractLocalPathFromTarget($targetUrl);
        if ($localTargetPath !== null && $localTargetPath === $normalizedPath) {
            return $next($request);
        }

        // Preserve incoming query string if target URL does not already define one
        $queryString = $request->getQueryString();
        if (is_string($queryString) && $queryString !== '' && ! str_contains($targetUrl, '?')) {
            if (str_contains($targetUrl, '#')) {
                [$beforeHash, $hash] = explode('#', $targetUrl, 2);
                $targetUrl = "{$beforeHash}?{$queryString}#{$hash}";
            } else {
                $targetUrl .= '?'.$queryString;
            }
        }

        // Percent-encode any raw non-ASCII bytes (e.g. UTF-8 slugs) so the Location header stays valid
        $targetUrl = preg_replace_callback(
            '/[^\x00-\x7F]+/',
            static fn (array $m): string => rawurlencode($m[0]),
            $targetUrl
        ) ?? $targetUrl;

        return redirect()->away($targetUrl, $statusCode);
    }

    protected function shouldSkipPath(string $normalizedPath): bool
    {
        // Single source of truth for reserved prefixes (system paths + Filament panel paths)
        if (Redirect::isReservedSourcePath($normalizedPath)) {
            return true;
        }

        $extension = strtolower(pathinfo($normalizedPath, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, self::STATIC_EXTENSIONS, true)) {
            return true;
        }

        return false;
    }
}
