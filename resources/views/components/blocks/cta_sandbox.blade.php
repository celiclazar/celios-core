<!-- DEMO CTA CARD WITH ORBITAL RINGS -->
<section id="demo" class="w-full">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg pb-14 sm:pb-24">
        <div class="celios-cell relative overflow-hidden py-12 px-6 sm:py-20 sm:px-12 text-center">
            <!-- Outer Rotating Orbit Ring -->
            <div aria-hidden="true" class="celios-orb-slow celios-orbit-ring-solid pointer-events-none absolute left-1/2 top-1/2 w-[380px] h-[380px] -ml-[190px] -mt-[190px] sm:w-[560px] sm:h-[560px] sm:-ml-[280px] sm:-mt-[280px] rounded-full">
                <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary"></div>
            </div>
            <!-- Inner Static Orbit Ring (Desktop) -->
            <div aria-hidden="true" class="hidden sm:block pointer-events-none absolute left-1/2 top-1/2 w-[320px] h-[320px] -ml-[160px] -mt-[160px] rounded-full border border-surface-container-high"></div>

            <div class="relative z-10">
                @if($heading !== '')
                    <h2 class="mx-auto text-[32px] leading-[38px] sm:text-[44px] sm:leading-[52px] font-semibold tracking-[-0.03em] sm:tracking-[-0.035em] text-on-surface max-w-[640px] break-words">
                        {{ $heading }}
                    </h2>
                @endif

                @if($desc !== '')
                    <p class="mx-auto mt-3.5 sm:mt-4 text-base leading-[25px] sm:text-[17px] sm:leading-[26px] text-on-surface-variant max-w-[480px] break-words">
                        {{ $desc }}
                    </p>
                @endif

                @if($btnText !== '')
                    <a href="{{ $adminUrl }}"
                       class="flex sm:inline-flex items-center justify-center w-full sm:w-auto mt-7 sm:mt-8 bg-primary text-on-primary font-semibold text-base px-8 py-4 rounded-lg transition-all duration-200 hover:-translate-y-px hover:opacity-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                        {{ $btnText }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
