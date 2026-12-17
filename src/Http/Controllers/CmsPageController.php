<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\Brand;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Page;
use Celios\Core\Rendering\ContentRenderer;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class CmsPageController extends Controller
{
    public function home()
    {
        $defaultLocale = function_exists('default_locale')
            ? default_locale()
            : config('locales.default', 'sr');

        return $this->render($defaultLocale, 'home');
    }

    public function fallback(Request $request)
    {
        $path = trim($request->path(), '/');

        return $this->render(null, $path);
    }

    public function render($locale = null, $slug = null)
    {
        $isPreview = request()->has('preview') && $this->canPreviewPages(auth()->user());

        if ($isPreview) {
            [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug, includeHidden: true);
        } else {
            try {
                $currentBrand = Brand::current();
                $brandId = $currentBrand !== null ? (int) $currentBrand->id : 0;
                $cacheKey = static::resolveCacheKey($locale, $slug, $brandId);
                $cached = Cache::get($cacheKey);

                if (
                    $cached !== null
                    && (! is_array($cached) || ! isset($cached['attributes']) || ! is_array($cached['attributes']))
                ) {
                    Cache::forget($cacheKey);
                    $cached = null;
                }

                if (is_array($cached)) {
                    $hydrated = (new Page)->newFromBuilder($cached['attributes']);
                    if ($hydrated->isPublishedNow()) {
                        $page = $hydrated;
                        $resolvedLocale = is_string($cached['locale'] ?? null) ? $cached['locale'] : null;
                    } else {
                        Cache::forget($cacheKey);
                        [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug);
                    }
                } else {
                    [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug);

                    $ttl = 86400;
                    $untilChange = $page->secondsUntilNextPublishStateChange();
                    if ($untilChange !== null) {
                        $ttl = min($ttl, max(1, $untilChange));
                    }

                    Cache::put($cacheKey, [
                        'attributes' => $page->getAttributes(),
                        'locale' => $resolvedLocale,
                    ], $ttl);
                }
            } catch (\Throwable $e) {
                if ($e instanceof ModelNotFoundException) {
                    throw $e;
                }
                [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug);
            }
        }

        if ($resolvedLocale) {
            App::setLocale($resolvedLocale);
        }

        // Preview logic & Blade rendering
        $activeRevision = null;
        $pageContent = $page->content;

        if ($isPreview) {
            if (request()->filled('revision_id')) {
                $revisionId = (int) request()->input('revision_id');
                $activeRevision = $revisionId > 0
                    ? $page->revisions()->with('user')->find($revisionId)
                    : null;
                if ($activeRevision) {
                    $pageContent = $activeRevision->content;
                }
            } else {
                $pageContent = $page->draft_content ?? $page->content;
            }
        }

        $renderedContent = app(ContentRenderer::class)->renderPage(
            page: $page,
            blocksOverride: is_array($pageContent) ? $pageContent : [],
            isPreview: $isPreview,
            locale: app()->getLocale(),
        );

        return view('cms.render', [
            'page' => $page,
            'content' => $pageContent,
            'renderedContent' => $renderedContent,
            'activeRevision' => $activeRevision,
            'isPreview' => $isPreview,
        ]);
    }

    public static function resolveCacheKey(?string $locale, ?string $slug, int $brandId = 0): string
    {
        $version = Page::cacheVersion();
        $brandVersion = Brand::cacheVersion();

        return 'cms_page_resolve_v'.$version.'_b'.$brandVersion.'_id'.$brandId.'_'.md5(($locale ?? '').'_'.($slug ?? ''));
    }

    protected function canPreviewPages(mixed $user): bool
    {
        if (! is_object($user)) {
            return false;
        }

        if (method_exists($user, 'isActive') && ! $user->isActive()) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'super-admin', 'admin'])) {
            return true;
        }

        return Gate::forUser($user)->allows('viewAny', Page::class)
            || (method_exists($user, 'can') && ($user->can('Update:Page') || $user->can('View:Page')));
    }

    /**
     * Resolves the Page model and active locale based on URL parameters.
     *
     * @return array{0: Page, 1: string|null}
     */
    protected function resolvePageAndLocale(?string $locale = null, ?string $slug = null, bool $includeHidden = false): array
    {
        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
        $page = null;
        $resolvedLocale = null;

        $baseQuery = fn () => Page::query()->when(! $includeHidden, fn ($q) => $q->published());

        // Step 1: Explicit locale prefix (e.g. /en/about, /en/services/web-design, or /en)
        if (in_array($locale, $supportedLocales, true)) {
            $resolvedLocale = $locale;
            App::setLocale($locale);
            $currentLocale = $locale;

            if (empty($slug) || $slug === '/' || $slug === 'home') {
                $page = $baseQuery()
                    ->where(function ($query) use ($currentLocale) {
                        $query->where('type', PageType::HOME->value)
                            ->orWhere("slug->{$currentLocale}", 'home');
                    })
                    ->first();
            } else {
                $cleanSlug = ltrim((string) $slug, '/');
                $page = $this->findPageByIndexedSlug($cleanSlug, $currentLocale, $includeHidden)
                    ?? $this->findPageByNestedSlugFallback($cleanSlug, $currentLocale, $includeHidden);
            }
        }

        // Step 2: Unprefixed slug or fallback cross-locale lookup
        if (! $page) {
            $targetSlug = ltrim((string) ($slug ?: $locale), '/');

            if (empty($targetSlug) || $targetSlug === '/' || $targetSlug === 'home') {
                $page = $baseQuery()
                    ->where('type', PageType::HOME->value)
                    ->first();
            }

            if (! $page) {
                $indexedMatch = $this->findPageByIndexedSlugAnyLocale($targetSlug, $supportedLocales, $includeHidden);

                if ($indexedMatch !== null) {
                    [$page, $resolvedLocale] = $indexedMatch;
                    if ($resolvedLocale) {
                        App::setLocale($resolvedLocale);
                    }
                } else {
                    foreach ($supportedLocales as $lang) {
                        $candidate = $this->findPageByNestedSlugFallback($targetSlug, $lang, $includeHidden);
                        if ($candidate) {
                            $page = $candidate;
                            $resolvedLocale = $lang;
                            App::setLocale($lang);
                            break;
                        }
                    }

                    if (! $page) {
                        throw (new ModelNotFoundException)->setModel(Page::class);
                    }
                }
            }
        }

        return [$page, $resolvedLocale];
    }

    protected function findPageByNestedSlugFallback(string $slugPath, string $locale, bool $includeHidden): ?Page
    {
        $cleanPath = trim($slugPath, '/');
        if ($cleanPath === '') {
            return null;
        }

        $segments = explode('/', $cleanPath);
        $leaf = end($segments);

        $candidates = Page::query()
            ->when(! $includeHidden, fn ($q) => $q->published())
            ->where("slug->{$locale}", $leaf)
            ->get();

        foreach ($candidates as $candidate) {
            if ($candidate->getNestedSlug($locale) === $cleanPath) {
                return $candidate;
            }
        }

        return null;
    }

    protected function findPageByIndexedSlug(string $slug, string $locale, bool $includeHidden): ?Page
    {
        try {
            if (! Schema::hasTable('cms_slugs')) {
                return null;
            }

            $slugRow = CmsSlug::where('sluggable_type', Page::class)
                ->where('locale', $locale)
                ->where('slug', trim($slug, '/'))
                ->first();

            if (! $slugRow) {
                return null;
            }

            return Page::query()
                ->whereKey($slugRow->sluggable_id)
                ->when(! $includeHidden, fn ($q) => $q->published())
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $supportedLocales
     * @return array{0: Page, 1: string|null}|null
     */
    protected function findPageByIndexedSlugAnyLocale(string $slug, array $supportedLocales, bool $includeHidden): ?array
    {
        try {
            if (! Schema::hasTable('cms_slugs')) {
                return null;
            }

            $rows = CmsSlug::where('sluggable_type', Page::class)
                ->where('slug', trim($slug, '/'))
                ->whereIn('locale', $supportedLocales)
                ->get();

            if ($rows->isEmpty()) {
                return null;
            }

            // Respect configured locale precedence
            $ordered = $rows->sortBy(fn (CmsSlug $row) => array_search($row->locale, $supportedLocales, true));

            foreach ($ordered as $row) {
                $page = Page::query()
                    ->whereKey($row->sluggable_id)
                    ->when(! $includeHidden, fn ($q) => $q->published())
                    ->first();

                if ($page) {
                    return [$page, $row->locale];
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }
}
