<?php

namespace Celios\Core\Services\Seo;

final class SeoData
{
    /**
     * @param  array<string, string>  $alternates
     * @param  array<string, string>  $articleMeta
     * @param  array<int, array<string, mixed>>  $jsonLd
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $canonical = null,
        public readonly array $alternates = [],
        public readonly ?string $robots = null,
        public readonly string $ogType = 'website',
        public readonly ?string $ogTitle = null,
        public readonly ?string $ogDescription = null,
        public readonly ?string $ogImage = null,
        public readonly ?string $ogLocale = null,
        public readonly ?string $ogSiteName = null,
        public readonly string $twitterCard = 'summary',
        public readonly array $articleMeta = [],
        public readonly array $jsonLd = [],
    ) {}

    public function resolvedOgTitle(): string
    {
        return filled($this->ogTitle) ? (string) $this->ogTitle : $this->title;
    }

    public function resolvedOgDescription(): ?string
    {
        return filled($this->ogDescription) ? $this->ogDescription : $this->description;
    }
}
