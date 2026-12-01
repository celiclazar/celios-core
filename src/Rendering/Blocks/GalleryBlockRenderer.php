<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

class GalleryBlockRenderer extends AbstractBlockRenderer
{
    /** @var array<string, string> */
    private const COLUMN_MAP = [
        '2' => 'grid-cols-1 sm:grid-cols-2',
        '4' => 'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
        '3' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    ];

    public function type(): string
    {
        return 'gallery_block';
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void
    {
        $bag->addMediaIds($data->array('images'));
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $columns = $data->string('columns', '3');

        return [
            'images' => $data->mediaList('images', 'Gallery image'),
            'layout' => $data->string('layout', 'grid'),
            'lightbox' => $data->bool('enable_lightbox', true),
            'gridCols' => self::COLUMN_MAP[$columns] ?? self::COLUMN_MAP['3'],
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['images']);
    }

    /**
     * @return array<int, string>
     */
    public function requiredAssets(BlockData $data): array
    {
        $assets = [];

        if ($data->string('layout', 'grid') === 'slider') {
            $assets[] = 'swiper';
        } elseif ($data->bool('enable_lightbox', true)) {
            $assets[] = 'glightbox';
        }

        return $assets;
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_PAGES, ContentCacheManager::DOMAIN_MEDIA];
    }
}
