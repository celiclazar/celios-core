<?php

namespace Celios\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CmsSlug extends Model
{
    protected $table = 'cms_slugs';

    protected static ?bool $slugTableExists = null;

    protected $fillable = [
        'sluggable_type',
        'sluggable_id',
        'locale',
        'slug',
    ];

    protected static function hasSlugTable(): bool
    {
        if (static::$slugTableExists === true) {
            return true;
        }

        try {
            $exists = Schema::hasTable('cms_slugs');
            if ($exists) {
                static::$slugTableExists = true;
            }

            return $exists;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function resetTableExistsCache(): void
    {
        static::$slugTableExists = null;
    }

    /**
     * Synchronize localized slug entries for a model into the indexed lookup table atomically.
     *
     * @param  array<string, mixed>  $translations
     */
    public static function syncFor(Model $model, array $translations): void
    {
        try {
            if (! static::hasSlugTable()) {
                return;
            }

            $type = $model::class;
            $id = $model->getKey();
            $now = now();

            $rows = [];
            foreach ($translations as $locale => $slug) {
                $cleanLocale = trim((string) $locale);
                $cleanSlug = ltrim(trim((string) $slug), '/');

                if ($cleanLocale === '' || $cleanSlug === '') {
                    continue;
                }

                $rows[] = [
                    'sluggable_type' => $type,
                    'sluggable_id' => $id,
                    'locale' => $cleanLocale,
                    'slug' => $cleanSlug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::transaction(function () use ($type, $id, $rows): void {
                DB::table('cms_slugs')
                    ->where('sluggable_type', $type)
                    ->where('sluggable_id', $id)
                    ->delete();

                if ($rows !== []) {
                    // insertOrIgnore avoids unique constraint exceptions that poison PostgreSQL transactions
                    DB::table('cms_slugs')->insertOrIgnore($rows);
                }
            });
        } catch (\Throwable) {
            // Never block model writes if cms_slugs table is unavailable during early migrations
        }
    }

    public static function removeFor(Model $model): void
    {
        try {
            if (! static::hasSlugTable()) {
                return;
            }

            static::where('sluggable_type', $model::class)
                ->where('sluggable_id', $model->getKey())
                ->delete();
        } catch (\Throwable) {
            // Ignore during migrations
        }
    }

    /**
     * Fast indexed lookup returning ['id' => int, 'locale' => string] for a model class and slug.
     *
     * @param  array<int, string>  $fallbackLocales
     * @return array{id: int, locale: string}|null
     */
    public static function resolveModelId(
        string $modelClass,
        string $slug,
        ?string $preferredLocale = null,
        array $fallbackLocales = []
    ): ?array {
        try {
            if (! static::hasSlugTable()) {
                return null;
            }

            $cleanSlug = ltrim(trim($slug), '/');
            if ($cleanSlug === '') {
                return null;
            }

            if ($preferredLocale !== null && $preferredLocale !== '') {
                $exact = static::where('sluggable_type', $modelClass)
                    ->where('locale', $preferredLocale)
                    ->where('slug', $cleanSlug)
                    ->first();

                if ($exact) {
                    return [
                        'id' => (int) $exact->sluggable_id,
                        'locale' => (string) $exact->locale,
                    ];
                }
            }

            if ($fallbackLocales !== []) {
                $rows = static::where('sluggable_type', $modelClass)
                    ->where('slug', $cleanSlug)
                    ->whereIn('locale', $fallbackLocales)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $ordered = $rows->sortBy(fn (self $row) => array_search($row->locale, $fallbackLocales, true));
                    $first = $ordered->first();

                    return [
                        'id' => (int) $first->sluggable_id,
                        'locale' => (string) $first->locale,
                    ];
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Check whether a localized slug is already claimed by another active record of the same model type.
     */
    public static function hasConflict(
        string $modelClass,
        string $locale,
        string $slug,
        int|string|null $ignoreId = null
    ): bool {
        try {
            if (! static::hasSlugTable()) {
                return false;
            }

            $cleanLocale = trim($locale);
            $cleanSlug = ltrim(trim($slug), '/');
            if ($cleanLocale === '' || $cleanSlug === '') {
                return false;
            }

            return static::query()
                ->where('sluggable_type', $modelClass)
                ->where('locale', $cleanLocale)
                ->where('slug', $cleanSlug)
                ->when($ignoreId !== null, fn ($q) => $q->where('sluggable_id', '!=', $ignoreId))
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Generate a unique localized slug for the given model class & locale, appending `-{$suffix}` / `-{$suffix}-2` as needed.
     */
    public static function makeUniqueSlug(
        string $modelClass,
        string $locale,
        string $baseSlug,
        string $suffix = 'copy',
        int|string|null $ignoreId = null,
        bool $alwaysAppendSuffix = false,
    ): string {
        $cleanBase = ltrim(trim($baseSlug), '/');
        if ($cleanBase === '') {
            $cleanBase = $suffix;
        }

        if (! $alwaysAppendSuffix && ! static::hasConflict($modelClass, $locale, $cleanBase, $ignoreId)) {
            return $cleanBase;
        }

        $candidate = "{$cleanBase}-{$suffix}";
        $counter = 2;
        while (static::hasConflict($modelClass, $locale, $candidate, $ignoreId)) {
            $candidate = "{$cleanBase}-{$suffix}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * Backfill existing rows from a translatable table into cms_slugs (idempotent).
     */
    public static function backfillTable(string $table, string $modelClass): int
    {
        if (! Schema::hasTable('cms_slugs') || ! Schema::hasTable($table)) {
            return 0;
        }

        $inserted = 0;
        $now = now();
        $hasSoftDeletes = Schema::hasColumn($table, 'deleted_at');

        DB::table($table)
            ->select(['id', 'slug'])
            ->when($hasSoftDeletes, fn ($q) => $q->whereNull('deleted_at'))
            ->orderBy('id')
            ->chunk(200, function ($rows) use ($modelClass, $now, &$inserted): void {
                foreach ($rows as $row) {
                    $decoded = is_string($row->slug) ? json_decode($row->slug, true) : null;
                    if (! is_array($decoded)) {
                        continue;
                    }

                    foreach ($decoded as $locale => $slug) {
                        $cleanLocale = trim((string) $locale);
                        $cleanSlug = ltrim(trim((string) $slug), '/');

                        if ($cleanLocale === '' || $cleanSlug === '') {
                            continue;
                        }

                        $count = DB::table('cms_slugs')->insertOrIgnore([
                            'sluggable_type' => $modelClass,
                            'sluggable_id' => $row->id,
                            'locale' => $cleanLocale,
                            'slug' => $cleanSlug,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $inserted += $count;
                    }
                }
            });

        return $inserted;
    }
}
