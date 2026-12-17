@php
    $stars = [
        [85.8, 85.0, 3, 3.1, 4.4], [19.1, 51.2, 2, 2.5, 5.4], [44.8, 14.9, 2, 2.2, 5.7],
        [59.4, 39.8, 2, 1.8, 5.2], [62.1, 82.5, 2, 0.3, 3.1], [59.8, 77.3, 2, 1.3, 4.8],
        [51.9, 63.7, 2, 2.0, 5.0], [65.2, 40.9, 3, 2.2, 5.8], [70.4, 31.9, 2, 0.9, 3.9],
        [56.2, 11.6, 2, 0.4, 3.9], [94.9, 84.0, 2, 0.0, 3.6], [47.1, 97.1, 2, 1.6, 3.2],
        [77.3, 27.4, 2, 0.3, 4.0], [75.3, 12.6, 3, 1.0, 3.3], [46.6, 48.7, 2, 2.7, 3.6],
        [97.6, 76.4, 2, 1.7, 4.2], [42.2, 21.9, 3, 1.1, 5.9], [98.8, 2.9, 3, 0.7, 6.0],
        [5.1, 15.3, 2, 1.8, 3.0], [82.4, 38.8, 3, 0.3, 3.6], [2.5, 37.1, 2, 2.5, 3.4],
        [82.6, 14.3, 3, 1.5, 4.9], [90.0, 81.1, 3, 1.0, 3.6], [68.3, 39.0, 2, 1.9, 3.2],
        [11.2, 4.8, 2, 3.9, 3.7], [26.2, 81.7, 3, 2.4, 3.9], [92.1, 96.8, 2, 0.5, 4.4],
        [28.5, 90.9, 2, 0.8, 3.0], [41.3, 25.4, 3, 0.2, 3.8], [10.0, 14.6, 2, 1.8, 4.0],
        [58.8, 91.5, 2, 1.9, 4.1], [95.4, 3.1, 3, 2.5, 4.4], [32.3, 98.9, 3, 0.3, 4.6],
        [89.2, 73.2, 2, 2.8, 5.4], [35.5, 68.1, 3, 3.6, 5.6], [93.5, 4.0, 3, 2.0, 3.0],
        [38.2, 2.2, 3, 0.3, 3.3], [98.3, 87.2, 2, 2.9, 4.2], [44.2, 83.2, 3, 0.3, 5.3],
        [31.4, 9.6, 2, 0.1, 5.9],
    ];

    $emeraldStars = [
        [67.3, 33.3, 1.4], [60.9, 12.9, 2.9], [13.7, 51.0, 1.0],
        [20.8, 52.9, 1.7], [37.7, 41.9, 2.1], [17.2, 22.2, 2.5], [62.7, 52.8, 3.4],
    ];

    $comets = [
        [5, 16, 17, 11, false],
        [40, 57, 17, 6, true],
        [-2, 86, 16, 6, false],
    ];

    // [side, offsetClass, topPct, sizeClass, dashedDur, greenDur, whiteDur]
    $orbitalSystems = [
        ['-left-[44%] md:-left-[8%]', 3, 'w-[300px] h-[300px] md:w-[480px] md:h-[480px]', 44, 12, 46],
        ['-right-[45%] md:-right-[10%]', 13, 'w-[340px] h-[340px] md:w-[580px] md:h-[580px]', 45, 14, 51],
        ['-left-[48%] md:-left-[12%]', 27, 'w-[320px] h-[320px] md:w-[640px] md:h-[640px]', 69, 16, 45],
        ['-right-[42%] md:-right-[8%]', 39, 'w-[300px] h-[300px] md:w-[460px] md:h-[460px]', 68, 12, 40],
        ['-left-[46%] md:-left-[7%]', 52, 'w-[320px] h-[320px] md:w-[540px] md:h-[540px]', 52, 13, 36],
        ['-right-[50%] md:-right-[12%]', 64, 'w-[360px] h-[360px] md:w-[620px] md:h-[620px]', 60, 15, 55],
        ['-left-[44%] md:-left-[8%]', 77, 'w-[320px] h-[320px] md:w-[500px] md:h-[500px]', 65, 12, 36],
        ['-right-[46%] md:-right-[9%]', 88, 'w-[300px] h-[300px] md:w-[560px] md:h-[560px]', 52, 12, 48],
    ];

    // [x, y, size, filled, delay]
    $planets = [
        [14.8, 49.7, 18, false, 5.0], [8.0, 95.2, 10, true, 4.9], [46.3, 90.0, 10, false, 5.0],
        [50.9, 66.2, 24, true, 4.3], [32.1, 80.9, 30, false, 1.7], [65.8, 29.4, 30, false, 2.1],
        [3.8, 15.8, 38, true, 2.7], [24.3, 16.2, 10, false, 0.3], [44.0, 62.2, 38, false, 3.9],
        [66.3, 21.7, 18, false, 2.9], [3.0, 47.4, 14, true, 4.3], [27.6, 35.5, 14, false, 4.2],
        [59.8, 74.1, 30, true, 2.4], [10.2, 90.7, 38, false, 4.3], [44.6, 61.8, 14, false, 5.5],
        [55.5, 85.7, 24, true, 4.8], [32.7, 95.3, 18, false, 0.6], [13.6, 25.8, 38, true, 2.3],
        [52.5, 77.3, 10, false, 1.9], [34.8, 10.8, 38, false, 2.6], [74.2, 48.8, 30, false, 0.2],
        [77.2, 19.3, 10, false, 2.0], [16.0, 51.6, 14, false, 4.3], [43.4, 85.7, 38, true, 3.5],
        [73.2, 44.3, 38, false, 3.4], [62.1, 52.1, 38, true, 5.1],
    ];

    // [x, y, sizeClass, duration]
    $arcSpinners = [
        [25.8, 65.8, 'w-12 h-12 md:w-20 md:h-20', 12],
        [21.5, 82.3, 'w-12 h-12 md:w-20 md:h-20', 10],
        [27.3, 49.8, 'w-12 h-12 md:w-20 md:h-20', 9],
        [13.2, 4.5, 'w-12 h-12 md:w-20 md:h-20', 9],
        [50.9, 8.0, 'w-9 h-9 md:w-11 md:h-11', 9],
        [74.3, 55.8, 'w-12 h-12 md:w-20 md:h-20', 9],
        [64.5, 10.1, 'w-9 h-9 md:w-11 md:h-11', 10],
        [39.8, 92.0, 'w-11 h-11 md:w-[60px] md:h-[60px]', 9],
    ];

    $pluses = [
        [27.6, 47.5], [14.1, 43.8], [79.5, 87.7], [47.3, 32.8],
        [20.2, 61.1], [89.9, 15.2], [76.0, 5.1], [20.4, 24.4],
    ];
@endphp

<div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden select-none z-0 opacity-35 dark:opacity-100">
    {{-- Twinkling Stars --}}
    @foreach($stars as [$x, $y, $size, $delay, $duration])
        <div class="celios-star" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $size }}px;height:{{ $size }}px;animation-delay:{{ $delay }}s;animation-duration:{{ $duration }}s"></div>
    @endforeach

    {{-- Shooting Comets --}}
    @foreach($comets as [$x, $y, $duration, $delay, $emerald])
        <div class="celios-comet {{ $emerald ? 'celios-comet-emerald' : '' }}" style="left:{{ $x }}%;top:{{ $y }}%;animation-duration:{{ $duration }}s;animation-delay:{{ $delay }}s"></div>
    @endforeach

    {{-- Multi-Ring Orbital Systems --}}
    @foreach($orbitalSystems as [$sideClass, $topPct, $sizeClass, $dashedDur, $greenDur, $whiteDur])
        <div class="absolute {{ $sideClass }} {{ $sizeClass }}" style="top:{{ $topPct }}%">
            <div class="celios-orbit-ring-solid absolute inset-0 rounded-full"></div>
            <div class="celios-orb-slow celios-orbit-ring-dashed absolute inset-[17%] rounded-full" style="animation-duration:{{ $dashedDur }}s"></div>
            <div class="celios-orb absolute inset-[17%]" style="animation-duration:{{ $greenDur }}s">
                <div class="absolute left-1/2 -top-1 -ml-1 w-2 h-2 rounded-full bg-primary"></div>
            </div>
            <div class="celios-orbit-ring-solid absolute inset-[34%] rounded-full"></div>
            <div class="celios-orb-reverse absolute inset-0" style="animation-duration:{{ $whiteDur }}s">
                <div class="absolute left-1/2 -top-[3px] -ml-[3px] w-1.5 h-1.5 rounded-full bg-on-surface"></div>
            </div>
        </div>
    @endforeach

    {{-- Floating Planets / Hollow & Filled Cells --}}
    @foreach($planets as [$x, $y, $size, $filled, $delay])
        <div class="celios-planet {{ $filled ? 'celios-planet-filled' : '' }}" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $size }}px;height:{{ $size }}px;animation-delay:{{ $delay }}s"></div>
    @endforeach

    {{-- Spinning Emerald / Gray Arc Spinners --}}
    @foreach($arcSpinners as [$x, $y, $sizeClass, $duration])
        <div class="celios-orb celios-arc-spinner absolute rounded-full {{ $sizeClass }}" style="left:{{ $x }}%;top:{{ $y }}%;animation-duration:{{ $duration }}s"></div>
    @endforeach

    {{-- Subtle Plus Grid Markers --}}
    @foreach($pluses as [$x, $y])
        <div class="celios-plus" style="left:{{ $x }}%;top:{{ $y }}%">+</div>
    @endforeach

    {{-- Glowing Emerald Twinkle Dots --}}
    @foreach($emeraldStars as [$x, $y, $delay])
        <div class="celios-star celios-star-emerald" style="left:{{ $x }}%;top:{{ $y }}%;width:6px;height:6px;animation-delay:{{ $delay }}s"></div>
    @endforeach
</div>
