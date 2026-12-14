@inject('menuResolver', 'Celios\Core\Services\MenuResolverService')

@php
    $headerItems = collect($menuResolver->getMenuForLocation('primary') ?? []);
    $locale = app()->getLocale();
    $defaultLocale = function_exists('default_locale') ? default_locale() : config('locales.default', 'sr');
    $brand = current_brand();
    $hasCustomLogo = $brand?->hasCustomLogo() ?? false;
    $brandName = $brand?->name ?: 'Celios';
    $navLocales = function_exists('active_locales') ? active_locales() : ['sr' => 'Srpski', 'en' => 'English'];

    $rawCtaLabel = setting('header_cta_label', '');
    $ctaLabel = '';
    if (is_string($rawCtaLabel) && trim($rawCtaLabel) !== '') {
        $decodedCta = json_decode($rawCtaLabel, true);
        if (is_array($decodedCta)) {
            $ctaLabel = trim((string) ($decodedCta[$locale] ?? $decodedCta[$defaultLocale] ?? (reset($decodedCta) ?: '')));
        } else {
            $ctaLabel = trim($rawCtaLabel);
        }
    }

    $rawCtaUrl = trim((string) setting('header_cta_url', ''));
    $ctaUrl = $rawCtaUrl !== '' ? safe_url($rawCtaUrl, allowMailtoTel: true, fallback: '') : '';
    $ctaNewTab = (bool) setting('header_cta_new_tab', '0');
    $hasHeaderCta = $ctaLabel !== '' && $ctaUrl !== '';
@endphp

<!-- TOP HEADER / NAVIGATION -->
<header class="sticky top-0 z-50 w-full bg-surface/90 backdrop-blur-xl border-b border-surface-container-high/70 transition-colors" x-data="{ mobileMenuOpen: false }">
    <div class="max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg py-5 flex items-center justify-between gap-4">

        <!-- Brand Wordmark / Logo -->
        <a aria-label="{{ $brand?->name ?? 'Home' }}" class="inline-flex items-center gap-2.5 shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded-md" href="{{ url('/' . $locale) }}">
            @if($hasCustomLogo && $brand?->logo_light_url)
                <img src="{{ $brand->logo_light_url }}" alt="{{ $brand->name }}" class="h-8 w-auto max-w-[180px] object-contain dark:hidden" />
                <img src="{{ $brand->logo_dark_url ?: $brand->logo_light_url }}" alt="{{ $brand->name }}" class="h-8 w-auto max-w-[180px] object-contain brand-logo-ambient hidden dark:block" />
                @if($brand?->name)
                    <span class="text-xl font-semibold tracking-[-0.02em] text-on-surface">
                        {{ $brand->name }}
                    </span>
                @endif
            @else
                <span class="text-xl font-semibold tracking-[-0.02em] text-on-surface">
                    {{ $brandName }}
                </span>
            @endif
        </a>

        <!-- Center Navigation Links (Dynamic CMS Menu with Fallback) -->
        <nav aria-label="Primary" class="hidden md:flex items-center gap-8 text-sm text-on-surface-variant">
            @if($headerItems->isNotEmpty())
                @foreach($headerItems as $item)
                    @if(!empty($item['children']))
                        {{-- Dropdown item --}}
                        <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                            <button @click="open = !open"
                                    type="button"
                                    class="inline-flex items-center gap-1 hover:text-on-surface transition-colors duration-200 py-1 focus:outline-none cursor-pointer">
                                <span>{{ $item['title'] }}</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            {{-- Dropdown panel --}}
                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 z-50 mt-2 w-56 origin-top-left rounded-xl bg-surface-container-low/95 backdrop-blur-xl p-1.5 shadow-xl border border-surface-container-high/80 focus:outline-none"
                                 style="display: none;">
                                @if($item['url'] && $item['url'] !== '#')
                                    <a href="{{ $item['url'] }}"
                                       target="{{ $item['target'] ?? '_self' }}"
                                       class="block rounded-lg px-3 py-2 text-xs font-semibold text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors border-b border-surface-container-high/50 mb-1">
                                        {{ $item['title'] }} &rarr;
                                    </a>
                                @endif

                                @foreach($item['children'] as $child)
                                    <a href="{{ $child['url'] }}"
                                       target="{{ $child['target'] ?? '_self' }}"
                                       class="block rounded-lg px-3 py-2 text-sm text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
                                        {{ $child['title'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        {{-- Standard link --}}
                        <a href="{{ $item['url'] }}"
                           target="{{ $item['target'] ?? '_self' }}"
                           class="hover:text-on-surface transition-colors duration-200 py-1">
                            {{ $item['title'] }}
                        </a>
                    @endif
                @endforeach
            @else
                {{-- Default Section Anchor Links --}}
                <a class="hover:text-on-surface transition-colors duration-200 py-1" href="#features">{{ $locale === 'sr' ? 'Mogućnosti' : ($locale === 'it' ? 'Funzionalità' : 'Features') }}</a>
                <a class="hover:text-on-surface transition-colors duration-200 py-1" href="#work">{{ $locale === 'sr' ? 'Naš rad' : ($locale === 'it' ? 'Progetti' : 'Our work') }}</a>
                <a class="hover:text-on-surface transition-colors duration-200 py-1" href="#how">{{ $locale === 'sr' ? 'Kako radi' : ($locale === 'it' ? 'Come funziona' : 'How it works') }}</a>
                <a class="hover:text-on-surface transition-colors duration-200 py-1" href="#about">{{ $locale === 'sr' ? 'O nama' : ($locale === 'it' ? 'Chi siamo' : 'About') }}</a>
            @endif
        </nav>

        <!-- Right Utility Actions -->
        <div class="flex items-center gap-3 sm:gap-4 shrink-0">
            @if(count($navLocales) > 1)
                <!-- Language Switcher Dynamic -->
                <div class="flex items-center gap-0.5 p-0.5 rounded-lg bg-surface-container-low border border-surface-container-high/70">
                    @foreach($navLocales as $code => $labelName)
                        @php
                            $codeUpper = strtoupper($code);
                            if (isset($currentPost)) {
                                $localizedSlug = $currentPost->getTranslation('slug', $code);
                                $langUrl = !empty($localizedSlug) ? url("/{$code}/blog/{$localizedSlug}") : url("/{$code}/blog");
                            } elseif (isset($currentCategory) && $currentCategory) {
                                $langUrl = $currentCategory->getUrl($code);
                            } elseif (isset($isBlogIndex) && $isBlogIndex) {
                                $langUrl = url("/{$code}/blog");
                            } elseif (isset($currentPage) && method_exists($currentPage, 'getTranslation')) {
                                $localizedSlug = $currentPage->getTranslation('slug', $code);
                                $langUrl = !empty($localizedSlug) ? url("/{$code}/{$localizedSlug}") : url("/{$code}");
                            } else {
                                $langUrl = route('language.switch', ['locale' => $code]);
                            }

                            if (request()->has('preview')) {
                                $langUrl .= (str_contains($langUrl, '?') ? '&' : '?') . 'preview=true';
                            }
                        @endphp
                        <a href="{{ $langUrl }}"
                           class="px-2 py-1 rounded-md text-xs tracking-wide transition-colors duration-200 {{ $locale === $code ? 'bg-surface-container-lowest dark:bg-surface-container-high text-on-surface font-semibold' : 'text-on-surface-variant hover:text-on-surface font-medium' }}">{{ $codeUpper }}</a>
                    @endforeach
                </div>
            @endif

            @if($hasHeaderCta)
                <!-- Optional Header CTA Button -->
                <a href="{{ $ctaUrl }}"
                   @if($ctaNewTab) target="_blank" rel="noopener noreferrer" @endif
                   class="hidden sm:inline-flex items-center justify-center bg-on-surface text-surface font-semibold text-sm px-[18px] py-2.5 rounded-lg transition-all duration-200 hover:-translate-y-px hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    {{ $ctaLabel }}
                </a>
            @endif

            <!-- Mobile Hamburger Button -->
            <button @click="mobileMenuOpen = !mobileMenuOpen"
                    type="button"
                    class="md:hidden inline-flex items-center justify-center p-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low focus:outline-none cursor-pointer transition-colors"
                    aria-label="Toggle Navigation Menu"
                    :aria-expanded="mobileMenuOpen.toString()">
                <svg x-show="!mobileMenuOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="4" y1="7" x2="20" y2="7" />
                    <line x1="4" y1="12" x2="20" y2="12" />
                    <line x1="4" y1="17" x2="20" y2="17" />
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Menu Drawer -->
    <div x-show="mobileMenuOpen"
         @click.outside="mobileMenuOpen = false"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="md:hidden border-t border-surface-container-high/70 bg-surface/95 backdrop-blur-xl px-gutter-md pt-3 pb-5 space-y-1 shadow-xl"
         style="display: none;">
        @if($headerItems->isNotEmpty())
            @foreach($headerItems as $item)
                @if(!empty($item['children']))
                    <div x-data="{ subOpen: false }" class="py-0.5">
                        <button @click="subOpen = !subOpen"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors cursor-pointer">
                            <span>{{ $item['title'] }}</span>
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': subOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="subOpen" class="pl-4 space-y-1 mt-1">
                            @if($item['url'] && $item['url'] !== '#')
                                <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold text-on-surface-variant hover:text-on-surface transition-colors">
                                    {{ $item['title'] }} &rarr;
                                </a>
                            @endif
                            @foreach($item['children'] as $child)
                                <a href="{{ $child['url'] }}" target="{{ $child['target'] ?? '_self' }}" class="block px-3 py-1.5 rounded-lg text-sm text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors">
                                    {{ $child['title'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors">
                        {{ $item['title'] }}
                    </a>
                @endif
            @endforeach
        @else
            <a class="block px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" href="#features">{{ $locale === 'sr' ? 'Mogućnosti' : ($locale === 'it' ? 'Funzionalità' : 'Features') }}</a>
            <a class="block px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" href="#work">{{ $locale === 'sr' ? 'Naš rad' : ($locale === 'it' ? 'Progetti' : 'Our work') }}</a>
            <a class="block px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" href="#how">{{ $locale === 'sr' ? 'Kako radi' : ($locale === 'it' ? 'Come funziona' : 'How it works') }}</a>
            <a class="block px-3 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" href="#about">{{ $locale === 'sr' ? 'O nama' : ($locale === 'it' ? 'Chi siamo' : 'About') }}</a>
        @endif

        @if($hasHeaderCta)
            <div class="pt-3 mt-2 border-t border-surface-container-high/60">
                <a href="{{ $ctaUrl }}"
                   @if($ctaNewTab) target="_blank" rel="noopener noreferrer" @endif
                   class="w-full inline-flex items-center justify-center bg-on-surface text-surface font-semibold text-sm px-[18px] py-2.5 rounded-lg transition-opacity hover:opacity-90">
                    {{ $ctaLabel }}
                </a>
            </div>
        @endif
    </div>
</header>
