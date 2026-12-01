<?php

namespace Celios\Core\Rendering\Support;

readonly class ResolvedMedia
{
    public function __construct(
        public string $url,
        public string $alt = '',
        public string $caption = '',
    ) {}

    /**
     * @return array{url: string, alt: string, caption: string}
     */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'alt' => $this->alt,
            'caption' => $this->caption,
        ];
    }
}
