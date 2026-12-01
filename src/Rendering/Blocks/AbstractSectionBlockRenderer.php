<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentRenderer;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\SectionStyle;

abstract class AbstractSectionBlockRenderer extends AbstractBlockRenderer
{
    public function view(): string
    {
        return 'components.sections.section';
    }

    /**
     * Build clean, view-ready section data (styles, localized header, pre-rendered column HTML)
     * and propagate nested cacheability & cache dependencies up to ContentRenderer.
     *
     * @param  array<string, mixed>  $styleConfig
     * @param  array<string, mixed>  $headerConfig
     * @param  array<int, mixed>  $rawColumns
     * @return array<string, mixed>
     */
    protected function buildSectionViewData(
        string $layout,
        array $styleConfig,
        array $headerConfig,
        array $rawColumns,
        RenderContext $context,
        ?int $owningSectionId = null,
    ): array {
        $sectionStyle = SectionStyle::resolve($layout, $styleConfig);
        $headerData = BlockData::make($headerConfig, $context->locale, $context->prefetch);

        $badge = $headerData->trans('badge');
        $title = $headerData->trans('title');
        $subtitle = $headerData->trans('subtitle');
        $headerAlign = ($headerConfig['align'] ?? 'left') === 'center'
            ? 'text-center mx-auto'
            : 'text-left';

        $columnContext = $context->forSectionColumn($owningSectionId);
        $contentRenderer = app(ContentRenderer::class);

        $columns = [];
        $allNestedCacheable = true;
        $nestedDependencies = [];

        foreach ($rawColumns as $colIndex => $col) {
            if (! is_array($col)) {
                continue;
            }

            $colBlocks = is_array($col['blocks'] ?? null) ? $col['blocks'] : [];
            $renderedCol = $contentRenderer->renderNestedBlocks($colBlocks, $columnContext);

            if (! $renderedCol['cacheable']) {
                $allNestedCacheable = false;
            }

            foreach ($renderedCol['dependencies'] as $dep) {
                $nestedDependencies[] = $dep;
            }

            $columns[] = [
                'spanClass' => $sectionStyle->columnSpanClass((int) $colIndex),
                'html' => $renderedCol['html'],
            ];
        }

        return [
            'sectionStyle' => $sectionStyle,
            'badge' => $badge,
            'title' => $title,
            'subtitle' => $subtitle,
            'hasHeader' => $badge !== '' || $title !== '' || $subtitle !== '',
            'headerAlign' => $headerAlign,
            'columns' => $columns,
            '_nested_cacheable' => $allNestedCacheable,
            '_nested_dependencies' => array_values(array_unique($nestedDependencies)),
        ];
    }
}
