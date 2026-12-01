<?php

namespace Celios\Core\Rendering\Contracts;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

interface BlockRendererInterface
{
    /**
     * Unique block type key matching the Page Builder JSON `type`.
     */
    public function type(): string;

    /**
     * Blade view name used to render this block.
     */
    public function view(): string;

    /**
     * Transform raw block JSON data into clean, view-ready variables.
     *
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array;

    /**
     * Determine whether the prepared block has anything to render.
     *
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool;

    /**
     * Frontend asset keys required when this block is rendered (e.g. 'swiper', 'glightbox').
     *
     * @return array<int, string>
     */
    public function requiredAssets(BlockData $data): array;

    /**
     * Optional Schema.org JSON-LD payload generated from prepared view data.
     *
     * @param  array<string, mixed>  $viewData
     * @return array<string, mixed>|null
     */
    public function jsonLd(array $viewData, BlockData $data, RenderContext $context): ?array;

    /**
     * Register model IDs (media, sections, forms) for batch prefetching before rendering.
     */
    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void;

    /**
     * Whether this block's rendered HTML can safely be stored in fragment/page cache.
     * Blocks containing CSRF tokens, session flashes, or per-user dynamic state must return false.
     */
    public function isCacheable(BlockData $data, RenderContext $context): bool;

    /**
     * Cache TTL in seconds for this block.
     */
    public function cacheTtl(): int;

    /**
     * Optional cache key scope differentiator (e.g. 'guest', 'in_section').
     */
    public function cacheScope(BlockData $data, RenderContext $context): string;

    /**
     * Cache version domains that should invalidate this block when updated.
     *
     * @return array<int, string>
     */
    public function cacheDependencies(): array;
}
