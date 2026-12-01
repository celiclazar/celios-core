<?php

namespace Celios\Core\Rendering;

use Celios\Core\Models\Page;
use Celios\Core\Rendering\Support\PrefetchStore;
use Celios\Core\Rendering\Support\RenderCollector;

readonly class RenderContext
{
    public const MAX_SECTION_DEPTH = 5;

    /**
     * @param  array<int, int>  $visitedSections
     */
    public function __construct(
        public string $locale,
        public bool $isPreview = false,
        public bool $inSection = false,
        public int $depth = 0,
        public array $visitedSections = [],
        public ?Page $page = null,
        public PrefetchStore $prefetch = new PrefetchStore,
        public RenderCollector $collector = new RenderCollector,
    ) {}

    public static function make(
        ?string $locale = null,
        bool $isPreview = false,
        ?Page $page = null,
        ?PrefetchStore $prefetch = null,
        ?RenderCollector $collector = null,
    ): self {
        return new self(
            locale: $locale ?? app()->getLocale(),
            isPreview: $isPreview,
            page: $page,
            prefetch: $prefetch ?? new PrefetchStore,
            collector: $collector ?? new RenderCollector,
        );
    }

    public function canEnterSection(int $sectionId): bool
    {
        return $sectionId > 0
            && $this->depth < self::MAX_SECTION_DEPTH
            && ! in_array($sectionId, $this->visitedSections, true);
    }

    public function enterSection(int $sectionId): self
    {
        return new self(
            locale: $this->locale,
            isPreview: $this->isPreview,
            inSection: true,
            depth: $this->depth + 1,
            visitedSections: [...$this->visitedSections, $sectionId],
            page: $this->page,
            prefetch: $this->prefetch,
            collector: $this->collector,
        );
    }

    public function forSectionColumn(?int $owningSectionId = null): self
    {
        $visited = $this->visitedSections;
        if ($owningSectionId !== null && $owningSectionId > 0 && ! in_array($owningSectionId, $visited, true)) {
            $visited[] = $owningSectionId;
        }

        return new self(
            locale: $this->locale,
            isPreview: $this->isPreview,
            inSection: true,
            depth: $this->depth,
            visitedSections: $visited,
            page: $this->page,
            prefetch: $this->prefetch,
            collector: $this->collector,
        );
    }
}
