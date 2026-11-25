<?php

namespace Celios\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CmsSlug extends Model
{
    protected $table = 'cms_slugs';

    protected $fillable = [
        'sluggable_type',
        'sluggable_id',
        'locale',
        'slug',
    ];

    /**
     * Synchronize localized slug entries for a model into the indexed lookup table.
     *
     * @param  array<string, mixed>  $translations
     */
    public static function syncFor(Model $model, array $translations): void
    {
        try {
            if (! Schema::hasTable('cms_slugs')) {
                return;
            }

            $type = $model::class;
            $id = $model->getKey();

            static::where('sluggable_type', $type)
                ->where('sluggable_id', $id)
                ->delete();

            foreach ($translations as $locale => $slug) {
                $cleanLocale = trim((string) $locale);
                $cleanSlug = ltrim(trim((string) $slug), '/');

                if ($cleanLocale === '' || $cleanSlug === '') {
                    continue;
                }

                $exists = static::where('sluggable_type', $type)
                    ->where('locale', $cleanLocale)
                    ->where('slug', $cleanSlug)
                    ->exists();

                if (! $exists) {
                    static::create([
                        'sluggable_type' => $type,
                        'sluggable_id' => $id,
                        'locale' => $cleanLocale,
                        'slug' => $cleanSlug,
                    ]);
                }
            }
        } catch (\Throwable) {
            // Never block model writes if cms_slugs table is unavailable during early migrations
        }
    }

    public static function removeFor(Model $model): void
    {
        try {
            if (! Schema::hasTable('cms_slugs')) {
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
            if (! Schema::hasTable('cms_slugs')) {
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
     * Backfill existing rows from a translatable table into cms_slugs (idempotent).
     */
    public static function backfillTable(string $table, string $modelClass): int
    {
        if (! Schema::hasTable('cms_slugs') || ! Schema::hasTable($table)) {
            return 0;
        }

        $inserted = 0;
        $now = now();

        DB::table($table)->select(['id', 'slug'])->orderBy('id')->chunk(200, function ($rows) use ($modelClass, $now, &$inserted): void {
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
