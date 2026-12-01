<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class ColorSystemBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'color_system';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'sectionTag' => $data->trans('section_tag', 'Adaptivni Kolor Sistem'),
            'heading' => $data->trans('heading', 'Fluidni Prelaz Između Svetlog i Tamnog Režima'),
            'desc' => $data->trans(
                'description',
                'Dizajneri nisu primorani na kompromise. Celios tokeni automatski mapiraju kontraste (surface, on-surface, primary i accente) tako da vaš portfolio zadržava identičan nivo elegancije i čitljivosti u bilo koje doba dana.'
            ),
            'chip1' => $data->trans('chip_1', 'Automatska detekcija OS postavki'),
            'chip2' => $data->trans('chip_2', 'Tailwind Semantic Tokens'),
            'footerNote' => $data->trans('footer_note', 'Generisano bez hardkodovanih boja • 100% Tailwind Semantic Classes'),
        ];
    }
}
