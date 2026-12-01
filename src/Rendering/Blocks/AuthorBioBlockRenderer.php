<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class AuthorBioBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'author_bio';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $authorEmail = $data->string('author_email');

        return [
            'locale' => $context->locale,
            'photoUrl' => $data->url('photo_url', fallback: '', allowMailtoTel: false),
            'authorName' => $data->string('author_name'),
            'authorRole' => $data->string('author_role'),
            'authorLocation' => $data->string('author_location'),
            'authorEmail' => $authorEmail,
            'github' => $data->url('github_url', fallback: '#', allowMailtoTel: false),
            'linkedin' => $data->url('linkedin_url', fallback: '#', allowMailtoTel: false),
            'twitter' => $data->url('twitter_url', fallback: '#', allowMailtoTel: false),
            'mailtoHref' => filled($authorEmail) ? safe_url('mailto:'.trim($authorEmail)) : '#',
            'sectionTag' => $data->trans('section_tag'),
            'sectionHeading' => $data->trans('section_heading'),
            'story1' => $data->trans('story_paragraph_1'),
            'story2' => $data->trans('story_paragraph_2'),
            'stack' => $data->lines('tech_stack', ','),
            'stackLabel' => $context->locale === 'sr' ? 'Primarni Tehnološki Stack' : 'Primary Technology Stack',
            'style' => $data->style([
                'width' => 'max-w-6xl',
                'padding_y' => 'py-space-12',
                'rounded' => 'rounded-3xl',
                'card_style' => 'card',
                'flat_classes' => 'bg-transparent border-0 shadow-none',
                'card_classes' => 'bg-surface-container-lowest border border-surface-container-high/70 shadow-sm',
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @return array<string, mixed>|null
     */
    public function jsonLd(array $viewData, BlockData $data, RenderContext $context): ?array
    {
        $authorName = (string) ($viewData['authorName'] ?? '');
        if ($authorName === '') {
            return null;
        }

        $sameAs = array_values(array_filter([
            ($viewData['github'] ?? '#') !== '#' ? $viewData['github'] : null,
            ($viewData['linkedin'] ?? '#') !== '#' ? $viewData['linkedin'] : null,
            ($viewData['twitter'] ?? '#') !== '#' ? $viewData['twitter'] : null,
        ]));

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $authorName,
            'jobTitle' => (string) ($viewData['authorRole'] ?? ''),
            'image' => (string) ($viewData['photoUrl'] ?? ''),
        ];

        if (! empty($viewData['authorEmail'])) {
            $schema['email'] = $viewData['authorEmail'];
        }

        if (! empty($viewData['authorLocation'])) {
            $schema['workLocation'] = [
                '@type' => 'Place',
                'name' => $viewData['authorLocation'],
            ];
        }

        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }
}
