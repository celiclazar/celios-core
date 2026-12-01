<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Models\Post;
use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class PostsBlockRenderer extends AbstractBlockRenderer
{
    /** @var array<string, string> */
    private const LAYOUT_CLASSES = [
        'grid_2' => 'grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-space-6',
        'list' => 'flex flex-col space-y-4',
        'grid_3' => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-space-6',
    ];

    public function type(): string
    {
        return 'posts_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $locale = $context->locale;
        $categoryId = $data->raw('category_id');
        $limit = max(1, $data->int('limit', 3));
        $layout = $data->string('layout', 'grid_3');

        $posts = Post::query()
            ->published()
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->with(['category', 'author', 'featuredImage'])
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->limit($limit)
            ->get();

        $items = $posts->map(function (Post $post) use ($locale, $data): array {
            $title = (string) ($post->getTranslation('title', $locale, true)
                ?: $post->getTranslation('title', $data->defaultLocale(), true));
            $excerpt = (string) ($post->getTranslation('excerpt', $locale, true) ?? '');

            return [
                'title' => $title,
                'excerpt' => $excerpt,
                'url' => $post->getUrl($locale),
                'categoryTitle' => $post->category?->getTranslation('title', $locale, true),
                'imageUrl' => $post->featuredImage?->url,
                'authorName' => $post->author?->name,
                'publishedAtIso' => $post->published_at?->toIso8601String(),
                'publishedAtFormatted' => $post->published_at?->translatedFormat('d. M Y.'),
            ];
        })->values()->all();

        return [
            'heading' => $data->trans('heading'),
            'subtitle' => $data->trans('subtitle'),
            'layoutClasses' => self::LAYOUT_CLASSES[$layout] ?? self::LAYOUT_CLASSES['grid_3'],
            'showExcerpt' => $data->bool('show_excerpt', true),
            'showDate' => $data->bool('show_date', true),
            'showAuthor' => $data->bool('show_author', true),
            'posts' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['posts']);
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @return array<string, mixed>|null
     */
    public function jsonLd(array $viewData, BlockData $data, RenderContext $context): ?array
    {
        $elements = [];
        foreach ($viewData['posts'] ?? [] as $index => $post) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $post['title'],
                'url' => $post['url'],
            ];

            if (! empty($post['excerpt'])) {
                $item['description'] = trim(strip_tags((string) $post['excerpt']));
            }

            if (! empty($post['imageUrl'])) {
                $item['image'] = $post['imageUrl'];
            }

            $elements[] = $item;
        }

        if ($elements === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_POSTS, ContentCacheManager::DOMAIN_MEDIA];
    }
}
