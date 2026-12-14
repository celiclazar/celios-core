<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class HeroShowcaseBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'hero_showcase';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $locale = $context->locale;
        $rawSlides = $data->array('slides');
        $slides = [];

        foreach ($rawSlides as $slide) {
            if (! is_array($slide)) {
                continue;
            }

            $slides[] = [
                'eyebrow' => $data->transFrom($slide, 'eyebrow'),
                'title' => $data->transFrom($slide, 'title'),
                'description' => $data->transFrom($slide, 'description'),
                'previewType' => (string) ($slide['preview_type'] ?? 'editor'),
                'imageUrl' => safe_url((string) ($slide['image_url'] ?? ''), allowMailtoTel: false, fallback: ''),
                'previewHeadline' => $data->transFrom($slide, 'preview_headline'),
                'previewHint' => $data->transFrom($slide, 'preview_hint'),
                'previewRows' => $this->normalizePreviewRows($slide['preview_rows'] ?? [], $data),
                'previewAction' => $data->transFrom($slide, 'preview_action'),
            ];
        }

        if ($slides === []) {
            $slides = $this->defaultSlides($locale);
        }

        return [
            'locale' => $locale,
            'badgeText' => $data->trans('badge_text'),
            'badgeVersion' => $data->trans('badge_version'),
            'badgeBuild' => $data->trans('badge_build'),
            'heading' => $data->trans('heading'),
            'highlighted' => $data->trans('highlighted_text'),
            'subtitle' => $data->trans('subtitle'),
            'primaryText' => $data->trans('button_primary_text'),
            'primaryUrl' => $data->url('button_primary_url', fallback: '#demo'),
            'secondaryText' => $data->trans('button_secondary_text'),
            'secondaryUrl' => $data->url('button_secondary_url', fallback: '#features'),
            'tertiaryText' => $data->trans('button_tertiary_text'),
            'tertiaryUrl' => $data->url('button_tertiary_url'),
            'metrics' => $data->array('metrics'),
            'slides' => $slides,
        ];
    }

    /**
     * @return array<int, array{label: string, value: string, highlight: bool, muted: bool}>
     */
    protected function normalizePreviewRows(mixed $rawRows, BlockData $data): array
    {
        if (! is_array($rawRows)) {
            return [];
        }

        $rows = [];
        foreach ($rawRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'label' => $data->transFrom($row, 'label'),
                'value' => $data->transFrom($row, 'value'),
                'highlight' => (bool) ($row['highlight'] ?? false),
                'muted' => (bool) ($row['muted'] ?? false),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function defaultSlides(string $locale): array
    {
        $isSr = $locale === 'sr';
        $isIt = $locale === 'it';

        return [
            [
                'eyebrow' => $isSr ? 'Piši' : ($isIt ? 'Scrivi' : 'Write'),
                'title' => $isSr
                    ? 'Uređuj stranice kao običan dokument.'
                    : ($isIt ? 'Modifica le pagine come un documento.' : 'Edit your pages like a document.'),
                'description' => $isSr
                    ? 'Klikni, kucaj, prevuci sekciju na svoje mesto. Ono što vidiš dok uređuješ je ono što vide tvoji posetioci.'
                    : ($isIt ? 'Clicca, scrivi, trascina una sezione al suo posto. Ciò che vedi mentre modifichi è ciò che vedranno i tuoi visitatori.' : 'Click, type, drag a section into place. What you see while editing is what your visitors will see.'),
                'previewType' => 'editor',
                'imageUrl' => '',
                'previewHeadline' => $isSr ? 'Prolećna kolekcija je stigla' : ($isIt ? 'La collezione primavera è arrivata' : 'Spring collection is here'),
                'previewHint' => $isSr ? 'Prevuci sliku ovde' : ($isIt ? 'Trascina qui un’immagine' : 'Drop an image here'),
                'previewRows' => [],
                'previewAction' => '',
            ],
            [
                'eyebrow' => $isSr ? 'Prevedi' : ($isIt ? 'Traduci' : 'Translate'),
                'title' => $isSr
                    ? 'Govori jezikom svojih kupaca.'
                    : ($isIt ? 'Parla la lingua dei tuoi clienti.' : "Speak your customers' language."),
                'description' => $isSr
                    ? 'Svaka stranica stoji odmah pored svojih prevoda. Na prvi pogled vidiš šta nedostaje i završavaš za par minuta.'
                    : ($isIt ? 'Ogni pagina sta accanto alle sue traduzioni. Vedi subito cosa manca e completalo in pochi minuti.' : 'Every page sits next to its translations. See what is missing at a glance and finish it in minutes.'),
                'previewType' => 'translate',
                'imageUrl' => '',
                'previewHeadline' => '',
                'previewHint' => '',
                'previewRows' => [
                    ['label' => 'EN', 'value' => 'Welcome to our studio', 'highlight' => false, 'muted' => false],
                    ['label' => 'SR', 'value' => 'Dobrodošli u naš studio', 'highlight' => false, 'muted' => false],
                    ['label' => 'DE', 'value' => 'Willkommen in unserem Studio', 'highlight' => false, 'muted' => false],
                    ['label' => 'FR', 'value' => $isSr ? 'Još nije prevedeno' : ($isIt ? 'Non ancora tradotto' : 'Not translated yet'), 'highlight' => false, 'muted' => true],
                ],
                'previewAction' => '',
            ],
            [
                'eyebrow' => $isSr ? 'Objavi' : ($isIt ? 'Pubblica' : 'Publish'),
                'title' => $isSr
                    ? 'Objavi kada budeš spreman.'
                    : ($isIt ? 'Vai online quando sei pronto.' : 'Go live when you are ready.'),
                'description' => $isSr
                    ? 'Čuvaj nacrte privatnim, zamoli kolegu za pregled ili zakaži objavu stranice za petak ujutru.'
                    : ($isIt ? 'Tieni le bozze private, chiedi una revisione o programma la pubblicazione per venerdì mattina.' : 'Keep drafts private, ask a colleague to review, or schedule a page for Friday morning.'),
                'previewType' => 'publish',
                'imageUrl' => '',
                'previewHeadline' => '',
                'previewHint' => '',
                'previewRows' => [
                    ['label' => $isSr ? 'Početna' : ($isIt ? 'Home' : 'Home'), 'value' => $isSr ? 'Objavljeno' : ($isIt ? 'Online' : 'Live'), 'highlight' => true, 'muted' => false],
                    ['label' => $isSr ? 'Prolećna kolekcija' : ($isIt ? 'Collezione primavera' : 'Spring collection'), 'value' => $isSr ? 'Zakazano, petak 9:00' : ($isIt ? 'Programmata, venerdì 9:00' : 'Scheduled, Friday 9:00'), 'highlight' => false, 'muted' => true],
                    ['label' => $isSr ? 'O nama' : ($isIt ? 'Chi siamo' : 'About us'), 'value' => $isSr ? 'Nacrt' : ($isIt ? 'Bozza' : 'Draft'), 'highlight' => false, 'muted' => true],
                ],
                'previewAction' => $isSr ? 'Objavi sada' : ($isIt ? 'Pubblica ora' : 'Publish now'),
            ],
        ];
    }
}
