<?php

namespace Celios\Core\Models;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Redirect extends Model
{
    public const STATUS_PERMANENT = 301;

    public const STATUS_TEMPORARY = 302;

    public const STATUS_GONE = 410;

    /**
     * @var array<int, int>
     */
    public const ALLOWED_STATUS_CODES = [
        self::STATUS_PERMANENT,
        self::STATUS_TEMPORARY,
        self::STATUS_GONE,
    ];

    /**
     * Reserved path prefixes that CMS redirects must never intercept.
     *
     * @var array<int, string>
     */
    protected const RESERVED_PREFIXES = [
        '/admin',
        '/api',
        '/livewire',
        '/storage',
        '/build',
        '/vendor',
        '/up',
        '/_debugbar',
        '/sitemap.xml',
        '/robots.txt',
    ];

    /**
     * Memoized reserved prefixes (static defaults + registered Filament panel paths).
     *
     * @var array<int, string>|null
     */
    protected static ?array $resolvedReservedPrefixes = null;

    protected $table = 'redirects';

    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'is_active',
        'is_automatic',
        'hits_count',
        'last_hit_at',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'is_active' => 'boolean',
        'is_automatic' => 'boolean',
        'hits_count' => 'integer',
        'last_hit_at' => 'datetime',
    ];

    /**
     * In-memory per-request memoization of the active redirect map.
     *
     * @var array<string, array{id: int, target_url: ?string, status_code: int}>|null
     */
    protected static ?array $resolvedActiveMap = null;

    /**
     * Clear per-request memoized redirect map (called on request termination / Octane / cache invalidation).
     */
    public static function clearResolvedInstances(): void
    {
        static::$resolvedActiveMap = null;
        static::$resolvedReservedPrefixes = null;
    }

    /**
     * Reserved path prefixes: static system prefixes plus every registered Filament panel path
     * (so a custom panel path such as `/backoffice` can never be hijacked by a redirect).
     *
     * @return array<int, string>
     */
    public static function reservedPrefixes(): array
    {
        if (static::$resolvedReservedPrefixes !== null) {
            return static::$resolvedReservedPrefixes;
        }

        $prefixes = self::RESERVED_PREFIXES;

        try {
            if (class_exists(Filament::class)) {
                foreach (Filament::getPanels() as $panel) {
                    $panelPath = trim((string) $panel->getPath(), '/');
                    if ($panelPath !== '') {
                        $prefixes[] = '/'.mb_strtolower($panelPath, 'UTF-8');
                    }
                }
            }
        } catch (\Throwable) {
            // Filament not booted / unavailable: fall back to static prefixes
        }

        return static::$resolvedReservedPrefixes = array_values(array_unique($prefixes));
    }

    /**
     * Get the current redirect cache version.
     */
    public static function cacheVersion(): int
    {
        try {
            return max(1, (int) Cache::get('cms_redirects_cache_version', 1));
        } catch (\Throwable) {
            return 1;
        }
    }

    /**
     * Increment the redirect cache version to invalidate the cached map without flushing unrelated caches.
     */
    public static function incrementCacheVersion(): void
    {
        static::clearResolvedInstances();

        try {
            $current = max(1, (int) Cache::get('cms_redirects_cache_version', 1));

            if (! Cache::add('cms_redirects_cache_version', 2, 315360000)) {
                if (Cache::increment('cms_redirects_cache_version') === false) {
                    Cache::forever('cms_redirects_cache_version', $current + 1);
                }
            }
        } catch (\Throwable) {
            // Ignore cache failure
        }
    }

    public static function activeMapCacheKey(): string
    {
        return 'cms_redirects_map_v'.static::cacheVersion();
    }

    /**
     * Normalize a source path: strip scheme/host/query/fragment, collapse slashes, trim trailing slash, lowercase.
     */
    public static function normalizeSourcePath(?string $path): string
    {
        if (! is_string($path)) {
            return '';
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        // If a full URL was pasted, extract only its path component
        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            $trimmed = is_string($parsedPath) ? $parsedPath : '/';
        } else {
            // Strip query string and fragment if present
            $trimmed = (string) strtok($trimmed, '?#');
        }

        // Decode percent-encoding once so raw request paths (`/%C4%8Devapi`, `/a%20b`)
        // and human-entered paths (`/čevapi`, `/a b`) normalize to the same key.
        $trimmed = rawurldecode($trimmed);

        $trimmed = preg_replace('/[\x00-\x1F\x7F]+/', '', $trimmed) ?? '';
        $trimmed = trim($trimmed);

        if ($trimmed === '') {
            return '';
        }

        // Collapse multiple slashes and ensure a single leading slash
        $normalized = '/'.ltrim($trimmed, '/');
        $normalized = preg_replace('#/+#', '/', $normalized) ?? $normalized;

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        return mb_strtolower($normalized, 'UTF-8');
    }

    /**
     * Normalize and validate a redirect target URL (relative `/path` or safe absolute `http(s)://...`).
     * Returns null when status is 410 Gone or the URL is invalid/unsafe.
     */
    public static function normalizeTargetUrl(?string $url, int $statusCode = self::STATUS_PERMANENT): ?string
    {
        if ($statusCode === self::STATUS_GONE) {
            return null;
        }

        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $safe = safe_url($trimmed, allowMailtoTel: false, fallback: '');
        if ($safe === '' || str_starts_with($safe, '#')) {
            return null;
        }

        // Internal root-relative path (preserve query string & fragment if present)
        if (str_starts_with($safe, '/')) {
            if (str_starts_with($safe, '//') || preg_match('/\s/', $safe) === 1) {
                return null;
            }

            $parts = parse_url($safe);
            if ($parts === false) {
                return null;
            }

            $pathPart = $parts['path'] ?? '/';
            $pathPart = preg_replace('#/+#', '/', '/'.ltrim($pathPart, '/')) ?? '/';
            if ($pathPart !== '/') {
                $pathPart = rtrim($pathPart, '/');
            }

            $result = $pathPart;
            if (isset($parts['query']) && $parts['query'] !== '') {
                $result .= '?'.$parts['query'];
            }
            if (isset($parts['fragment']) && $parts['fragment'] !== '') {
                $result .= '#'.$parts['fragment'];
            }

            return $result;
        }

        // Strict absolute http(s) URL (normalize scheme casing)
        if (preg_match('/^https?:\/\//i', $safe) === 1) {
            $normalizedScheme = preg_replace_callback(
                '/^https?:/i',
                static fn (array $matches): string => strtolower($matches[0]),
                $safe
            ) ?? $safe;

            if (filter_var($normalizedScheme, FILTER_VALIDATE_URL) !== false) {
                return $normalizedScheme;
            }
        }

        return null;
    }

    /**
     * Extract a normalized internal path if the target points to a local path or the current app host; otherwise null.
     */
    public static function extractLocalPathFromTarget(?string $targetUrl): ?string
    {
        if (! is_string($targetUrl) || trim($targetUrl) === '') {
            return null;
        }

        $trimmed = trim($targetUrl);

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return static::normalizeSourcePath($trimmed);
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            $targetHost = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
            $appHost = strtolower((string) parse_url((string) url('/'), PHP_URL_HOST));

            if ($targetHost !== '' && $appHost !== '' && $targetHost === $appHost) {
                return static::normalizeSourcePath((string) (parse_url($trimmed, PHP_URL_PATH) ?: '/'));
            }
        }

        return null;
    }

    /**
     * Determine whether a normalized source path is reserved and must not be hijacked by a redirect.
     */
    public static function isReservedSourcePath(string $normalizedPath): bool
    {
        if ($normalizedPath === '' || $normalizedPath === '/') {
            return true;
        }

        foreach (static::reservedPrefixes() as $prefix) {
            if ($normalizedPath === $prefix || str_starts_with($normalizedPath, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the cached active redirect map indexed by normalized source_path.
     *
     * @return array<string, array{id: int, target_url: ?string, status_code: int}>
     */
    public static function resolveActiveMap(): array
    {
        if (static::$resolvedActiveMap !== null) {
            return static::$resolvedActiveMap;
        }

        try {
            $cacheKey = static::activeMapCacheKey();
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                static::$resolvedActiveMap = $cached;

                return $cached;
            }

            if (! Schema::hasTable((new self)->getTable())) {
                return [];
            }

            $map = [];
            $rows = static::query()
                ->where('is_active', true)
                ->select(['id', 'source_path', 'target_url', 'status_code'])
                ->get();

            foreach ($rows as $row) {
                $source = static::normalizeSourcePath($row->source_path);
                if ($source === '' || static::isReservedSourcePath($source)) {
                    continue;
                }

                $map[$source] = [
                    'id' => (int) $row->id,
                    'target_url' => $row->target_url,
                    'status_code' => (int) $row->status_code,
                ];
            }

            Cache::put($cacheKey, $map, 86400);
            static::$resolvedActiveMap = $map;

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $statusCode = (int) ($redirect->status_code ?: self::STATUS_PERMANENT);
            if (! in_array($statusCode, self::ALLOWED_STATUS_CODES, true)) {
                throw new \InvalidArgumentException('Unsupported redirect status code.');
            }
            $redirect->status_code = $statusCode;

            $normalizedSource = static::normalizeSourcePath($redirect->source_path);
            if ($normalizedSource === '' || static::isReservedSourcePath($normalizedSource)) {
                throw new \InvalidArgumentException('Invalid or reserved redirect source path.');
            }
            $redirect->source_path = $normalizedSource;

            if ($statusCode === self::STATUS_GONE) {
                $redirect->target_url = null;
            } else {
                $normalizedTarget = static::normalizeTargetUrl($redirect->target_url, $statusCode);
                if ($normalizedTarget === null) {
                    throw new \InvalidArgumentException('Invalid or unsafe redirect target URL.');
                }

                $localTargetPath = static::extractLocalPathFromTarget($normalizedTarget);
                if ($localTargetPath !== null && $localTargetPath === $normalizedSource) {
                    throw new \InvalidArgumentException('Redirect source path and target URL cannot point to the same path.');
                }

                $redirect->target_url = $normalizedTarget;
            }
        });

        static::saved(function (): void {
            static::incrementCacheVersion();
        });

        static::deleted(function (): void {
            static::incrementCacheVersion();
        });
    }
}
