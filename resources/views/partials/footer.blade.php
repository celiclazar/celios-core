@inject('menuResolver', 'Celios\Core\Services\MenuResolverService')

@php
    $footerItems = collect($menuResolver->getMenuForLocation('footer') ?? []);
    $locale = app()->getLocale();
    $brand = current_brand();
    $hasCustomLogo = $brand?->hasCustomLogo() ?? false;
    $brandName = $brand?->name ?: 'Celios';
    $brandEmail = is_string($brand?->email) ? trim($brand->email) : '';
    $cookieConsentEnabled = (bool) setting('cookie_consent_enabled', '1');
    $copyrightText = $brand?->copyright_text ?: ('© ' . date('Y') . ' ' . $brandName);
@endphp

<!-- PODNOŽJE (FOOTER) -->
<footer class="relative z-10 w-full bg-surface border-t border-surface-container-high mt-auto text-sm text-on-surface-variant">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg pt-7 pb-9 sm:py-8 flex flex-col md:flex-row md:items-center justify-between gap-3.5 md:gap-5">

        <!-- Brand & Contact Inline -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a aria-label="{{ $brand?->name ?? 'Home' }}" class="inline-flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded-md" href="{{ url('/' . $locale) }}">
                @if($hasCustomLogo && $brand?->logo_light_url)
                    <img src="{{ $brand->logo_light_url }}" alt="{{ $brand->name }}" class="h-6 w-auto max-w-[140px] object-contain dark:hidden" />
                    <img src="{{ $brand->logo_dark_url ?: $brand->logo_light_url }}" alt="{{ $brand->name }}" class="h-6 w-auto max-w-[140px] object-contain brand-logo-ambient hidden dark:block" />
                    @if($brand?->name)
                        <span class="text-base font-semibold tracking-[-0.01em] text-on-surface">
                            {{ $brand->name }}
                        </span>
                    @endif
                @else
                    <span class="text-base font-semibold tracking-[-0.01em] text-on-surface">
                        {{ $brandName }}
                    </span>
                @endif
            </a>

            @if($brandEmail !== '')
                <span aria-hidden="true" class="text-on-surface-variant">&middot;</span>
                <a href="mailto:{{ $brandEmail }}" class="hover:text-on-surface transition-colors duration-200">
                    {{ $brandEmail }}
                </a>
            @endif
        </div>

        <!-- Footer Navigation Links -->
        <nav aria-label="Footer" class="flex flex-wrap items-center gap-x-7 gap-y-2">
            @if($footerItems->isNotEmpty())
                @foreach($footerItems as $item)
                    <a class="hover:text-on-surface transition-colors duration-200"
                       href="{{ $item['url'] }}"
                       target="{{ $item['target'] ?? '_self' }}">
                        {{ $item['title'] }}
                    </a>
                @endforeach
            @else
                <a class="hover:text-on-surface transition-colors duration-200" href="#features">{{ $locale === 'sr' ? 'Mogućnosti' : ($locale === 'it' ? 'Funzionalità' : 'Features') }}</a>
                <a class="hover:text-on-surface transition-colors duration-200" href="#work">{{ $locale === 'sr' ? 'Naš rad' : ($locale === 'it' ? 'Progetti' : 'Our work') }}</a>
                <a class="hover:text-on-surface transition-colors duration-200" href="#how">{{ $locale === 'sr' ? 'Kako radi' : ($locale === 'it' ? 'Come funziona' : 'How it works') }}</a>
            @endif

            @if($cookieConsentEnabled)
                <button type="button"
                        data-open-cookie-preferences
                        class="hover:text-on-surface transition-colors duration-200 cursor-pointer focus:outline-none">
                    {{ __('cookies.ui_cookie_settings_link') }}
                </button>
            @endif
        </nav>

        <!-- Copyright -->
        <div class="md:text-right shrink-0">
            {{ $copyrightText }}
        </div>
    </div>
</footer>

{{-- Global Cookie Management Consent Banner & Script Engine --}}
@include('partials.cookie-consent')
