<div class="relative w-full overflow-hidden">
    <div class="absolute -top-24 right-1/4 w-[32rem] h-[32rem] bg-secondary-container/25 rounded-full blur-3xl pointer-events-none -z-10"></div>
    <div class="absolute top-96 -left-24 w-96 h-96 bg-primary-fixed/30 rounded-full blur-3xl pointer-events-none -z-10"></div>

    @if(!empty($bgImageUrl))
        <div class="absolute inset-0 z-0 pointer-events-none">
            <img src="{{ $bgImageUrl }}"
                 class="w-full h-full object-cover opacity-10"
                 alt="{{ $heading ?: 'Hero background' }}">
            <div class="absolute inset-0 bg-gradient-to-b from-surface/80 via-surface/95 to-surface"></div>
        </div>
    @endif

    <section class="mx-auto px-gutter-md sm:px-gutter-lg w-full relative z-10 {{ $style->width }} {{ $style->minHeight }} {{ $style->paddingY }}">
        <div class="flex flex-col {{ $style->flexAlignClasses() }} {{ $style->rounded }} {{ $style->cardStyle }} max-w-4xl mx-auto gap-space-6">

            @if($badgeText !== '' || $badgeVersion !== '' || $badgeBuild !== '')
                <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-space-3">
                    @if($badgeText !== '')
                        <div class="inline-flex items-center gap-space-2 px-space-3 py-1 rounded-full bg-surface-container text-primary font-label-xs text-label-xs font-semibold shadow-sm border border-surface-container-high/60 max-w-full break-words">
                            <span class="w-2 h-2 rounded-full bg-primary shrink-0 animate-ping"></span>
                            <span class="uppercase tracking-wider break-words">{{ $badgeText }}</span>
                        </div>
                    @endif
                    @if($badgeVersion !== '')
                        <span class="font-label-xs text-label-xs text-on-surface-variant bg-surface-container-lowest border border-surface-container px-space-3 py-1 rounded-full font-medium break-words">
                            {{ $badgeVersion }}
                        </span>
                    @endif
                    @if($badgeBuild !== '')
                        <div class="hidden sm:flex items-center gap-1 font-code-sm text-code-sm text-on-surface-variant/80">
                            <span class="material-symbols-outlined text-sm text-tertiary">commit</span>
                            <span>{{ $badgeBuild }}</span>
                        </div>
                    @endif
                </div>
            @endif

            @if($heading !== '')
                <h1 class="font-display-lg text-3xl sm:text-4xl md:text-5xl lg:text-[56px] text-on-surface tracking-tight leading-[1.15] sm:leading-[1.12] font-bold break-words">
                    {{ $heading }}
                    @if($highlighted !== '')
                        <span class="text-primary underline decoration-primary/30 underline-offset-4 sm:underline-offset-8">{{ $highlighted }}</span>
                    @endif
                </h1>
            @endif

            @if($subtitle !== '')
                <p class="font-body-lg text-base sm:text-lg md:text-xl text-on-surface-variant max-w-3xl leading-relaxed break-words">
                    {{ $subtitle }}
                </p>
            @endif

            @if($primaryText !== '' || $secondaryText !== '' || $tertiaryText !== '')
                <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center justify-center gap-3 sm:gap-space-3 pt-space-2 w-full sm:w-auto">
                    @if($primaryText !== '')
                        <a href="{{ $primaryUrl ?: '#test-mode-banner' }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-space-2 px-space-6 py-3.5 rounded-xl bg-primary text-on-primary font-label-md text-label-md font-semibold hover:bg-primary-container shadow-md hover:shadow-lg transition-all active:scale-[0.98]">
                            <span class="material-symbols-outlined text-xl text-on-primary">admin_panel_settings</span>
                            <span>{{ $primaryText }}</span>
                            <span class="ml-1 px-2 py-0.5 rounded text-[11px] bg-white/20 font-bold uppercase tracking-wider">Live</span>
                        </a>
                    @endif
                    @if($secondaryText !== '')
                        <a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-2 px-space-5 py-3.5 rounded-xl bg-surface-container-lowest border border-surface-container-high text-on-surface font-label-md text-label-md font-semibold hover:bg-surface-container-low shadow-sm transition-all" href="{{ $secondaryUrl }}">
                            <span class="material-symbols-outlined text-primary text-xl">layers</span>
                            <span>{{ $secondaryText }}</span>
                        </a>
                    @endif
                    @if($tertiaryText !== '')
                        <a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-2 px-space-4 py-3.5 rounded-xl text-on-surface-variant hover:text-on-surface font-label-md text-label-md transition-colors" href="{{ $tertiaryUrl }}">
                            <span class="material-symbols-outlined text-lg">arrow_downward</span>
                            <span>{{ $tertiaryText }}</span>
                        </a>
                    @endif
                </div>
            @endif

            @if(!empty($metrics))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-space-4 w-full pt-space-6 sm:pt-space-8 text-left">
                    @foreach($metrics as $metric)
                        <div class="p-4 sm:p-space-5 rounded-2xl bg-surface-container-lowest border border-surface-container-high/50 shadow-sm flex flex-col justify-between">
                            <span class="font-label-xs text-label-xs text-outline uppercase tracking-wider font-semibold">
                                {{ $metric['label'] }}
                            </span>
                            <div class="flex flex-wrap items-baseline gap-space-2 mt-space-2">
                                <span class="text-2xl sm:text-3xl font-bold text-on-surface font-display-lg">{{ $metric['value'] }}</span>
                                @if($metric['badge'] !== '')
                                    <span class="font-label-xs text-label-xs text-on-tertiary-fixed-variant bg-tertiary-fixed px-space-1.5 py-0.5 rounded font-medium">
                                        {{ $metric['badge'] }}
                                    </span>
                                @endif
                            </div>
                            @if($metric['note'] !== '')
                                <span class="font-body-sm text-body-sm text-on-surface-variant mt-1.5 break-words">{{ $metric['note'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </section>
</div>
