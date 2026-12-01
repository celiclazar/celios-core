<?php

namespace Celios\Core\Rendering\View;

use Celios\Core\Rendering\BlockRendererRegistry;
use Celios\Core\Rendering\RenderContext;
use Illuminate\View\View;

/**
 * Backwards-compatibility bridge for direct `view('components.blocks.{type}', ['data' => ...])`
 * calls outside ContentRenderer. If the view was already prepared by ContentRenderer, this is a no-op.
 */
class BlockViewComposer
{
    public function __construct(
        private readonly BlockRendererRegistry $registry,
    ) {}

    public function compose(View $view): void
    {
        $data = $view->getData();

        if (! empty($data['_celios_prepared'])) {
            return;
        }

        $type = $this->extractBlockType($view->name());
        if ($type === null || ! $this->registry->has($type)) {
            return;
        }

        $rawData = is_array($data['data'] ?? null) ? $data['data'] : [];
        $visitedSections = is_array($data['visitedSections'] ?? null) ? $data['visitedSections'] : [];
        $depth = isset($data['sectionDepth']) ? (int) $data['sectionDepth'] : 0;
        $inSection = ! empty($data['inSection']);

        $context = new RenderContext(
            locale: app()->getLocale(),
            isPreview: false,
            inSection: $inSection,
            depth: $depth,
            visitedSections: $visitedSections,
        );

        $prepared = $this->registry->prepareViewData($type, $rawData, $context);
        $view->with($prepared);
    }

    private function extractBlockType(string $viewName): ?string
    {
        // Strip optional namespace prefix (e.g. 'celios::components.blocks.hero_section')
        $normalized = str_contains($viewName, '::')
            ? substr($viewName, strpos($viewName, '::') + 2)
            : $viewName;

        $prefix = 'components.blocks.';
        if (! str_starts_with($normalized, $prefix)) {
            return null;
        }

        $type = substr($normalized, strlen($prefix));

        return $type !== '' ? $type : null;
    }
}
