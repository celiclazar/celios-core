<?php

namespace Celios\Core\View\Components;

use Celios\Core\Services\Seo\SeoData;
use Celios\Core\Services\Seo\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;

class SeoHead extends Component
{
    public readonly SeoData $seo;

    /**
     * @param  array<int, mixed>|null  $blocks
     */
    public function __construct(
        ?SeoData $seo = null,
        ?Model $model = null,
        ?string $locale = null,
        ?array $blocks = null,
        bool $preview = false,
    ) {
        $this->seo = $seo ?? app(SeoService::class)->resolveForModel(
            model: $model,
            locale: $locale,
            blocksOverride: $blocks,
            isPreview: $preview,
        );
    }

    public function render(): View
    {
        return view('celios::components.seo-head');
    }
}
