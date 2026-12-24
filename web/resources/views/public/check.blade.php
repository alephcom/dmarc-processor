@extends('public.layout')

@php
    $brand = config('dmarc.brand_name') ?: config('app.name');
    $installUrl = rtrim(config('dmarc.public_site.repo_url'), '/').'/blob/main/docs/INSTALL.md';
    $policy = $dmarc?->parsed['policy'] ?? null;
    $statusLabel = function (string $status): array {
        return match ($status) {
            'ok' => ['Passing', 'good'],
            'warn' => ['Needs a look', 'warn'],
            'error' => ['Problem found', 'bad'],
            'missing' => ['Not set up', 'bad'],
            default => ['Couldn\'t check', 'muted'],
        };
    };
@endphp

@section('title', ($domain ? "{$domain} · " : '').'Check your domain · '.$brand)

@push('head')
@if (\App\AccountRequests\Turnstile::enabled())
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
<style>
    .check-page { padding: clamp(40px, 6vw, 72px) 0; }
    .check-form { display: flex; flex-wrap: wrap; gap: 12px; align-items: stretch; max-width: 680px; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 20px; }
    .check-form .field { flex: 1 1 280px; }
    .check-form label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .check-form .button { flex: none; }
    .check-form .turnstile { flex: 1 0 100%; min-height: 65px; }
    .problems { background: var(--danger-soft); color: var(--danger); border-radius: 10px; padding: 14px 16px; margin-top: 20px; max-width: 680px; font-weight: 600; }

    .results { margin-top: 36px; display: grid; gap: 20px; }
    .summary { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 24px 28px; display: flex; flex-wrap: wrap; gap: 16px 28px; align-items: center; justify-content: space-between; }
    .summary h2 { margin: 0 0 4px; font-size: clamp(22px, 3vw, 28px); overflow-wrap: anywhere; }
    .summary p { margin: 0; color: var(--muted); max-width: 60ch; }

    .checks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .check-card { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 24px; display: flex; flex-direction: column; gap: 14px; }
    .check-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .check-head h3 { margin: 0; font-size: 20px; }
    .badge { font-size: 13px; font-weight: 600; border-radius: 6px; padding: 4px 10px; white-space: nowrap; }
    .badge.good { background: var(--good-soft); color: var(--good); }
    .badge.warn { background: var(--tint); color: var(--accent); }
    .badge.bad { background: var(--bad-soft); color: var(--bad); }
    .badge.muted { background: var(--tint); color: var(--muted); }

    .meta { display: flex; flex-wrap: wrap; gap: 8px 20px; font-size: 14px; color: var(--muted); margin: 0; }
    .meta strong { color: var(--ink); }
    .record { background: var(--tint); border: 1px solid var(--line); border-radius: 10px; padding: 12px 14px; margin: 0; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; line-height: 1.5; white-space: pre-wrap; overflow-wrap: anywhere; }

    .issues { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
    .issues li { border-left: 3px solid var(--line); padding-left: 14px; font-size: 15px; }
    .issues li.error { border-color: var(--bad); }
    .issues li.warning { border-color: var(--accent); }
    .issues li.info { border-color: var(--field); }
    .issues .fix { display: block; color: var(--muted); font-size: 14px; margin-top: 4px; }

    .next-step { background: var(--deep); color: var(--on-deep); border-radius: 16px; padding: 28px; display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between; }
    .next-step h3 { margin: 0 0 6px; font-size: 21px; }
    .next-step p { margin: 0; color: var(--on-deep-muted); max-width: 58ch; }
    .next-step .actions { margin: 0; }
    @media (max-width: 860px) { .checks { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 560px) { .check-form .button { width: 100%; } .summary, .check-card, .next-step { padding: 20px; } }
</style>
@endpush

@section('content')
<section class="check-page tint">
    <div class="wrap">
        <h1>Check your domain</h1>
        <p class="intro">See your current public DMARC and SPF records, no sign-in required. We only read public DNS — nothing is stored.</p>

        <form class="check-form" method="post" action="{{ route('public.check.run') }}" role="search">
            @csrf
            <div class="field">
                <label for="domain">Domain name</label>
                <input type="text" id="domain" name="domain" value="{{ $input }}" placeholder="example.com" autocapitalize="none" spellcheck="false" autocomplete="off" required @if($error) aria-invalid="true" aria-describedby="domain-error" @endif>
            </div>
            <button class="button" type="submit">Check records</button>
            @if (\App\AccountRequests\Turnstile::enabled())
                <div class="turnstile">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="{{ \App\AccountRequests\Turnstile::CHECK_ACTION }}" data-theme="auto"></div>
                </div>
            @endif
        </form>

        @if ($error)
            <div class="problems" id="domain-error" role="alert">{{ $error }}</div>
        @endif

        @if ($domain && $dmarc && $spf)
            @php
                [$dmarcLabel, $dmarcTone] = $statusLabel($dmarc->status);
                [$spfLabel, $spfTone] = $statusLabel($spf->status);
                $headline = match (true) {
                    $dmarc->status === 'missing' => 'No DMARC record found yet',
                    $policy === 'reject' => 'DMARC is set to reject spoofed mail',
                    $policy === 'quarantine' => 'DMARC is set to quarantine suspicious mail',
                    $policy === 'none' => 'Monitoring is on, enforcement is off',
                    default => 'DMARC needs attention',
                };
            @endphp
            <div class="results" aria-live="polite">
                <div class="summary">
                    <div>
                        <h2>{{ $domain }}</h2>
                        <p>{{ $headline }}.</p>
                    </div>
                    <a class="button" href="{{ route('public.request') }}">Request a free account</a>
                </div>

                <div class="checks">
                    <article class="check-card">
                        <div class="check-head">
                            <h3>DMARC</h3>
                            <span class="badge {{ $dmarcTone }}">{{ $dmarcLabel }}</span>
                        </div>
                        @if ($policy)
                            <p class="meta">
                                <span>Policy: <strong>p={{ $policy }}</strong></span>
                                @if (isset($dmarc->parsed['pct']) && $dmarc->parsed['pct'] !== 100)
                                    <span>Applied to: <strong>{{ $dmarc->parsed['pct'] }}%</strong></span>
                                @endif
                                <span>Reports: <strong>{{ ! empty($dmarc->parsed['rua']) ? 'Configured' : 'Not configured' }}</strong></span>
                            </p>
                        @endif
                        @if ($dmarc->raw)
                            <pre class="record">{{ $dmarc->raw }}</pre>
                        @endif
                        @if ($dmarc->issues)
                            <ul class="issues">
                                @foreach ($dmarc->issues as $issue)
                                    <li class="{{ $issue->severity }}">
                                        {{ $issue->message }}
                                        @if ($issue->fix)
                                            <span class="fix">{{ $issue->fix }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="muted" style="margin: 0;">No syntax issues found in your DMARC record.</p>
                        @endif
                    </article>

                    <article class="check-card">
                        <div class="check-head">
                            <h3>SPF</h3>
                            <span class="badge {{ $spfTone }}">{{ $spfLabel }}</span>
                        </div>
                        @if (isset($spf->parsed['lookups']))
                            <p class="meta">
                                <span>DNS lookups: <strong>{{ $spf->parsed['lookups'] }} of 10</strong></span>
                                @if (($spf->parsed['void_lookups'] ?? 0) > 0)
                                    <span>Void lookups: <strong>{{ $spf->parsed['void_lookups'] }} of 2</strong></span>
                                @endif
                            </p>
                        @endif
                        @if ($spf->raw)
                            <pre class="record">{{ $spf->raw }}</pre>
                        @endif
                        @if ($spf->issues)
                            <ul class="issues">
                                @foreach ($spf->issues as $issue)
                                    <li class="{{ $issue->severity }}">
                                        {{ $issue->message }}
                                        @if ($issue->fix)
                                            <span class="fix">{{ $issue->fix }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="muted" style="margin: 0;">No issues found in your SPF record.</p>
                        @endif
                    </article>
                </div>

                <div class="next-step">
                    <div>
                        <h3>Want to see who's actually sending as {{ $domain }}?</h3>
                        <p>A DNS check only shows your published settings. Request a free account to receive daily aggregate reports and a guided path to enforcement.</p>
                    </div>
                    <div class="actions">
                        <a class="button" href="{{ route('public.request') }}">Request a free account</a>
                        <a class="button secondary" href="{{ $installUrl }}">Self-host guide</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
