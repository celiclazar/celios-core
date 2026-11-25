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
        static::saving(function (Brand $brand) {
            // If this brand is marked as default, ensure all other brands are not default
            if ($brand->is_default) {
                static::where('id', '!=', $brand->id ?? 0)->update(['is_default' => false]);
            }
        });

        static::saved(function () {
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

    /**
     * Resolve the current brand by domain or fallback to the default brand.
     */
    public static function current(?string $domain = null): ?self
    {
        $domain = $domain ?: (app()->runningInConsole() ? null : request()?->getHost());
        $containerKey = 'celios.current_brand.'.($domain ?: '__default__');

        try {
            if (app()->bound($containerKey)) {
                return app($containerKey);
            }
        } catch (\Throwable $e) {
            // Container not available
        }

        $brand = null;

        try {
            $version = static::cacheVersion();
            $cacheKey = 'brand_resolved_v'.$version.'_'.($domain ?: 'default');
            $payload = Cache::get($cacheKey);

            if ($payload !== null && ! static::isValidCachedPayload($payload)) {
                Cache::forget($cacheKey);
                $payload = null;
            }

            if ($payload === null) {
                $freshBrand = static::resolveFromDatabase($domain);

                if ($freshBrand !== null) {
                    Cache::put($cacheKey, static::toCachePayload($freshBrand), 3600);
                }

                $brand = $freshBrand;
            } else {
                $brand = static::hydrateFromCachePayload($payload);
            }
        } catch (\Throwable $e) {
            $brand = static::resolveFromDatabase($domain);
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
            return static::with(['logoLight', 'logoDark', 'faviconMedia'])->find($matchedId);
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
        $brand = (new static)->newFromBuilder($payload['attributes']);
        $relations = $payload['relations'] ?? [];

        foreach (['logoLight', 'logoDark', 'faviconMedia'] as $relation) {
            $relAttrs = $relations[$relation] ?? null;
            $brand->setRelation(
                $relation,
                is_array($relAttrs) ? (new Media)->newFromBuilder($relAttrs) : null
            );
        }

        return $brand;
    }
}
