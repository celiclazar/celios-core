@if(!empty($projects))
<section class="py-space-8 sm:py-space-12 max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg w-full" id="portfolio">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-space-4 mb-space-6 sm:mb-space-8">
        <div>
            @if($sectionTag !== '')
                <div class="flex items-center gap-space-2 text-primary font-label-xs text-label-xs uppercase tracking-widest font-semibold mb-space-1">
                    <span class="material-symbols-outlined text-base">work</span>
                    <span>{{ $sectionTag }}</span>
                </div>
            @endif
            <h2 class="text-2xl sm:text-3xl lg:text-4xl text-on-surface font-bold tracking-tight break-words">
                {{ $sectionTitle }}
            </h2>
            @if($sectionDesc !== '')
                <p class="font-body-md text-body-md text-on-surface-variant mt-1 leading-relaxed">
                    {{ $sectionDesc }}
                </p>
            @endif
        </div>
        @if($countLabel !== '')
            <div class="flex items-center gap-space-2 shrink-0">
                <span class="font-label-xs text-label-xs text-on-surface-variant bg-surface-container px-3 py-1 rounded-full">
                    {{ $countLabel }}
                </span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-space-6">
        @foreach($projects as $project)
            <div class="group rounded-2xl bg-surface-container-lowest p-4 sm:p-space-5 border border-surface-container-high/60 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <a href="{{ $project['url'] }}" class="block rounded-xl overflow-hidden h-48 sm:h-60 bg-surface-container relative">
                        @if($project['imageUrl'] !== '')
                            <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="{{ $project['title'] }}" src="{{ $project['imageUrl'] }}"/>
                        @else
                            <div class="w-full h-full flex items-center justify-center text-outline">
                                <span class="material-symbols-outlined text-4xl">image</span>
                            </div>
                        @endif
                        <div class="absolute top-3 right-3 flex gap-1">
                            @if($project['languagesBadge'] !== '')
                                <span class="font-label-xs text-label-xs bg-surface-container-lowest/90 backdrop-blur-sm text-on-surface px-space-2 py-0.5 rounded font-semibold shadow-sm">
                                    {{ $project['languagesBadge'] }}
                                </span>
                            @endif
                            @if($project['category'] !== '')
                                <span class="font-label-xs text-label-xs bg-primary-fixed text-on-primary-fixed px-space-2 py-0.5 rounded font-semibold">
                                    {{ $project['category'] }}
                                </span>
                            @endif
                        </div>
                    </a>
                    <div class="pt-space-4">
                        @if($project['clientYear'] !== '')
                            <div class="flex items-center gap-space-2 text-outline font-label-xs text-label-xs uppercase tracking-wider mb-1">
                                <span>{{ $project['clientYear'] }}</span>
                            </div>
                        @endif
                        <h3 class="text-lg sm:text-xl font-semibold text-on-surface group-hover:text-primary transition-colors break-words">
                            <a href="{{ $project['url'] }}" class="hover:underline">
                                {{ $project['title'] }}
                            </a>
                        </h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-1 leading-relaxed break-words">
                            {{ $project['description'] }}
                        </p>
                    </div>
                </div>
                <div class="pt-space-4 mt-space-4 border-t border-surface-container flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-1">
                        @foreach($project['tags'] as $tag)
                            <span class="font-code-sm text-code-sm bg-surface-container px-space-2 py-0.5 rounded text-on-surface-variant">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                    <a href="{{ $project['url'] }}" class="inline-flex items-center gap-1 text-primary font-label-sm text-label-sm font-semibold hover:underline shrink-0">
                        <span>{{ __('blocks.view_details') }}</span>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
