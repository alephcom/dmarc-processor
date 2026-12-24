<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <title>@yield('title') · {{ config('app.name') }}</title>
    @include('partials.site-tokens')
    <style>
        body { min-height: 100vh; display: grid; align-content: center; justify-items: center; gap: 24px; background: var(--deep); padding: 24px 16px; }
        main { width: 100%; max-width: 440px; background: var(--card); border-radius: 16px; padding: clamp(24px, 6vw, 40px); }
        h1 { font-size: 26px; line-height: 1.2; letter-spacing: -0.02em; margin: 0 0 8px; }
        p { color: var(--muted); margin: 0 0 16px; }
        main > p:last-child { margin-bottom: 0; }
        p strong { color: var(--ink); overflow-wrap: anywhere; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 18px; color: var(--on-deep); }
        .brand img { width: 32px; height: 32px; }
        .button { width: 100%; margin-top: 24px; }
    </style>
</head>
<body>
<div class="brand"><img src="{{ asset('favicon.svg') }}" alt="">{{ config('app.name') }}</div>
<main>
    @yield('content')
</main>
</body>
</html>
