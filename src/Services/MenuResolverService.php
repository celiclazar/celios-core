<?php

namespace Celios\Core\Services;

use Celios\Core\Models\Menu;
use Celios\Core\Models\MenuItem;
use Celios\Core\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MenuResolverService
{
    protected const LOCATIONS_VERSION_KEY = 'navigation_menu_locations_cache_version';

    /**
     * Get the current cache version for theme menu locations.
     */
    public function locationsCacheVersion(): int
    {
        try {
            return max(1, (int) Cache::get(self::LOCATIONS_VERSION_KEY, 1));
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /**
     * Vraća meni iz keša (ili baze ako keš ne postoji) u vidu stabla (sa ugnježdenim 'children')
     */
    public function getMenu(string $key, ?string $locale = null): Collection
    {
        $key = Str::lower($key);
        $locale = $locale ?? App::getLocale();
        $cacheKey = "navigation_menu_{$key}_{$locale}";

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return collect($this->buildTree($cached));
            }
        } catch (\Throwable $e) {
            // Fallback directly to database if cache store is unavailable
        }

        $menu = Menu::query()
            ->where(function ($query) use ($key) {
                $wrappedKey = $query->getGrammar()->wrap('key');
                $query->where('key', $key)
                    ->orWhereRaw("LOWER({$wrappedKey}) = ?", [$key]);
            })
            ->with(['menuItems' => function ($query) {
                $query->where('is_visible', true)
                    ->with('linkable')
                    ->orderBy('order', 'asc');
            }])
            ->first();

        if (! $menu) {
            return collect([]);
        }

        $data = $menu->menuItems
            ->filter(fn (MenuItem $item): bool => $this->isMenuItemLinkableVisible($item))
            ->map(function (MenuItem $item) use ($locale) {
                return [
                    'id' => $item->id,
                    'parent_id' => $item->parent_id,
                    'target' => $item->target ?? '_self',
                    'title' => $this->resolveTitle($item, $locale),
                    'url' => $this->resolveUrl($item, $locale),
                ];
            })
            ->values()
            ->toArray();

        try {
            $ttl = Page::nextScheduledTransitionTtl(maxTtl: 86400);
            Cache::put($cacheKey, $data, $ttl);
        } catch (\Throwable $e) {
            // Ignore cache write failure
        }

        return collect($this->buildTree($data));
    }

    /**
     * Resolves a menu assigned to a specific theme location/slot (e.g. 'primary', 'footer').
     * If no menu is explicitly assigned, falls back to legacy matching keys ('header', 'footer').
     */
    public function getMenuForLocation(string $location, ?string $locale = null): Collection
    {
        $location = Str::lower($location);
        $locale = $locale ?? App::getLocale();
        $version = $this->locationsCacheVersion();
        $cacheKey = "navigation_menu_location_v{$version}_{$location}_{$locale}";

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return collect($this->buildTree($cached));
            }
        } catch (\Throwable $e) {
            // Fallback directly to database if cache store is unavailable
        }

        $locations = setting('theme_menu_locations', []);
        if (is_string($locations)) {
            $locations = json_decode($locations, true) ?: [];
        }

        $menuId = $locations[$location] ?? null;
        $menu = null;

        if ($menuId) {
            $menu = Menu::where('id', $menuId)
                ->with(['menuItems' => function ($query) {
                    $query->where('is_visible', true)
                        ->with('linkable')
                        ->orderBy('order', 'asc');
                }])
                ->first();
        }

        // Backward compatibility fallback: check legacy system keys
        if (! $menu) {
            $fallbackKey = match ($location) {
                'primary', 'header_navigation' => 'header',
                default => $location,
            };

            return $this->getMenu($fallbackKey, $locale);
        }

        $data = $menu->menuItems
            ->filter(fn (MenuItem $item): bool => $this->isMenuItemLinkableVisible($item))
            ->map(function (MenuItem $item) use ($locale) {
                return [
                    'id' => $item->id,
                    'parent_id' => $item->parent_id,
                    'target' => $item->target ?? '_self',
                    'title' => $this->resolveTitle($item, $locale),
                    'url' => $this->resolveUrl($item, $locale),
                ];
            })
            ->values()
            ->toArray();

        try {
            $ttl = Page::nextScheduledTransitionTtl(maxTtl: 86400);
            Cache::put($cacheKey, $data, $ttl);
        } catch (\Throwable $e) {
            // Ignore cache write failure
        }

        return collect($this->buildTree($data));
    }

    /**
     * Hide menu links targeting unpublished, scheduled, expired, or soft-deleted Pages.
     */
    protected function isMenuItemLinkableVisible(MenuItem $item): bool
    {
        if ($item->linkable_type === Page::class && $item->linkable_id !== null) {
            if (! $item->linkable instanceof Page) {
                return false;
            }

            return $item->linkable->isPublishedNow();
        }

        return true;
    }

    /**
     * Rekurzivno formira hijerarhijsko stablo stavki uz zaštitu od ciklusa i prevelike dubine.
     *
     * @param  array<int, int>  $visited
     */
    public function buildTree(array $items, ?int $parentId = null, array $visited = [], int $depth = 0): array
    {
        if ($depth >= 10) {
            return [];
        }

        $branch = [];

        foreach ($items as $item) {
            $itemId = isset($item['id']) ? (int) $item['id'] : null;
            if ($itemId !== null && in_array($itemId, $visited, true)) {
                continue;
            }

            if ($item['parent_id'] === $parentId) {
                $nextVisited = $itemId !== null ? array_merge($visited, [$itemId]) : $visited;
                $children = $this->buildTree($items, $itemId, $nextVisited, $depth + 1);
                $item['children'] = $children;
                $branch[] = $item;
            }
        }

        return $branch;
    }

    /**
     * Briše keš za određeni meni na svim jezicima i sve keševe lokacija.
     */
    public function clearCache(string $key, bool $clearLocations = true): void
    {
        $key = Str::lower($key);

        try {
            foreach ($this->knownLocales() as $locale) {
                Cache::forget("navigation_menu_{$key}_{$locale}");
            }

            Cache::forget("navigation_menu_{$key}");
        } catch (\Throwable $e) {
            // Ignore cache failure
        }

        if ($clearLocations) {
            $this->clearAllLocationCaches();
        }
    }

    /**
     * Briše keš za specifičnu lokaciju menija na svim jezicima
     */
    public function clearLocationCache(string $location): void
    {
        $location = Str::lower($location);
        $version = $this->locationsCacheVersion();

        try {
            foreach ($this->knownLocales() as $locale) {
                Cache::forget("navigation_menu_location_v{$version}_{$location}_{$locale}");
                Cache::forget("navigation_menu_location_{$location}_{$locale}");
            }

            Cache::forget("navigation_menu_location_v{$version}_{$location}");
            Cache::forget("navigation_menu_location_{$location}");
        } catch (\Throwable $e) {
            // Ignore cache failure
        }
    }

    /**
     * Briše keš za sve lokacije menija (uključujući i custom lokacije iz tema) inkrementiranjem verzije.
     */
    public function clearAllLocationCaches(): void
    {
        $previousVersion = $this->locationsCacheVersion();

        try {
            if (! Cache::add(self::LOCATIONS_VERSION_KEY, 2, 315360000)) {
                if (Cache::increment(self::LOCATIONS_VERSION_KEY) === false) {
                    Cache::forever(self::LOCATIONS_VERSION_KEY, $previousVersion + 1);
                }
            }
        } catch (\Throwable $e) {
            // Ignore cache failure
        }

        // Also forget unversioned legacy location keys for known/configured slots
        $locations = ['primary', 'header', 'footer', 'footer_main', 'footer_legal', 'mobile', 'sidebar'];

        try {
            if (app()->bound(ThemeManager::class)) {
                $themeManager = app(ThemeManager::class);
                $locations = array_merge(
                    $locations,
                    array_keys($themeManager->getMenuLocations()),
                    array_keys($themeManager->getLocationAssignments())
                );
            }
        } catch (\Throwable $e) {
            // Ignore if ThemeManager or DB is unavailable
        }

        $locales = $this->knownLocales();

        foreach (array_unique(array_filter($locations)) as $loc) {
            $loc = Str::lower((string) $loc);

            try {
                foreach ($locales as $locale) {
                    Cache::forget("navigation_menu_location_{$loc}_{$locale}");
                }
                Cache::forget("navigation_menu_location_{$loc}");
            } catch (\Throwable $e) {
                // Ignore cache failure
            }
        }
    }

    /**
     * Invalidate caches for any menus containing items linked to the given Eloquent model.
     */
    public function clearCacheForLinkable(Model $model): void
    {
        try {
            $menuKeys = Menu::query()
                ->whereHas('menuItems', function ($query) use ($model) {
                    $query->where('linkable_type', $model::class)
                        ->where('linkable_id', $model->getKey());
                })
                ->pluck('key')
                ->filter()
                ->unique()
                ->all();

            if ($menuKeys === []) {
                return;
            }

            foreach ($menuKeys as $key) {
                $this->clearCache((string) $key, clearLocations: false);
            }

            $this->clearAllLocationCaches();
        } catch (\Throwable $e) {
            // Ignore if menus/menu_items tables are unavailable during early migrations
        }
    }

    /**
     * @return array<int, string>
     */
    protected function knownLocales(): array
    {
        $locales = array_merge(
            array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano'])),
            [config('locales.default', 'sr'), 'sr', 'en', 'it', App::getLocale()]
        );

        if (function_exists('active_locale_codes')) {
            try {
                $locales = array_merge($locales, active_locale_codes());
            } catch (\Throwable $e) {
                // Ignore if brand/db unavailable
            }
        }

        return array_values(array_unique(array_filter($locales)));
    }

    private function resolveTitle(MenuItem $item, string $locale): string
    {
        return $item->displayTitle($locale);
    }

    private function resolveUrl(MenuItem $item, string $locale): string
    {
        if ($item->linkable) {
            if (method_exists($item->linkable, 'getUrl')) {
                return $item->linkable->getUrl($locale);
            }

            if (method_exists($item->linkable, 'getTranslation')) {
                $defaultLocale = config('locales.default', 'sr');
                $slug = $item->linkable->getTranslation('slug', $locale, false);

                if (blank($slug)) {
                    $slug = $item->linkable->getTranslation('slug', $defaultLocale, false);
                }

                if (blank($slug) || $slug === 'home') {
                    return $locale === $defaultLocale ? url('/') : url("/{$locale}");
                }

                return $locale === $defaultLocale
                    ? url('/'.ltrim($slug, '/'))
                    : url("/{$locale}/".ltrim($slug, '/'));
            }

            return url("/{$locale}");
        }

        $customUrl = $item->getTranslation('custom_url', $locale, false);

        if (blank($customUrl)) {
            $defaultLocale = config('locales.default', 'sr');
            $customUrl = $item->getTranslation('custom_url', $defaultLocale, false);
        }

        if (blank($customUrl)) {
            return '#';
        }

        return $this->formatCustomUrl($customUrl, $locale);
    }

    /**
     * Formats a custom URL into a safe, absolute or protocol-qualified URL
     * so that browsers never append it as a relative segment to current nested pages/categories.
     */
    public function formatCustomUrl(string $url, ?string $locale = null): string
    {
        // Strip ASCII control characters (e.g. tabs, CR/LF, NUL) before scheme inspection
        $url = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $url));

        if ($url === '' || $url === '#') {
            return '#';
        }

        // Anchor links within page (e.g. #contact)
        if (str_starts_with($url, '#')) {
            return $url;
        }

        // Reject protocol-relative URLs (//evil.example)
        if (str_starts_with($url, '//')) {
            return '#';
        }

        // Strict scheme allowlist (check whitespace-stripped probe to defeat obfuscated schemes)
        $schemeProbe = (string) preg_replace('/\s+/', '', $url);
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $schemeProbe, $matches)) {
            $scheme = strtolower($matches[1]);

            if (in_array($scheme, ['mailto', 'tel'], true)) {
                return $url;
            }

            if (in_array($scheme, ['http', 'https'], true) && preg_match('/^https?:\/\//i', $url)) {
                return $url;
            }

            return '#';
        }

        // Reject malformed colon-bearing prefixes before first path/query/fragment delimiter
        $beforeDelimiter = strcspn($url, '/?#');
        if (str_contains(substr($url, 0, $beforeDelimiter), ':')) {
            return '#';
        }

        // URLs starting with www.
        if (str_starts_with($url, 'www.')) {
            return 'https://'.$url;
        }

        // External domain names without protocol (e.g. example.com, google.com/test)
        if (preg_match('/^[a-zA-Z0-9-]+\.[a-zA-Z]{2,}(\/.*)?$/', $url)) {
            return 'https://'.$url;
        }

        // Absolute path from root (e.g. /sr/contact or /about)
        if (str_starts_with($url, '/')) {
            return url($url);
        }

        // Check if relative path already begins with an available locale (e.g. "sr/kontakt")
        $locales = array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
        $segments = explode('/', $url);
        $firstSegment = strtolower($segments[0]);

        if (in_array($firstSegment, $locales)) {
            return url('/'.$url);
        }

        // Internal relative slug/path: prepend locale to create absolute URL
        $locale = $locale ?? app()->getLocale();

        return url("/{$locale}/".ltrim($url, '/'));
    }
}
