<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ is_dark_frontend_theme() ? 'dark' : '' }}" data-frontend-theme="{{ setting('frontend_theme', 'ocean') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="canonical" href="{{ $page->getUrl(app()->getLocale()) }}" />

    {{-- Multilingual Hreflang Tags --}}
    @foreach(active_locale_codes() as $lang)
        @if(!empty($page->getTranslation('slug', $lang, false)))
            <link rel="alternate" hreflang="{{ $lang }}" href="{{ $page->getUrl($lang) }}" />
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $page->getUrl(default_locale()) }}" />

    <title>{{ $page->getTranslation('title', app()->getLocale()) }} - {{ current_brand()?->name ?? 'Celios' }}</title>

    @php
        $activeTheme = app(\Celios\Core\Services\ThemeManager::class)->getActiveTheme();
        $themeCssUrl = $activeTheme?->getAssetUrl('css/theme.css') ?: asset('themes/starter-theme/assets/css/theme.css');
        $themeJsUrl = $activeTheme?->getAssetUrl('js/theme.js') ?: asset('themes/starter-theme/assets/js/theme.js');
    @endphp
    {{-- Global Styles & Fonts --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ $themeCssUrl }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js" @nonce></script>
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased min-h-screen flex flex-col">

    {{-- Theme Header / Navigation --}}
    @include('partials.nav', ['currentPage' => $page])

    {{-- Main Content --}}
    <main class="w-full flex-1 flex flex-col">
        <x-celios::content :content="$renderedContent ?? $content" :page="$page" :preview="(bool) ($isPreview ?? false)" />
    </main>

    {{-- Theme Footer & Cookie Consent --}}
    @include('partials.footer')
    @includeIf('partials.cookie-consent')

    <script src="{{ $themeJsUrl }}" @nonce></script>
</body>
</html>
