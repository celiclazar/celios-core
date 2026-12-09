<?php

namespace Celios\Core\Rendering;

use Celios\Core\Models\Brand;
use Celios\Core\Models\Page;
use Celios\Core\Services\ModuleManager;
use Celios\Core\Services\ThemeManager;
use Illuminate\Support\Facades\Cache;

class ContentCacheManager
{
    public const DOMAIN_PAGES = 'pages';

    public const DOMAIN_SECTIONS = 'sections';

    public const DOMAIN_POSTS = 'posts';

    public const DOMAIN_DOCUMENTS = 'documents';

    public const DOMAIN_FORMS = 'forms';

    public const DOMAIN_MEDIA = 'media';

    public const DOMAIN_MODULES = 'modules';

    public const DOMAIN_THEME = 'theme';

    public const DOMAIN_BRAND = 'brand';

    /** @var array<string, int> Request-local memoization of domain versions */
    protected array $memoizedVersions = [];

    /** @var array<string, int> Request/host-scoped memoization keyed by brandVersion:host */
    protected array $memoizedBrandIds = [];

    public function isEnabled(): bool
    {
        return (bool) config('celios.content_cache.enabled', true);
    }

    public function pageTtl(): int
    {
        return (int) config('celios.content_cache.page_ttl', 3600);
    }

    public function blockTtl(): int
    {
        return (int) config('celios.content_cache.block_ttl', 3600);
    }

    public function version(string $domain): int
    {
        if (isset($this->memoizedVersions[$domain])) {
            return $this->memoizedVersions[$domain];
        }

        $resolved = match ($domain) {
            self::DOMAIN_PAGES => Page::cacheVersion(),
            self::DOMAIN_BRAND => Brand::cacheVersion(),
            default => $this->readVersionKey($this->versionKey($domain)),
        };

        return $this->memoizedVersions[$domain] = $resolved;
    }

    /**
     * @param  array<int, string>  $domains
     * @return array<string, int>
     */
    public function versionSnapshot(array $domains): array
    {
        $snapshot = [];
        foreach (array_unique($domains) as $domain) {
            $snapshot[$domain] = $this->version($domain);
        }

        return $snapshot;
    }

    /**
     * @param  array<string, int>  $expectedVersions
     */
    public function versionsMatch(array $expectedVersions): bool
    {
        foreach ($expectedVersions as $domain => $expected) {
            if ($this->version((string) $domain) !== (int) $expected) {
                return false;
            }
        }

        return true;
    }

    public function invalidate(string $domain): void
    {
        unset($this->memoizedVersions[$domain]);

        if ($domain === self::DOMAIN_PAGES) {
            Page::incrementCacheVersion();

            return;
        }

        if ($domain === self::DOMAIN_BRAND) {
            $this->memoizedBrandIds = [];
            Brand::incrementCacheVersion();

            return;
        }

        $key = $this->versionKey($domain);

        try {
            $current = max(1, (int) Cache::get($key, 1));

            if (! Cache::add($key, 2, 315360000)) {
                if (Cache::increment($key) === false) {
                    Cache::forever($key, $current + 1);
                }
            }
        } catch (\Throwable) {
            // Ignore cache failure
        }
    }

    /**
     * Clear in-memory version memoization (useful in tests or long-running workers).
     */
    public function resetMemoizedVersions(): void
    {
        $this->memoizedVersions = [];
        $this->memoizedBrandIds = [];
    }

    /**
     * Build a deterministic cache key for full rendered content.
     *
     * @param  array<int, mixed>  $blocks
     */
    public function pageCacheKey(array $blocks, string $locale): string
    {
        $encoded = json_encode($blocks) ?: '';

        return sprintf(
            'celios_content_page:%d:%s:%s:%s:%s',
            $this->brandId(),
            $this->activeThemeId(),
            $locale,
            $this->activeModulesFingerprint(),
            md5($encoded)
        );
    }

    /**
     * Build a deterministic cache key for a single rendered block fragment.
     *
     * @param  array<string, mixed>  $rawData
     */
    public function blockCacheKey(string $type, array $rawData, string $locale, string $scope): string
    {
        $encoded = json_encode($rawData) ?: '';

        return sprintf(
            'celios_content_block:%d:%s:%s:%s:%s:%s',
            $this->brandId(),
            $this->activeThemeId(),
            $locale,
            $type,
            $scope,
            md5($encoded)
        );
    }

    /**
     * Read a version-validated payload from cache.
     *
     * @return array<string, mixed>|null
     */
    public function getValidated(string $key): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $cached = Cache::get($key);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($cached) || ! is_array($cached['versions'] ?? null) || ! is_array($cached['payload'] ?? null)) {
            return null;
        }

        if (! $this->versionsMatch($cached['versions'])) {
            return null;
        }

        return $cached['payload'];
    }

    /**
     * Store a payload alongside the exact domain versions it depends on.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $dependencies
     */
    public function putValidated(string $key, array $payload, array $dependencies, int $ttl): void
    {
        if (! $this->isEnabled() || $ttl <= 0) {
            return;
        }

        $domains = array_values(array_unique([
            self::DOMAIN_THEME,
            self::DOMAIN_MODULES,
            self::DOMAIN_BRAND,
            ...$dependencies,
        ]));

        try {
            Cache::put($key, [
                'versions' => $this->versionSnapshot($domains),
                'payload' => $payload,
            ], $ttl);
        } catch (\Throwable) {
            // Ignore cache write failures
        }
    }

    protected function brandId(): int
    {
        $host = app()->runningInConsole() ? '__default__' : strtolower(trim((string) request()?->getHost()));
        $memoKey = Brand::cacheVersion().':'.($host !== '' ? $host : '__default__');

        if (isset($this->memoizedBrandIds[$memoKey])) {
            return $this->memoizedBrandIds[$memoKey];
        }

        try {
            $brand = Brand::current();

            return $this->memoizedBrandIds[$memoKey] = $brand !== null ? (int) $brand->id : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function activeThemeId(): string
    {
        try {
            return app(ThemeManager::class)->getActiveTheme()->getId();
        } catch (\Throwable) {
            return 'default';
        }
    }

    protected function activeModulesFingerprint(): string
    {
        try {
            $modules = ModuleManager::getActiveModules();
            sort($modules);

            return substr(md5(implode(',', $modules)), 0, 12);
        } catch (\Throwable) {
            return 'default';
        }
    }

    protected function versionKey(string $domain): string
    {
        return 'celios_content_cache_ver_'.$domain;
    }

    protected function readVersionKey(string $key): int
    {
        try {
            return max(1, (int) Cache::get($key, 1));
        } catch (\Throwable) {
            return 1;
        }
    }
}
