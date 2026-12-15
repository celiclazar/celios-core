<?php

namespace Celios\Core\Filament\Helpers;

use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Illuminate\Contracts\View\View;

class SeoSchemaHelper
{
    /**
     * Reusable collapsible SEO & OpenGraph section for Page, Post, and Category Filament forms.
     */
    public static function make(
        string $fallbackTitleField = 'title',
        ?string $fallbackDescriptionField = null,
        string $urlPrefix = '',
        string $directory = 'seo',
    ): Section {
        return Section::make(fn () => __('seo.section_title'))
            ->description(fn () => __('seo.section_description'))
            ->icon('heroicon-o-magnifying-glass')
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->schema([
                Tabs::make('seo_translations_tabs')
                    ->tabs(
                        TranslatableTabs::make(function (string $lang) use ($fallbackTitleField, $fallbackDescriptionField, $urlPrefix): array {
                            return [
                                TextInput::make("seo.meta_title.{$lang}")
                                    ->label(fn () => __('seo.meta_title').' ('.strtoupper($lang).')')
                                    ->helperText(fn () => __('seo.meta_title_helper'))
                                    ->maxLength(255)
                                    ->live(debounce: 300)
                                    ->hint(function (?string $state): string {
                                        $len = mb_strlen(trim((string) $state));

                                        return __('seo.chars_count', ['count' => $len, 'recommended' => 60]);
                                    })
                                    ->hintColor(function (?string $state): string {
                                        $len = mb_strlen(trim((string) $state));
                                        if ($len === 0) {
                                            return 'gray';
                                        }
                                        if ($len <= 60) {
                                            return 'success';
                                        }

                                        return $len <= 70 ? 'warning' : 'danger';
                                    }),

                                Textarea::make("seo.meta_description.{$lang}")
                                    ->label(fn () => __('seo.meta_description').' ('.strtoupper($lang).')')
                                    ->helperText(fn () => __('seo.meta_description_helper'))
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->live(debounce: 300)
                                    ->hint(function (?string $state): string {
                                        $len = mb_strlen(trim((string) $state));

                                        return __('seo.chars_count', ['count' => $len, 'recommended' => 160]);
                                    })
                                    ->hintColor(function (?string $state): string {
                                        $len = mb_strlen(trim((string) $state));
                                        if ($len === 0) {
                                            return 'gray';
                                        }
                                        if ($len >= 100 && $len <= 160) {
                                            return 'success';
                                        }

                                        return $len <= 180 ? 'warning' : 'danger';
                                    }),

                                Placeholder::make("seo_serp_preview_{$lang}")
                                    ->label(fn () => __('seo.serp_preview').' ('.strtoupper($lang).')')
                                    ->content(function (callable $get) use ($lang, $fallbackTitleField, $fallbackDescriptionField, $urlPrefix): View {
                                        $metaTitle = trim((string) ($get("seo.meta_title.{$lang}") ?? ''));
                                        $fallbackTitle = trim((string) ($get("{$fallbackTitleField}.{$lang}") ?? ''));
                                        $brandName = current_brand()?->name ?: setting('site_name', 'Celios CMS');
                                        $resolvedTitle = $metaTitle !== '' ? $metaTitle : ($fallbackTitle !== '' ? $fallbackTitle : (string) $brandName);

                                        $metaDesc = trim((string) ($get("seo.meta_description.{$lang}") ?? ''));
                                        $fallbackDesc = $fallbackDescriptionField
                                            ? trim(strip_tags((string) ($get("{$fallbackDescriptionField}.{$lang}") ?? '')))
                                            : '';
                                        $resolvedDesc = $metaDesc !== '' ? $metaDesc : $fallbackDesc;

                                        $canonicalOverride = trim((string) ($get('seo.canonical_url') ?? ''));
                                        if ($canonicalOverride !== '') {
                                            $resolvedUrl = str_starts_with($canonicalOverride, 'http')
                                                ? $canonicalOverride
                                                : url('/'.ltrim($canonicalOverride, '/'));
                                        } else {
                                            $slug = ltrim(trim((string) ($get("slug.{$lang}") ?? '')), '/');
                                            $defaultLocale = function_exists('default_locale')
                                                ? default_locale()
                                                : (string) config('locales.default', 'sr');

                                            $prefix = trim($urlPrefix, '/');
                                            if ($prefix !== '') {
                                                $resolvedUrl = url("/{$lang}/{$prefix}".($slug !== '' ? "/{$slug}" : ''));
                                            } elseif ($slug === '' || $slug === 'home') {
                                                $resolvedUrl = $lang === $defaultLocale ? url('/') : url("/{$lang}");
                                            } else {
                                                $resolvedUrl = $lang === $defaultLocale ? url("/{$slug}") : url("/{$lang}/{$slug}");
                                            }
                                        }

                                        return view('celios::filament.components.seo-serp-preview', [
                                            'title' => $resolvedTitle,
                                            'description' => $resolvedDesc,
                                            'url' => $resolvedUrl,
                                        ]);
                                    }),
                            ];
                        })
                    ),

                Grid::make(2)
                    ->schema([
                        CuratorPicker::make('seo.og_image_id')
                            ->label(fn () => __('seo.og_image'))
                            ->helperText(fn () => __('seo.og_image_helper'))
                            ->buttonLabel(fn () => __('fields.choose_picture'))
                            ->directory($directory)
                            ->nullable(),

                        TextInput::make('seo.canonical_url')
                            ->label(fn () => __('seo.canonical_url'))
                            ->helperText(fn () => __('seo.canonical_url_helper'))
                            ->placeholder('https://example.com/... ili /putanja')
                            ->maxLength(2048)
                            ->live(onBlur: true)
                            ->rule(function (): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail): void {
                                    if (! is_string($value) || trim($value) === '') {
                                        return;
                                    }

                                    $safe = safe_url(trim($value), allowMailtoTel: false, fallback: '');
                                    if ($safe === '' || str_starts_with($safe, '#')) {
                                        $fail(__('validation.url', ['attribute' => __('seo.canonical_url')]));
                                    }
                                };
                            }),
                    ]),

                Grid::make(3)
                    ->schema([
                        Toggle::make('seo.noindex')
                            ->label(fn () => __('seo.noindex'))
                            ->helperText(fn () => __('seo.noindex_helper'))
                            ->default(false)
                            ->inline(false),

                        Toggle::make('seo.nofollow')
                            ->label(fn () => __('seo.nofollow'))
                            ->helperText(fn () => __('seo.nofollow_helper'))
                            ->default(false)
                            ->inline(false),

                        Toggle::make('seo.exclude_from_sitemap')
                            ->label(fn () => __('seo.exclude_from_sitemap'))
                            ->helperText(fn () => __('seo.exclude_from_sitemap_helper'))
                            ->default(false)
                            ->inline(false),
                    ]),
            ]);
    }
}
