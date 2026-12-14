<!-- DEMO CTA CARD WITH ORBITAL RINGS -->
<section id="demo" class="w-full">
    <div class="max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg pb-16 sm:pb-24">
        <div class="celios-cell relative overflow-hidden py-16 sm:py-20 px-6 sm:px-12 text-center">
            <!-- Outer Rotating Orbit Ring -->
            <div aria-hidden="true" class="celios-orb-slow pointer-events-none absolute left-1/2 top-1/2 w-[560px] h-[560px] -ml-[280px] -mt-[280px] rounded-full border border-surface-container-high">
                <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary"></div>
            </div>
            <!-- Inner Static Orbit Ring -->
            <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 w-[320px] h-[320px] -ml-[160px] -mt-[160px] rounded-full border border-surface-container-high"></div>

            <div class="relative z-10">
                @if($heading !== '')
                    <h2 class="mx-auto text-3xl sm:text-[44px] sm:leading-[52px] font-semibold tracking-[-0.035em] text-on-surface max-w-[640px] break-words">
                        {{ $heading }}
                    </h2>
                @endif

                @if($desc !== '')
                    <p class="mx-auto mt-4 text-base sm:text-[17px] sm:leading-[26px] text-on-surface-variant max-w-[480px] break-words">
                        {{ $desc }}
                    </p>
                @endif

                @if($btnText !== '')
                    <a href="{{ $adminUrl }}"
                       class="inline-flex items-center justify-center mt-8 bg-primary text-on-primary font-semibold text-base px-8 py-4 rounded-lg transition-all duration-200 hover:-translate-y-px hover:opacity-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                        {{ $btnText }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
