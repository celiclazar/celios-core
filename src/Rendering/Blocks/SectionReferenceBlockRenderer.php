<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;

class SectionReferenceBlockRenderer extends AbstractSectionBlockRenderer
{
    public function type(): string
    {
        return 'section_reference';
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void
    {
        $bag->addSectionId($data->int('section_id'));
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $sectionId = $data->int('section_id');

        if (! $context->canEnterSection($sectionId)) {
            return ['_empty' => true];
        }

        $section = $context->prefetch->section($sectionId);
        if (! $section || ! $section->is_active) {
            return ['_empty' => true];
        }

        $nestedContext = $context->enterSection((int) $section->id);

        return $this->buildSectionViewData(
            layout: (string) ($section->layout ?? '1_col'),
            styleConfig: is_array($section->style) ? $section->style : [],
            headerConfig: is_array($section->header) ? $section->header : [],
            rawColumns: is_array($section->columns) ? $section->columns : [],
            context: $nestedContext,
            owningSectionId: (int) $section->id,
        );
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return empty($viewData['_empty']);
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_SECTIONS];
    }

    public function cacheScope(BlockData $data, RenderContext $context): string
    {
        return sprintf(
            '%s:d%d:%s',
            parent::cacheScope($data, $context),
            $context->depth,
            implode('-', $context->visitedSections)
        );
    }
}
