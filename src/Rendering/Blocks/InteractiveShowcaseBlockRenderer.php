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
        $locale = $context->locale;
        $rawTabs = $data->array('tabs');
        $tabs = [];

        foreach ($rawTabs as $index => $tab) {
            if (! is_array($tab)) {
                continue;
            }

            $rows = [];
            if (is_array($tab['rows'] ?? null)) {
                foreach ($tab['rows'] as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $rows[] = [
                        'label' => $data->transFrom($row, 'label'),
                        'meta' => $data->transFrom($row, 'meta'),
                    ];
                }
            }

            $span = (int) ($tab['span'] ?? ($index < 2 ? 3 : 2));
            if (! in_array($span, [2, 3, 6], true)) {
                $span = 3;
            }

            $previewType = (string) ($tab['preview_type'] ?? ($rows === [] ? 'document' : 'rows'));

            $tabs[] = [
                'title' => $data->transFrom($tab, 'title'),
                'text' => $data->transFrom($tab, 'text'),
                'head' => $data->transFrom($tab, 'preview_heading'),
                'span' => $span,
                'previewType' => $previewType,
                'rows' => $rows,
            ];
        }

        if ($tabs === []) {
            $tabs = $this->defaultTabs($locale);
        }

        $defaultTitle = $locale === 'sr'
            ? 'Sve što ti treba da vodiš sajt iz dana u dan.'
            : ($locale === 'it'
                ? 'Tutto ciò che serve per gestire il sito ogni giorno.'
                : 'Everything you need to run your site day to day.');

        return [
            'locale' => $locale,
            'sectionTag' => $data->trans('section_tag'),
            'sectionTitle' => $data->trans('section_title', $defaultTitle),
            'sectionDesc' => $data->trans('section_desc'),
            'tabs' => $tabs,
        ];
    }

    /**
     * @return array<int, array{title: string, text: string, head: string, span: int, previewType: string, rows: array<int, array{label: string, meta: string}>}>
     */
    protected function defaultTabs(string $locale): array
    {
        $isSr = $locale === 'sr';
        $isIt = $locale === 'it';

        return [
            [
                'title' => $isSr ? 'Uređuj stranice kao dokument' : ($isIt ? 'Modifica le pagine come un documento' : 'Edit pages like a document'),
                'text' => $isSr
                    ? 'Klikni, kucaj i prevuci sekcije na svoje mesto. Ono što vidiš je ono što vide tvoji posetioci.'
                    : ($isIt ? 'Clicca, scrivi e trascina le sezioni al loro posto. Ciò che vedi è ciò che vedranno i tuoi visitatori.' : 'Click, type and drag sections into place. What you see is what your visitors will see.'),
                'head' => $isSr ? 'Prolećna kolekcija je stigla' : ($isIt ? 'La collezione primavera è arrivata' : 'Spring collection is here'),
                'span' => 3,
                'previewType' => 'document',
                'rows' => [],
            ],
            [
                'title' => $isSr ? 'Svaki jezik, jedan pored drugog' : ($isIt ? 'Ogni lingua, fianco a fianco' : 'Every language, side by side'),
                'text' => $isSr
                    ? 'Svaka stranica stoji odmah pored svojih prevoda, pa uvek vidiš šta nedostaje.'
                    : ($isIt ? 'Ogni pagina sta accanto alle sue traduzioni, così vedi sempre cosa manca.' : 'Each page sits next to its translations, so you always see what is missing.'),
                'head' => '',
                'span' => 3,
                'previewType' => 'rows',
                'rows' => [
                    ['label' => 'English', 'meta' => $isSr ? 'Kompletirano' : ($isIt ? 'Completo' : 'Complete')],
                    ['label' => 'Srpski', 'meta' => $isSr ? 'Kompletirano' : ($isIt ? 'Completo' : 'Complete')],
                    ['label' => 'Deutsch', 'meta' => $isSr ? 'Još 8 stranica' : ($isIt ? '8 pagine rimaste' : '8 pages left')],
                ],
            ],
            [
                'title' => $isSr ? 'Objavljuj po svom rasporedu' : ($isIt ? 'Pubblica secondo i tuoi tempi' : 'Publish on your schedule'),
                'text' => $isSr
                    ? 'Čuvaj nacrte privatnim ili zakaži da stranica krene uživo u petak ujutru.'
                    : ($isIt ? 'Tieni le bozze private o programma la pubblicazione per venerdì mattina.' : 'Keep drafts private or set a page to go live on Friday morning.'),
                'head' => '',
                'span' => 2,
                'previewType' => 'rows',
                'rows' => [
                    ['label' => $isSr ? 'Početna' : 'Home', 'meta' => $isSr ? 'Objavljeno' : ($isIt ? 'Online' : 'Live')],
                    ['label' => $isSr ? 'O nama' : ($isIt ? 'Chi siamo' : 'About'), 'meta' => $isSr ? 'Nacrt' : ($isIt ? 'Bozza' : 'Draft')],
                ],
            ],
            [
                'title' => $isSr ? 'Slike koje se učitavaju brzo' : ($isIt ? 'Immagini che si caricano velocemente' : 'Images that load fast'),
                'text' => $isSr
                    ? 'Otpremi jednom. Celios prilagođava veličinu za svaki ekran.'
                    : ($isIt ? 'Carica una volta. Celios ridimensiona tutto per ogni schermo.' : 'Upload once. Celios resizes everything for every screen.'),
                'head' => '',
                'span' => 2,
                'previewType' => 'rows',
                'rows' => [
                    ['label' => 'studio-front.jpg', 'meta' => '2.4 MB → 380 KB'],
                ],
            ],
            [
                'title' => $isSr ? 'Pravi pristup za svakoga' : ($isIt ? 'Il giusto accesso per tutti' : 'The right access for everyone'),
                'text' => $isSr
                    ? 'Pisci, urednici i menadžeri vide tačno ono što im je potrebno.'
                    : ($isIt ? 'Scrittori, editor e manager vedono esattamente ciò che serve.' : 'Writers, editors and managers each see what they need.'),
                'head' => '',
                'span' => 2,
                'previewType' => 'rows',
                'rows' => [
                    ['label' => $isSr ? 'Ana · Urednik' : 'Ana · Editor', 'meta' => $isSr ? 'Može da objavljuje' : ($isIt ? 'Può pubblicare' : 'Can publish')],
                    ['label' => $isSr ? 'Marko · Pisac' : ($isIt ? 'Marko · Autore' : 'Marko · Writer'), 'meta' => $isSr ? 'Samo nacrti' : ($isIt ? 'Solo bozze' : 'Drafts only')],
                ],
            ],
        ];
    }
}
