@if(!empty($posts))
<section class="py-space-8 sm:py-space-12 max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg w-full" id="blog-posts">
    @if($heading !== '' || $subtitle !== '')
        <div class="text-center max-w-3xl mx-auto mb-space-8 sm:mb-space-12">
            @if($heading !== '')
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-display-lg font-bold text-on-surface tracking-tight break-words">
                    {{ $heading }}
                </h2>
            @endif
            @if($subtitle !== '')
                <p class="font-body-md text-body-md text-on-surface-variant mt-3 leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    @endif

    <div class="{{ $layoutClasses }}">
        @foreach($posts as $post)
            <article class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-300 border border-surface-container-high/60 group">
                @if(!empty($post['imageUrl']))
                    <a href="{{ $post['url'] }}" class="block aspect-video overflow-hidden bg-surface-container">
                        <img src="{{ $post['imageUrl'] }}" alt="{{ $post['title'] }}" class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-500" loading="lazy" />
                    </a>
                @else
                    <a href="{{ $post['url'] }}" class="block aspect-video bg-gradient-to-tr from-primary/10 to-secondary/10 flex items-center justify-center">
                        <span class="material-symbols-outlined text-4xl text-primary/40">article</span>
                    </a>
                @endif

                <div class="flex-1 p-5 sm:p-space-6 flex flex-col justify-between">
                    <div>
                        @if(!empty($post['categoryTitle']))
                            <div class="mb-3">
                                <span class="inline-flex items-center px-3 py-1 rounded-full font-label-xs text-label-xs font-semibold bg-surface-container text-primary">
                                    {{ $post['categoryTitle'] }}
                                </span>
                            </div>
                        @endif

                        <h3 class="font-headline-md text-lg sm:text-xl font-bold text-on-surface line-clamp-2 group-hover:text-primary transition-colors break-words">
                            <a href="{{ $post['url'] }}">{{ $post['title'] }}</a>
                        </h3>

                        @if($showExcerpt && filled($post['excerpt']))
                            <p class="mt-3 font-body-sm text-body-sm text-on-surface-variant line-clamp-3 leading-relaxed break-words">
                                {{ $post['excerpt'] }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-6 pt-4 border-t border-surface-container flex flex-wrap items-center justify-between gap-2 font-label-xs text-label-xs text-on-surface-variant">
                        <div class="flex items-center space-x-2">
                            @if($showAuthor && !empty($post['authorName']))
                                <span class="font-medium text-on-surface">{{ $post['authorName'] }}</span>
                            @endif
                            @if($showAuthor && $showDate && !empty($post['authorName']) && !empty($post['publishedAtFormatted']))
                                <span>•</span>
                            @endif
                            @if($showDate && !empty($post['publishedAtFormatted']))
                                <time datetime="{{ $post['publishedAtIso'] }}">
                                    {{ $post['publishedAtFormatted'] }}
                                </time>
                            @endif
                        </div>

                        <a href="{{ $post['url'] }}" class="font-semibold text-primary hover:text-primary-dim inline-flex items-center gap-1 shrink-0">
                            <span>{{ __('blog.read_more') ?? 'Čitaj dalje' }}</span>
                            <span class="material-symbols-outlined text-sm">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

@if(!empty($jsonLd))
<script type="application/ld+json">
{!! $jsonLd !!}
</script>
@endif
@endif
