<?php

namespace Celios\Core\Models;

use Celios\Core\Services\MenuResolverService;
use Celios\Core\Traits\HasLocalizedDisplay;
use Celios\Core\Traits\SyncsLocalizedSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasLocalizedDisplay, HasTranslations, SyncsLocalizedSlugs;

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'description',
        'order',
        'is_visible',
    ];

    public array $translatable = [
        'title',
        'slug',
        'description',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (Category $category) {
            app(MenuResolverService::class)->clearCacheForLinkable($category);
        });

        static::deleted(function (Category $category) {
            app(MenuResolverService::class)->clearCacheForLinkable($category);
        });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('order');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * @return array<string, string>
     */
    public static function getRoutePrefixes(): array
    {
        $configured = config('locales.category_prefixes');
        if (is_array($configured) && ! empty($configured)) {
            return $configured;
        }

        return [
            'sr' => 'kategorije',
            'it' => 'categorie',
            'en' => 'categories',
        ];
    }

    public static function getRoutePrefix(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $prefixes = static::getRoutePrefixes();

        return $prefixes[$locale] ?? 'categories';
    }

    public function getNestedSlug(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $slug = $this->getTranslation('slug', $locale, false);

        if (blank($slug)) {
            $defaultLocale = config('locales.default', 'sr');
            $slug = $this->getTranslation('slug', $defaultLocale, false);
        }

        if ($this->parent_id) {
            $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();
            $parentSlug = $parent?->getNestedSlug($locale);
            if (filled($parentSlug)) {
                return "{$parentSlug}/".ltrim($slug, '/');
            }
        }

        return $slug ?? '';
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $slugPath = $this->getNestedSlug($locale);
        $prefix = static::getRoutePrefix($locale);

        return filled($slugPath)
            ? url("/{$locale}/{$prefix}/".ltrim($slugPath, '/'))
            : url("/{$locale}/blog");
    }
}
