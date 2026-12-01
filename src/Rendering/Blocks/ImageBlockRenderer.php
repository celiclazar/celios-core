<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

class ImageBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'image_block';
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void
    {
        $bag->addMediaId($data->raw('image_id'));
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $alt = $data->trans('alt', 'Image');
        $media = $data->media('image_id', $alt);

        return [
            'imageUrl' => $media?->url,
            'alt' => $alt,
            'caption' => $data->trans('caption'),
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['imageUrl']);
    }

    /**
     * @return array<int, string>
     */
    public function requiredAssets(BlockData $data): array
    {
        return ['glightbox'];
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_PAGES, ContentCacheManager::DOMAIN_MEDIA];
    }
}
