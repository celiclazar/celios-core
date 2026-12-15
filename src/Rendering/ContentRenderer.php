<?php

namespace Celios\Core\Rendering;

use Celios\Core\Models\Page;
use Celios\Core\Rendering\Blocks\AbstractBlockRenderer;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;
use Celios\Core\Rendering\Support\PrefetchStore;
use Celios\Core\Rendering\Support\RenderCollector;
use Celios\Core\Services\ModuleManager;
use Illuminate\Contracts\View\Factory as ViewFactory;

class ContentRenderer
{
    public function __construct(
        private readonly BlockRendererRegistry $registry,
        private readonly ContentCacheManager $cache,
        private readonly ViewFactory $views,
    ) {}

    /**
     * Render a Page model's resolved block array into a RenderedContent object.
     *
     * @param  array<int, mixed>|null  $blocksOverride  Explicit blocks (e.g. draft or revision content)
     */
    public function renderPage(
        Page $page,
        ?array $blocksOverride = null,
        bool $isPreview = false,
        ?string $locale = null,
    ): RenderedContent {
        $blocks = $blocksOverride ?? (is_array($page->content) ? $page->content : []);

        return $this->renderBlocks(
            blocks: $blocks,
            context: RenderContext::make(
                locale: $locale ?? app()->getLocale(),
                isPreview: $isPreview,
                page: $page,
            ),
        );
    }

    /**
     * Render an array of Page Builder blocks through the OOP rendering & caching pipeline.
     *
     * @param  array<int, mixed>  $blocks
     */
    public function renderBlocks(array $blocks, ?RenderContext $context = null): RenderedContent
    {
        $context ??= RenderContext::make();

        if ($blocks === []) {
            return RenderedContent::empty();
        }

        $isRootRender = ! $context->inSection && $context->depth === 0;
        $canUsePageCache = $isRootRender
            && ! $context->isPreview
            && $this->cache->isEnabled()
            && $this->isGuestRequest();

        $pageCacheKey = $canUsePageCache
            ? $this->cache->pageCacheKey($blocks, $context->locale)
            : null;

        if ($pageCacheKey !== null) {
            $cached = $this->cache->getValidated($pageCacheKey);
            if ($cached !== null) {
                return RenderedContent::fromCachePayload($cached);
            }
        }

        $enabledBlocks = $this->filterEnabledBlocks($blocks);
        if ($enabledBlocks === []) {
            return RenderedContent::empty();
        }

        // Batch-prefetch Media, Section, and Form records across the entire tree (0 N+1)
        if ($isRootRender) {
            $this->prefetchTree($enabledBlocks, $context);
        }

        $fragments = [];
        $allBlocksCacheable = true;
        $dependencies = [ContentCacheManager::DOMAIN_PAGES];

        foreach ($enabledBlocks as $block) {
            $type = (string) $block['type'];
            $rawData = is_array($block['data'] ?? null) ? $block['data'] : [];

            $result = $this->renderSingleBlock($type, $rawData, $context);

            if ($result['html'] !== '') {
                $fragments[] = $result['html'];
            }

            if (! $result['cacheable']) {
                $allBlocksCacheable = false;
            }

            foreach ($result['dependencies'] as $dep) {
                $dependencies[] = $dep;
            }
        }

        $rendered = new RenderedContent(
            html: implode("\n", $fragments),
            assets: $context->collector->assets(),
            jsonLd: $context->collector->jsonLd(),
            blocksCount: $context->collector->renderedBlocks(),
            fromCache: false,
        );

        if ($pageCacheKey !== null && $allBlocksCacheable) {
            $this->cache->putValidated(
                key: $pageCacheKey,
                payload: $rendered->toCachePayload(),
                dependencies: array_values(array_unique($dependencies)),
                ttl: $this->cache->pageTtl(),
            );
        }

        return $rendered;
    }

    /**
     * Render a nested block list (e.g. inside a section column) while bubbling assets,
     * JSON-LD, cacheability, and dependency domains up to the parent render.
     *
     * @param  array<int, mixed>  $blocks
     * @return array{html: string, cacheable: bool, dependencies: array<int, string>}
     */
    public function renderNestedBlocks(array $blocks, RenderContext $context): array
    {
        $enabledBlocks = $this->filterEnabledBlocks($blocks);
        if ($enabledBlocks === []) {
            return ['html' => '', 'cacheable' => true, 'dependencies' => []];
        }

        $fragments = [];
        $allCacheable = true;
        $dependencies = [];

        foreach ($enabledBlocks as $block) {
            $type = (string) $block['type'];
            $rawData = is_array($block['data'] ?? null) ? $block['data'] : [];

            $result = $this->renderSingleBlock($type, $rawData, $context);

            if ($result['html'] !== '') {
                $fragments[] = $result['html'];
            }

            if (! $result['cacheable']) {
                $allCacheable = false;
            }

            foreach ($result['dependencies'] as $dep) {
                $dependencies[] = $dep;
            }
        }

        return [
            'html' => implode("\n", $fragments),
            'cacheable' => $allCacheable,
            'dependencies' => array_values(array_unique($dependencies)),
        ];
    }

    /**
     * Render one block with per-block fragment caching when safe.
     *
     * @param  array<string, mixed>  $rawData
     * @return array{html: string, cacheable: bool, dependencies: array<int, string>}
     */
    protected function renderSingleBlock(string $type, array $rawData, RenderContext $context): array
    {
        $renderer = $this->registry->for($type);
        $viewName = $renderer->view();

        if (! $this->views->exists($viewName)) {
            return [
                'html' => '',
                'cacheable' => true,
                'dependencies' => [],
            ];
        }

        $blockData = BlockData::make($rawData, $context->locale, $context->prefetch);
        $isBlockCacheable = ! $context->isPreview && $renderer->isCacheable($blockData, $context);
        $dependencies = $renderer->cacheDependencies();

        // Level-B: Per-block fragment cache (skips DB queries & Blade rendering even on pages with dynamic forms)
        $fragmentKey = ($isBlockCacheable && $this->cache->isEnabled())
            ? $this->cache->blockCacheKey($type, $rawData, $context->locale, $renderer->cacheScope($blockData, $context))
            : null;

        if ($fragmentKey !== null) {
            $cached = $this->cache->getValidated($fragmentKey);
            if ($cached !== null) {
                $context->collector->addAssets($cached['assets'] ?? []);
                foreach ($cached['json_ld'] ?? [] as $schema) {
                    if (is_array($schema)) {
                        $context->collector->addJsonLd($schema);
                    }
                }
                $context->collector->incrementBlocks((int) ($cached['blocks_count'] ?? 1));

                return [
                    'html' => (string) ($cached['html'] ?? ''),
                    'cacheable' => true,
                    'dependencies' => is_array($cached['dependencies'] ?? null) ? $cached['dependencies'] : $dependencies,
                ];
            }
        }

        // Render block using a local collector so fragment cache records exact nested assets/jsonLd
        $localCollector = new RenderCollector;
        $localContext = new RenderContext(
            locale: $context->locale,
            isPreview: $context->isPreview,
            inSection: $context->inSection,
            depth: $context->depth,
            visitedSections: $context->visitedSections,
            page: $context->page,
            prefetch: $context->prefetch,
            collector: $localCollector,
        );

        $viewData = $renderer->prepare($blockData, $localContext);

        // Nested container renderers (custom_section, section_reference) can propagate child cacheability & dependencies
        if (array_key_exists('_nested_cacheable', $viewData)) {
            $isBlockCacheable = $isBlockCacheable && (bool) $viewData['_nested_cacheable'];
        }
        if (is_array($viewData['_nested_dependencies'] ?? null)) {
            $dependencies = array_values(array_unique([...$dependencies, ...$viewData['_nested_dependencies']]));
        }

        if (! $renderer->shouldRender($viewData)) {
            return [
                'html' => '',
                'cacheable' => $isBlockCacheable,
                'dependencies' => $dependencies,
            ];
        }

        $localCollector->addAssets($renderer->requiredAssets($blockData));

        $jsonLdArray = $renderer->jsonLd($viewData, $blockData, $localContext);
        if ($jsonLdArray !== null && $jsonLdArray !== []) {
            $localCollector->addJsonLd($jsonLdArray);
        }

        $localCollector->incrementBlocks(1);

        $viewData = array_merge([
            'data' => $rawData,
            'block' => $blockData,
            'page' => $localContext->page,
            'locale' => $localContext->locale,
            'inSection' => $localContext->inSection,
        ], $viewData);

        $viewData['_celios_prepared'] = true;
        $viewData['_shouldRender'] = true;
        // FAQPage JSON-LD is emitted centrally (and merged across blocks) in <x-celios::seo-head /> with CSP nonce.
        $viewData['jsonLd'] = $renderer->type() === 'faq_block'
            ? null
            : AbstractBlockRenderer::encodeJsonLd($jsonLdArray);

        $html = trim($this->views->make($viewName, $viewData)->render());

        // Bubble local assets/jsonLd/count up to parent collector
        $context->collector->addAssets($localCollector->assets());
        foreach ($localCollector->jsonLd() as $schema) {
            $context->collector->addJsonLd($schema);
        }
        $context->collector->incrementBlocks($localCollector->renderedBlocks());

        if ($fragmentKey !== null && $isBlockCacheable) {
            $this->cache->putValidated(
                key: $fragmentKey,
                payload: [
                    'html' => $html,
                    'assets' => $localCollector->assets(),
                    'json_ld' => $localCollector->jsonLd(),
                    'blocks_count' => $localCollector->renderedBlocks(),
                    'dependencies' => $dependencies,
                ],
                dependencies: $dependencies,
                ttl: $renderer->cacheTtl(),
            );
        }

        return [
            'html' => $html,
            'cacheable' => $isBlockCacheable,
            'dependencies' => $dependencies,
        ];
    }

    /**
     * Filter malformed blocks and blocks belonging to disabled modules.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    protected function filterEnabledBlocks(array $blocks): array
    {
        $blockModuleMap = ModuleManager::getBlockModuleMap();
        $filtered = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type']) || ! is_string($block['type'])) {
                continue;
            }

            $requiredModule = $blockModuleMap[$block['type']] ?? null;
            if ($requiredModule !== null && ! ModuleManager::isEnabled($requiredModule)) {
                continue;
            }

            $filtered[] = $block;
        }

        return $filtered;
    }

    /**
     * Walk the block tree (including nested section columns and referenced sections up to max depth)
     * and batch-load Media, Section, and Form records in minimal queries.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    protected function prefetchTree(array $blocks, RenderContext $context): void
    {
        $bag = new PrefetchBag;
        $this->collectFromBlocks($blocks, $context->locale, $context->prefetch, $bag);

        // Batch-load referenced sections iteratively up to MAX_SECTION_DEPTH to capture nested media/forms too
        $seenSectionIds = [];
        for ($depth = 0; $depth < RenderContext::MAX_SECTION_DEPTH; $depth++) {
            $newSectionIds = array_values(array_diff($bag->sectionIds(), $seenSectionIds));
            if ($newSectionIds === []) {
                break;
            }

            $context->prefetch->loadSections($newSectionIds);

            foreach ($newSectionIds as $sectionId) {
                $seenSectionIds[] = $sectionId;
                $section = $context->prefetch->section($sectionId);
                if (! $section || ! $section->is_active || ! is_array($section->columns)) {
                    continue;
                }

                foreach ($section->columns as $col) {
                    if (is_array($col['blocks'] ?? null)) {
                        $nested = $this->filterEnabledBlocks($col['blocks']);
                        $this->collectFromBlocks($nested, $context->locale, $context->prefetch, $bag);
                    }
                }
            }
        }

        $context->prefetch->loadMedia($bag->mediaIds());
        $context->prefetch->loadForms($bag->formIds());
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    protected function collectFromBlocks(array $blocks, string $locale, PrefetchStore $store, PrefetchBag $bag): void
    {
        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? '');
            $rawData = is_array($block['data'] ?? null) ? $block['data'] : [];

            $renderer = $this->registry->for($type);
            $renderer->collectPrefetch(BlockData::make($rawData, $locale, $store), $bag);

            if (is_array($rawData['columns'] ?? null)) {
                foreach ($rawData['columns'] as $col) {
                    if (is_array($col['blocks'] ?? null)) {
                        $nested = $this->filterEnabledBlocks($col['blocks']);
                        $this->collectFromBlocks($nested, $locale, $store, $bag);
                    }
                }
            }
        }
    }

    protected function isGuestRequest(): bool
    {
        try {
            return auth()->guest();
        } catch (\Throwable) {
            return true;
        }
    }
}
