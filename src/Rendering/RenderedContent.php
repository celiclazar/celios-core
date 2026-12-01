<?php

namespace Celios\Core\Rendering;

use Illuminate\Contracts\Support\Htmlable;
use Stringable;

readonly class RenderedContent implements Htmlable, Stringable
{
    /**
     * @param  array<int, string>  $assets
     * @param  array<int, array<string, mixed>>  $jsonLd
     */
    public function __construct(
        private string $html,
        private array $assets = [],
        private array $jsonLd = [],
        private int $blocksCount = 0,
        private bool $fromCache = false,
    ) {}

    public static function empty(): self
    {
        return new self(html: '');
    }

    public function toHtml(): string
    {
        return $this->html;
    }

    public function __toString(): string
    {
        return $this->html;
    }

    public function isEmpty(): bool
    {
        return trim($this->html) === '';
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    public function hasAsset(string $asset): bool
    {
        return in_array($asset, $this->assets, true);
    }

    public function needsSlider(): bool
    {
        return $this->hasAsset('swiper');
    }

    public function needsLightbox(): bool
    {
        return $this->hasAsset('glightbox');
    }

    /**
     * @return array<int, string>
     */
    public function assets(): array
    {
        return $this->assets;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jsonLd(): array
    {
        return $this->jsonLd;
    }

    public function blocksCount(): int
    {
        return $this->blocksCount;
    }

    public function fromCache(): bool
    {
        return $this->fromCache;
    }

    /**
     * @return array{html: string, assets: array<int, string>, json_ld: array<int, array<string, mixed>>, blocks_count: int}
     */
    public function toCachePayload(): array
    {
        return [
            'html' => $this->html,
            'assets' => $this->assets,
            'json_ld' => $this->jsonLd,
            'blocks_count' => $this->blocksCount,
        ];
    }

    /**
     * @param  array{html: string, assets?: array<int, string>, json_ld?: array<int, array<string, mixed>>, blocks_count?: int}  $payload
     */
    public static function fromCachePayload(array $payload): self
    {
        return new self(
            html: (string) ($payload['html'] ?? ''),
            assets: is_array($payload['assets'] ?? null) ? $payload['assets'] : [],
            jsonLd: is_array($payload['json_ld'] ?? null) ? $payload['json_ld'] : [],
            blocksCount: (int) ($payload['blocks_count'] ?? 0),
            fromCache: true,
        );
    }
}
