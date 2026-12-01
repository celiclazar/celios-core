<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class CtaSandboxBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'cta_sandbox';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'pill' => $data->trans('status_pill'),
            'heading' => $data->trans('heading'),
            'desc' => $data->trans('description'),
            'btnText' => $data->trans('button_text', __('actions.open') ?: 'Open Admin'),
            'note1' => $data->trans('footer_note_1'),
            'note2' => $data->trans('footer_note_2'),
            'adminUrl' => $data->url('admin_url', fallback: url('/admin'), allowMailtoTel: false),
        ];
    }
}
