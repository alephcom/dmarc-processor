<!doctype html>
<html lang="en">
@php
    $brand = config('app.name'); // the site's name; DMARC_BRAND_* is the operating company, used on reports;
    $brandLogo = asset('favicon.svg');
    $operator = config('dmarc.public_site.operator') ?: (config('dmarc.brand_name') ?: config('app.name'));
    $contact = config('dmarc.brand_contact');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <title>@yield('title', $brand.' · Free DMARC monitoring')</title>
    <meta name="description" content="Free DMARC monitoring: see who sends email as your domain and stop spoofing.">
    <meta name="theme-color" content="#052f4a">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $brand }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', $brand.' · Free DMARC monitoring')">
    <meta property="og:description" content="See who sends email as your domain, and stop the fakes.">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    @include('partials.site-tokens')
    <style>
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { transition: none !important; } }
        .wrap { max-width: 1160px; margin: 0 auto; padding: 0 24px; }
        .skip { position: absolute; left: 16px; top: -60px; z-index: 2; background: var(--card); color: var(--ink); padding: 10px 16px; border-radius: 8px; }
        .skip:focus { top: 12px; }
        h1 { font-size: clamp(34px, 5vw, 54px); line-height: 1.07; margin: 0 0 20px; letter-spacing: -0.03em; font-weight: 700; text-wrap: balance; }
        h2 { font-size: clamp(26px, 3.4vw, 36px); line-height: 1.15; margin: 0 0 12px; letter-spacing: -0.02em; text-wrap: balance; }
        h3 { font-size: 19px; line-height: 1.3; margin: 0 0 6px; letter-spacing: -0.01em; }
        p { margin: 0 0 16px; }
        .muted { color: var(--muted); }
        .intro { font-size: 18px; color: var(--muted); max-width: 62ch; margin-bottom: 36px; }
        section { padding: clamp(56px, 8vw, 96px) 0; scroll-margin-top: 0; }
        .tint { background: var(--tint); }
        .deep { background: var(--deep); color: var(--on-deep); }
        .deep .button { background: #fff; color: #052f4a; }
        .deep .button:hover { background: #dff2fd; }
        .deep .button.secondary { background: transparent; color: #fff; border-color: #6f9cb6; }
        .deep .button.secondary:hover { background: var(--deep-2); }
        .deep :focus-visible { outline-color: var(--sun); }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }

        header.site .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 72px; position: relative; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 17px; color: var(--ink); text-decoration: none; }
        .brand img { width: 32px; height: 32px; }
        nav.site { display: flex; gap: 4px; align-items: center; font-size: 15px; font-weight: 500; }
        nav.site a { padding: 10px 12px; border-radius: 8px; text-decoration: none; white-space: nowrap; color: var(--ink); }
        nav.site a:hover, nav.site a[aria-current="page"] { background: var(--tint); }
        nav.site a[aria-current="page"] { color: var(--accent); font-weight: 600; }
        nav.site a.signin { border: 1px solid var(--field); margin-left: 8px; }
        .nav-menu { display: none; position: relative; }
        .nav-menu summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border: 1px solid var(--line); border-radius: 8px; color: var(--ink); }
        .nav-menu summary::-webkit-details-marker { display: none; }
        .nav-menu summary:hover { background: var(--tint); }
        .nav-menu div { position: absolute; right: 0; top: calc(100% + 8px); z-index: 20; min-width: 210px; display: flex; flex-direction: column; padding: 8px; background: var(--card); border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 12px 32px rgba(5, 47, 74, .18); }
        .nav-menu a { padding: 10px 12px; border-radius: 8px; text-decoration: none; color: var(--ink); font-size: 15px; font-weight: 500; }
        .nav-menu a:hover { background: var(--tint); }
        @media (max-width: 720px) { nav.site .wide { display: none; } .nav-menu { display: block; } }
        @media (max-width: 560px) { .wrap { padding: 0 18px; } }

        footer.site { padding: 36px 0; font-size: 15px; color: var(--muted); border-top: 1px solid var(--line); }
        footer.site .wrap { display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: center; }
        footer.site .brand { font-size: 15px; margin-right: auto; }
        footer.site .brand img { width: 24px; height: 24px; }
        footer.site a:not(.brand) { color: var(--muted); }
        footer.site .operator { flex-basis: 100%; font-size: 14px; color: var(--muted); margin: 4px 0 0; }
    </style>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site">
    <div class="wrap">
        <a class="brand" href="{{ route('public.home') }}"><img src="{{ $brandLogo }}" alt="">{{ $brand }}</a>
        <nav class="site" aria-label="Main">
            <a class="wide" href="{{ route('public.check') }}" @if(request()->routeIs('public.check')) aria-current="page" @endif>Check a domain</a>
            <a class="wide" href="{{ route('public.home') }}#how">How it works</a>
            <a class="wide" href="{{ route('public.home') }}#questions">Questions</a>
            <a class="wide" href="{{ route('public.request') }}" @if(request()->routeIs('public.request')) aria-current="page" @endif>Request an account</a>
            <a class="signin" href="{{ url('/app/login') }}">Sign in</a>
            <details class="nav-menu">
                <summary aria-label="Menu">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </summary>
                <div>
                    <a href="{{ route('public.check') }}" @if(request()->routeIs('public.check')) aria-current="page" @endif>Check a domain</a>
                    <a href="{{ route('public.home') }}#how">How it works</a>
                    <a href="{{ route('public.home') }}#questions">Questions</a>
                    <a href="{{ route('public.request') }}" @if(request()->routeIs('public.request')) aria-current="page" @endif>Request an account</a>
                </div>
            </details>
        </nav>
    </div>
</header>
<main id="main">
    @yield('content')
</main>
<footer class="site">
    <div class="wrap">
        <a class="brand" href="{{ route('public.home') }}"><img src="{{ $brandLogo }}" alt="">{{ $brand }}</a>
        <a href="{{ route('public.check') }}">Check a domain</a>
        <a href="{{ route('public.request') }}">Request an account</a>
        <a href="{{ route('public.privacy') }}">Privacy</a>
        <a href="{{ url('/app/login') }}">Sign in</a>
        <a href="{{ config('dmarc.public_site.repo_url') }}">Source code on GitHub</a>
        <p class="operator">Operated by {{ $operator }}@if ($contact) · {{ $contact }}@endif</p>
    </div>
</footer>
</body>
</html>
