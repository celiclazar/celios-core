<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class FaqBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'faq_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $items = [];
        foreach ($data->array('items') as $item) {
            if (! is_array($item)) {
                continue;
            }
            $items[] = [
                'question' => $data->transFrom($item, 'question'),
                'answer' => $data->transFrom($item, 'answer'),
            ];
        }

        return [
            'sectionTag' => $data->trans('section_tag', __('blocks.faq_title') ?: 'FAQ'),
            'heading' => $data->trans('heading', 'Često Postavljana Pitanja', fallbackKeys: ['title']),
            'subtitle' => $data->trans('subtitle', 'Pronađite brze odgovore na najčešća pitanja o našoj platformi.', fallbackKeys: ['description']),
            'items' => $items,
            'style' => $data->style([
                'width' => 'max-w-4xl',
                'padding_y' => 'py-space-12',
                'rounded' => 'rounded-2xl',
                'text_align' => 'text-center',
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['items']);
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @return array<string, mixed>|null
     */
    public function jsonLd(array $viewData, BlockData $data, RenderContext $context): ?array
    {
        $entities = [];

        foreach ($viewData['items'] ?? [] as $item) {
            $name = trim(strip_tags((string) ($item['question'] ?? '')));
            $text = trim(strip_tags((string) ($item['answer'] ?? '')));

            if ($name === '' || $text === '') {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => $name,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $text,
                ],
            ];
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }
}
