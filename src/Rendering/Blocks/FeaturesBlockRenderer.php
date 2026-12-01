<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class FeaturesBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'features_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $rawItems = $data->array('features', $data->array('cards', $data->array('items')));
        $items = [];

        foreach ($rawItems as $card) {
            if (! is_array($card)) {
                continue;
            }

            $items[] = [
                'icon' => (string) ($card['icon'] ?? 'widgets'),
                'title' => $data->transFrom($card, 'title'),
                'description' => $data->transFrom($card, 'description'),
                'checklist' => $data->linesFrom($card, 'checklist'),
            ];
        }

        return [
            'sectionTag' => $data->trans('section_tag'),
            'sectionTitle' => $data->trans('section_title', fallbackKeys: ['heading']),
            'sectionDesc' => $data->trans('section_desc', fallbackKeys: ['description', 'subtitle']),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['items']);
    }
}
