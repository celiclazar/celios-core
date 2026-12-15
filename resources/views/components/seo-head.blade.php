<title>{{ $seo->title }}</title>
@if(filled($seo->description))
    <meta name="description" content="{{ $seo->description }}">
@endif
@if(filled($seo->robots))
    <meta name="robots" content="{{ $seo->robots }}">
@endif
@if(filled($seo->canonical))
    <link rel="canonical" href="{{ $seo->canonical }}" />
@endif
@foreach($seo->alternates as $hreflang => $href)
    <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}" />
@endforeach

{{-- OpenGraph --}}
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:title" content="{{ $seo->resolvedOgTitle() }}">
@if(filled($seo->resolvedOgDescription()))
    <meta property="og:description" content="{{ $seo->resolvedOgDescription() }}">
@endif
@if(filled($seo->canonical))
    <meta property="og:url" content="{{ $seo->canonical }}">
@endif
@if(filled($seo->ogImage))
    <meta property="og:image" content="{{ $seo->ogImage }}">
@endif
@if(filled($seo->ogSiteName))
    <meta property="og:site_name" content="{{ $seo->ogSiteName }}">
@endif
@if(filled($seo->ogLocale))
    <meta property="og:locale" content="{{ $seo->ogLocale }}">
@endif
@if($seo->ogType === 'article')
    @if(!empty($seo->articleMeta['published_time']))
        <meta property="article:published_time" content="{{ $seo->articleMeta['published_time'] }}">
    @endif
    @if(!empty($seo->articleMeta['modified_time']))
        <meta property="article:modified_time" content="{{ $seo->articleMeta['modified_time'] }}">
    @endif
    @if(!empty($seo->articleMeta['section']))
        <meta property="article:section" content="{{ $seo->articleMeta['section'] }}">
    @endif
    @if(!empty($seo->articleMeta['author']))
        <meta name="author" content="{{ $seo->articleMeta['author'] }}">
    @endif
@endif

{{-- Twitter / X Card --}}
<meta name="twitter:card" content="{{ $seo->twitterCard }}">
<meta name="twitter:title" content="{{ $seo->resolvedOgTitle() }}">
@if(filled($seo->resolvedOgDescription()))
    <meta name="twitter:description" content="{{ $seo->resolvedOgDescription() }}">
@endif
@if(filled($seo->ogImage))
    <meta name="twitter:image" content="{{ $seo->ogImage }}">
@endif

{{-- Structured Data (JSON-LD) --}}
@foreach($seo->jsonLd as $schema)
    <script type="application/ld+json" @nonce>{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
