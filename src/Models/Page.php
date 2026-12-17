<?php

namespace Celios\Core\Models;

use Carbon\CarbonInterface;
use Celios\Core\Enums\PageType;
use Celios\Core\Services\MenuResolverService;
use Celios\Core\Traits\HasLocalizedDisplay;
use Celios\Core\Traits\HasSeo;
use Celios\Core\Traits\SyncsLocalizedSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasLocalizedDisplay, HasSeo, HasTranslations, SoftDeletes, SyncsLocalizedSlugs;

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'type',
        'content',
        'is_visible',
        'published_at',
        'unpublished_at',
        'draft_content',
        'seo',
    ];

    public $translatable = [
        'title',
        'slug',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'title' => 'array',
        'slug' => 'array',
        'type' => PageType::class,
        'content' => 'array',
        'is_visible' => 'boolean',
        'published_at' => 'datetime',
        'unpublished_at' => 'datetime',
        'draft_content' => 'array',
        'seo' => 'array',
    ];

    /**
     * Get the current CMS pages cache version.
     */
    public static function cacheVersion(): int
    {
        try {
            return max(1, (int) Cache::get('cms_pages_cache_version', 1));
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /**
     * Increment the CMS pages cache version to invalidate cached pages and routes.
     */
    public static function incrementCacheVersion(): void
    {
        try {
            $current = max(1, (int) Cache::get('cms_pages_cache_version', 1));

            if (! Cache::add('cms_pages_cache_version', 2, 315360000)) {
                if (Cache::increment('cms_pages_cache_version') === false) {
                    Cache::forever('cms_pages_cache_version', $current + 1);
                }
            }
        } catch (\Throwable $e) {
            // Ignore cache failure
        }
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if (! $page->type) {
                $page->type = PageType::STANDARD;
            }

            if ($page->isSystem()) {
                // System pages always stay at root level
                $page->parent_id = null;

                // Enforce standardized slugs for all supported locales
                $standardSlugs = $page->type->standardSlugs();
                $currentSlugs = $page->getTranslations('slug') ?: [];

                foreach ($standardSlugs as $locale => $stdSlug) {
                    $currentSlugs[$locale] = $stdSlug;
                }

                $page->setTranslations('slug', $currentSlugs);

                // Auto-fill empty titles with defaults
                $currentTitles = $page->getTranslations('title') ?: [];
                $defaultTitles = $page->type->defaultTitles();

                foreach ($defaultTitles as $locale => $defTitle) {
                    if (empty($currentTitles[$locale])) {
                        $currentTitles[$locale] = $defTitle;
                    }
                }

                $page->setTranslations('title', $currentTitles);
            } elseif ($page->parent_id !== null) {
                $parent = static::withTrashed()->find($page->parent_id);
                if ($parent && $parent->isSystem()) {
                    throw new \InvalidArgumentException('System pages cannot be used as parent pages.');
                }

                if ($page->exists) {
                    $selfId = (int) $page->getKey();
                    $cursor = (int) $page->parent_id;
                    $visited = [$selfId];
                    $depth = 0;

                    while ($cursor > 0 && $depth < 20) {
                        if (in_array($cursor, $visited, true)) {
                            throw new \InvalidArgumentException('Circular page hierarchy detected.');
                        }
                        $visited[] = $cursor;
                        $cursor = (int) static::withTrashed()->whereKey($cursor)->value('parent_id');
                        $depth++;
                    }
                }
            }
        });

        static::saved(function (Page $page) {
            static::incrementCacheVersion();
            app(MenuResolverService::class)->clearCacheForLinkable($page);
        });

        static::deleting(function (Page $page) {
            if ($page->isSystem()) {
                throw new \RuntimeException('System and legal pages cannot be deleted.');
            }
        });

        static::deleted(function (Page $page) {
            static::incrementCacheVersion();
            app(MenuResolverService::class)->clearCacheForLinkable($page);
        });

        static::restored(function (Page $page) {
            static::incrementCacheVersion();
            app(MenuResolverService::class)->clearCacheForLinkable($page);
        });
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    /**
     * @return HasMany<PageRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest('id');
    }

    public function createRevision(?int $userId = null, ?string $note = null, ?array $contentToSnapshot = null): PageRevision
    {
        $content = $contentToSnapshot ?? $this->draft_content ?? $this->content ?? [];

        $revision = $this->revisions()->create([
            'user_id' => $userId ?? auth()->id(),
            'title' => $this->getTranslations('title'),
            'content' => $content,
            'note' => $note,
        ]);

        $this->pruneRevisions(20);

        return $revision;
    }

    public function publish(?int $userId = null, ?string $note = null): bool
    {
        if ($this->draft_content === null) {
            return false;
        }

        return DB::transaction(function () use ($userId, $note): bool {
            $this->createRevision(
                userId: $userId,
                note: $note ?: __('notifications.page_published_snapshot')
            );

            $this->update([
                'content' => $this->draft_content,
                'draft_content' => null,
            ]);

            return true;
        });
    }

    public function restoreRevision(PageRevision|int $revision): bool
    {
        $rev = $revision instanceof PageRevision ? $revision : $this->revisions()->findOrFail($revision);

        if ((int) $rev->page_id !== (int) $this->getKey()) {
            throw new \InvalidArgumentException('Revision does not belong to this page.');
        }

        return $this->update([
            'draft_content' => $rev->content,
        ]);
    }

    public function pruneRevisions(int $keep = 20): void
    {
        $revisionIdsToKeep = $this->revisions()
            ->reorder()
            ->latest('id')
            ->take($keep)
            ->pluck('id');

        $this->revisions()
            ->whereNotIn('id', $revisionIdsToKeep)
            ->delete();
    }

    /**
     * Resolve the full hierarchical slug path for a given locale (e.g. `services/web-design`).
     *
     * @param  array<int, int>  $visited
     */
    public function getNestedSlug(?string $locale = null, array $visited = []): string
    {
        $locale = $locale ?? app()->getLocale();
        $defaultLocale = config('locales.default', 'sr');

        if ($this->type === PageType::HOME) {
            return 'home';
        }

        $slug = $this->getTranslation('slug', $locale, false);

        if (blank($slug)) {
            $slug = $this->getTranslation('slug', $defaultLocale, false);
        }

        $cleanSlug = ltrim(trim((string) $slug), '/');
        if ($cleanSlug === '' || $cleanSlug === 'home') {
            return $cleanSlug;
        }

        $selfId = (int) $this->getKey();
        if ($selfId > 0) {
            $visited[] = $selfId;
        }

        if ($this->parent_id && count($visited) < 20 && ! in_array((int) $this->parent_id, $visited, true)) {
            $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();
            if ($parent && ! $parent->isSystem()) {
                $parentSlug = $parent->getNestedSlug($locale, $visited);
                if (filled($parentSlug) && $parentSlug !== 'home') {
                    return trim($parentSlug, '/').'/'.$cleanSlug;
                }
            }
        }

        return $cleanSlug;
    }

    /**
     * Ordered ancestor chain from top-level parent down to this page (cycle-safe).
     *
     * @return array<int, self>
     */
    public function ancestorTrail(): array
    {
        $trail = [];
        $visited = [];
        $current = $this;

        while ($current !== null && count($visited) < 10) {
            $id = (int) $current->getKey();
            if ($id > 0) {
                if (in_array($id, $visited, true)) {
                    break;
                }
                $visited[] = $id;
            }

            $trail[] = $current;

            if ($current->parent_id) {
                $current = $current->relationLoaded('parent') ? $current->parent : $current->parent()->first();
            } else {
                $current = null;
            }
        }

        return array_reverse($trail);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $defaultLocale = config('locales.default', 'sr');

        if ($this->type === PageType::HOME) {
            return $locale === $defaultLocale ? url('/') : url("/{$locale}");
        }

        $slugPath = $this->getNestedSlug($locale);

        if (blank($slugPath) || $slugPath === 'home') {
            return $locale === $defaultLocale ? url('/') : url("/{$locale}");
        }

        return $locale === $defaultLocale
            ? url('/'.ltrim($slugPath, '/'))
            : url("/{$locale}/".ltrim($slugPath, '/'));
    }

    public function isPublishedNow(?CarbonInterface $at = null): bool
    {
        if (! (bool) $this->is_visible) {
            return false;
        }

        if (method_exists($this, 'trashed') && $this->trashed()) {
            return false;
        }

        $now = $at ?? now();

        if ($this->published_at !== null && $this->published_at->gt($now)) {
            return false;
        }

        if ($this->unpublished_at !== null && $this->unpublished_at->lte($now)) {
            return false;
        }

        return true;
    }

    /**
     * Human-readable publishing state: `published`, `scheduled`, `expired`, or `hidden`.
     */
    public function publishingStatus(?CarbonInterface $at = null): string
    {
        if (! (bool) $this->is_visible) {
            return 'hidden';
        }

        $now = $at ?? now();

        if ($this->published_at !== null && $this->published_at->gt($now)) {
            return 'scheduled';
        }

        if ($this->unpublished_at !== null && $this->unpublished_at->lte($now)) {
            return 'expired';
        }

        return 'published';
    }

    /**
     * Seconds until this page's next scheduled publish/unpublish transition, or null if none is upcoming.
     */
    public function secondsUntilNextPublishStateChange(?CarbonInterface $at = null): ?int
    {
        $now = $at ?? now();
        $candidates = [];

        if ($this->published_at !== null && $this->published_at->gt($now)) {
            $candidates[] = max(1, (int) $now->diffInSeconds($this->published_at, false));
        }

        if ($this->unpublished_at !== null && $this->unpublished_at->gt($now)) {
            $candidates[] = max(1, (int) $now->diffInSeconds($this->unpublished_at, false));
        }

        return $candidates === [] ? null : min($candidates);
    }

    /**
     * Compute a safe cache TTL capped to the earliest upcoming scheduled publish/unpublish transition across visible pages.
     */
    public static function nextScheduledTransitionTtl(?CarbonInterface $at = null, int $maxTtl = 86400): int
    {
        $now = $at ?? now();

        try {
            $nextPublish = static::query()
                ->where('is_visible', true)
                ->whereNotNull('published_at')
                ->where('published_at', '>', $now)
                ->min('published_at');

            $nextUnpublish = static::query()
                ->where('is_visible', true)
                ->whereNotNull('unpublished_at')
                ->where('unpublished_at', '>', $now)
                ->min('unpublished_at');

            $ttl = $maxTtl;

            foreach ([$nextPublish, $nextUnpublish] as $timestamp) {
                if (filled($timestamp)) {
                    $diff = (int) $now->diffInSeconds(Carbon::parse($timestamp), false);
                    if ($diff > 0) {
                        $ttl = min($ttl, max(1, $diff));
                    }
                }
            }

            return max(1, $ttl);
        } catch (\Throwable) {
            return $maxTtl;
        }
    }

    public function scopePublished($query, ?CarbonInterface $at = null)
    {
        $now = $at ?? now();

        return $query->where('is_visible', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('unpublished_at')
                    ->orWhere('unpublished_at', '>', $now);
            });
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function isSystem(): bool
    {
        return $this->type instanceof PageType ? $this->type->isSystem() : false;
    }

    public function scopeOfType($query, PageType|string $type)
    {
        $val = $type instanceof PageType ? $type->value : $type;

        return $query->where('type', $val);
    }

    public function scopeSystem($query)
    {
        return $query->where('type', '!=', PageType::STANDARD->value);
    }

    public function scopeStandard($query)
    {
        return $query->where('type', PageType::STANDARD->value);
    }

    public static function findByType(PageType|string $type): ?self
    {
        $val = $type instanceof PageType ? $type->value : $type;

        try {
            $version = static::cacheVersion();
            $cacheKey = "cms_page_by_type_v{$version}_{$val}";
            $attributes = Cache::get($cacheKey);

            if ($attributes !== null && ! is_array($attributes)) {
                Cache::forget($cacheKey);
                $attributes = null;
            }

            if (is_array($attributes)) {
                /** @var self $hydrated */
                $hydrated = (new self)->newFromBuilder($attributes);

                return $hydrated;
            }

            $page = static::where('type', $val)->first();

            if ($page !== null) {
                Cache::put($cacheKey, $page->getAttributes(), 86400);
            }

            return $page;
        } catch (\Throwable $e) {
            return static::where('type', $val)->first();
        }
    }

    public static function urlForType(PageType|string $type, ?string $locale = null): ?string
    {
        $pageType = $type instanceof PageType ? $type : PageType::tryFrom($type);
        if (! $pageType) {
            return null;
        }

        $page = static::findByType($pageType);
        if ($page) {
            return $page->getUrl($locale);
        }

        // Fallback if page not created yet in DB but has standardized slug
        $locale = $locale ?? app()->getLocale();
        $defaultLocale = config('locales.default', 'sr');

        if ($pageType === PageType::HOME) {
            return $locale === $defaultLocale ? url('/') : url("/{$locale}");
        }

        $slug = $pageType->standardSlug($locale) ?? $pageType->standardSlug($defaultLocale);
        if ($slug) {
            return $locale === $defaultLocale
                ? url('/'.ltrim($slug, '/'))
                : url("/{$locale}/".ltrim($slug, '/'));
        }

        return null;
    }
}
