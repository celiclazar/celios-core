<?php

namespace Celios\Core\Rendering\Support;

readonly class BlockStyle
{
    public function __construct(
        public string $width,
        public string $minHeight,
        public string $paddingY,
        public string $rounded,
        public string $align,
        public string $cardStyle,
        public bool $isFlat,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, string>  $defaults
     */
    public static function fromArray(array $raw, array $defaults = []): self
    {
        $rawMinHeight = $raw['min_height'] ?? $defaults['min_height'] ?? 'auto';
        $minHeight = $rawMinHeight === 'auto' ? '' : (string) $rawMinHeight;

        $cardMode = (string) ($raw['card_style'] ?? $defaults['card_style'] ?? 'card');
        $isFlat = $cardMode === 'flat';

        $cardClass = $isFlat
            ? ($defaults['flat_classes'] ?? 'bg-transparent border-0 shadow-none')
            : ($defaults['card_classes'] ?? 'bg-surface-container-lowest border border-surface-container-high/60 shadow-sm');

        return new self(
            width: (string) ($raw['width'] ?? $defaults['width'] ?? 'max-w-7xl'),
            minHeight: $minHeight,
            paddingY: (string) ($raw['padding_y'] ?? $defaults['padding_y'] ?? 'py-space-12'),
            rounded: (string) ($raw['rounded'] ?? $defaults['rounded'] ?? 'rounded-3xl'),
            align: (string) ($raw['text_align'] ?? $defaults['text_align'] ?? 'text-center'),
            cardStyle: $cardClass,
            isFlat: $isFlat,
        );
    }

    public function flexAlignClasses(): string
    {
        return match ($this->align) {
            'text-left' => 'items-start text-left',
            'text-right' => 'items-end text-right',
            default => 'items-center text-center',
        };
    }
}
