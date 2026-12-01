<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class CustomSectionBlockRenderer extends AbstractSectionBlockRenderer
{
    public function type(): string
    {
        return 'custom_section';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return $this->buildSectionViewData(
            layout: $data->string('layout', '1_col'),
            styleConfig: $data->array('style'),
            headerConfig: $data->array('header'),
            rawColumns: $data->array('columns'),
            context: $context,
        );
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_PAGES, ContentCacheManager::DOMAIN_SECTIONS];
    }
}
