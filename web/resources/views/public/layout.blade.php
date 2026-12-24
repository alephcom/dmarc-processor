<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <title>@yield('title', config('app.name').' · Free DMARC monitoring')</title>
    <meta name="description" content="Free DMARC monitoring: see who sends email as your domain and stop spoofing.">
    <meta name="theme-color" content="#052f4a">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', config('app.name').' · Free DMARC monitoring')">
    <meta property="og:description" content="See who sends email as your domain, and stop the fakes.">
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

        header.site .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 72px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 17px; color: var(--ink); text-decoration: none; }
        .brand img { width: 32px; height: 32px; }
        nav.site { display: flex; gap: 4px; align-items: center; font-size: 15px; font-weight: 500; }
        nav.site a { padding: 10px 12px; border-radius: 8px; text-decoration: none; white-space: nowrap; color: var(--ink); }
        nav.site a:hover { background: var(--tint); }
        nav.site a.signin { border: 1px solid var(--field); margin-left: 8px; }
        @media (max-width: 720px) { nav.site .wide { display: none; } }

        footer.site { padding: 36px 0; font-size: 15px; color: var(--muted); border-top: 1px solid var(--line); }
        footer.site .wrap { display: flex; flex-wrap: wrap; gap: 12px 28px; align-items: center; }
        footer.site .brand { font-size: 15px; margin-right: auto; }
        footer.site .brand img { width: 24px; height: 24px; }
        footer.site a:not(.brand) { color: var(--muted); }
    </style>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site">
    <div class="wrap">
        <a class="brand" href="{{ route('public.home') }}"><img src="{{ asset('favicon.svg') }}" alt="">{{ config('app.name') }}</a>
        <nav class="site" aria-label="Main">
            <a class="wide" href="{{ route('public.home') }}#how">How it works</a>
            <a class="wide" href="{{ route('public.home') }}#questions">Questions</a>
            <a class="wide" href="{{ route('public.request') }}">Request an account</a>
            <a class="signin" href="{{ url('/app/login') }}">Sign in</a>
        </nav>
    </div>
</header>
<main id="main">
    @yield('content')
</main>
<footer class="site">
    <div class="wrap">
        <a class="brand" href="{{ route('public.home') }}"><img src="{{ asset('favicon.svg') }}" alt="">{{ config('app.name') }}</a>
        <a href="{{ route('public.request') }}">Request an account</a>
        <a href="{{ url('/app/login') }}">Sign in</a>
        <a href="{{ config('dmarc.public_site.repo_url') }}">Source code on GitHub</a>
    </div>
</footer>
</body>
</html>
