<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class StatsBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'stats_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $rawStats = $data->array('stats', $data->array('metrics'));
        $stats = [];

        foreach ($rawStats as $item) {
            if (! is_array($item)) {
                continue;
            }

            $stats[] = [
                'label' => $data->transFrom($item, 'label'),
                'value' => (string) ($item['number'] ?? $item['value'] ?? ''),
                'badge' => (string) ($item['badge'] ?? ''),
                'note' => $data->transFrom($item, 'note'),
            ];
        }

        return [
            'sectionTag' => $data->trans('section_tag'),
            'heading' => $data->trans('heading'),
            'subtitle' => $data->trans('subtitle'),
            'stats' => $stats,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['stats']);
    }
}
