<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class HeroShowcaseBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'hero_showcase';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'badgeText' => $data->trans('badge_text'),
            'badgeVersion' => $data->trans('badge_version'),
            'badgeBuild' => $data->trans('badge_build'),
            'heading' => $data->trans('heading'),
            'highlighted' => $data->trans('highlighted_text'),
            'subtitle' => $data->trans('subtitle'),
            'primaryText' => $data->trans('button_primary_text'),
            'primaryUrl' => $data->url('button_primary_url', fallback: url('/admin')),
            'secondaryText' => $data->trans('button_secondary_text'),
            'secondaryUrl' => $data->url('button_secondary_url'),
            'tertiaryText' => $data->trans('button_tertiary_text'),
            'tertiaryUrl' => $data->url('button_tertiary_url'),
            'metrics' => $data->array('metrics'),
        ];
    }
}
