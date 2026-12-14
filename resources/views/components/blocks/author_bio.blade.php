<!-- ABOUT -->
<section id="about" class="w-full border-t border-surface-container-high bg-surface-container-lowest">
    <div class="max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg py-16 sm:py-24 flex flex-col lg:flex-row gap-10 lg:gap-16">
        <div class="flex-1 min-w-0">
            @if($sectionTag !== '')
                <div class="text-[13px] font-medium text-on-surface-variant mb-3">
                    {{ $sectionTag }}
                </div>
            @endif
            @if($sectionHeading !== '')
                <h2 class="text-3xl sm:text-[40px] sm:leading-[48px] font-semibold tracking-[-0.03em] text-on-surface break-words">
                    {{ $sectionHeading }}
                </h2>
            @endif
        </div>

        <div class="flex-[1.2] max-w-[620px] min-w-0">
            @if($story1 !== '')
                <p class="text-base sm:text-[18px] sm:leading-[30px] text-on-surface-variant break-words">
                    {{ $story1 }}
                </p>
            @endif
            @if($story2 !== '')
                <p class="mt-5 text-base sm:text-[18px] sm:leading-[30px] text-on-surface-variant break-words">
                    {!! nl2br(e($story2)) !!}
                </p>
            @endif

            @if($authorName !== '' || $authorLocation !== '')
                <div class="mt-7 text-[15px]">
                    @if($authorName !== '')
                        <span class="font-semibold text-on-surface">{{ $authorName }}</span>
                    @endif
                    @if($authorName !== '' && $authorLocation !== '')
                        <span class="text-on-surface-variant"> &middot; {{ $authorLocation }}</span>
                    @elseif($authorLocation !== '')
                        <span class="text-on-surface-variant">{{ $authorLocation }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

@if(!empty($jsonLd))
<script type="application/ld+json">
{!! $jsonLd !!}
</script>
@endif
