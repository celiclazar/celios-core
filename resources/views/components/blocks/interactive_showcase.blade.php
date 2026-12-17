<!-- FEATURES BENTO GRID -->
<section id="features" class="w-full border-t border-surface-container-high">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg py-14 sm:py-24">
        <h2 class="text-[30px] leading-[36px] sm:text-[40px] sm:leading-[48px] font-semibold tracking-[-0.03em] text-on-surface max-w-[620px] break-words">
            {{ $sectionTitle }}
        </h2>

        @if(!empty($tabs))
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3 sm:gap-4 mt-8 sm:mt-12">
                @foreach($tabs as $card)
                    @php
                        $colSpanClass = match ((int) ($card['span'] ?? 3)) {
                            6 => 'md:col-span-6',
                            2 => 'md:col-span-2',
                            default => 'md:col-span-3',
                        };
                    @endphp
                    <div class="celios-cell {{ $colSpanClass }} p-6 sm:p-8 flex flex-col justify-between gap-5 sm:gap-7 min-w-0">
                        <div>
                            <h3 class="text-xl sm:text-[22px] leading-snug font-semibold tracking-[-0.02em] text-on-surface break-words">
                                {{ $card['title'] }}
                            </h3>
                            @if(!empty($card['text']))
                                <p class="mt-2 sm:mt-2.5 text-[15px] leading-6 text-on-surface-variant max-w-[420px] break-words">
                                    {{ $card['text'] }}
                                </p>
                            @endif
                        </div>

                        @if(($card['previewType'] ?? 'rows') === 'document')
                            <div class="bg-surface-container-lowest sm:bg-surface-container-low border border-outline-variant rounded-lg p-4 sm:p-5">
                                @if(!empty($card['head']))
                                    <div class="text-lg sm:text-xl font-semibold tracking-[-0.02em] text-on-surface mb-2.5 sm:mb-3">
                                        {{ $card['head'] }}
                                    </div>
                                @endif
                                <div class="flex flex-col gap-2">
                                    <div class="h-1.5 w-full rounded-full bg-outline-variant"></div>
                                    <div class="h-1.5 w-[88%] rounded-full bg-outline-variant"></div>
                                    <div class="h-1.5 w-[60%] rounded-full bg-outline-variant"></div>
                                </div>
                            </div>
                        @elseif(!empty($card['rows']))
                            <div>
                                @foreach($card['rows'] as $row)
                                    <div class="flex justify-between items-baseline gap-3 py-3 border-t border-outline-variant text-sm">
                                        <span class="text-on-surface">{{ $row['label'] }}</span>
                                        <span class="text-on-surface-variant text-right">{{ $row['meta'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
