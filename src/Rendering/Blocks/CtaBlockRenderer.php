<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class CtaBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'cta_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'pill' => $data->trans('status_pill', fallbackKeys: ['pill']),
            'heading' => $data->trans('heading', 'Pokrenite Vaš Sledeći Projekat'),
            'desc' => $data->trans('description', fallbackKeys: ['text']),
            'btnText' => $data->trans('button_text', 'Saznaj Više'),
            'btnUrl' => $data->url('button_url', fallback: '#', fallbackKeys: ['admin_url']),
            'note1' => $data->trans('footer_note_1'),
            'note2' => $data->trans('footer_note_2'),
            'style' => $data->style([
                'width' => 'max-w-5xl',
                'padding_y' => 'py-space-12',
                'rounded' => 'rounded-3xl',
                'text_align' => 'text-center',
                'card_style' => 'card',
                'flat_classes' => 'bg-surface-container/50 border-0 shadow-none text-on-surface',
                'card_classes' => 'bg-gradient-to-br from-primary via-primary-container to-tertiary text-on-primary shadow-xl',
            ]),
        ];
    }
}
