@if(!empty($images))
    <section class="relative py-space-6 sm:py-space-8 max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg w-full">
        <div class="swiper main-slider rounded-2xl sm:rounded-3xl overflow-hidden shadow-lg h-[300px] sm:h-[400px] md:h-[500px] lg:h-[550px] relative border border-surface-container-high/60"
             data-autoplay="{{ $autoplay ? 'true' : 'false' }}">

            <div class="swiper-wrapper">
                @foreach($images as $image)
                    <div class="swiper-slide relative bg-surface-container">
                        <img src="{{ $image->url }}"
                             class="w-full h-full object-cover"
                             alt="{{ $image->alt }}">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
                    </div>
                @endforeach
            </div>

            @if($title !== '' || $subtitle !== '' || ($btnText !== '' && !empty($btnUrl)))
                <div class="absolute inset-0 z-10 pointer-events-none flex items-end justify-start p-5 sm:p-space-8 md:p-space-12 text-left">
                    <div class="max-w-2xl text-white pointer-events-auto">
                        @if($title !== '')
                            <h2 class="text-2xl sm:text-3xl md:text-5xl font-display-lg font-bold mb-2 sm:mb-3 tracking-tight drop-shadow-md break-words">
                                {{ $title }}
                            </h2>
                        @endif

                        @if($subtitle !== '')
                            <p class="text-sm sm:text-base md:text-xl text-slate-200 mb-4 sm:mb-6 drop-shadow leading-relaxed break-words line-clamp-3 sm:line-clamp-none">
                                {{ $subtitle }}
                            </p>
                        @endif

                        @if($btnText !== '' && !empty($btnUrl))
                            <a href="{{ $btnUrl }}"
                               class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primary-container text-on-primary font-label-md font-semibold px-5 sm:px-6 py-2.5 sm:py-3.5 rounded-xl transition shadow-lg w-full sm:w-auto">
                                <span>{{ $btnText }}</span>
                                <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <div class="swiper-pagination"></div>
            <div class="swiper-button-next text-white"></div>
            <div class="swiper-button-prev text-white"></div>
        </div>
    </section>
@endif
