<?php

namespace Celios\Core\Rendering\Support;

class PrefetchBag
{
    /** @var array<string, string|int> */
    protected array $mediaIds = [];

    /** @var array<int, int> */
    protected array $sectionIds = [];

    /** @var array<int, int> */
    protected array $formIds = [];

    public function addMediaId(mixed $candidate): void
    {
        if (is_array($candidate)) {
            $candidate = $candidate[0] ?? null;
        }

        if ($this->isMediaLookupId($candidate)) {
            $key = (string) $candidate;
            $this->mediaIds[$key] = $candidate;
        }
    }

    /**
     * @param  array<int, mixed>  $candidates
     */
    public function addMediaIds(array $candidates): void
    {
        foreach ($candidates as $candidate) {
            if ($this->isMediaLookupId($candidate)) {
                $key = (string) $candidate;
                $this->mediaIds[$key] = $candidate;
            }
        }
    }

    public function addSectionId(mixed $id): void
    {
        $intId = (int) $id;
        if ($intId > 0) {
            $this->sectionIds[$intId] = $intId;
        }
    }

    public function addFormId(mixed $id): void
    {
        $intId = (int) $id;
        if ($intId > 0) {
            $this->formIds[$intId] = $intId;
        }
    }

    /**
     * @return array<int, string|int>
     */
    public function mediaIds(): array
    {
        return array_values($this->mediaIds);
    }

    /**
     * @return array<int, int>
     */
    public function sectionIds(): array
    {
        return array_values($this->sectionIds);
    }

    /**
     * @return array<int, int>
     */
    public function formIds(): array
    {
        return array_values($this->formIds);
    }

    public function isMediaLookupId(mixed $value): bool
    {
        if (is_int($value)) {
            return $value > 0;
        }

        if (! is_string($value) || trim($value) === '') {
            return false;
        }

        return ! str_starts_with($value, 'http://')
            && ! str_starts_with($value, 'https://')
            && ! str_starts_with($value, '/')
            && ! str_contains($value, '/');
    }
}
