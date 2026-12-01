<?php

namespace Celios\Core\Rendering\Support;

readonly class SectionStyle
{
    /**
     * @var array<string, string>
     */
    private const GRID_MAP = [
        '2_cols' => 'grid grid-cols-1 md:grid-cols-2',
        '3_cols' => 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        '4_cols' => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        '1_2_cols' => 'grid grid-cols-1 md:grid-cols-3',
        '2_1_cols' => 'grid grid-cols-1 md:grid-cols-3',
        '1_col' => 'grid grid-cols-1',
    ];

    /**
     * @var array<string, string>
     */
    private const BACKGROUND_MAP = [
        'surface_low' => 'bg-surface-container-low/70 border-y border-surface-container-high/40',
        'surface_lowest' => 'bg-surface-container-lowest shadow-sm border-y border-surface-container-high/30',
        'primary_tint' => 'bg-primary/[0.04] border-y border-primary/10',
        'dark' => 'bg-slate-900 text-white',
        'brand' => 'bg-primary text-on-primary',
        'default' => '',
    ];

    /**
     * @var array<string, string>
     */
    private const PADDING_MAP = [
        'none' => 'py-0',
        'sm' => 'py-6 sm:py-8',
        'md' => 'py-10 sm:py-16',
        'lg' => 'py-16 sm:py-24',
        'xl' => 'py-20 sm:py-32',
    ];

    /**
     * @var array<string, string>
     */
    private const MAX_WIDTH_MAP = [
        'narrow' => 'max-w-4xl',
        'full' => 'w-full max-w-none',
        'default' => 'max-w-7xl',
    ];

    /**
     * @var array<string, string>
     */
    private const GAP_MAP = [
        'none' => 'gap-0',
        'sm' => 'gap-4 sm:gap-6',
        'md' => 'gap-6 sm:gap-8',
        'lg' => 'gap-8 sm:gap-12',
    ];

    /**
     * @var array<string, string>
     */
    private const ALIGN_MAP = [
        'top' => 'items-start',
        'center' => 'items-center',
        'bottom' => 'items-end',
        'stretch' => 'items-stretch',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const COLUMN_SPAN_MAP = [
        '1_2_cols' => [
            0 => 'md:col-span-1 w-full',
            1 => 'md:col-span-2 w-full',
        ],
        '2_1_cols' => [
            0 => 'md:col-span-2 w-full',
            1 => 'md:col-span-1 w-full',
        ],
    ];

    public function __construct(
        public string $layout,
        public string $backgroundClasses,
        public string $paddingClasses,
        public string $maxWidthClasses,
        public string $gapClasses,
        public string $itemsAlignClasses,
        public string $gridClasses,
    ) {}

    /**
     * @param  array<string, mixed>  $style
     */
    public static function resolve(string $layout = '1_col', array $style = []): self
    {
        return new self(
            layout: $layout,
            backgroundClasses: self::backgroundClassesFor((string) ($style['background'] ?? 'default')),
            paddingClasses: self::paddingClassesFor((string) ($style['padding_y'] ?? 'md')),
            maxWidthClasses: self::maxWidthClassesFor((string) ($style['max_width'] ?? 'default')),
            gapClasses: self::gapClassesFor((string) ($style['gap'] ?? 'md')),
            itemsAlignClasses: self::itemsAlignClassesFor((string) ($style['items_align'] ?? 'top')),
            gridClasses: self::gridClassesFor($layout),
        );
    }

    public static function gridClassesFor(string $layout): string
    {
        return self::GRID_MAP[$layout] ?? self::GRID_MAP['1_col'];
    }

    public static function backgroundClassesFor(string $background): string
    {
        return self::BACKGROUND_MAP[$background] ?? '';
    }

    public static function paddingClassesFor(string $padding): string
    {
        return self::PADDING_MAP[$padding] ?? self::PADDING_MAP['md'];
    }

    public static function maxWidthClassesFor(string $width): string
    {
        return self::MAX_WIDTH_MAP[$width] ?? self::MAX_WIDTH_MAP['default'];
    }

    public static function gapClassesFor(string $gap): string
    {
        return self::GAP_MAP[$gap] ?? self::GAP_MAP['md'];
    }

    public static function itemsAlignClassesFor(string $align): string
    {
        return self::ALIGN_MAP[$align] ?? self::ALIGN_MAP['top'];
    }

    public static function columnSpanClassFor(string $layout, int $colIndex): string
    {
        return self::COLUMN_SPAN_MAP[$layout][$colIndex]
            ?? (isset(self::COLUMN_SPAN_MAP[$layout]) ? self::COLUMN_SPAN_MAP[$layout][1] : 'w-full');
    }

    public function columnSpanClass(int $colIndex): string
    {
        return self::columnSpanClassFor($this->layout, $colIndex);
    }
}
