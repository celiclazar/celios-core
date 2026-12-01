<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

class HeroSectionBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'hero_section';
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void
    {
        $bag->addMediaId($data->raw('background_image_id'));
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $heading = $data->trans('heading');
        $bgMedia = $data->media('background_image_id', $heading !== '' ? $heading : 'Hero background');

        $style = $data->style([
            'width' => 'max-w-7xl',
            'padding_y' => 'pt-space-12 pb-space-16',
            'rounded' => 'rounded-3xl',
            'text_align' => 'text-center',
            'card_style' => 'flat',
            'flat_classes' => '',
            'card_classes' => 'bg-surface-container-lowest border border-surface-container-high/70 shadow-sm p-8 sm:p-12',
        ]);

        $rawMetrics = $data->array('metrics', $data->array('stats'));
        $metrics = [];
        foreach ($rawMetrics as $metric) {
            if (! is_array($metric)) {
                continue;
            }
            $metrics[] = [
                'label' => $data->transFrom($metric, 'label'),
                'value' => $data->transFrom($metric, 'value', fallbackKeys: ['number']),
                'badge' => $data->transFrom($metric, 'badge'),
                'note' => $data->transFrom($metric, 'note'),
            ];
        }

        return [
            'heading' => $heading,
            'highlighted' => $data->trans('highlighted_text'),
            'subtitle' => $data->trans('subtitle'),
            'badgeText' => $data->trans('badge_text', fallbackKeys: ['badge']),
            'badgeVersion' => $data->trans('badge_version', fallbackKeys: ['version']),
            'badgeBuild' => $data->trans('badge_build', fallbackKeys: ['build']),
            'primaryText' => $data->trans('button_primary_text', fallbackKeys: ['button_text']),
            'primaryUrl' => $data->url('button_primary_url', fallback: '#test-mode-banner', fallbackKeys: ['button_url']),
            'secondaryText' => $data->trans('button_secondary_text'),
            'secondaryUrl' => $data->url('button_secondary_url'),
            'tertiaryText' => $data->trans('button_tertiary_text'),
            'tertiaryUrl' => $data->url('button_tertiary_url'),
            'metrics' => $metrics,
            'bgImageUrl' => $bgMedia?->url,
            'style' => $style,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_PAGES, ContentCacheManager::DOMAIN_MEDIA];
    }
}
