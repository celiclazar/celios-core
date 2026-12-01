<?php

namespace Celios\Core\Rendering\Support;

use Awcodes\Curator\Models\Media as CuratorMedia;
use Celios\Core\Models\Form;
use Celios\Core\Models\Section;

class PrefetchStore
{
    /** @var array<string, object|null> */
    protected array $media = [];

    /** @var array<int, Section|null> */
    protected array $sections = [];

    /** @var array<int, Form|null> */
    protected array $forms = [];

    /**
     * @param  array<int, string|int>  $ids
     */
    public function loadMedia(array $ids): void
    {
        $missing = array_values(array_filter(
            array_unique($ids),
            fn ($id) => ! array_key_exists((string) $id, $this->media)
        ));

        if ($missing === []) {
            return;
        }

        foreach ($missing as $id) {
            $this->media[(string) $id] = null;
        }

        $mediaClass = config('curator.model', CuratorMedia::class);

        try {
            $records = $mediaClass::query()->whereIn('id', $missing)->get();
            foreach ($records as $record) {
                $this->media[(string) $record->getKey()] = $record;
            }
        } catch (\Throwable) {
            // Leave null entries on transient storage/DB errors
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function loadSections(array $ids): void
    {
        $missing = array_values(array_filter(
            array_unique(array_map('intval', $ids)),
            fn (int $id) => $id > 0 && ! array_key_exists($id, $this->sections)
        ));

        if ($missing === []) {
            return;
        }

        foreach ($missing as $id) {
            $this->sections[$id] = null;
        }

        $records = Section::query()->whereIn('id', $missing)->get();
        foreach ($records as $record) {
            $this->sections[(int) $record->getKey()] = $record;
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function loadForms(array $ids): void
    {
        $missing = array_values(array_filter(
            array_unique(array_map('intval', $ids)),
            fn (int $id) => $id > 0 && ! array_key_exists($id, $this->forms)
        ));

        if ($missing === []) {
            return;
        }

        foreach ($missing as $id) {
            $this->forms[$id] = null;
        }

        $records = Form::query()
            ->where('is_active', true)
            ->whereIn('id', $missing)
            ->get();

        foreach ($records as $record) {
            $this->forms[(int) $record->getKey()] = $record;
        }
    }

    public function media(string|int $id): ?object
    {
        $key = (string) $id;

        if (! array_key_exists($key, $this->media)) {
            $this->loadMedia([$id]);
        }

        return $this->media[$key] ?? null;
    }

    public function section(int $id): ?Section
    {
        if ($id <= 0) {
            return null;
        }

        if (! array_key_exists($id, $this->sections)) {
            $this->loadSections([$id]);
        }

        return $this->sections[$id] ?? null;
    }

    public function activeForm(int $id): ?Form
    {
        if ($id <= 0) {
            return null;
        }

        if (! array_key_exists($id, $this->forms)) {
            $this->loadForms([$id]);
        }

        return $this->forms[$id] ?? null;
    }
}
