@php
    $locale = 'en';
    $brand = null;
    $siteName = config('app.name', 'Celios');
    $contactEmail = '';
    $hasCustomLogo = false;
    $logoUrl = '';
    $copyrightText = '';
    $statusValue = '';
    $expectedBack = '';
    $customHeading = '';
    $customMessage = '';

    try {
        $locale = app()->getLocale() ?: 'en';
        $brand = function_exists('current_brand') ? current_brand() : null;
        $siteName = $brand?->name ?: (function_exists('setting') ? (string) setting('site_name', config('app.name', 'Celios')) : (string) config('app.name', 'Celios'));
        $contactEmail = is_string($brand?->email) ? trim($brand->email) : '';
        $hasCustomLogo = $brand?->hasCustomLogo() ?? false;
        $logoUrl = $hasCustomLogo ? (string) ($brand?->logo_dark_url ?: $brand?->logo_light_url ?: '') : '';
        $copyrightText = is_string($brand?->copyright_text) ? trim($brand->copyright_text) : '';

        if (function_exists('setting')) {
            $statusValue = trim((string) setting('maintenance_status', ''));
            $expectedBack = trim((string) setting('maintenance_expected_back', ''));
            $customHeading = trim((string) setting('maintenance_heading', ''));
            $customMessage = trim((string) setting('maintenance_message', ''));
        }
    } catch (\Throwable) {
        // Keep safe defaults when DB/cache is unavailable during maintenance
    }

    if ($siteName === '') {
        $siteName = 'Celios';
    }

    $exceptionMessage = '';
    if (isset($exception) && $exception instanceof \Throwable) {
        $rawExMsg = trim((string) $exception->getMessage());
        if ($rawExMsg !== '' && ! in_array($rawExMsg, ['Service Unavailable', '503 Service Unavailable'], true)) {
            $exceptionMessage = $rawExMsg;
        }
    }

    $heading = $customHeading !== '' ? $customHeading : __('errors.503_title');
    $message = $customMessage !== ''
        ? $customMessage
        : ($exceptionMessage !== '' ? $exceptionMessage : __('errors.503_message'));
    $statusLabel = $statusValue !== '' ? $statusValue : __('errors.503_status_default');
    $expectedLabel = $expectedBack !== '' ? $expectedBack : __('errors.503_expected_default');
    $copyright = $copyrightText !== '' ? $copyrightText : ('© ' . date('Y') . ' ' . $siteName);

    $stars = [
        [58.7, 15.3, 2, 3.7], [61.8, 9.2, 3, 0.1], [27.4, 25.0, 3, 4.0],
        [53.9, 54.7, 3, 1.6], [24.8, 17.3, 2, 3.7], [72.7, 66.1, 3, 0.3],
        [31.3, 5.9, 2, 3.5], [58.9, 89.5, 3, 1.6], [40.1, 78.3, 3, 1.8],
        [85.6, 12.2, 2, 0.5], [27.3, 66.2, 2, 3.1], [42.6, 81.3, 3, 2.3],
        [57.9, 88.0, 3, 2.7], [83.5, 96.2, 2, 2.7], [68.7, 33.7, 2, 2.2],
        [70.1, 22.8, 2, 3.3],
    ];

    $cells = [
        ['delay' => '0.00s', 'center' => false],
        ['delay' => '0.28s', 'center' => false],
        ['delay' => '0.56s', 'center' => false],
        ['delay' => '0.28s', 'center' => false],
        ['delay' => '0.56s', 'center' => true],
        ['delay' => '0.84s', 'center' => false],
        ['delay' => '0.56s', 'center' => false],
        ['delay' => '0.84s', 'center' => false],
        ['delay' => '1.12s', 'center' => false],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }} — {{ $siteName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: #090a0c;
            color: #f8fafc;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        .m-shell {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: #090a0c;
        }
        .m-bg {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            user-select: none;
        }
        .m-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .m-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 20px;
            border-bottom: 1px solid #2c2f38;
        }
        .m-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: #f8fafc;
        }
        .m-brand img {
            height: 28px;
            width: auto;
            max-width: 160px;
            object-fit: contain;
        }
        .m-nav-link {
            color: #b4c1d3;
            font-size: 14px;
            transition: color .2s ease;
        }
        .m-nav-link:hover { color: #f8fafc; }
        .m-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .m-center {
            width: 100%;
            max-width: 560px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .m-grid {
            display: grid;
            grid-template-columns: repeat(3, 28px);
            gap: 8px;
        }
        .m-cell {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: #2a2c34;
            animation: m-lit 2.4s ease-in-out infinite;
        }
        .m-cell-center {
            background: #10b981;
            animation: none;
        }
        .m-title {
            margin: 36px 0 0;
            font-size: 38px;
            line-height: 42px;
            font-weight: 600;
            letter-spacing: -0.035em;
            color: #f8fafc;
        }
        .m-desc {
            margin: 20px 0 0;
            font-size: 16px;
            line-height: 25px;
            color: #b4c1d3;
            max-width: 460px;
        }
        .m-card {
            margin-top: 36px;
            width: 100%;
            max-width: 360px;
            background: #15161b;
            border: 1px solid #353844;
            border-radius: 16px;
            text-align: left;
            font-size: 14px;
        }
        .m-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 16px;
            padding: 16px 20px;
        }
        .m-row-label { color: #b4c1d3; }
        .m-row-value { color: #f8fafc; text-align: right; }
        .m-row-accent {
            color: #10b981;
            font-variant-numeric: tabular-nums;
            text-align: right;
        }
        .m-divider {
            height: 1px;
            background: #353844;
        }
        .m-urgent {
            margin: 28px 0 0;
            font-size: 15px;
            line-height: 24px;
            color: #b4c1d3;
        }
        .m-urgent a {
            color: #f8fafc;
            border-bottom: 1px solid #4d5262;
            padding-bottom: 1px;
            transition: border-color .2s ease;
        }
        .m-urgent a:hover { border-bottom-color: #10b981; }
        .m-footer {
            padding: 24px 20px;
            border-top: 1px solid #2c2f38;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            color: #b4c1d3;
        }
        .m-footer a {
            color: #f8fafc;
            transition: color .2s ease;
        }
        .m-footer a:hover { color: #10b981; }

        /* Cosmic backdrop */
        .m-orbit-wrap {
            position: absolute;
            right: -42%;
            top: 6%;
            width: 340px;
            height: 340px;
        }
        .m-orbit-solid {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 1px solid #454957;
        }
        .m-orbit-dashed {
            position: absolute;
            inset: 17%;
            border-radius: 50%;
            border: 1px dashed #5a6070;
            animation: m-spin 30s linear infinite;
        }
        .m-orbit-sat-green {
            position: absolute;
            inset: 17%;
            animation: m-spin 12s linear infinite;
        }
        .m-orbit-sat-green::after {
            content: "";
            position: absolute;
            left: 50%;
            top: -4px;
            margin-left: -4px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
        }
        .m-orbit-inner {
            position: absolute;
            inset: 34%;
            border-radius: 50%;
            border: 1px solid #454957;
        }
        .m-orbit-sat-white {
            position: absolute;
            inset: 0;
            animation: m-spin-r 40s linear infinite;
        }
        .m-orbit-sat-white::after {
            content: "";
            position: absolute;
            left: 50%;
            top: -3px;
            margin-left: -3px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #f8fafc;
        }
        .m-star {
            position: absolute;
            border-radius: 50%;
            background: #f8fafc;
            animation: m-twinkle 4s ease-in-out infinite;
        }
        .m-planet {
            position: absolute;
            left: 10%;
            top: 82%;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #2a2c34;
            border: 1px solid #6b7284;
            animation: m-bob 8s ease-in-out infinite;
        }

        /* Animations */
        @keyframes m-rise {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: none; }
        }
        @keyframes m-spin { to { transform: rotate(360deg); } }
        @keyframes m-spin-r { to { transform: rotate(-360deg); } }
        @keyframes m-twinkle { 0%, 100% { opacity: .4; } 50% { opacity: 1; } }
        @keyframes m-bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes m-lit { 0%, 100% { background: #2a2c34; } 50% { background: #10b981; } }

        .m-r1 { animation: m-rise .9s ease both; }
        .m-r2 { animation: m-rise .9s .15s ease both; }
        .m-r3 { animation: m-rise .9s .3s ease both; }

        @media (min-width: 768px) {
            .m-header { padding: 20px 48px; }
            .m-main { padding: 64px 24px; }
            .m-grid { grid-template-columns: repeat(3, 36px); gap: 10px; }
            .m-cell { width: 36px; height: 36px; }
            .m-title { margin-top: 44px; font-size: 56px; line-height: 60px; }
            .m-desc { font-size: 18px; line-height: 28px; }
            .m-footer { padding: 28px 48px; }
            .m-orbit-wrap { right: -6%; top: 18%; width: 560px; height: 560px; }
            .m-planet { left: 14%; top: 72%; width: 16px; height: 16px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .m-r1, .m-r2, .m-r3, .m-orbit-dashed, .m-orbit-sat-green, .m-orbit-sat-white, .m-star, .m-planet, .m-cell {
                animation: none;
            }
        }
    </style>
</head>
<body>
    <div class="m-shell">
        <div class="m-bg" aria-hidden="true">
            <div class="m-orbit-wrap">
                <div class="m-orbit-solid"></div>
                <div class="m-orbit-dashed"></div>
                <div class="m-orbit-sat-green"></div>
                <div class="m-orbit-inner"></div>
                <div class="m-orbit-sat-white"></div>
            </div>

            @foreach($stars as [$x, $y, $size, $delay])
                <div class="m-star" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $size }}px;height:{{ $size }}px;animation-delay:{{ $delay }}s"></div>
            @endforeach

            <div class="m-planet"></div>
        </div>

        <div class="m-content">
            <header class="m-header">
                <div class="m-brand">
                    @if($logoUrl !== '')
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                    @endif
                    <span>{{ $siteName }}</span>
                </div>

                @if($contactEmail !== '')
                    <a class="m-nav-link" href="mailto:{{ $contactEmail }}">{{ __('errors.503_contact') }}</a>
                @endif
            </header>

            <main class="m-main">
                <div class="m-center">
                    <div class="m-grid m-r1" aria-hidden="true">
                        @foreach($cells as $cell)
                            <div class="m-cell {{ $cell['center'] ? 'm-cell-center' : '' }}" @if(!$cell['center']) style="animation-delay:{{ $cell['delay'] }}" @endif></div>
                        @endforeach
                    </div>

                    <h1 class="m-title m-r2">{{ $heading }}</h1>
                    <p class="m-desc m-r3">{{ $message }}</p>

                    <div class="m-card m-r3">
                        <div class="m-row">
                            <span class="m-row-label">{{ __('errors.503_what_is_happening') }}</span>
                            <span class="m-row-value">{{ $statusLabel }}</span>
                        </div>
                        <div class="m-divider"></div>
                        <div class="m-row">
                            <span class="m-row-label">{{ __('errors.503_expected_back') }}</span>
                            <span class="m-row-accent">{{ $expectedLabel }}</span>
                        </div>
                    </div>

                    @if($contactEmail !== '')
                        <p class="m-urgent m-r3">
                            {{ __('errors.503_urgent_prefix') }}
                            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        </p>
                    @endif
                </div>
            </main>

            <footer class="m-footer">
                <div>{{ $copyright }}</div>
                <div>{{ __('errors.503_website_by') }} <a href="https://celios.dev" target="_blank" rel="noopener noreferrer">Celios</a></div>
            </footer>
        </div>
    </div>
</body>
</html>
