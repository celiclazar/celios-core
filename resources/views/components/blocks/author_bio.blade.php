<section class="mx-auto px-gutter-md sm:px-gutter-lg w-full {{ $style->width }} {{ $style->minHeight }} {{ $style->paddingY }}" id="o-autoru">
    <div class="{{ $style->rounded }} {{ $style->cardStyle }} p-5 sm:p-space-8 lg:p-space-10 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-space-10">
            <div class="w-full lg:w-1/3 flex flex-col items-center text-center">
                <div class="relative group">
                    <div class="w-44 h-44 sm:w-52 sm:h-52 md:w-60 md:h-60 rounded-3xl overflow-hidden shadow-lg border-4 border-surface-container-low bg-surface-container relative z-10">
                        <img alt="{{ $authorName }} — {{ $authorRole }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" src="{{ $photoUrl }}"/>
                    </div>
                    <div class="absolute -bottom-2 -right-2 w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-primary text-on-primary flex items-center justify-center shadow-md z-20">
                        <span class="material-symbols-outlined text-lg sm:text-xl">verified</span>
                    </div>
                    <div class="absolute inset-0 bg-primary/10 rounded-3xl blur-xl -z-0"></div>
                </div>
                <div class="mt-space-4">
                    <h3 class="text-xl sm:text-2xl font-bold text-on-surface">{{ $authorName }}</h3>
                    <p class="font-label-md text-label-md text-primary font-semibold mt-0.5">{{ $authorRole }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $authorLocation }}</p>
                </div>

                <div class="flex flex-wrap justify-center items-center gap-2 mt-space-4">
                    <a class="p-2 rounded-xl bg-surface-container-low hover:bg-surface-container hover:text-primary text-on-surface-variant transition-colors" href="{{ $github }}" title="GitHub">
                        <span class="material-symbols-outlined text-xl">code</span>
                    </a>
                    <a class="p-2 rounded-xl bg-surface-container-low hover:bg-surface-container hover:text-primary text-on-surface-variant transition-colors" href="{{ $linkedin }}" title="LinkedIn / Kontakt">
                        <span class="material-symbols-outlined text-xl">person</span>
                    </a>
                    <a class="p-2 rounded-xl bg-surface-container-low hover:bg-surface-container hover:text-primary text-on-surface-variant transition-colors" href="{{ $twitter }}" title="Twitter / X">
                        <span class="material-symbols-outlined text-xl">alternate_email</span>
                    </a>
                    <a class="p-2 rounded-xl bg-surface-container-low hover:bg-surface-container hover:text-primary text-on-surface-variant transition-colors" href="{{ $mailtoHref }}" title="Direktan Email">
                        <span class="material-symbols-outlined text-xl">mail</span>
                    </a>
                </div>
            </div>

            <div class="w-full lg:w-2/3 flex flex-col justify-between">
                <div>
                    @if($sectionTag !== '')
                        <div class="inline-flex items-center gap-2 px-space-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-xs text-label-xs font-semibold mb-space-3">
                            <span class="material-symbols-outlined text-sm">terminal</span>
                            <span>{{ $sectionTag }}</span>
                        </div>
                    @endif
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-on-surface tracking-tight break-words">
                        {{ $sectionHeading }}
                    </h2>
                    <div class="space-y-space-3 font-body-md text-body-md text-on-surface-variant mt-space-4 leading-relaxed text-sm sm:text-base">
                        @if($story1 !== '')
                            <p>{{ $story1 }}</p>
                        @endif
                        @if($story2 !== '')
                            <p>{!! nl2br(e($story2)) !!}</p>
                        @endif
                    </div>
                </div>

                @if(!empty($stack))
                    <div class="mt-space-6 pt-space-5 border-t border-surface-container">
                        <span class="block font-label-xs text-label-xs text-outline uppercase tracking-wider font-semibold mb-space-2">
                            {{ $stackLabel }}
                        </span>
                        <div class="flex flex-wrap gap-2">
                            @foreach($stack as $tech)
                                <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg bg-surface-container-low text-on-surface font-code-sm text-xs sm:text-code-sm font-semibold border border-surface-container">
                                    {{ $tech }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@if(!empty($jsonLd))
<script type="application/ld+json">
{!! $jsonLd !!}
</script>
@endif
