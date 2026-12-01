<?php

namespace Celios\Core\View\Components;

use Celios\Core\Models\Page;
use Celios\Core\Rendering\ContentRenderer;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\RenderedContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Content extends Component
{
    public readonly RenderedContent $rendered;

    /**
     * @param  RenderedContent|array<int, mixed>|null  $content
     */
    public function __construct(
        RenderedContent|array|null $content = null,
        ?Page $page = null,
        bool $preview = false,
        ?string $locale = null,
        public readonly ?string $emptyMessage = null,
    ) {
        if ($content instanceof RenderedContent) {
            $this->rendered = $content;
        } else {
            $renderer = app(ContentRenderer::class);
            $blocks = is_array($content) ? $content : (is_array($page?->content) ? $page->content : []);
            $this->rendered = $renderer->renderBlocks(
                blocks: $blocks,
                context: RenderContext::make(
                    locale: $locale ?? app()->getLocale(),
                    isPreview: $preview,
                    page: $page,
                ),
            );
        }
    }

    public function render(): View
    {
        return view('celios::components.content');
    }
}
