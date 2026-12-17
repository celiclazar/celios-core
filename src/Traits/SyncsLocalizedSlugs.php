<?php

namespace Celios\Core\Traits;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\Category;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Page;
use Celios\Core\Models\Post;
use Celios\Core\Services\Redirects\RedirectService;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

trait SyncsLocalizedSlugs
{
    /**
     * Snapshotted pre-update localized URL paths keyed by model instance (auto-GC'd via WeakMap).
     *
     * Shape: ['self' => array<string, string>, 'descendants' => array<int, array<string, string>>]
     *
     * @var WeakMap<Model, array{self: array<string, string>, descendants: array<int, array<string, string>>}>|null
     */
    protected static ?WeakMap $pendingRedirectOldPaths = null;

    /**
     * Snapshotted descendant page IDs before a parent Page is deleted (for force-delete where FK sets parent_id=null).
     *
     * @var WeakMap<Model, array<int, int>>|null
     */
    protected static ?WeakMap $pendingDeletedDescendantIds = null;

    /**
     * Suffix used for alias path keys (e.g. default-locale pages reachable both at `/slug` and `/sr/slug`).
     */
    protected static string $redirectAliasSuffix = '@prefixed';

    /**
     * Safety cap for descendant category traversal.
     */
    protected static int $maxRedirectDescendants = 500;

    public static function bootSyncsLocalizedSlugs(): void
    {
        static::updating(function (Model $model): void {
            if (static::$pendingRedirectOldPaths !== null && isset(static::$pendingRedirectOldPaths[$model])) {
                unset(static::$pendingRedirectOldPaths[$model]);
            }

            if (! static::supportsAutoRedirects($model)) {
                return;
            }

            $slugDirty = $model->isDirty('slug');
            $parentDirty = ($model instanceof Category || $model instanceof Page) && $model->isDirty('parent_id');
            if (! $slugDirty && ! $parentDirty) {
                return;
            }

            $rawOriginal = $model->getRawOriginal();
            if (! is_array($rawOriginal) || $rawOriginal === []) {
                return;
            }

            /** @var Model $original */
            $original = $model->newFromBuilder($rawOriginal);
            if (! static::isPubliclyLiveForRedirect($original) || ! static::isPubliclyLiveForRedirect($model)) {
                return;
            }

            $oldPaths = static::extractRedirectablePaths($original);

            // Nested Category & Page URLs embed every ancestor slug, so snapshot visible descendants too
            // (DB still holds the pre-update state at this point).
            $descendantOldPaths = [];
            if (($model instanceof Category || $model instanceof Page) && $model->exists) {
                foreach (static::loadDescendants($model) as $descendant) {
                    if (! static::isPubliclyLiveForRedirect($descendant)) {
                        continue;
                    }

                    $paths = static::extractRedirectablePaths($descendant);
                    if ($paths !== []) {
                        $descendantOldPaths[(int) $descendant->getKey()] = $paths;
                    }
                }
            }

            if ($oldPaths !== [] || $descendantOldPaths !== []) {
                static::$pendingRedirectOldPaths ??= new WeakMap;
                static::$pendingRedirectOldPaths[$model] = [
                    'self' => $oldPaths,
                    'descendants' => $descendantOldPaths,
                ];
            }
        });

        static::created(function (Model $model): void {
            if (! static::supportsAutoRedirects($model)) {
                return;
            }

            // A new record now lives at these paths: stale automatic redirects must not shadow it.
            static::clearShadowingRedirectsFor($model);
        });

        static::saved(function (Model $model): void {
            if (($model instanceof Category || $model instanceof Page) && $model->wasChanged('parent_id')) {
                $model->unsetRelation('parent');
            }

            static::syncModelSlugs($model);

            // Re-sync indexed nested slugs for descendant pages whenever a parent page's slug or parent changes.
            if ($model instanceof Page && ($model->wasChanged('slug') || $model->wasChanged('parent_id'))) {
                foreach (static::loadDescendants($model) as $descendantPage) {
                    $descendantPage->unsetRelation('parent');
                    static::syncModelSlugs($descendantPage);
                }
            }

            if (static::$pendingRedirectOldPaths === null || ! isset(static::$pendingRedirectOldPaths[$model])) {
                return;
            }

            $pending = static::$pendingRedirectOldPaths[$model];
            unset(static::$pendingRedirectOldPaths[$model]);

            $service = app(RedirectService::class);

            $newPaths = static::extractRedirectablePaths($model, forTarget: true);
            if ($pending['self'] !== [] && $newPaths !== []) {
                $service->recordSlugRedirects($pending['self'], $newPaths);
            }
            static::clearShadowingRedirectsFor($model);

            if ($pending['descendants'] !== []) {
                $descendants = ($model instanceof Page ? Page::query() : Category::query())
                    ->whereKey(array_keys($pending['descendants']))
                    ->get();

                foreach ($descendants as $descendant) {
                    $descendant->unsetRelation('parent');
                    $oldDescendantPaths = $pending['descendants'][(int) $descendant->getKey()] ?? [];
                    $newDescendantPaths = static::extractRedirectablePaths($descendant, forTarget: true);

                    if ($oldDescendantPaths !== [] && $newDescendantPaths !== []) {
                        $service->recordSlugRedirects($oldDescendantPaths, $newDescendantPaths);
                    }
                    static::clearShadowingRedirectsFor($descendant);
                }
            }
        });

        static::deleting(function (Model $model): void {
            if (! $model instanceof Page || ! $model->exists) {
                return;
            }

            $descendantIds = array_map(
                static fn (Category|Page $descendant): int => (int) $descendant->getKey(),
                static::loadDescendants($model),
            );

            if ($descendantIds !== []) {
                static::$pendingDeletedDescendantIds ??= new WeakMap;
                static::$pendingDeletedDescendantIds[$model] = $descendantIds;
            }
        });

        static::deleted(function (Model $model): void {
            CmsSlug::removeFor($model);

            if ($model instanceof Page) {
                $descendants = static::loadDescendants($model);

                if (static::$pendingDeletedDescendantIds !== null && isset(static::$pendingDeletedDescendantIds[$model])) {
                    $snapshottedIds = static::$pendingDeletedDescendantIds[$model];
                    unset(static::$pendingDeletedDescendantIds[$model]);

                    if ($descendants === [] && $snapshottedIds !== []) {
                        $descendants = Page::query()->whereKey($snapshottedIds)->get()->all();
                    }
                }

                foreach ($descendants as $descendantPage) {
                    $descendantPage->unsetRelation('parent');
                    static::syncModelSlugs($descendantPage);
                }
            }
        });

        if (method_exists(static::class, 'restoring')) {
            static::restoring(function (Model $model): void {
                if (! method_exists($model, 'getTranslations') || ! method_exists($model, 'setTranslations')) {
                    return;
                }

                $slugs = $model->getTranslations('slug') ?: [];
                if ($slugs === []) {
                    return;
                }

                $changed = false;
                foreach ($slugs as $locale => $slug) {
                    if (! is_string($slug) || trim($slug) === '') {
                        continue;
                    }

                    $lookupSlug = $model instanceof Page
                        ? $model->getNestedSlug((string) $locale)
                        : $slug;

                    if (CmsSlug::hasConflict($model::class, (string) $locale, $lookupSlug, $model->getKey())) {
                        $parentPrefix = '';
                        if ($model instanceof Page && str_contains($lookupSlug, '/')) {
                            $parentPrefix = substr($lookupSlug, 0, (int) strrpos($lookupSlug, '/') + 1);
                        }

                        $cleanLeaf = ltrim(trim($slug), '/');
                        $candidateLeaf = "{$cleanLeaf}-restored";
                        $counter = 2;
                        while (CmsSlug::hasConflict($model::class, (string) $locale, $parentPrefix.$candidateLeaf, $model->getKey())) {
                            $candidateLeaf = "{$cleanLeaf}-restored-{$counter}";
                            $counter++;
                        }

                        $slugs[$locale] = $candidateLeaf;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $model->setTranslations('slug', $slugs);
                }
            });
        }

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                static::syncModelSlugs($model);

                if ($model instanceof Page) {
                    foreach (static::loadDescendants($model) as $descendantPage) {
                        $descendantPage->unsetRelation('parent');
                        static::syncModelSlugs($descendantPage);
                    }
                }

                if (static::supportsAutoRedirects($model) && static::isPubliclyLiveForRedirect($model)) {
                    static::clearShadowingRedirectsFor($model);
                }
            });
        }
    }

    protected static function syncModelSlugs(Model $model): void
    {
        if (! method_exists($model, 'getTranslations')) {
            return;
        }

        $rawSlugs = $model->getTranslations('slug') ?: [];
        if ($model instanceof Page) {
            $indexed = [];
            foreach ($rawSlugs as $locale => $slug) {
                if (! is_string($slug) || trim($slug) === '') {
                    continue;
                }
                $indexed[(string) $locale] = $model->getNestedSlug((string) $locale);
            }
            CmsSlug::syncFor($model, $indexed);

            return;
        }

        CmsSlug::syncFor($model, $rawSlugs);
    }

    protected static function supportsAutoRedirects(Model $model): bool
    {
        return $model instanceof Page || $model instanceof Post || $model instanceof Category;
    }

    protected static function isPubliclyLiveForRedirect(Model $model): bool
    {
        if (method_exists($model, 'trashed') && $model->trashed()) {
            return false;
        }

        if ($model instanceof Post) {
            return (bool) $model->is_published;
        }

        if ($model instanceof Page) {
            return $model->isPublishedNow();
        }

        if ($model instanceof Category) {
            return (bool) $model->is_visible;
        }

        return false;
    }

    /**
     * Remove automatic redirects whose source is a path this model is currently served at.
     */
    protected static function clearShadowingRedirectsFor(Model $model): void
    {
        $livePaths = array_values(static::extractRedirectablePaths($model));
        if ($livePaths !== []) {
            app(RedirectService::class)->clearShadowingRedirects($livePaths);
        }
    }

    /**
     * Breadth-first load of all descendant pages or categories (cycle-safe, capped).
     *
     * @return array<int, Category|Page>
     */
    protected static function loadDescendants(Category|Page $root): array
    {
        $visited = [(int) $root->getKey() => true];
        $frontier = [(int) $root->getKey()];
        $result = [];

        while ($frontier !== [] && count($result) < static::$maxRedirectDescendants) {
            $children = ($root instanceof Page ? Page::query() : Category::query())
                ->whereIn('parent_id', $frontier)
                ->get();
            $frontier = [];

            foreach ($children as $child) {
                $childId = (int) $child->getKey();
                if (isset($visited[$childId])) {
                    continue;
                }

                $visited[$childId] = true;
                $frontier[] = $childId;
                $result[] = $child;

                if (count($result) >= static::$maxRedirectDescendants) {
                    break;
                }
            }
        }

        return $result;
    }

    /**
     * Extract normalized URL paths for every locale where this model actually has a defined slug.
     *
     * Default-locale pages are reachable both at `/slug` (canonical) and `/{default}/slug` (alias).
     * The alias is emitted under the `{locale}@prefixed` key: as a source (old) path it is the
     * prefixed URL, and with `$forTarget` it resolves to the canonical URL so the old alias
     * redirects straight to the canonical page in one hop.
     *
     * @return array<string, string>
     */
    protected static function extractRedirectablePaths(Model $model, bool $forTarget = false): array
    {
        if (! method_exists($model, 'getTranslation') || ! method_exists($model, 'getUrl')) {
            return [];
        }

        if ($model instanceof Page && $model->type === PageType::HOME) {
            return [];
        }

        $locales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

        // Also inspect any slug locales present directly on the model
        if (method_exists($model, 'getTranslations')) {
            $slugKeys = array_keys($model->getTranslations('slug') ?: []);
            $locales = array_values(array_unique(array_merge($locales, $slugKeys)));
        }

        $defaultLocale = (string) config('locales.default', 'sr');

        $paths = [];
        foreach ($locales as $locale) {
            $slug = $model->getTranslation('slug', $locale, false);
            if (! is_string($slug) || trim($slug) === '') {
                continue;
            }

            if ($model instanceof Page && strtolower(trim($slug, '/')) === 'home') {
                continue;
            }

            $url = (string) $model->getUrl($locale);
            $path = parse_url($url, PHP_URL_PATH);
            if (! is_string($path) || $path === '' || $path === '/') {
                continue;
            }

            $paths[$locale] = $path;

            if ($model instanceof Page && $locale === $defaultLocale) {
                $paths[$locale.static::$redirectAliasSuffix] = $forTarget
                    ? $path
                    : (string) parse_url(url("/{$locale}/".ltrim($path, '/')), PHP_URL_PATH);
            }
        }

        return $paths;
    }
}
