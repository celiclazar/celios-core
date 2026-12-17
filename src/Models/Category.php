<?php

namespace Celios\Core\Models;

use Celios\Core\Services\MenuResolverService;
use Celios\Core\Traits\HasLocalizedDisplay;
use Celios\Core\Traits\HasSeo;
use Celios\Core\Traits\SyncsLocalizedSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasLocalizedDisplay, HasSeo, HasTranslations, SoftDeletes, SyncsLocalizedSlugs;

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'description',
        'seo',
        'order',
        'is_visible',
    ];

    public array $translatable = [
        'title',
        'slug',
        'description',
    ];

    protected $casts = [
        'seo' => 'array',
        'is_visible' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if ($category->exists && $category->parent_id !== null) {
                $selfId = (int) $category->getKey();
                $cursor = (int) $category->parent_id;
                $visited = [$selfId];
                $depth = 0;

                while ($cursor > 0 && $depth < 20) {
                    if (in_array($cursor, $visited, true)) {
                        throw new \InvalidArgumentException('Circular category hierarchy detected.');
                    }
                    $visited[] = $cursor;
                    $cursor = (int) static::query()->whereKey($cursor)->value('parent_id');
                    $depth++;
                }
            }
        });

        static::saved(function (Category $category) {
            app(MenuResolverService::class)->clearCacheForLinkable($category);
        });

        static::deleted(function (Category $category) {
            app(MenuResolverService::class)->clearCacheForLinkable($category);
        });

        static::restored(function (Category $category) {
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

    /**
     * @param  array<int, int>  $visited
     */
    public function getNestedSlug(?string $locale = null, array $visited = []): string
    {
        $locale = $locale ?? app()->getLocale();
        $slug = $this->getTranslation('slug', $locale, false);

        if (blank($slug)) {
            $defaultLocale = config('locales.default', 'sr');
            $slug = $this->getTranslation('slug', $defaultLocale, false);
        }

        $selfId = (int) $this->getKey();
        if ($selfId > 0) {
            $visited[] = $selfId;
        }

        if ($this->parent_id && count($visited) < 20 && ! in_array((int) $this->parent_id, $visited, true)) {
            $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();
            $parentSlug = $parent?->getNestedSlug($locale, $visited);
            if (filled($parentSlug)) {
                return "{$parentSlug}/".ltrim((string) $slug, '/');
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
