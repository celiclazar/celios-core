@if(!empty($projects))
<!-- WORK SLIDER -->
<section id="work"
         class="w-full border-t border-surface-container-high"
         x-data="{
             active: 0,
             total: {{ count($projects) }},
             timer: null,
             start() {
                 this.stop();
                 if (this.total > 1) {
                     this.timer = setInterval(() => {
                         this.active = (this.active + 1) % this.total;
                     }, 7000);
                 }
             },
             stop() {
                 if (this.timer) {
                     clearInterval(this.timer);
                     this.timer = null;
                 }
             },
             prev() {
                 this.active = (this.active + this.total - 1) % this.total;
                 this.start();
             },
             next() {
                 this.active = (this.active + 1) % this.total;
                 this.start();
             },
             pick(i) {
                 this.active = i;
                 this.start();
             }
         }"
         x-init="start()"
         @mouseenter="stop()"
         @mouseleave="start()">
    <div class="max-w-max-content-width mx-auto px-5 sm:px-gutter-lg py-14 sm:py-24">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:justify-between sm:items-end gap-5 sm:gap-6">
            <h2 class="text-[30px] leading-[36px] sm:text-[40px] sm:leading-[48px] font-semibold tracking-[-0.03em] text-on-surface break-words">
                {{ $sectionTitle }}
            </h2>

            @if(count($projects) > 1)
                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                    <div class="text-sm text-on-surface-variant mr-auto sm:mr-3 tabular-nums"
                         x-text="(active + 1) + ' / ' + total">1 / {{ count($projects) }}</div>
                    <button type="button"
                            aria-label="Previous project"
                            @click="prev()"
                            class="w-11 h-11 rounded-lg border border-outline-variant bg-surface-container text-on-surface text-lg inline-flex items-center justify-center hover:bg-surface-container-highest hover:border-outline transition-colors cursor-pointer">&larr;</button>
                    <button type="button"
                            aria-label="Next project"
                            @click="next()"
                            class="w-11 h-11 rounded-lg border border-outline-variant bg-surface-container text-on-surface text-lg inline-flex items-center justify-center hover:bg-surface-container-highest hover:border-outline transition-colors cursor-pointer">&rarr;</button>
                </div>
            @endif
        </div>

        <div class="overflow-hidden mt-5 sm:mt-12">
            <div class="flex gap-4 transition-transform duration-700 ease-[cubic-bezier(.65,0,.35,1)]"
                 :style="'transform: translateX(calc(-' + (active * 100) + '% - ' + (active * 16) + 'px))'">
                @foreach($projects as $project)
                    <div class="celios-cell w-full shrink-0 box-border p-3.5 sm:p-6 flex flex-col lg:flex-row gap-4 sm:gap-6 lg:gap-10 items-center">
                        <div class="flex-[1.5] w-full min-w-0">
                            @if($project['url'] !== '#')
                                <a href="{{ $project['url'] }}" class="block w-full aspect-[16/10] bg-surface-container border border-outline-variant rounded-lg overflow-hidden group">
                                    @if($project['imageUrl'] !== '')
                                        <img src="{{ $project['imageUrl'] }}" alt="{{ $project['title'] }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500" />
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-on-surface-variant text-[13px]">
                                            {{ $project['title'] }}
                                        </div>
                                    @endif
                                </a>
                            @else
                                <div class="w-full aspect-[16/10] bg-surface-container border border-outline-variant rounded-lg overflow-hidden flex items-center justify-center">
                                    @if($project['imageUrl'] !== '')
                                        <img src="{{ $project['imageUrl'] }}" alt="{{ $project['title'] }}" class="w-full h-full object-cover" />
                                    @else
                                        <span class="text-on-surface-variant text-[13px]">{{ $project['title'] }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 w-full min-w-0 px-1.5 pb-1.5 sm:px-0 sm:py-2 lg:pr-6">
                            <h3 class="text-[22px] leading-tight sm:text-[30px] sm:leading-[36px] font-semibold tracking-[-0.02em] sm:tracking-[-0.025em] text-on-surface break-words">
                                @if($project['url'] !== '#')
                                    <a href="{{ $project['url'] }}" class="hover:text-primary transition-colors">
                                        {{ $project['title'] }}
                                    </a>
                                @else
                                    {{ $project['title'] }}
                                @endif
                            </h3>

                            @if($project['category'] !== '')
                                <div class="text-[13px] text-on-surface-variant mt-1 sm:mt-1.5">
                                    {{ $project['category'] }}
                                </div>
                            @endif

                            @if($project['description'] !== '')
                                <p class="text-[15px] leading-6 sm:text-base sm:leading-[26px] text-on-surface-variant mt-3 sm:mt-5 break-words">
                                    {{ $project['description'] }}
                                </p>
                            @endif

                            @if($project['url'] !== '#')
                                <div class="mt-4 sm:mt-6">
                                    <a href="{{ $project['url'] }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-on-surface hover:text-primary transition-colors">
                                        <span>{{ __('blocks.view_details') }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if(count($projects) > 1)
            <div class="flex items-center gap-2 mt-5 sm:mt-6">
                @foreach($projects as $idx => $project)
                    <button type="button"
                            aria-label="Show project {{ $idx + 1 }}"
                            @click="pick({{ $idx }})"
                            class="h-1.5 rounded-full border-0 p-0 cursor-pointer transition-all duration-300"
                            :class="active === {{ $idx }} ? 'w-7 bg-primary' : 'w-2 bg-outline'"></button>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
