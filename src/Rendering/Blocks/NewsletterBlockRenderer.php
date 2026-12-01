<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Illuminate\Support\Str;

class NewsletterBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'newsletter';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'locale' => $context->locale,
            'title' => $data->trans('title', __('newsletter.block_default_title')),
            'description' => $data->trans('description', __('newsletter.block_default_description'), fallbackKeys: ['subtitle']),
            'buttonText' => $data->trans('button_text', __('newsletter.block_default_button')),
            'disclaimer' => $data->trans('disclaimer', __('newsletter.block_default_disclaimer')),
            'actionUrl' => route('newsletter.subscribe.localized', ['locale' => $context->locale]),
            'fieldId' => 'newsletter-email-'.Str::random(6),
            'hpTime' => time(),
        ];
    }

    /**
     * Contains @csrf token, session flash status, and honeypot timestamp — never cache.
     */
    public function isCacheable(BlockData $data, RenderContext $context): bool
    {
        return false;
    }
}
