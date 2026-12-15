<?php

namespace Celios\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'headline',
        'description',
        'copyright_text',
        'primary_domain',
        'domains',
        'logo_light_id',
        'logo_dark_id',
        'favicon_id',
        'default_og_image_id',
        'company_name',
        'email',
        'phone',
        'address',
        'city',
        'postal_code',
        'country',
        'tax_id',
        'social_links',
        'default_locale',
        'supported_locales',
        'default_currency',
        'supported_currencies',
        'currency_symbol_position',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'domains' => 'array',
            'social_links' => 'array',
            'supported_locales' => 'array',
            'supported_currencies' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keys of bound brand instances registered in the application container during the current request.
     *
     * @var array<string>
     */
    protected static array $boundBrandContainerKeys = [];

    /**
     * Clear the in-memory memoized brand instances.
     */
    public static function clearResolvedInstances(): void
    {
        foreach (static::$boundBrandContainerKeys as $key) {
            try {
                if (app()->bound($key)) {
                    app()->forgetInstance($key);
                }
            } catch (\Throwable $e) {
                // Ignore if container is destroyed
            }
        }
        static::$boundBrandContainerKeys = [];
    }

    /**
     * Get the current brand cache version.
     */
    public static function cacheVersion(): int
    {
        try {
            return max(1, (int) Cache::get('brand_cache_version', 1));
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /**
     * Increment the brand cache version to invalidate cached brand lookups without flushing other caches.
     */
    public static function incrementCacheVersion(): void
    {
        static::clearResolvedInstances();

        try {
            $current = max(1, (int) Cache::get('brand_cache_version', 1));

            if (! Cache::add('brand_cache_version', 2, 315360000)) {
                if (Cache::increment('brand_cache_version') === false) {
                    Cache::forever('brand_cache_version', $current + 1);
                }
            }
        } catch (\Throwable $e) {
            // Ignore cache failure
        }
    }

    protected static function booted(): void
    {
        static::saved(function (Brand $brand) {
            // Reset other default brands AFTER this brand was successfully persisted
            if ($brand->is_default) {
                static::withoutEvents(function () use ($brand): void {
                    static::query()
                        ->where('id', '!=', $brand->id)
                        ->where('is_default', true)
                        ->update(['is_default' => false]);
                });
            }

            static::incrementCacheVersion();
        });

        static::deleted(function () {
            static::incrementCacheVersion();
        });
    }

    public function logoLight(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_light_id', 'id');
    }

    public function logoDark(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_dark_id', 'id');
    }

    public function faviconMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'favicon_id', 'id');
    }

    public function defaultOgImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'default_og_image_id', 'id');
    }

    public function hasCustomLogo(): bool
    {
        return ! empty($this->logo_light_id) || ! empty($this->logo_dark_id);
    }

    public function hasCustomFavicon(): bool
    {
        return ! empty($this->favicon_id);
    }

    public function getLogoLightUrlAttribute(): string
    {
        if ($this->logoLight && ! empty($this->logoLight->url)) {
            return $this->logoLight->url;
        }

        if ($this->logoDark && ! empty($this->logoDark->url)) {
            return $this->logoDark->url;
        }

        return file_exists(public_path('images/light-logo.png')) ? asset('images/light-logo.png') : '';
    }

    public function getLogoDarkUrlAttribute(): string
    {
        if ($this->logoDark && ! empty($this->logoDark->url)) {
            return $this->logoDark->url;
        }

        if ($this->logoLight && ! empty($this->logoLight->url)) {
            return $this->logoLight->url;
        }

        return file_exists(public_path('images/dark-logo.png')) ? asset('images/dark-logo.png') : '';
    }

    public function getFaviconUrlAttribute(): string
    {
        if ($this->faviconMedia && ! empty($this->faviconMedia->url)) {
            return $this->faviconMedia->url;
        }

        return file_exists(public_path('favicon.ico')) ? asset('favicon.ico') : '';
    }

    public function getDefaultOgImageUrlAttribute(): string
    {
        if ($this->defaultOgImage && ! empty($this->defaultOgImage->url)) {
            return $this->defaultOgImage->url;
        }

        return '';
    }

    /**
     * Single versioned cache key storing all active brands indexed by domain.
     * Prevents cache-flooding DoS from arbitrary spoofed Host headers.
     */
    public static function domainMapCacheKey(): string
    {
        return 'brand_domain_map_v'.static::cacheVersion();
    }

    /**
     * Resolve the current brand by domain or fallback to the default brand.
     */
    public static function current(?string $domain = null): ?self
    {
        $rawDomain = $domain ?: (app()->runningInConsole() ? null : request()?->getHost());
        $normalizedDomain = is_string($rawDomain) && trim($rawDomain) !== ''
            ? strtolower(trim($rawDomain))
            : null;
        $containerKey = 'celios.current_brand.'.($normalizedDomain ?: '__default__');

        try {
            if (app()->bound($containerKey)) {
                return app($containerKey);
            }
        } catch (\Throwable $e) {
            // Container not available
        }

        $brand = null;

        try {
            $cacheKey = static::domainMapCacheKey();
            $map = Cache::get($cacheKey);

            if ($map !== null && ! static::isValidDomainMapPayload($map)) {
                Cache::forget($cacheKey);
                $map = null;
            }

            if ($map === null) {
                $map = static::buildDomainMapFromDatabase();
                if ($map !== null) {
                    Cache::put($cacheKey, $map, 3600);
                }
            }

            if (is_array($map)) {
                $matchedPayload = ($normalizedDomain !== null && isset($map['domains'][$normalizedDomain]))
                    ? $map['domains'][$normalizedDomain]
                    : ($map['default'] ?? null);

                if (is_array($matchedPayload) && static::isValidCachedPayload($matchedPayload)) {
                    $brand = static::hydrateFromCachePayload($matchedPayload);
                }
            }
        } catch (\Throwable $e) {
            $brand = static::resolveFromDatabase($normalizedDomain);
        }

        if ($brand !== null) {
            try {
                app()->instance($containerKey, $brand);
                static::$boundBrandContainerKeys[] = $containerKey;
            } catch (\Throwable $e) {
                // Ignore container write error
            }
        }

        return $brand;
    }

    /**
     * Build a primitive-only domain lookup map of all active brands.
     *
     * @return array{domains: array<string, array{attributes: array<string, mixed>, relations: array<string, array<string, mixed>|null>}>, default: array{attributes: array<string, mixed>, relations: array<string, array<string, mixed>|null>}|null}|null
     */
    protected static function buildDomainMapFromDatabase(): ?array
    {
        $brands = static::with(['logoLight', 'logoDark', 'faviconMedia', 'defaultOgImage'])
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($brands->isEmpty()) {
            return null;
        }

        $domains = [];
        $defaultPayload = null;

        foreach ($brands as $brand) {
            $payload = static::toCachePayload($brand);

            if ($defaultPayload === null) {
                $defaultPayload = $payload;
            }

            if (is_string($brand->primary_domain) && trim($brand->primary_domain) !== '') {
                $domains[strtolower(trim($brand->primary_domain))] = $payload;
            }

            if (is_array($brand->domains)) {
                foreach ($brand->domains as $alias) {
                    if (is_string($alias) && trim($alias) !== '') {
                        $domains[strtolower(trim($alias))] = $payload;
                    }
                }
            }
        }

        return [
            'domains' => $domains,
            'default' => $defaultPayload,
        ];
    }

    protected static function isValidDomainMapPayload(mixed $payload): bool
    {
        if (! is_array($payload) || ! isset($payload['domains']) || ! is_array($payload['domains'])) {
            return false;
        }

        if (isset($payload['default']) && ! static::isValidCachedPayload($payload['default'])) {
            return false;
        }

        foreach ($payload['domains'] as $entry) {
            if (! static::isValidCachedPayload($entry)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve the active brand directly from the database.
     */
    protected static function resolveFromDatabase(?string $domain = null): ?self
    {
        $matchedId = null;

        if ($domain) {
            $matchedId = static::query()
                ->where('is_active', true)
                ->where(function ($query) use ($domain) {
                    $query->where('primary_domain', $domain)
                        ->orWhereJsonContains('domains', $domain);
                })
                ->value('id');
        }

        if (! $matchedId) {
            $matchedId = static::query()
                ->where('is_default', true)
                ->where('is_active', true)
                ->value('id')
                ?? static::query()->where('is_active', true)->value('id');
        }

        if ($matchedId) {
            return static::with(['logoLight', 'logoDark', 'faviconMedia', 'defaultOgImage'])->find($matchedId);
        }

        return null;
    }

    /**
     * Convert a Brand model and its eager-loaded media relations into a primitive array safe for serializable_classes=false.
     *
     * @return array{attributes: array<string, mixed>, relations: array<string, array<string, mixed>|null>}
     */
    protected static function toCachePayload(self $brand): array
    {
        return [
            'attributes' => $brand->getAttributes(),
            'relations' => [
                'logoLight' => $brand->logoLight?->getAttributes(),
                'logoDark' => $brand->logoDark?->getAttributes(),
                'faviconMedia' => $brand->faviconMedia?->getAttributes(),
                'defaultOgImage' => $brand->defaultOgImage?->getAttributes(),
            ],
        ];
    }

    protected static function isValidCachedPayload(mixed $payload): bool
    {
        return is_array($payload)
            && isset($payload['attributes'])
            && is_array($payload['attributes'])
            && (! isset($payload['relations']) || is_array($payload['relations']));
    }

    /**
     * Rehydrate a Brand model and its media relations from a cached primitive array.
     *
     * @param  array{attributes: array<string, mixed>, relations?: array<string, array<string, mixed>|null>}  $payload
     */
    protected static function hydrateFromCachePayload(array $payload): self
    {
        /** @var self $brand */
        $brand = (new self)->newFromBuilder($payload['attributes']);
        $relations = $payload['relations'] ?? [];

        foreach (['logoLight', 'logoDark', 'faviconMedia', 'defaultOgImage'] as $relation) {
            $relAttrs = $relations[$relation] ?? null;
            $brand->setRelation(
                $relation,
                is_array($relAttrs) ? (new Media)->newFromBuilder($relAttrs) : null
            );
        }

        return $brand;
    }
}
