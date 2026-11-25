<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\Brand;
use Celios\Core\Models\Page;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

class CmsPageController extends Controller
{
    public function home()
    {
        $defaultLocale = config('locales.default', 'sr');

        return $this->render($defaultLocale, 'home');
    }

    public function fallback(Request $request)
    {
        $path = trim($request->path(), '/');

        return $this->render(null, $path);
    }

    public function render($locale = null, $slug = null)
    {
        $isPreview = request()->has('preview') && auth()->check();

        if ($isPreview) {
            [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug);
        } else {
            try {
                $version = Page::cacheVersion();
                $brandVersion = Brand::cacheVersion();
                $cacheKey = 'cms_page_resolve_v'.$version.'_b'.$brandVersion.'_'.md5(($locale ?? '').'_'.($slug ?? ''));
                $cached = Cache::get($cacheKey);

                if (
                    $cached !== null
                    && (! is_array($cached) || ! isset($cached['attributes']) || ! is_array($cached['attributes']))
                ) {
                    Cache::forget($cacheKey);
                    $cached = null;
                }

                if (is_array($cached)) {
                    $page = (new Page)->newFromBuilder($cached['attributes']);
                    $resolvedLocale = is_string($cached['locale'] ?? null) ? $cached['locale'] : null;
                } else {
                    [$page, $resolvedLocale] = $this->resolvePageAndLocale($locale, $slug);

                    Cache::put($cacheKey, [
                        'attributes' => $page->getAttributes(),
                        'locale' => $resolvedLocale,
                    ], 86400);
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

        // KORAK 4: Preview logika i slanje u Blade
        $activeRevision = null;
        $pageContent = $page->content;

        if ($isPreview) {
            if (request()->filled('revision_id')) {
                $activeRevision = $page->revisions()->with('user')->find(request('revision_id'));
                if ($activeRevision) {
                    $pageContent = $activeRevision->content;
                }
            } else {
                $pageContent = $page->draft_content ?? $page->content;
            }
        }

        return view('cms.render', [
            'page' => $page,
            'content' => $pageContent,
            'activeRevision' => $activeRevision,
        ]);
    }

    /**
     * Resolves the Page model and active locale based on URL parameters.
     *
     * @return array{0: Page, 1: string|null}
     */
    protected function resolvePageAndLocale(?string $locale = null, ?string $slug = null): array
    {
        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
        $page = null;
        $resolvedLocale = null;

        // KORAK 1: Ako je eksplicitno prosleđen jezik kao prvi parametar (npr. /en/test ili /en)
        if (in_array($locale, $supportedLocales)) {
            $resolvedLocale = $locale;
            App::setLocale($locale);
            $currentLocale = $locale;

            if (empty($slug) || $slug === '/' || $slug === 'home') {
                $page = Page::where('is_visible', true)
                    ->where(function ($query) use ($currentLocale) {
                        $query->where('type', PageType::HOME->value)
                            ->orWhere("slug->{$currentLocale}", 'home');
                    })
                    ->first();
            } else {
                $page = Page::where('is_visible', true)
                    ->where("slug->{$currentLocale}", $slug)
                    ->first();
            }
        }

        // KORAK 2: Ako jezik NIJE prosleđen (npr. samo /test ili /proba) OR prva pretraga nije uspela
        if (! $page) {
            $targetSlug = $slug ?: $locale;

            if (empty($targetSlug) || $targetSlug === '/' || $targetSlug === 'home') {
                $page = Page::where('is_visible', true)
                    ->where('type', PageType::HOME->value)
                    ->first();
            }

            if (! $page) {
                // PAMETNA PRETRAGA: Tražimo slug kroz SVE jezike u bazi odjednom
                $page = Page::where('is_visible', true)
                    ->where(function ($query) use ($targetSlug, $supportedLocales) {
                        foreach ($supportedLocales as $lang) {
                            $query->orWhere("slug->{$lang}", $targetSlug);
                        }
                    })
                    ->firstOrFail();

                // KORAK 3: Kada pronađemo stranicu, detektujemo na kom jeziku je pronađen slug
                // i prebacujemo ceo sajt na taj jezik!
                foreach ($supportedLocales as $lang) {
                    if ($page->getTranslation('slug', $lang) === $targetSlug) {
                        $resolvedLocale = $lang;
                        App::setLocale($lang);
                        break;
                    }
                }
            }
        }

        return [$page, $resolvedLocale];
    }
}
