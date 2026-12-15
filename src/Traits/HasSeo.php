<?php

namespace Celios\Core\Traits;

use Celios\Core\Services\Seo\SeoService;

trait HasSeo
{
    /**
     * Get the normalized raw SEO array stored on the model.
     *
     * @return array<string, mixed>
     */
    public function getSeoData(): array
    {
        $seo = $this->getAttribute('seo');

        return is_array($seo) ? $seo : [];
    }

    /**
     * Resolve a localized SEO field (e.g. meta_title, meta_description, og_title, og_description).
     */
    public function getSeoTranslation(string $key, ?string $locale = null, bool $useFallback = true): ?string
    {
        $seo = $this->getSeoData();
        $value = $seo[$key] ?? null;

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed !== '' ? $trimmed : null;
        }

        if (! is_array($value)) {
            return null;
        }

        $locale = $locale ?? app()->getLocale();
        $localized = $value[$locale] ?? null;

        if (is_string($localized) && trim($localized) !== '') {
            return trim($localized);
        }

        if (! $useFallback) {
            return null;
        }

        $defaultLocale = function_exists('default_locale')
            ? default_locale()
            : (string) config('locales.default', 'sr');

        $fallback = $value[$defaultLocale] ?? null;

        if (is_string($fallback) && trim($fallback) !== '') {
            return trim($fallback);
        }

        return null;
    }

    public function isSeoNoindex(): bool
    {
        return (bool) ($this->getSeoData()['noindex'] ?? false);
    }

    public function isSeoNofollow(): bool
    {
        return (bool) ($this->getSeoData()['nofollow'] ?? false);
    }

    /**
     * Whether this record should be omitted from sitemap.xml.
     * Any `noindex` page/post/category is automatically excluded from the sitemap.
     */
    public function isExcludedFromSitemap(): bool
    {
        $seo = $this->getSeoData();

        return (bool) ($seo['exclude_from_sitemap'] ?? false) || (bool) ($seo['noindex'] ?? false);
    }

    /**
     * Build the robots directive string when non-default directives are enabled, or null when index/follow.
     */
    public function getSeoRobots(bool $includeDefault = false): ?string
    {
        $noindex = $this->isSeoNoindex();
        $nofollow = $this->isSeoNofollow();

        if (! $noindex && ! $nofollow) {
            return $includeDefault ? 'index, follow' : null;
        }

        return ($noindex ? 'noindex' : 'index').', '.($nofollow ? 'nofollow' : 'follow');
    }

    /**
     * Get the custom canonical URL override (sanitized and normalized to an absolute URL), or null.
     */
    public function getSeoCanonicalOverride(): ?string
    {
        $raw = $this->getSeoData()['canonical_url'] ?? null;

        return SeoService::normalizeCanonicalUrl(is_string($raw) ? $raw : null);
    }

    /**
     * Merge incoming SEO attributes with existing stored SEO data without wiping omitted fields/locales.
     *
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    public function mergeSeoData(array $incoming): array
    {
        return SeoService::mergeSeoPayload($this->getSeoData(), $incoming);
    }

    public function getSeoOgImageId(): ?string
    {
        $id = $this->getSeoData()['og_image_id'] ?? null;

        if (is_string($id) && trim($id) !== '') {
            return trim($id);
        }

        if (is_int($id) && $id > 0) {
            return (string) $id;
        }

        return null;
    }

    /**
     * Resolve structured SEO metadata for API responses.
     *
     * @return array<string, mixed>
     */
    public function getSeoApiPayload(?string $locale = null): array
    {
        return app(SeoService::class)->toApiArray($this, $locale);
    }
}
