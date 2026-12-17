<?php

namespace Celios\Core\Observers;

use Celios\Core\Models\Category;
use Celios\Core\Models\Document;
use Celios\Core\Models\DocumentCategory;
use Celios\Core\Models\Form;
use Celios\Core\Models\Media;
use Celios\Core\Models\Post;
use Celios\Core\Models\Section;
use Celios\Core\Rendering\ContentCacheManager;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically bumps the corresponding content cache domain version whenever
 * CMS content models are created, updated, or deleted.
 */
class ContentCacheObserver
{
    /**
     * @var array<class-string<Model>, string>
     */
    private const MODEL_DOMAIN_MAP = [
        Section::class => ContentCacheManager::DOMAIN_SECTIONS,
        Post::class => ContentCacheManager::DOMAIN_POSTS,
        Category::class => ContentCacheManager::DOMAIN_POSTS,
        Document::class => ContentCacheManager::DOMAIN_DOCUMENTS,
        DocumentCategory::class => ContentCacheManager::DOMAIN_DOCUMENTS,
        Form::class => ContentCacheManager::DOMAIN_FORMS,
        Media::class => ContentCacheManager::DOMAIN_MEDIA,
    ];

    public function __construct(
        private readonly ContentCacheManager $cache,
    ) {}

    public function saved(Model $model): void
    {
        $this->invalidateFor($model);
    }

    public function deleted(Model $model): void
    {
        $this->invalidateFor($model);
    }

    public function restored(Model $model): void
    {
        $this->invalidateFor($model);
    }

    public function forceDeleted(Model $model): void
    {
        $this->invalidateFor($model);
    }

    private function invalidateFor(Model $model): void
    {
        $domain = self::MODEL_DOMAIN_MAP[$model::class] ?? null;

        if ($domain !== null) {
            $this->cache->invalidate($domain);
        }
    }
}
