<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class TextBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'text_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $rawBody = $data->trans('body');
        $inSection = $context->inSection;

        $style = $data->style([
            'width' => 'max-w-4xl',
            'padding_y' => 'py-space-12',
            'rounded' => 'rounded-3xl',
            'text_align' => 'text-left',
            'card_style' => $inSection ? 'flat' : 'card',
            'flat_classes' => 'bg-transparent border-0 shadow-none p-0',
            'card_classes' => 'bg-surface-container-lowest border border-surface-container-high/60 p-5 sm:p-space-8 md:p-space-12 shadow-sm',
        ]);

        return [
            'safeBody' => $rawBody !== '' ? sanitize_html($rawBody) : '',
            'inSection' => $inSection,
            'style' => $style,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['safeBody']);
    }
}
