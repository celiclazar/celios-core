<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class InteractiveShowcaseBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'interactive_showcase';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $raw = $data->all();

        $langDataMap = [
            'sr' => [
                'split_tag' => $raw['split_tag']['sr'] ?? 'Blok: Arhitektura & Prostorni Prikaz',
                'split_title' => $raw['split_title']['sr'] ?? 'Precizna estetika za moderne kreativne studije.',
                'split_desc' => $raw['split_desc']['sr'] ?? 'Svi blokovi poseduju direktne opcije konfiguracije kroz Filament panel: izmene margina, tipografskih razmera, relacija sa slikama iz biblioteke i SEO meta oznakama na nivou fragmenta.',
                'bento_1_title' => $raw['bento_1_title']['sr'] ?? 'Interaktivni Digitalni Arhiv',
                'bento_1_desc' => $raw['bento_1_desc']['sr'] ?? 'Strukturirana baza eksponata sa više od 4,000 unosa, asinhronim pretraživanjem i automatskim generisanjem OpenGraph slika.',
            ],
            'en' => [
                'split_tag' => $raw['split_tag']['en'] ?? 'Block: Architecture & Spatial Showcase',
                'split_title' => $raw['split_title']['en'] ?? 'Precise aesthetics tailored for modern creative studios.',
                'split_desc' => $raw['split_desc']['en'] ?? 'All content blocks provide immediate configuration options in Filament: margin tweaks, responsive typographic scaling, direct asset library relations, and fragment-level SEO tags.',
                'bento_1_title' => $raw['bento_1_title']['en'] ?? 'Interactive Digital Archive',
                'bento_1_desc' => $raw['bento_1_desc']['en'] ?? 'Structured exhibit repository boasting over 4,000 entries, asynchronous query filtering, and automated OpenGraph image generation.',
            ],
        ];

        return [
            'locale' => $context->locale,
            'sectionTag' => $data->trans('section_tag', 'Fleksibilni Graditelj Stranica'),
            'sectionTitle' => $data->trans('section_title', 'Modularni Blokovi u Akciji'),
            'sectionDesc' => $data->trans('section_desc', 'Odaberite stil prikaza i testirajte ponašanje sekcija na radnoj površini sa dinamičkom dvojezičnom proverom.'),
            'splitTag' => $data->trans('split_tag', 'Block: Architecture & Space Showcase'),
            'splitTitle' => $data->trans('split_title', 'Precizna estetika za moderne kreativne studije.'),
            'splitDesc' => $data->trans('split_desc', 'Svi blokovi poseduju direktne opcije konfiguracije kroz Filament panel: izmene margina, tipografskih razmera, relacija sa slikama iz biblioteke i SEO meta oznakama na nivou fragmenta.'),
            'splitBtnText' => $data->trans('split_btn_text', 'Pogledaj Arhivu Radova'),
            'splitProjectTitle' => $data->trans('split_project_title', 'Atelje Beograd • Monolit 24'),
            'splitImg' => $data->string('split_image_url'),
            'bento1Title' => $data->trans('bento_1_title'),
            'bento1Desc' => $data->trans('bento_1_desc'),
            'bento1Img' => $data->string('bento_1_image_url'),
            'case1Title' => $data->trans('case_1_title'),
            'case1Desc' => $data->trans('case_1_desc'),
            'case1Img' => $data->string('case_1_image_url'),
            'case2Title' => $data->trans('case_2_title'),
            'case2Desc' => $data->trans('case_2_desc'),
            'case2Img' => $data->string('case_2_image_url'),
            'langDataMap' => $langDataMap,
        ];
    }
}
