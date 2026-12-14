@php
    $stars = [
        [93.9, 39.7, 2, 0.2, 5.5], [36.8, 6.7, 2, 2.0, 3.1], [42.0, 24.6, 2, 2.2, 3.2],
        [13.1, 22.9, 3, 2.5, 5.8], [58.4, 5.9, 3, 0.9, 4.7], [29.4, 15.1, 2, 0.5, 3.9],
        [18.7, 58.0, 3, 2.6, 4.1], [70.8, 56.3, 3, 2.5, 4.5], [42.9, 31.8, 3, 2.3, 4.4],
        [25.3, 18.6, 2, 3.1, 3.2], [52.5, 86.8, 2, 2.9, 3.9], [12.6, 42.0, 2, 3.0, 3.5],
        [42.3, 95.3, 2, 0.3, 4.7], [34.3, 35.3, 2, 2.0, 5.4], [83.3, 93.6, 2, 1.9, 5.0],
        [72.7, 31.3, 2, 2.3, 5.0], [28.9, 38.8, 2, 2.7, 3.1], [35.8, 60.9, 2, 2.0, 3.7],
        [13.7, 25.3, 2, 1.6, 5.6], [17.3, 40.4, 2, 1.1, 3.4], [85.7, 28.3, 2, 1.7, 4.1],
        [94.9, 15.8, 2, 0.7, 3.7], [2.2, 82.4, 2, 0.7, 3.8], [42.1, 37.2, 2, 2.3, 5.9],
        [85.2, 94.1, 3, 2.6, 5.2], [89.2, 77.4, 2, 3.5, 5.4], [40.0, 39.6, 2, 1.9, 4.2],
        [7.6, 21.5, 2, 0.6, 4.0], [11.0, 56.5, 2, 2.1, 5.8], [3.5, 86.7, 3, 2.5, 3.4],
        [94.6, 60.0, 2, 1.9, 3.3], [98.3, 46.7, 2, 1.9, 3.3], [74.5, 73.6, 2, 1.9, 5.1],
        [3.3, 94.2, 3, 2.1, 3.4], [90.6, 75.3, 3, 1.2, 4.9], [69.2, 26.6, 2, 1.5, 3.5],
        [53.2, 77.3, 2, 1.3, 3.7], [80.0, 81.2, 2, 3.0, 3.7], [49.3, 72.6, 3, 4.0, 5.4],
        [26.4, 68.9, 2, 3.8, 4.3], [97.8, 94.6, 3, 1.5, 3.7], [47.1, 34.1, 2, 1.9, 6.0],
        [83.4, 48.0, 3, 2.6, 5.4], [82.8, 12.8, 2, 1.6, 5.1], [47.8, 18.5, 2, 3.2, 4.0],
        [39.8, 40.3, 3, 3.8, 5.2],
    ];

    $comets = [
        [19, 6, 13, 0, false], [17, 19, 18, 12, false], [16, 31, 18, 10, true],
        [42, 44, 13, 8, false], [68, 57, 13, 0, false], [-1, 69, 12, 8, false],
        [15, 81, 17, 3, true], [25, 93, 11, 4, false],
    ];

    $planets = [
        [29.5, 29.2, 12, 3.5], [53.2, 81.4, 16, 0.4], [86.4, 66.3, 16, 4.9],
        [79.8, 85.3, 22, 0.8], [51.2, 9.6, 12, 2.6], [59.2, 76.3, 12, 0.9],
        [46.5, 71.8, 12, 3.3], [66.1, 54.7, 16, 2.9], [85.0, 13.0, 8, 1.1],
    ];

    $pluses = [
        [6.0, 14.0], [45.0, 7.6], [86.9, 10.8], [32.9, 94.5], [59.6, 23.3],
        [28.3, 51.8], [78.7, 51.7], [25.5, 53.1], [85.2, 90.4], [89.7, 87.1],
        [21.2, 46.2], [41.6, 41.1], [32.0, 66.7], [42.7, 24.6],
    ];
@endphp

<div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden select-none z-0 opacity-40 dark:opacity-100">
    {{-- Twinkling Stars --}}
    @foreach($stars as [$x, $y, $size, $delay, $duration])
        <div class="celios-star" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $size }}px;height:{{ $size }}px;animation-delay:{{ $delay }}s;animation-duration:{{ $duration }}s"></div>
    @endforeach

    {{-- Shooting Comets --}}
    @foreach($comets as [$x, $y, $duration, $delay, $emerald])
        <div class="celios-comet {{ $emerald ? 'celios-comet-emerald' : '' }}" style="left:{{ $x }}%;top:{{ $y }}%;animation-duration:{{ $duration }}s;animation-delay:{{ $delay }}s"></div>
    @endforeach

    {{-- Large Slow Orbital Rings --}}
    <div class="celios-orb-slow absolute -left-[9%] top-[24%] w-[520px] h-[520px] rounded-full border border-surface-container-high">
        <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary opacity-80"></div>
    </div>
    <div class="celios-orb-slow absolute -right-[9%] top-[48%] w-[640px] h-[640px] rounded-full border border-surface-container-high">
        <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary opacity-80"></div>
    </div>
    <div class="celios-orb-slow absolute -left-[8%] top-[76%] w-[480px] h-[480px] rounded-full border border-surface-container-high">
        <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary opacity-80"></div>
    </div>

    {{-- Floating Planets / Cells --}}
    @foreach($planets as [$x, $y, $size, $delay])
        <div class="celios-planet" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $size }}px;height:{{ $size }}px;animation-delay:{{ $delay }}s"></div>
    @endforeach

    {{-- Subtle Plus Grid Markers --}}
    @foreach($pluses as [$x, $y])
        <div class="celios-plus" style="left:{{ $x }}%;top:{{ $y }}%">+</div>
    @endforeach
</div>
