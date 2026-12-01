<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\Contracts\BlockRendererInterface;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

abstract class AbstractBlockRenderer implements BlockRendererInterface
{
    public function view(): string
    {
        return 'components.blocks.'.$this->type();
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return true;
    }

    /**
     * @return array<int, string>
     */
    public function requiredAssets(BlockData $data): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @return array<string, mixed>|null
     */
    public function jsonLd(array $viewData, BlockData $data, RenderContext $context): ?array
    {
        return null;
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void {}

    public function isCacheable(BlockData $data, RenderContext $context): bool
    {
        return true;
    }

    public function cacheTtl(): int
    {
        return (int) config('celios.content_cache.block_ttl', 3600);
    }

    public function cacheScope(BlockData $data, RenderContext $context): string
    {
        return $context->inSection ? 'section' : 'root';
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return ['pages'];
    }

    /**
     * Encode a Schema.org JSON-LD array safely for embedding in a <script type="application/ld+json"> tag.
     *
     * @param  array<string, mixed>|null  $schema
     */
    public static function encodeJsonLd(?array $schema): ?string
    {
        if ($schema === null || $schema === []) {
            return null;
        }

        $encoded = json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT
        );

        return is_string($encoded) ? $encoded : null;
    }
}
