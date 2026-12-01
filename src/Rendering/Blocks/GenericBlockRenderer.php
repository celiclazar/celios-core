<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

/**
 * Fallback renderer for custom host-application or theme blocks that provide
 * a Blade template (`components.blocks.{type}`) without a dedicated PHP renderer class.
 */
class GenericBlockRenderer extends AbstractBlockRenderer
{
    public function __construct(
        private readonly string $blockType,
    ) {}

    public function type(): string
    {
        return $this->blockType;
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        return [
            'data' => $data->all(),
            'block' => $data,
            'locale' => $context->locale,
            'inSection' => $context->inSection,
        ];
    }

    /**
     * Unknown custom blocks might contain CSRF tokens, session reads, or dynamic queries,
     * so default to uncached unless the developer registers an explicit BlockRenderer.
     */
    public function isCacheable(BlockData $data, RenderContext $context): bool
    {
        return false;
    }
}
