<?php

namespace Celios\Core\Rendering\Support;

class RenderCollector
{
    /** @var array<string, true> */
    protected array $assets = [];

    /** @var array<int, array<string, mixed>> */
    protected array $jsonLd = [];

    protected int $renderedBlocks = 0;

    public function addAsset(string $asset): void
    {
        if ($asset !== '') {
            $this->assets[$asset] = true;
        }
    }

    /**
     * @param  array<int, string>  $assets
     */
    public function addAssets(array $assets): void
    {
        foreach ($assets as $asset) {
            $this->addAsset($asset);
        }
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public function addJsonLd(array $schema): void
    {
        if ($schema !== []) {
            $this->jsonLd[] = $schema;
        }
    }

    public function incrementBlocks(int $count = 1): void
    {
        $this->renderedBlocks += $count;
    }

    /**
     * @return array<int, string>
     */
    public function assets(): array
    {
        return array_keys($this->assets);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jsonLd(): array
    {
        return $this->jsonLd;
    }

    public function renderedBlocks(): int
    {
        return $this->renderedBlocks;
    }
}
