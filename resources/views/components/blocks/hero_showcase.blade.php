@php
    $isSr = ($locale ?? app()->getLocale()) === 'sr';
    $isIt = ($locale ?? app()->getLocale()) === 'it';
    $liveTitle = $isSr ? 'Prolećna kolekcija' : ($isIt ? 'Collezione primavera' : 'Spring collection');
    $liveBadge = $isSr ? 'Objavljeno' : ($isIt ? 'Online' : 'Live');
@endphp

<!-- HERO (CELLS) -->
<section id="top" class="relative w-full">
    <div class="max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg py-16 sm:py-20 lg:py-24 relative">
        <!-- Hero Rotating Orbit Ring -->
        <div aria-hidden="true" class="celios-orb-slow pointer-events-none absolute -right-[180px] -top-[120px] w-[720px] h-[720px] rounded-full border border-surface-container-high opacity-50 dark:opacity-100">
            <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary"></div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
            <!-- Left Copy -->
            <div class="flex-1 min-w-0 w-full">
                <h1 class="celios-rise text-4xl sm:text-5xl lg:text-[64px] lg:leading-[68px] font-semibold tracking-[-0.035em] text-on-surface break-words">
                    {{ $heading }}@if($highlighted !== '') <span class="text-primary">{{ $highlighted }}</span>@endif
                </h1>

                @if($subtitle !== '')
                    <p class="celios-rise-delay-1 mt-6 text-lg sm:text-[19px] sm:leading-[30px] text-on-surface-variant max-w-[500px] break-words">
                        {{ $subtitle }}
                    </p>
                @endif

                @if($primaryText !== '' || $secondaryText !== '')
                    <div class="celios-rise-delay-2 flex flex-wrap items-center gap-3 mt-9">
                        @if($primaryText !== '')
                            <a href="{{ $primaryUrl }}"
                               class="inline-flex items-center justify-center bg-primary text-on-primary font-semibold text-[15px] px-6 py-3.5 rounded-lg transition-all duration-200 hover:-translate-y-px hover:opacity-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                                {{ $primaryText }}
                            </a>
                        @endif
                        @if($secondaryText !== '')
                            <a href="{{ $secondaryUrl }}"
                               class="inline-flex items-center justify-center bg-surface-container border border-outline-variant text-on-surface font-medium text-[15px] px-6 py-[13px] rounded-lg transition-all duration-200 hover:-translate-y-px hover:bg-surface-container-highest focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                {{ $secondaryText }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Right 4x3 Animated Bento Cells Grid -->
            <div aria-hidden="true" class="relative w-full lg:w-[560px] shrink-0 grid grid-cols-4 grid-rows-[repeat(3,100px)] sm:grid-rows-[repeat(3,112px)] gap-2.5">
                <!-- Cell 1: Document Title & Lines -->
                <div class="celios-cell celios-pop col-span-2 row-span-1 p-4 flex flex-col justify-center gap-2 overflow-hidden" style="animation-delay:0.2s">
                    <div class="h-3 w-[70%] rounded bg-on-surface"></div>
                    <div class="h-1.5 w-[95%] rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[60%] rounded-full bg-outline-variant"></div>
                </div>

                <!-- Cell 2: Image Block -->
                <div class="celios-cell celios-pop col-span-1 row-span-1 p-4 overflow-hidden" style="animation-delay:0.35s">
                    <div class="relative h-full w-full">
                        <div class="absolute right-1.5 top-1.5 w-3.5 h-3.5 rounded-full bg-primary"></div>
                        <div class="absolute inset-x-0 bottom-0 h-[34px] rounded-md bg-surface-container-highest"></div>
                    </div>
                </div>

                <!-- Cell 3: Tall Article Skeleton -->
                <div class="celios-cell celios-pop col-span-1 row-span-2 p-4 flex flex-col justify-center gap-2 overflow-hidden" style="animation-delay:0.5s">
                    <div class="h-2.5 w-1/2 rounded bg-on-surface"></div>
                    <div class="h-1.5 w-full rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[90%] rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-full rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[70%] rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[95%] rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[40%] rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-full rounded-full bg-outline-variant"></div>
                    <div class="h-1.5 w-[80%] rounded-full bg-outline-variant"></div>
                </div>

                <!-- Cell 4: Emerald Action Button -->
                <div class="celios-cell celios-pop col-span-1 row-span-1 p-4 flex flex-col justify-center overflow-hidden" style="animation-delay:0.65s">
                    <div class="h-[30px] w-4/5 rounded-lg bg-primary"></div>
                </div>

                <!-- Cell 5: Multilingual Locales -->
                <div class="celios-cell celios-pop col-span-2 row-span-1 p-4 flex flex-col justify-center gap-2 overflow-hidden" style="animation-delay:0.8s">
                    <div class="flex items-center gap-3.5 text-[13px] font-semibold text-on-surface-variant">
                        <span class="text-on-surface">EN</span>
                        <span>SR</span>
                        <span>DE</span>
                        <span>FR</span>
                    </div>
                    <div class="h-1.5 w-4/5 rounded-full bg-outline-variant"></div>
                </div>

                <!-- Cell 6: Spinning Orbit Core -->
                <div class="celios-cell celios-pop col-span-1 row-span-1 p-4 overflow-hidden" style="animation-delay:0.95s">
                    <div class="relative h-full w-full">
                        <div class="celios-orb absolute inset-1.5">
                            <div class="absolute left-1/2 -top-[3px] -ml-[3px] w-1.5 h-1.5 rounded-full bg-on-surface-variant"></div>
                        </div>
                        <div class="absolute left-1/2 top-1/2 -ml-3 -mt-3 w-6 h-6 rounded-full bg-primary"></div>
                    </div>
                </div>

                <!-- Cell 7: Live Status -->
                <div class="celios-cell celios-pop col-span-2 row-span-1 p-4 flex flex-col justify-center gap-2 overflow-hidden" style="animation-delay:1.1s">
                    <div class="flex items-center justify-between gap-2 text-[13px]">
                        <span class="text-on-surface truncate">{{ $liveTitle }}</span>
                        <span class="text-primary font-medium shrink-0">{{ $liveBadge }}</span>
                    </div>
                    <div class="h-1.5 w-[60%] rounded-full bg-outline-variant"></div>
                </div>

                <!-- Cell 8: Active Toggle Switch -->
                <div class="celios-cell celios-pop col-span-1 row-span-1 p-4 flex items-center justify-start overflow-hidden" style="animation-delay:1.25s">
                    <div class="w-10 h-[22px] rounded-full bg-primary relative">
                        <div class="absolute right-[3px] top-[3px] w-4 h-4 rounded-full bg-on-primary"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
