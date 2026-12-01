<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class FeaturesCardsBlockRenderer extends AbstractBlockRenderer
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private const DEFAULT_CARDS = [
        [
            'icon' => 'translate',
            'title' => ['sr' => 'Multi-Language iz kutije', 'en' => 'Multi-Language Out of the Box'],
            'description' => [
                'sr' => 'Sinhronizovano upravljanje SR/EN tekstovima bez sporih eksternih pluginova. Podrška za fallback prevode, nezavisne slug-ove po jeziku i automatske hreflang tagove za pretraživače.',
                'en' => 'Synchronized multilingual SR/EN management without bulky plugins. Native fallback translations, language-specific slugs, and automated hreflang meta tags for search engines.',
            ],
            'checklist' => [
                'sr' => "Latinica i ćirilica podržani\nNema SQL dupliranja strukture",
                'en' => "Latin and Cyrillic supported\nNo SQL duplicate schemas",
            ],
        ],
        [
            'icon' => 'speed',
            'title' => ['sr' => 'Filament v3 Reaktivnost', 'en' => 'Filament v3 Reactivity'],
            'description' => [
                'sr' => 'Korišćenje najnaprednijeg admin ekosistema za PHP. Modularni resursi, brze tabele sa serverskim sortiranjem i filtriranjem, prilagođeni grafikoni i uloge u samo par linija koda.',
                'en' => 'Leveraging the premier PHP administrative framework. Modular resources, high-velocity tables with server-side sorting, interactive charts, and granular roles in minimal code.',
            ],
            'checklist' => [
                'sr' => "Livewire 3 reaktivnost\nAutomatski CSRF i Shield RBAC",
                'en' => "Livewire 3 reactivity\nAutomated CSRF & Shield RBAC",
            ],
        ],
        [
            'icon' => 'widgets',
            'title' => ['sr' => 'Fleksibilni Layout Builder', 'en' => 'Flexible Layout Builder'],
            'description' => [
                'sr' => 'Slaganje sekcija bez nereda u kodu i bez ograničenja. Svaki blok je izolovani Blade template koji dizajneri mogu stilizovati Tailwind klasama direktno u repozitorijumu.',
                'en' => 'Compose rich page layouts without messy code or restrictions. Each block is an isolated Blade template easily styled with Tailwind classes in your project repo.',
            ],
            'checklist' => [
                'sr' => "Drag-and-drop sortiranje\nVerzionisanje i istorijat izmena",
                'en' => "Drag-and-drop sorting\nRevisions and change history",
            ],
        ],
    ];

    public function type(): string
    {
        return 'features_cards';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $rawCards = $data->has('cards') ? $data->array('cards') : self::DEFAULT_CARDS;
        $cards = [];

        foreach ($rawCards as $card) {
            if (! is_array($card)) {
                continue;
            }

            $cards[] = [
                'icon' => (string) ($card['icon'] ?? 'widgets'),
                'title' => $data->transFrom($card, 'title'),
                'description' => $data->transFrom($card, 'description'),
                'checklist' => $data->linesFrom($card, 'checklist'),
            ];
        }

        return [
            'sectionTag' => $data->trans('section_tag', 'Arhitektura & Mogućnosti'),
            'sectionTitle' => $data->trans('section_title', 'Zašto programeri i dizajneri biraju Celios'),
            'sectionDesc' => $data->trans(
                'section_desc',
                'Bez komplikovanih eksternih servisa ili glomaznih dodataka. Sve je napisano u modernom Laravelu prateći najviše inženjerske i vizuelne standarde.'
            ),
            'cards' => $cards,
            'style' => $data->style([
                'width' => 'max-w-7xl',
                'padding_y' => 'py-space-12',
                'rounded' => 'rounded-3xl',
                'text_align' => 'text-center',
                'card_style' => 'card',
                'flat_classes' => 'bg-transparent border-0 shadow-none',
                'card_classes' => 'bg-surface-container-lowest border border-surface-container-high/60 shadow-sm hover:shadow-md',
            ]),
        ];
    }
}
