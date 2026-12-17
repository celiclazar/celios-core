<?php

namespace Celios\Core\Services\Seo;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\Brand;
use Celios\Core\Models\Category;
use Celios\Core\Models\Media;
use Celios\Core\Models\Page;
use Celios\Core\Models\Post;
use Celios\Core\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SeoService
{
    /**
     * Localized string-map keys stored inside the `seo` JSON column.
     *
     * @var array<int, string>
     */
    protected const TRANSLATABLE_SEO_KEYS = [
        'meta_title',
        'meta_description',
        'og_title',
        'og_description',
    ];

    /**
     * Resolve SEO metadata, OpenGraph tags, and JSON-LD for a CMS Page.
     *
     * @param  array<int, mixed>|null  $blocksOverride
     */
    public function resolveForPage(
        Page $page,
        ?string $locale = null,
        ?array $blocksOverride = null,
        bool $isPreview = false,
        bool $includeJsonLd = true,
        bool $includeAlternates = true,
    ): SeoData {
        $locale = $this->resolveLocale($locale);
        $defaultLocale = $this->defaultLocale();
        $availableLocales = $this->availableLocales();
        $brand = $this->currentBrand();
        $siteName = $this->siteName($brand);

        $pageTitle = (string) ($page->getTranslation('title', $locale, true) ?: $siteName);
        $defaultMetaTitle = strcasecmp($pageTitle, $siteName) === 0
            ? $siteName
            : $pageTitle.' - '.$siteName;
        $metaTitle = $page->getSeoTranslation('meta_title', $locale) ?: $defaultMetaTitle;

        $metaDescription = $page->getSeoTranslation('meta_description', $locale);
        if (blank($metaDescription) && $page->type === PageType::HOME && filled($brand?->description)) {
            $metaDescription = trim((string) $brand->description);
        }

        $canonical = $page->getSeoCanonicalOverride() ?: $page->getUrl($locale);

        $alternates = [];
        if ($includeAlternates) {
            foreach ($availableLocales as $lang) {
                if ($page->type === PageType::HOME || filled($page->getTranslation('slug', $lang, false))) {
                    $alternates[$lang] = $page->getUrl($lang);
                }
            }
            $xDefault = $alternates[$defaultLocale] ?? (reset($alternates) ?: $page->getUrl($locale));
            if (filled($xDefault)) {
                $alternates['x-default'] = $xDefault;
            }
        }

        $robots = $isPreview ? 'noindex, nofollow' : $page->getSeoRobots();

        $ogTitle = $page->getSeoTranslation('og_title', $locale) ?: $metaTitle;
        $ogDescription = $page->getSeoTranslation('og_description', $locale) ?: $metaDescription;
        $ogImage = $this->resolveOgImageUrl($page->getSeoOgImageId(), null, $brand);

        $jsonLd = [];
        if ($includeJsonLd) {
            $blocks = $blocksOverride !== null
                ? $blocksOverride
                : (is_array($page->content) ? $page->content : []);

            if ($org = $this->buildOrganizationSchema($brand, $siteName)) {
                $jsonLd[] = $org;
            }

            $jsonLd[] = $this->buildWebSiteSchema($siteName, $locale);

            if ($page->type !== PageType::HOME) {
                $breadcrumbs = [
                    ['name' => $siteName, 'url' => $this->homeUrl($locale)],
                ];

                $trail = $page->ancestorTrail();
                $lastIndex = count($trail) - 1;
                foreach ($trail as $idx => $ancestor) {
                    $crumbTitle = (string) ($ancestor->getTranslation('title', $locale, true) ?: $siteName);
                    $crumbUrl = $idx === $lastIndex ? $canonical : $ancestor->getUrl($locale);
                    $breadcrumbs[] = ['name' => $crumbTitle, 'url' => $crumbUrl];
                }

                $jsonLd[] = $this->buildBreadcrumbSchema($breadcrumbs);
            }

            if ($faqSchema = $this->buildFaqSchemaFromBlocks($blocks, $locale)) {
                $jsonLd[] = $faqSchema;
            }
        }

        return new SeoData(
            title: $metaTitle,
            description: $metaDescription,
            canonical: $canonical,
            alternates: $alternates,
            robots: $robots,
            ogType: 'website',
            ogTitle: $ogTitle,
            ogDescription: $ogDescription,
            ogImage: $ogImage,
            ogLocale: $this->toOgLocale($locale),
            ogSiteName: $siteName,
            twitterCard: filled($ogImage) ? 'summary_large_image' : 'summary',
            jsonLd: $jsonLd,
        );
    }

    /**
     * Resolve SEO metadata, OpenGraph tags, and JSON-LD for a Blog Post.
     */
    public function resolveForPost(
        Post $post,
        ?string $locale = null,
        bool $includeJsonLd = true,
        bool $includeAlternates = true,
    ): SeoData {
        $locale = $this->resolveLocale($locale);
        $defaultLocale = $this->defaultLocale();
        $availableLocales = $this->availableLocales();
        $brand = $this->currentBrand();
        $siteName = $this->siteName($brand);

        $postTitle = (string) ($post->getTranslation('title', $locale, true) ?: $siteName);
        $postExcerpt = $post->getTranslation('excerpt', $locale, true);
        $postBody = $post->getTranslation('body', $locale, true);
        $categoryTitle = $post->category?->getTranslation('title', $locale, true);

        $metaTitle = $post->getSeoTranslation('meta_title', $locale)
            ?: ($postTitle.' - '.__('blog.blog'));

        $metaDescription = $post->getSeoTranslation('meta_description', $locale);
        if (blank($metaDescription)) {
            $metaDescription = filled($postExcerpt)
                ? trim(strip_tags((string) $postExcerpt))
                : $this->excerptFromHtml((string) $postBody);
        }

        $canonical = $post->getSeoCanonicalOverride() ?: $post->getUrl($locale);

        $alternates = [];
        if ($includeAlternates) {
            foreach ($availableLocales as $lang) {
                $langSlug = $post->getTranslation('slug', $lang, false);
                if (filled($langSlug)) {
                    $alternates[$lang] = $post->getUrl($lang);
                }
            }
            $xDefault = $alternates[$defaultLocale] ?? (reset($alternates) ?: $post->getUrl($locale));
            if (filled($xDefault)) {
                $alternates['x-default'] = $xDefault;
            }
        }

        $robots = $post->getSeoRobots();
        $ogTitle = $post->getSeoTranslation('og_title', $locale) ?: $metaTitle;
        $ogDescription = $post->getSeoTranslation('og_description', $locale) ?: $metaDescription;
        $featuredUrl = $post->featuredImage?->url ?: null;
        $ogImage = $this->resolveOgImageUrl($post->getSeoOgImageId(), $featuredUrl, $brand);

        $articleMeta = array_filter([
            'published_time' => $post->published_at?->toIso8601String() ?? $post->created_at?->toIso8601String(),
            'modified_time' => $post->updated_at?->toIso8601String(),
            'author' => $post->author?->name,
            'section' => filled($categoryTitle) ? (string) $categoryTitle : null,
        ], static fn ($v) => filled($v));

        $jsonLd = [];
        if ($includeJsonLd) {
            $organization = $this->buildOrganizationSchema($brand, $siteName);
            if ($organization) {
                $jsonLd[] = $organization;
            }

            $jsonLd[] = $this->buildBlogPostingSchema(
                post: $post,
                headline: $postTitle,
                description: $metaDescription,
                canonical: $canonical,
                imageUrl: $ogImage,
                locale: $locale,
                siteName: $siteName,
                brand: $brand,
                categoryTitle: filled($categoryTitle) ? (string) $categoryTitle : null,
            );

            $breadcrumbs = [
                ['name' => $siteName, 'url' => $this->homeUrl($locale)],
                ['name' => __('blog.blog'), 'url' => url("/{$locale}/blog")],
            ];

            if ($post->category) {
                foreach ($this->categoryBreadcrumbTrail($post->category, $locale) as $crumb) {
                    $breadcrumbs[] = $crumb;
                }
            }

            $breadcrumbs[] = ['name' => $postTitle, 'url' => $canonical];
            $jsonLd[] = $this->buildBreadcrumbSchema($breadcrumbs);
        }

        return new SeoData(
            title: $metaTitle,
            description: $metaDescription,
            canonical: $canonical,
            alternates: $alternates,
            robots: $robots,
            ogType: 'article',
            ogTitle: $ogTitle,
            ogDescription: $ogDescription,
            ogImage: $ogImage,
            ogLocale: $this->toOgLocale($locale),
            ogSiteName: $siteName,
            twitterCard: filled($ogImage) ? 'summary_large_image' : 'summary',
            articleMeta: $articleMeta,
            jsonLd: $jsonLd,
        );
    }

    /**
     * Resolve SEO metadata, OpenGraph tags, and JSON-LD for the Blog index or a Category archive.
     */
    public function resolveForBlogIndex(
        ?Category $category = null,
        ?string $locale = null,
        bool $includeJsonLd = true,
        bool $includeAlternates = true,
    ): SeoData {
        $locale = $this->resolveLocale($locale);
        $defaultLocale = $this->defaultLocale();
        $availableLocales = $this->availableLocales();
        $brand = $this->currentBrand();
        $siteName = $this->siteName($brand);

        if ($category) {
            $catTitle = (string) ($category->getTranslation('title', $locale, true) ?: __('blog.blog'));
            $catDesc = $category->getTranslation('description', $locale, true);

            $metaTitle = $category->getSeoTranslation('meta_title', $locale)
                ?: ($catTitle.' - '.__('blog.blog'));

            $metaDescription = $category->getSeoTranslation('meta_description', $locale)
                ?: (filled($catDesc) ? trim(strip_tags((string) $catDesc)) : null);

            $canonical = $category->getSeoCanonicalOverride() ?: $category->getUrl($locale);

            $alternates = [];
            if ($includeAlternates) {
                foreach ($availableLocales as $lang) {
                    if (filled($category->getTranslation('slug', $lang, false))) {
                        $alternates[$lang] = $category->getUrl($lang);
                    }
                }
                $xDefault = $alternates[$defaultLocale] ?? (reset($alternates) ?: $category->getUrl($locale));
                if (filled($xDefault)) {
                    $alternates['x-default'] = $xDefault;
                }
            }

            $robots = $category->getSeoRobots();
            $ogTitle = $category->getSeoTranslation('og_title', $locale) ?: $metaTitle;
            $ogDescription = $category->getSeoTranslation('og_description', $locale) ?: $metaDescription;
            $ogImage = $this->resolveOgImageUrl($category->getSeoOgImageId(), null, $brand);

            $breadcrumbs = $includeJsonLd ? [
                ['name' => $siteName, 'url' => $this->homeUrl($locale)],
                ['name' => __('blog.blog'), 'url' => url("/{$locale}/blog")],
                ...$this->categoryBreadcrumbTrail($category, $locale),
            ] : [];
        } else {
            $metaTitle = (string) __('blog.blog');
            $metaDescription = filled($brand?->description) ? trim((string) $brand->description) : null;
            $canonical = url("/{$locale}/blog");

            $alternates = [];
            if ($includeAlternates) {
                foreach ($availableLocales as $lang) {
                    $alternates[$lang] = url("/{$lang}/blog");
                }
                $alternates['x-default'] = url("/{$defaultLocale}/blog");
            }

            $robots = null;
            $ogTitle = $metaTitle;
            $ogDescription = $metaDescription;
            $ogImage = $this->resolveOgImageUrl(null, null, $brand);

            $breadcrumbs = $includeJsonLd ? [
                ['name' => $siteName, 'url' => $this->homeUrl($locale)],
                ['name' => __('blog.blog'), 'url' => $canonical],
            ] : [];
        }

        $jsonLd = [];
        if ($includeJsonLd) {
            if ($org = $this->buildOrganizationSchema($brand, $siteName)) {
                $jsonLd[] = $org;
            }
            $jsonLd[] = $this->buildWebSiteSchema($siteName, $locale);
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $metaTitle,
                'url' => $canonical,
                'inLanguage' => $locale,
                ...($metaDescription ? ['description' => $metaDescription] : []),
            ];
            $jsonLd[] = $this->buildBreadcrumbSchema($breadcrumbs);
        }

        return new SeoData(
            title: $metaTitle,
            description: $metaDescription,
            canonical: $canonical,
            alternates: $alternates,
            robots: $robots,
            ogType: 'website',
            ogTitle: $ogTitle,
            ogDescription: $ogDescription,
            ogImage: $ogImage,
            ogLocale: $this->toOgLocale($locale),
            ogSiteName: $siteName,
            twitterCard: filled($ogImage) ? 'summary_large_image' : 'summary',
            jsonLd: $jsonLd,
        );
    }

    /**
     * Resolve SEO metadata for any supported Eloquent model.
     *
     * @param  array<int, mixed>|null  $blocksOverride
     */
    public function resolveForModel(
        ?Model $model = null,
        ?string $locale = null,
        ?array $blocksOverride = null,
        bool $isPreview = false,
        bool $includeJsonLd = true,
        bool $includeAlternates = true,
    ): SeoData {
        if ($model instanceof Page) {
            return $this->resolveForPage($model, $locale, $blocksOverride, $isPreview, $includeJsonLd, $includeAlternates);
        }

        if ($model instanceof Post) {
            return $this->resolveForPost($model, $locale, $includeJsonLd, $includeAlternates);
        }

        if ($model instanceof Category) {
            return $this->resolveForBlogIndex($model, $locale, $includeJsonLd, $includeAlternates);
        }

        return $this->resolveForBlogIndex(null, $locale, $includeJsonLd, $includeAlternates);
    }

    /**
     * Format a clean SEO payload for REST API v1 resources without triggering JSON-LD / hreflang N+1 queries.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(Model $model, ?string $locale = null): array
    {
        $locale = $this->resolveLocale($locale);
        $resolved = $this->resolveForModel($model, $locale, includeJsonLd: false, includeAlternates: false);

        $noindex = method_exists($model, 'isSeoNoindex') ? (bool) $model->isSeoNoindex() : false;
        $nofollow = method_exists($model, 'isSeoNofollow') ? (bool) $model->isSeoNofollow() : false;
        $excludeFromSitemap = method_exists($model, 'isExcludedFromSitemap') ? (bool) $model->isExcludedFromSitemap() : false;
        $ogImageId = method_exists($model, 'getSeoOgImageId') ? $model->getSeoOgImageId() : null;
        $robots = method_exists($model, 'getSeoRobots')
            ? ($model->getSeoRobots(includeDefault: true) ?? 'index, follow')
            : 'index, follow';

        return [
            'meta_title' => $resolved->title,
            'meta_description' => $resolved->description,
            'og_title' => $resolved->resolvedOgTitle(),
            'og_description' => $resolved->resolvedOgDescription(),
            'og_image_id' => $ogImageId,
            'og_image_url' => $resolved->ogImage,
            'canonical_url' => $resolved->canonical,
            'robots' => $robots,
            'noindex' => $noindex,
            'nofollow' => $nofollow,
            'exclude_from_sitemap' => $excludeFromSitemap,
        ];
    }

    /**
     * Validate whether a canonical URL is a safe http(s) URL or root-relative path.
     */
    public static function isValidCanonicalUrl(?string $value): bool
    {
        return self::normalizeCanonicalUrl($value) !== null;
    }

    /**
     * Sanitize and normalize a custom canonical URL to an absolute URL, or return null if invalid/empty.
     */
    public static function normalizeCanonicalUrl(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $safe = safe_url($trimmed, allowMailtoTel: false, fallback: '');
        if ($safe === '' || str_starts_with($safe, '#')) {
            return null;
        }

        // Root-relative internal path (e.g. /en/about or /pricing?plan=pro), rejecting whitespace and //host
        if (str_starts_with($safe, '/')) {
            if (str_starts_with($safe, '//') || preg_match('/\s/', $safe) === 1) {
                return null;
            }

            return url('/'.ltrim($safe, '/'));
        }

        // Strict absolute http(s) URL (normalize scheme casing)
        if (preg_match('/^https?:\/\//i', $safe) === 1) {
            $normalizedScheme = preg_replace_callback(
                '/^https?:/i',
                static fn (array $matches): string => strtolower($matches[0]),
                $safe
            ) ?? $safe;

            if (filter_var($normalizedScheme, FILTER_VALIDATE_URL) !== false) {
                return $normalizedScheme;
            }
        }

        return null;
    }

    /**
     * Deep-merge incoming SEO payload into existing stored SEO data so partial API updates preserve omitted fields.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    public static function mergeSeoPayload(array $existing, array $incoming): array
    {
        $merged = $existing;

        foreach ($incoming as $key => $value) {
            if (
                in_array($key, self::TRANSLATABLE_SEO_KEYS, true)
                && is_array($value)
                && is_array($merged[$key] ?? null)
            ) {
                $merged[$key] = array_merge($merged[$key], $value);
            } else {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    /**
     * Standard Laravel validation rules for the `seo` payload in API controllers.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function validationRules(): array
    {
        return [
            'seo' => ['nullable', 'array'],
            'seo.meta_title' => ['nullable', 'array'],
            'seo.meta_title.*' => ['nullable', 'string', 'max:255'],
            'seo.meta_description' => ['nullable', 'array'],
            'seo.meta_description.*' => ['nullable', 'string', 'max:500'],
            'seo.og_title' => ['nullable', 'array'],
            'seo.og_title.*' => ['nullable', 'string', 'max:255'],
            'seo.og_description' => ['nullable', 'array'],
            'seo.og_description.*' => ['nullable', 'string', 'max:500'],
            'seo.og_image_id' => ['nullable', 'string', 'max:36', Rule::exists((new Media)->getTable(), 'id')],
            'seo.canonical_url' => [
                'nullable',
                'string',
                'max:2048',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    if (! self::isValidCanonicalUrl($value)) {
                        $fail('The canonical URL must be a valid http(s) URL or root-relative path.');
                    }
                },
            ],
            'seo.noindex' => ['nullable', 'boolean'],
            'seo.nofollow' => ['nullable', 'boolean'],
            'seo.exclude_from_sitemap' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function buildOrganizationSchema(?Brand $brand, string $siteName): ?array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $brand?->company_name ?: $siteName,
            'url' => url('/'),
        ];

        $logo = $this->toAbsoluteUrl($brand?->logo_light_url ?: null);
        if (filled($logo)) {
            $schema['logo'] = $logo;
        }

        if (filled($brand?->email)) {
            $schema['email'] = $brand->email;
        }

        if (filled($brand?->phone)) {
            $schema['telephone'] = $brand->phone;
        }

        $addressParts = array_filter([
            'streetAddress' => $brand?->address,
            'addressLocality' => $brand?->city,
            'postalCode' => $brand?->postal_code,
            'addressCountry' => $brand?->country,
        ], static fn ($v) => filled($v));

        if ($addressParts !== []) {
            $schema['address'] = [
                '@type' => 'PostalAddress',
                ...$addressParts,
            ];
        }

        if (is_array($brand?->social_links) && $brand->social_links !== []) {
            $sameAs = [];
            foreach ($brand->social_links as $link) {
                if (! is_string($link)) {
                    continue;
                }
                $safe = safe_url($link, allowMailtoTel: false, fallback: '');
                if (str_starts_with($safe, 'http://') || str_starts_with($safe, 'https://')) {
                    $sameAs[] = $safe;
                }
            }
            if ($sameAs !== []) {
                $schema['sameAs'] = array_values(array_unique($sameAs));
            }
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildWebSiteSchema(string $siteName, string $locale): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $siteName,
            'url' => url('/'),
            'inLanguage' => $locale,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildBlogPostingSchema(
        Post $post,
        string $headline,
        ?string $description,
        string $canonical,
        ?string $imageUrl,
        string $locale,
        string $siteName,
        ?Brand $brand,
        ?string $categoryTitle,
    ): array {
        $publisher = [
            '@type' => 'Organization',
            'name' => $brand?->company_name ?: $siteName,
            'url' => url('/'),
        ];

        $logo = $this->toAbsoluteUrl($brand?->logo_light_url ?: null);
        if (filled($logo)) {
            $publisher['logo'] = [
                '@type' => 'ImageObject',
                'url' => $logo,
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $headline,
            'url' => $canonical,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonical,
            ],
            'inLanguage' => $locale,
            'publisher' => $publisher,
        ];

        if (filled($description)) {
            $schema['description'] = $description;
        }

        if (filled($imageUrl)) {
            $schema['image'] = [$imageUrl];
        }

        $publishedAt = $post->published_at ?? $post->created_at;
        if ($publishedAt) {
            $schema['datePublished'] = $publishedAt->toIso8601String();
        }

        $modifiedAt = $post->updated_at ?? $publishedAt;
        if ($modifiedAt) {
            $schema['dateModified'] = $modifiedAt->toIso8601String();
        }

        if ($post->author && filled($post->author->name)) {
            $schema['author'] = [
                '@type' => 'Person',
                'name' => $post->author->name,
            ];
        }

        if (filled($categoryTitle)) {
            $schema['articleSection'] = $categoryTitle;
        }

        return $schema;
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    protected function buildBreadcrumbSchema(array $items): array
    {
        $listItems = [];
        $position = 1;

        foreach ($items as $item) {
            if (blank($item['name'] ?? null) || blank($item['url'] ?? null)) {
                continue;
            }

            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => (string) $item['name'],
                'item' => (string) $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    /**
     * Extract FAQPage JSON-LD from any `faq_block` blocks on a page (including nested sections and section references).
     *
     * @param  array<int, mixed>  $blocks
     * @return array<string, mixed>|null
     */
    protected function buildFaqSchemaFromBlocks(array $blocks, string $locale): ?array
    {
        $faqItems = [];
        $visitedSectionIds = [];
        $this->collectFaqItems($blocks, $locale, $faqItems, $visitedSectionIds);

        if ($faqItems === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqItems,
        ];
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @param  array<int, array<string, mixed>>  $faqItems
     * @param  array<int, int>  $visitedSectionIds
     */
    protected function collectFaqItems(
        array $blocks,
        string $locale,
        array &$faqItems,
        array &$visitedSectionIds,
        int $depth = 0,
    ): void {
        if ($depth > 5) {
            return;
        }

        $defaultLocale = $this->defaultLocale();

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = $block['type'] ?? null;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if ($type === 'faq_block') {
                $items = is_array($data['items'] ?? null) ? $data['items'] : [];
                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $question = $this->resolveLocalizedValue($item['question'] ?? null, $locale, $defaultLocale);
                    $answer = $this->resolveLocalizedValue($item['answer'] ?? null, $locale, $defaultLocale);

                    if (filled($question) && filled($answer)) {
                        $faqItems[] = [
                            '@type' => 'Question',
                            'name' => trim(strip_tags((string) $question)),
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => trim(strip_tags((string) $answer)),
                            ],
                        ];
                    }
                }
            } elseif ($type === 'custom_section' && is_array($data['columns'] ?? null)) {
                foreach ($data['columns'] as $column) {
                    if (is_array($column) && is_array($column['blocks'] ?? null)) {
                        $this->collectFaqItems($column['blocks'], $locale, $faqItems, $visitedSectionIds, $depth + 1);
                    }
                }
            } elseif ($type === 'section_reference' && ! empty($data['section_id'])) {
                $sectionId = (int) $data['section_id'];
                if ($sectionId > 0 && ! in_array($sectionId, $visitedSectionIds, true)) {
                    $visitedSectionIds[] = $sectionId;
                    try {
                        $section = Section::query()->where('is_active', true)->find($sectionId);
                        if ($section && is_array($section->columns)) {
                            foreach ($section->columns as $column) {
                                if (is_array($column) && is_array($column['blocks'] ?? null)) {
                                    $this->collectFaqItems($column['blocks'], $locale, $faqItems, $visitedSectionIds, $depth + 1);
                                }
                            }
                        }
                    } catch (\Throwable) {
                        // Ignore DB lookup errors during early boots/tests
                    }
                }
            }
        }
    }

    /**
     * @return array<int, array{name: string, url: string}>
     */
    protected function categoryBreadcrumbTrail(Category $category, string $locale): array
    {
        $trail = [];
        $visited = [];
        $current = $category;

        while ($current !== null && count($visited) < 10) {
            $id = (int) $current->getKey();
            if (in_array($id, $visited, true)) {
                break;
            }
            $visited[] = $id;

            $title = (string) ($current->getTranslation('title', $locale, true) ?: '');
            if ($title !== '') {
                $trail[] = [
                    'name' => $title,
                    'url' => $current->getUrl($locale),
                ];
            }

            if ($current->parent_id) {
                $current = $current->relationLoaded('parent') ? $current->parent : $current->parent()->first();
            } else {
                $current = null;
            }
        }

        return array_reverse($trail);
    }

    protected function resolveOgImageUrl(?string $ogImageId, ?string $fallbackUrl, ?Brand $brand): ?string
    {
        if (filled($ogImageId)) {
            try {
                $media = Media::query()->find($ogImageId);
                if ($media && filled($media->url)) {
                    return $this->toAbsoluteUrl($media->url);
                }
            } catch (\Throwable) {
                // Ignore media lookup error
            }
        }

        if (filled($fallbackUrl)) {
            return $this->toAbsoluteUrl($fallbackUrl);
        }

        if ($brand && filled($brand->default_og_image_url)) {
            return $this->toAbsoluteUrl($brand->default_og_image_url);
        }

        if ($brand && filled($brand->logo_light_url)) {
            return $this->toAbsoluteUrl($brand->logo_light_url);
        }

        return null;
    }

    protected function toAbsoluteUrl(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        return url('/'.ltrim($trimmed, '/'));
    }

    protected function resolveLocalizedValue(mixed $value, string $locale, string $defaultLocale): ?string
    {
        if (is_string($value)) {
            return trim($value) !== '' ? trim($value) : null;
        }

        if (! is_array($value)) {
            return null;
        }

        $candidate = $value[$locale] ?? $value[$defaultLocale] ?? reset($value) ?: null;

        return is_string($candidate) && trim($candidate) !== '' ? trim($candidate) : null;
    }

    protected function excerptFromHtml(string $html, int $limit = 160): ?string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if ($plain === '') {
            return null;
        }

        return Str::limit($plain, $limit, '...');
    }

    protected function resolveLocale(?string $locale): string
    {
        return filled($locale) ? (string) $locale : app()->getLocale();
    }

    protected function defaultLocale(): string
    {
        return function_exists('default_locale')
            ? default_locale()
            : (string) config('locales.default', 'sr');
    }

    /**
     * @return array<int, string>
     */
    protected function availableLocales(): array
    {
        return function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
    }

    protected function currentBrand(): ?Brand
    {
        try {
            return function_exists('current_brand') ? current_brand() : Brand::current();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function siteName(?Brand $brand): string
    {
        if ($brand && filled($brand->name)) {
            return (string) $brand->name;
        }

        $settingName = function_exists('setting') ? setting('site_name', 'Celios CMS') : 'Celios CMS';

        return filled($settingName) ? (string) $settingName : 'Celios CMS';
    }

    protected function homeUrl(string $locale): string
    {
        return $locale === $this->defaultLocale() ? url('/') : url("/{$locale}");
    }

    protected function toOgLocale(string $locale): string
    {
        $normalized = strtolower(str_replace('-', '_', $locale));

        if (str_contains($normalized, '_')) {
            [$lang, $region] = explode('_', $normalized, 2);

            return $lang.'_'.strtoupper($region);
        }

        return match ($normalized) {
            'sr' => 'sr_RS',
            'en' => 'en_US',
            'it' => 'it_IT',
            'de' => 'de_DE',
            'fr' => 'fr_FR',
            'es' => 'es_ES',
            'hr' => 'hr_HR',
            'bs' => 'bs_BA',
            'sl' => 'sl_SI',
            default => $normalized.'_'.strtoupper($normalized),
        };
    }
}
