<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class ButtonBlockRenderer extends AbstractBlockRenderer
{
    /** @var array<string, string> */
    private const VARIANT_CLASSES = [
        'secondary' => 'bg-surface-container-high text-on-surface hover:bg-surface-container-highest active:scale-[0.98]',
        'outline' => 'border border-surface-container-highest text-on-surface hover:bg-surface-container-low active:scale-[0.98]',
        'dark' => 'bg-slate-900 text-white hover:bg-slate-800 shadow-sm active:scale-[0.98]',
        'accent' => 'bg-gradient-to-r from-primary to-accent text-white hover:opacity-95 shadow-md active:scale-[0.98]',
        'primary' => 'bg-primary text-on-primary hover:bg-primary/90 shadow-sm active:scale-[0.98]',
    ];

    /** @var array<string, string> */
    private const SIZE_CLASSES = [
        'sm' => 'px-3.5 py-1.5 text-xs rounded-full gap-1.5',
        'lg' => 'px-6 py-3.5 text-base font-semibold rounded-full gap-2.5',
        'md' => 'px-5 py-2.5 text-sm font-semibold rounded-full gap-2',
    ];

    /** @var array<string, string> */
    private const ALIGN_CLASSES = [
        'center' => 'justify-center',
        'right' => 'justify-end',
        'stretch' => 'w-full [&>a]:w-full [&>a]:justify-center',
        'left' => 'justify-start',
    ];

    public function type(): string
    {
        return 'button_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $variant = $data->string('variant', 'primary');
        $size = $data->string('size', 'md');
        $align = $data->string('align', 'left');

        return [
            'label' => $data->trans('label'),
            'url' => $data->url('url'),
            'icon' => $data->string('icon', 'arrow-right'),
            'openInNewTab' => $data->bool('open_in_new_tab', false),
            'variantClasses' => self::VARIANT_CLASSES[$variant] ?? self::VARIANT_CLASSES['primary'],
            'sizeClasses' => self::SIZE_CLASSES[$size] ?? self::SIZE_CLASSES['md'],
            'alignClasses' => self::ALIGN_CLASSES[$align] ?? self::ALIGN_CLASSES['left'],
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['label']);
    }
}
