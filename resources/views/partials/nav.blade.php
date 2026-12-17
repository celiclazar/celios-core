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

    $fallbackLinks = [
        ['title' => $locale === 'sr' ? 'Mogućnosti' : ($locale === 'it' ? 'Funzionalità' : 'Features'), 'url' => '#features', 'target' => '_self'],
        ['title' => $locale === 'sr' ? 'Naš rad' : ($locale === 'it' ? 'Progetti' : 'Our work'), 'url' => '#work', 'target' => '_self'],
        ['title' => $locale === 'sr' ? 'Kako radi' : ($locale === 'it' ? 'Come funziona' : 'How it works'), 'url' => '#how', 'target' => '_self'],
    ];

    $mobileItems = $headerItems->isNotEmpty() ? $headerItems->values()->all() : $fallbackLinks;
@endphp

<!-- TOP HEADER / NAVIGATION -->
<header class="sticky top-0 z-50 w-full bg-surface/95 backdrop-blur-xl border-b border-surface-container-high transition-colors"
        x-data="{ mobileMenuOpen: false }"
        @click.outside="mobileMenuOpen = false"
        @keydown.escape.window="mobileMenuOpen = false">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg py-2.5 md:py-5 flex items-center justify-between gap-4 relative z-20">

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
                                 class="absolute left-0 z-50 mt-2 w-56 origin-top-left rounded-xl bg-surface-container-low/95 backdrop-blur-xl p-1.5 shadow-xl border border-outline-variant focus:outline-none"
                                 style="display: none;">
                                @if($item['url'] && $item['url'] !== '#')
                                    <a href="{{ $item['url'] }}"
                                       target="{{ $item['target'] ?? '_self' }}"
                                       class="block rounded-lg px-3 py-2 text-xs font-semibold text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors border-b border-outline-variant/60 mb-1">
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
                @foreach($fallbackLinks as $link)
                    <a class="hover:text-on-surface transition-colors duration-200 py-1" href="{{ $link['url'] }}">{{ $link['title'] }}</a>
                @endforeach
            @endif
        </nav>

        <!-- Right Utility Actions -->
        <div class="flex items-center gap-2.5 sm:gap-4 shrink-0">
            @if(count($navLocales) > 1)
                <!-- Language Switcher Dynamic -->
                <div class="flex items-center gap-0.5 p-0.5 rounded-lg bg-surface-container-low border border-outline-variant/80">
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
                <!-- Optional Header CTA Button (Desktop) -->
                <a href="{{ $ctaUrl }}"
                   @if($ctaNewTab) target="_blank" rel="noopener noreferrer" @endif
                   class="hidden md:inline-flex items-center justify-center bg-on-surface text-surface font-semibold text-sm px-[18px] py-2.5 rounded-lg transition-all duration-200 hover:-translate-y-px hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    {{ $ctaLabel }}
                </a>
            @endif

            <!-- Animated 2-Bar Morphing Mobile Hamburger Button -->
            <button @click="mobileMenuOpen = !mobileMenuOpen"
                    type="button"
                    class="md:hidden w-11 h-11 rounded-[10px] border bg-surface-container-low relative cursor-pointer p-0 transition-colors duration-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="mobileMenuOpen ? 'border-primary' : 'border-outline-variant'"
                    aria-label="Menu"
                    :aria-expanded="mobileMenuOpen.toString()">
                <span class="absolute left-3 right-3 top-[16px] h-0.5 rounded-[1px] bg-on-surface transition-transform duration-350"
                      :style="mobileMenuOpen ? 'transform: translateY(5px) rotate(45deg)' : 'transform: none'"></span>
                <span class="absolute left-3 right-3 top-[26px] h-0.5 rounded-[1px] bg-on-surface transition-transform duration-350"
                      :style="mobileMenuOpen ? 'transform: translateY(-5px) rotate(-45deg)' : 'transform: none'"></span>
            </button>
        </div>
    </div>

    <!-- Circular Clip-Path Reveal Mobile Menu Drawer -->
    <div class="md:hidden celios-mobile-drawer absolute left-0 right-0 top-full overflow-hidden bg-surface-container-lowest border-b border-outline-variant shadow-2xl z-10"
         style="clip-path: circle(0px at calc(100% - 42px) 0px); visibility: hidden;"
         :style="mobileMenuOpen ? 'clip-path: circle(1200px at calc(100% - 42px) 0px); visibility: visible;' : 'clip-path: circle(0px at calc(100% - 42px) 0px); visibility: hidden;'">
        <div class="relative px-5 pt-2 pb-7">
            @foreach($mobileItems as $idx => $item)
                @php
                    $delay = number_format(0.2 + ($idx * 0.07), 2, '.', '');
                @endphp
                @if(!empty($item['children']))
                    <div x-data="{ subOpen: false }"
                         class="relative transition-all duration-[450ms]"
                         :style="mobileMenuOpen ? 'opacity:1; transform:none; transition-delay:{{ $delay }}s' : 'opacity:0; transform:translateY(-10px); transition-delay:0s'">
                        <button @click="subOpen = !subOpen"
                                type="button"
                                class="w-full relative flex items-center gap-3.5 py-4 text-left cursor-pointer focus:outline-none">
                            <span class="flex-1 text-[22px] font-medium tracking-[-0.02em] text-on-surface">{{ $item['title'] }}</span>
                            <span aria-hidden="true"
                                  class="text-on-surface-variant transition-transform duration-300"
                                  :class="{ 'rotate-90 text-primary': subOpen }">&rarr;</span>
                            <span aria-hidden="true"
                                  class="absolute left-0 right-0 bottom-0 h-px bg-outline-variant origin-left transition-transform duration-700 ease-[cubic-bezier(.65,0,.35,1)]"
                                  :style="mobileMenuOpen ? 'transform:scaleX(1); transition-delay:{{ $delay }}s' : 'transform:scaleX(0); transition-delay:0s'"></span>
                        </button>
                        <div x-show="subOpen" x-cloak class="pl-3 pb-3 pt-1 space-y-1">
                            @if($item['url'] && $item['url'] !== '#')
                                <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-on-surface-variant hover:text-on-surface transition-colors">
                                    {{ $item['title'] }} &rarr;
                                </a>
                            @endif
                            @foreach($item['children'] as $child)
                                <a href="{{ $child['url'] }}" target="{{ $child['target'] ?? '_self' }}" @click="mobileMenuOpen = false" class="block py-2 text-base text-on-surface-variant hover:text-on-surface transition-colors">
                                    {{ $child['title'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $item['url'] }}"
                       target="{{ $item['target'] ?? '_self' }}"
                       @click="mobileMenuOpen = false"
                       class="relative flex items-center gap-3.5 py-4 transition-all duration-[450ms]"
                       :style="mobileMenuOpen ? 'opacity:1; transform:none; transition-delay:{{ $delay }}s' : 'opacity:0; transform:translateY(-10px); transition-delay:0s'">
                        <span class="flex-1 text-[22px] font-medium tracking-[-0.02em] text-on-surface">{{ $item['title'] }}</span>
                        <span aria-hidden="true"
                              class="text-on-surface-variant transition-transform duration-500"
                              :style="mobileMenuOpen ? 'transform:none; transition-delay:{{ $delay }}s' : 'transform:translateX(-16px); transition-delay:0s'">&rarr;</span>
                        <span aria-hidden="true"
                              class="absolute left-0 right-0 bottom-0 h-px bg-outline-variant origin-left transition-transform duration-700 ease-[cubic-bezier(.65,0,.35,1)]"
                              :style="mobileMenuOpen ? 'transform:scaleX(1); transition-delay:{{ $delay }}s' : 'transform:scaleX(0); transition-delay:0s'"></span>
                    </a>
                @endif
            @endforeach

            @if($hasHeaderCta)
                <a href="{{ $ctaUrl }}"
                   @if($ctaNewTab) target="_blank" rel="noopener noreferrer" @endif
                   @click="mobileMenuOpen = false"
                   class="mt-5 block w-full text-center bg-primary text-on-primary font-semibold text-base p-4 rounded-lg transition-all duration-400 hover:-translate-y-px"
                   :style="mobileMenuOpen ? 'opacity:1; transform:none; transition-delay:0.5s' : 'opacity:0; transform:translateY(-10px); transition-delay:0s'">
                    {{ $ctaLabel }}
                </a>
            @endif
        </div>
    </div>
</header>
