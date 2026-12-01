@if($safeBody !== '')
    @if($inSection)
        <div class="w-full {{ $style->rounded }} {{ $style->align }} {{ $style->cardStyle }} prose prose-slate max-w-none text-on-surface font-body-md leading-relaxed break-words overflow-hidden">
            {!! $safeBody !!}
        </div>
    @else
        <section class="px-gutter-md sm:px-gutter-lg mx-auto w-full {{ $style->width }} {{ $style->minHeight }} {{ $style->paddingY }}">
            <div class="w-full {{ $style->rounded }} {{ $style->align }} {{ $style->cardStyle }} prose prose-slate max-w-none text-on-surface font-body-md leading-relaxed break-words overflow-hidden">
                {!! $safeBody !!}
            </div>
        </section>
    @endif
@endif
