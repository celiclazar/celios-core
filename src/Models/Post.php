<?php

namespace Celios\Core\Models;

use Celios\Core\Services\MenuResolverService;
use Celios\Core\Traits\HasLocalizedDisplay;
use Celios\Core\Traits\HasSeo;
use Celios\Core\Traits\SyncsLocalizedSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Post extends Model
{
    use HasLocalizedDisplay, HasSeo, HasTranslations, SoftDeletes, SyncsLocalizedSlugs;

    protected $fillable = [
        'category_id',
        'author_id',
        'featured_image_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'seo',
        'is_published',
        'published_at',
        'views_count',
    ];

    public array $translatable = [
        'title',
        'slug',
        'excerpt',
        'body',
    ];

    protected $casts = [
        'seo' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'views_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (Post $post) {
            app(MenuResolverService::class)->clearCacheForLinkable($post);
        });

        static::deleted(function (Post $post) {
            app(MenuResolverService::class)->clearCacheForLinkable($post);
        });

        static::restored(function (Post $post) {
            app(MenuResolverService::class)->clearCacheForLinkable($post);
        });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeRecent($query, int $limit = 6)
    {
        return $query->published()
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->limit($limit);
    }

    public function getReadingTimeAttribute(): int
    {
        $locale = app()->getLocale();
        $text = strip_tags($this->getTranslation('body', $locale, false) ?: '');
        $wordCount = (int) preg_match_all('/[\p{L}\p{N}]+/u', $text);

        return max(1, (int) ceil($wordCount / 200));
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $slug = $this->getTranslation('slug', $locale, false);

        if (blank($slug)) {
            $defaultLocale = config('locales.default', 'sr');
            $slug = $this->getTranslation('slug', $defaultLocale, false);
        }

        return filled($slug)
            ? url("/{$locale}/blog/".ltrim($slug, '/'))
            : url("/{$locale}/blog");
    }
}
