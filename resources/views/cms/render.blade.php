@php
    $currentLocale = app()->getLocale();
    $defaultLocale = function_exists('default_locale') ? default_locale() : config('locales.default', 'sr');
    $availableLocales = function_exists('active_locale_codes') ? active_locale_codes() : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
    $isPreviewMode = (bool) ($isPreview ?? false);
    $rendered = $renderedContent ?? app(\Celios\Core\Rendering\ContentRenderer::class)->renderPage(
        page: $page,
        blocksOverride: is_array($content ?? null) ? $content : [],
        isPreview: $isPreviewMode,
        locale: $currentLocale,
    );
    $needsSlider = $rendered->needsSlider();
    $needsLightbox = $rendered->needsLightbox();
    $pageBlocks = is_array($content ?? null) && $content !== [] ? $content : (is_array($page->content ?? null) ? $page->content : []);
    $hasCosmicHero = collect($pageBlocks)->contains(fn ($block): bool => is_array($block) && ($block['type'] ?? null) === 'hero_showcase');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" class="{{ is_dark_frontend_theme() ? 'dark' : '' }}" data-frontend-theme="{{ setting('frontend_theme', 'ocean') }}">
<head>
    {{-- Canonical URL aligned with SitemapGenerator and Page::getUrl() --}}
    <link rel="canonical" href="{{ $page->getUrl($currentLocale) }}" />

    {{-- Multilingual Hreflang Tags --}}
    @foreach($availableLocales as $lang)
        @if(!empty($page->getTranslation('slug', $lang, false)))
            <link rel="alternate" hreflang="{{ $lang }}" href="{{ $page->getUrl($lang) }}" />
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $page->getUrl($defaultLocale) }}" />

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.brand-head')

    <title>{{ $page->getTranslation('title', $currentLocale) }}</title>

    @include('partials.frontend-assets', ['needsSlider' => $needsSlider, 'needsLightbox' => $needsLightbox])
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased min-h-screen flex flex-col selection:bg-primary-fixed selection:text-on-primary-fixed">

@if($isPreviewMode)
    <div class="sticky top-0 z-50 bg-amber-500 text-amber-950 px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium flex flex-wrap items-center justify-between gap-2 shadow-md">
        <div class="flex items-center space-x-2 min-w-0">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span class="truncate">
                @if(!empty($activeRevision))
                    {{ __('fields.preview_revision_mode', [
                        'date' => $activeRevision->created_at->format('d.m.Y H:i'),
                        'author' => $activeRevision->user?->name ?? 'System'
                    ]) }}
                @else
                    {{ __('fields.preview_draft_mode') }}
                @endif
            </span>
        </div>
        <a href="{{ route('filament.admin.resources.pages.edit', ['record' => $page->id]) }}" class="inline-flex items-center px-2.5 sm:px-3 py-1 bg-amber-900 text-white rounded text-xs font-semibold hover:bg-amber-950 transition shrink-0">
            {{ __('actions.back_to_editor') }} &rarr;
        </a>
    </div>
@endif

{{-- Navigation --}}
@include('partials.nav', ['currentPage' => $page])

{{-- Main Page Content --}}
<main class="w-full flex-1 flex flex-col relative {{ $hasCosmicHero ? 'overflow-x-clip' : '' }}">
    @if($hasCosmicHero)
        @include('partials.cosmic-backdrop')
    @endif
    <div class="relative z-10 w-full flex-1 flex flex-col">
        <x-celios::content :content="$rendered" />
    </div>
</main>

{{-- Footer --}}
@include('partials.footer')

@if($needsSlider)
    <script src="https://cdn.jsdelivr.net/npm/swiper@11.2.6/swiper-bundle.min.js" @nonce></script>
@endif
@if($needsLightbox)
    <script src="https://cdn.jsdelivr.net/npm/glightbox@3.3.1/dist/js/glightbox.min.js" @nonce></script>
@endif

@if($needsSlider || $needsLightbox)
<script @nonce>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof GLightbox === 'function') {
            GLightbox({ selector: '.glightbox' });
        }

        if (typeof Swiper === 'function') {
            document.querySelectorAll('.main-slider').forEach(function (element) {
                const isAutoplay = element.getAttribute('data-autoplay') === 'true';

                new Swiper(element, {
                    loop: true,
                    autoplay: isAutoplay ? { delay: 5000, disableOnInteraction: false } : false,
                    pagination: { el: '.swiper-pagination', clickable: true },
                    navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
                });
            });
        }
    });
</script>
@endif
</body>
</html>
