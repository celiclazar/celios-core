<!-- HOW IT WORKS / STEP CARDS -->
<section id="how" class="w-full border-t border-surface-container-high">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg py-14 sm:py-24">
        <h2 class="text-[30px] leading-[36px] sm:text-[40px] sm:leading-[48px] font-semibold tracking-[-0.03em] text-on-surface break-words">
            {{ $sectionTitle }}
        </h2>

        @if(!empty($cards))
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 mt-8 sm:mt-12">
                @foreach($cards as $card)
                    <div class="celios-cell p-6 sm:p-8 min-w-0">
                        <div class="text-[40px] sm:text-[48px] leading-none font-semibold tracking-[-0.04em] text-outline sm:text-outline-variant tabular-nums">
                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </div>
                        <h3 class="text-xl font-semibold text-on-surface mt-3 sm:mt-4 break-words">
                            {{ $card['title'] }}
                        </h3>
                        @if(!empty($card['description']))
                            <p class="text-[15px] leading-6 text-on-surface-variant mt-2 break-words">
                                {{ $card['description'] }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
