{{-- Colours and type shared by the public site and the invitation pages. Inline: the app has no front-end build step. --}}
<link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
<style>
    :root {
        color-scheme: light dark;
        --deep: #052f4a; --deep-2: #0a4263; --on-deep: #fff; --on-deep-muted: #bcd9ea;
        --bg: #fff; --tint: #eef6fb; --card: #fff; --ink: #0f1f2b; --muted: #4a5b68; --line: #d7e1e8; --field: #8496a3;
        --accent: #0369a1; --accent-hover: #075985; --on-accent: #fff; --sun: #7dd3fc;
        --pass: #2a78d6; --fail: #eb6834; --good: #15803d; --good-soft: #dcfce7; --bad: #b3400f; --bad-soft: #ffe9df; --danger: #b91c1c; --danger-soft: #fef2f2;
    }
    @media (prefers-color-scheme: dark) {
        :root {
            --deep: #06273c; --deep-2: #0a3a57;
            --bg: #0c1419; --tint: #111d25; --card: #15232c; --ink: #eef4f8; --muted: #a5b6c2; --line: #263944; --field: #5d7382;
            --accent: #7dd3fc; --accent-hover: #bae6fd; --on-accent: #052f4a;
            --pass: #5598e7; --good: #86efac; --good-soft: #12351f; --bad: #ffb595; --bad-soft: #43200f; --danger: #fca5a5; --danger-soft: #3b1515;
        }
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--ink); font: 16px/1.6 "Inter Variable", Inter, system-ui, -apple-system, "Segoe UI", sans-serif; }
    a { color: var(--accent); text-underline-offset: 3px; }
    :focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
    .button { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 10px 22px; border: 1px solid transparent; border-radius: 10px; background: var(--accent); color: var(--on-accent); font: inherit; font-weight: 600; text-align: center; text-decoration: none; cursor: pointer; }
    .button:hover { background: var(--accent-hover); }
    .button.secondary { background: transparent; color: var(--accent); border-color: var(--field); }
    .button.secondary:hover { background: var(--tint); }
    label { display: block; font-weight: 600; margin: 20px 0 6px; }
    input[type=text], input[type=email], input[type=password], textarea { width: 100%; min-height: 48px; padding: 10px 14px; border: 1px solid var(--field); border-radius: 10px; background: var(--card); color: var(--ink); font: inherit; }
    input:read-only { background: var(--tint); color: var(--muted); }
    [aria-invalid=true] { border-color: var(--danger) !important; }
    .hint { font-size: 14px; color: var(--muted); margin-top: 6px; }
    .error { color: var(--danger); font-size: 14px; font-weight: 500; margin-top: 6px; }
</style>
