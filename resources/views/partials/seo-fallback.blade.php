@if (is_array($seo))
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    @foreach ($seo['alternates'] as $alternate)
        <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}">
    @endforeach
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:site_name" content="{{ $seo['siteName'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:locale" content="{{ $seo['locale'] }}">
    @foreach ($seo['alternateLocales'] as $alternateLocale)
        <meta property="og:locale:alternate" content="{{ $alternateLocale }}">
    @endforeach
    @if ($seo['image'])
        <meta property="og:image" content="{{ $seo['image'] }}">
    @endif
    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    @foreach ($seo['jsonLd'] as $json)
        {{-- Encoded server-side with JSON_HEX_TAG | JSON_HEX_AMP: safe to output raw. --}}
        <script type="application/ld+json">{!! $json !!}</script>
    @endforeach
@else
    <title>{{ config('app.name', 'Laravel') }}</title>
@endif
