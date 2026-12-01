<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

class SliderBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'slider_block';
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
        $title = $data->trans('title');
        $rawBtnUrl = $data->string('button_url');

        return [
            'images' => $data->mediaList('images', $title !== '' ? $title : 'Slider image', allowStorageFallback: true),
            'autoplay' => $data->bool('autoplay', true),
            'title' => $title,
            'subtitle' => $data->trans('subtitle'),
            'btnText' => $data->trans('button_text'),
            'btnUrl' => $rawBtnUrl !== '' ? safe_url($rawBtnUrl) : null,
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
        return ['swiper'];
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_PAGES, ContentCacheManager::DOMAIN_MEDIA];
    }
}
