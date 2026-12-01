<section class="w-full relative transition-colors duration-200 {{ $sectionStyle->backgroundClasses }} {{ $sectionStyle->paddingClasses }}">
    <div class="mx-auto px-gutter-md sm:px-gutter-lg {{ $sectionStyle->maxWidthClasses }}">
        @if($hasHeader)
            <div class="mb-8 sm:mb-12 max-w-3xl {{ $headerAlign }}">
                @if($badge !== '')
                    <span class="inline-block px-3 py-1 mb-3 text-xs font-semibold tracking-wider uppercase rounded-full bg-primary/10 text-primary">
                        {{ $badge }}
                    </span>
                @endif
                @if($title !== '')
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight text-on-surface">
                        {{ $title }}
                    </h2>
                @endif
                @if($subtitle !== '')
                    <p class="mt-3 text-base sm:text-lg text-on-surface-variant font-body-md leading-relaxed">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>
        @endif

        @if(!empty($columns))
            <div class="{{ $sectionStyle->gridClasses }} {{ $sectionStyle->gapClasses }} {{ $sectionStyle->itemsAlignClasses }}">
                @foreach($columns as $column)
                    <div class="{{ $column['spanClass'] }} flex flex-col gap-4">
                        {!! $column['html'] !!}
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
