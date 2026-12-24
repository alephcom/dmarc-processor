@extends('public.layout')

@php
    $limit = number_format(config('dmarc.public_site.free_monthly_emails'));
    $repo = config('dmarc.public_site.repo_url');
    $hours = config('dmarc.public_site.review_hours');
    // Example figures for the illustration only.
    $senders = [
        ['Google Workspace', '1,842', 'pass', 'Passing'],
        ['Mailchimp', '610', 'pass', 'Passing'],
        ['Your website', '96', 'fix', 'Needs a fix'],
        ['Unknown server', '37', 'fake', 'Not you'],
    ];
    $policies = [
        ['monitor', 'Monitor', 'p=none', 'Not stopped', 'missed', 'Nothing changes for your mail. You see every sender in your reports, so you can find and fix the real ones first.'],
        ['quarantine', 'Quarantine', 'p=quarantine', 'Spam folder', 'spam', 'Fakes go to spam. You can start with a quarter of them and turn it up as you gain confidence.'],
        ['reject', 'Reject', 'p=reject', 'Refused', 'out', 'Fakes are turned away before they reach anyone. This is the goal, and we tell you when it is safe to get here.'],
    ];
@endphp

@push('head')
<style>
    .hero { padding: clamp(48px, 7vw, 92px) 0; }
    .hero .wrap { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: clamp(36px, 5vw, 72px); align-items: center; }
    .hero .lead { font-size: clamp(18px, 1.7vw, 20px); color: var(--on-deep-muted); max-width: 54ch; }
    .hero .terms { margin: 20px 0 0; font-size: 15px; color: var(--on-deep-muted); }

    .senders { background: var(--card); color: var(--ink); border-radius: 16px; padding: 24px; box-shadow: 0 24px 60px rgba(0, 12, 22, .45); }
    .senders header { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; margin-bottom: 8px; font-weight: 600; }
    .senders small { font-size: 13px; color: var(--muted); font-weight: 400; }
    .senders ul { list-style: none; margin: 0; padding: 0; }
    .senders li { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; gap: 4px 14px; align-items: center; padding: 14px 0; border-top: 1px solid var(--line); }
    .senders li b { font-weight: 600; }
    .senders .n { color: var(--muted); font-variant-numeric: tabular-nums; font-size: 15px; }
    .tag { font-size: 13px; font-weight: 600; border-radius: 6px; padding: 3px 9px; white-space: nowrap; }
    .tag.pass, .tag.in { background: var(--good-soft); color: var(--good); }
    .tag.fix { background: var(--tint); color: var(--accent); }
    .tag.fake { background: var(--bad-soft); color: var(--bad); }
    .senders li.fake { margin: 0 -24px -24px; padding: 18px 24px; background: var(--bad-soft); border-top: 0; border-radius: 0 0 16px 16px; }
    .senders li.fake .tag { background: #b3400f; color: #fff; }
    .senders li.fake .n { color: var(--ink); }

    /* Policy demo: plain radio buttons, no script. */
    .demo { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; border: 0; margin: 0; padding: 0; }
    .demo legend { float: left; width: 100%; font-weight: 600; margin-bottom: 14px; grid-column: 1 / -1; padding: 0; }
    .demo > input { position: absolute; opacity: 0; pointer-events: none; }
    .demo > label { margin: 0; padding: 14px 18px; border: 1px solid var(--field); border-radius: 12px; cursor: pointer; background: var(--card); }
    .demo > label:hover { border-color: var(--accent); }
    .demo > label code { display: block; font-size: 14px; font-weight: 400; color: var(--muted); }
    .demo > input:checked + label { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
    .demo > input:checked + label code { color: inherit; }
    .demo > input:focus-visible + label { outline: 3px solid var(--accent); outline-offset: 3px; }
    .outcome { display: none; grid-column: 1 / -1; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 8px 28px 24px; }
    #policy-monitor:checked ~ .outcome.monitor, #policy-quarantine:checked ~ .outcome.quarantine, #policy-reject:checked ~ .outcome.reject { display: block; }
    .mail { display: grid; grid-template-columns: 44px minmax(0, 1fr) minmax(24px, 120px) 124px; gap: 16px; align-items: center; padding: 20px 0; border-bottom: 1px solid var(--line); }
    .mail svg { display: block; width: 44px; height: 32px; }
    .mail span { display: block; color: var(--muted); font-size: 15px; }
    .mail i { height: 2px; background: var(--field); position: relative; }
    .mail i::after { content: ""; position: absolute; right: 0; top: -4px; width: 8px; height: 8px; border-top: 2px solid var(--field); border-right: 2px solid var(--field); transform: rotate(45deg); }
    .mail .tag { font-size: 15px; padding: 8px 10px; text-align: center; color: var(--bad); background: var(--bad-soft); }
    .mail .tag.in { background: var(--good-soft); color: var(--good); }
    .mail .tag.spam { background: var(--tint); color: var(--ink); }
    .mail .tag.missed { background: var(--bad-soft); color: var(--bad); }
    .outcome p { margin: 20px 0 0; max-width: 68ch; }

    .features { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 44px clamp(32px, 5vw, 72px); }
    .features p { color: var(--muted); margin-bottom: 14px; }
    .sample { background: var(--tint); border-radius: 10px; padding: 14px 16px; font-size: 14px; display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; }
    .sample code { overflow-wrap: anywhere; }
    .sample .path { flex: 1; display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; font-weight: 600; }
    .path span { border-top: 5px solid var(--line); padding-top: 6px; color: var(--muted); }
    .path .done { border-color: var(--accent); color: var(--ink); }

    .steps { list-style: none; padding: 0; margin: 36px 0 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; counter-reset: step; }
    .steps li { counter-increment: step; }
    .steps li::before { content: counter(step); display: grid; place-items: center; width: 44px; height: 44px; margin-bottom: 16px; border-radius: 50%; background: var(--accent); color: var(--on-accent); font-weight: 700; font-size: 18px; }

    .hosting { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
    .hosting > div { display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 16px; padding: 28px; background: var(--card); }
    .hosting h3 { font-size: 22px; margin-bottom: 14px; }
    .hosting ul { padding-left: 20px; margin: 0 0 24px; }
    .hosting li { margin-bottom: 8px; }
    .hosting .button { margin-top: auto; align-self: flex-start; }

    .faq { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 32px 64px; }
    .faq details { border-top: 1px solid var(--line); }
    .faq details:last-child { border-bottom: 1px solid var(--line); }
    .faq summary { cursor: pointer; font-weight: 600; font-size: 17px; padding: 18px 0; }
    .faq details p { color: var(--muted); max-width: 66ch; }

    @media (max-width: 860px) {
        .hero .wrap, .features, .steps, .hosting, .faq { grid-template-columns: minmax(0, 1fr); }
        .faq { gap: 8px; }
    }
    @media (max-width: 560px) {
        .wrap { padding: 0 18px; }
        .demo { gap: 6px; }
        .demo > label { padding: 12px 8px; text-align: center; font-size: 15px; }
        .demo > label code { font-size: 12px; }
        .outcome { padding: 4px 18px 20px; }
        .mail { grid-template-columns: 44px minmax(0, 1fr); gap: 10px 14px; }
        .mail i { display: none; }
        .mail .tag { grid-column: 2; justify-self: start; }
    }
</style>
@endpush

@section('content')
<section class="hero deep">
    <div class="wrap">
        <div>
            <h1>Email security basics should be easy, and free.</h1>
            <p class="lead">Anyone can send email that pretends to come from your domain. We show you who does, help you fix the senders that are really yours, and guide you to blocking the rest.</p>
            <div class="actions">
                <a class="button" href="{{ route('public.request') }}">Request a free account</a>
                <a class="button secondary" href="#policy">See how it works</a>
            </div>
            <p class="terms">Free for up to {{ $limit }} emails a month. Open source.</p>
        </div>
        <div class="senders" role="group" aria-label="Example list of senders using a domain">
            <header><span>Who sends as your domain</span><small>Example, last 30 days</small></header>
            <ul>
                @foreach ($senders as [$name, $count, $kind, $label])
                    <li class="{{ $kind }}"><b>{{ $name }}</b><span class="n">{{ $count }} emails</span><span class="tag {{ $kind }}">{{ $label }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

<section class="tint" id="policy">
    <div class="wrap">
        <h2>Stop the fakes without losing real mail</h2>
        <p class="intro">DMARC is a public setting on your domain that tells mailbox providers what to do with email that can't prove it came from you. It builds on two other checks, SPF and DKIM. You tighten it in stages.</p>
        <fieldset class="demo">
            <legend>Pick a stage to see what happens</legend>
            @foreach ($policies as [$key, $name, $code])
                <input type="radio" name="policy" id="policy-{{ $key }}" value="{{ $key }}" @checked($loop->first)>
                <label for="policy-{{ $key }}">{{ $name }} <code>{{ $code }}</code></label>
            @endforeach
            @foreach ($policies as [$key, $name, $code, $where, $class, $text])
                <div class="outcome {{ $key }}">
                    <div class="mail">
                        <svg viewBox="0 0 44 32" aria-hidden="true"><rect width="44" height="32" rx="4" fill="#2a78d6"/><path d="M4 6l18 14L40 6" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <div><strong>Your real email</strong><span>Proves it came from you</span></div><i aria-hidden="true"></i><div class="tag in">Inbox</div>
                    </div>
                    <div class="mail">
                        <svg viewBox="0 0 44 32" aria-hidden="true"><rect width="44" height="32" rx="4" fill="#eb6834"/><path d="M4 6l18 14L40 6" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <div><strong>A fake using your address</strong><span>Can't prove it</span></div><i aria-hidden="true"></i><div class="tag {{ $class }}">{{ $where }}</div>
                    </div>
                    <p>{{ $text }}</p>
                </div>
            @endforeach
        </fieldset>
    </div>
</section>

<section>
    <div class="wrap">
        <h2>What you get</h2>
        <p class="intro">Everything you need to go from no protection to full protection, in plain English.</p>
        <div class="features">
            <div>
                <h3>Guided setup</h3>
                <p>A step-by-step wizard checks your current DNS and gives you the exact DMARC, SPF and DKIM records to publish.</p>
                <div class="sample"><code>v=DMARC1; p=none; rua=mailto:…</code></div>
            </div>
            <div>
                <h3>See who sends as you</h3>
                <p>We collect the reports mailbox providers send every day and turn them into a list of services you'll recognize.</p>
                <div class="sample"><strong>Mailchimp</strong><span class="tag pass">Passing</span><span class="muted">610 emails</span></div>
            </div>
            <div>
                <h3>Alerts and reports</h3>
                <p>Get told when something breaks or a new sender appears, plus regular digests and printable reports.</p>
                <div class="sample"><span class="tag fake">Alert</span><span>Mailchimp has started failing DMARC</span></div>
            </div>
            <div>
                <h3>A safe path to enforcement</h3>
                <p>We check your real senders all pass before suggesting each next step, so you don't block your own mail.</p>
                <div class="sample"><div class="path"><span class="done">Monitor</span><span class="done">Quarantine</span><span>Reject</span></div></div>
            </div>
        </div>
    </div>
</section>

<section class="tint" id="how">
    <div class="wrap">
        <h2>How to get started</h2>
        <ol class="steps">
            <li><h3>Request an account</h3><span class="muted">Tell us who you are and which domains you'd like to protect. Anybody is welcome to ask.</span></li>
            <li><h3>We review it within {{ $hours }} hours</h3><span class="muted">A real person checks each request, to keep the service running well for everyone.</span></li>
            <li><h3>Accept your invitation</h3><span class="muted">You'll get an email to set up your sign-in, then the wizard walks you through adding your domains.</span></li>
        </ol>
    </div>
</section>

<section>
    <div class="wrap">
        <h2>Let us host it, or run it yourself</h2>
        <p class="intro">It's the same software either way.</p>
        <div class="hosting">
            <div>
                <h3>We host it, free</h3>
                <ul>
                    <li>For domains that send <strong>up to {{ $limit }} emails a month</strong></li>
                    <li>Small businesses, charities, clubs, schools and individuals</li>
                    <li>Nothing to install</li>
                    <li>The free service <strong>doesn't include tech support</strong>. The wizard explains each step, and the documentation is <a href="{{ $repo }}">on GitHub</a>.</li>
                </ul>
                <a class="button" href="{{ route('public.request') }}">Request a free account</a>
            </div>
            <div>
                <h3>You host it</h3>
                <ul>
                    <li>For anyone who sends more, or wants to keep the data in-house</li>
                    <li>Free and open source</li>
                    <li>Runs on your own server with Docker, using a guided installer</li>
                </ul>
                <a class="button secondary" href="{{ $repo }}">Self-host from GitHub</a>
            </div>
        </div>
    </div>
</section>

<section class="tint" id="questions">
    <div class="wrap faq">
        <h2>Common questions</h2>
        <div>
            <details open>
                <summary>Can you read my email?</summary>
                <p>No. DMARC aggregate reports list the servers that sent mail as your domain, how many messages there were and whether they passed. They don't contain the messages. Your email never passes through this service.</p>
            </details>
            <details>
                <summary>Could this stop my own email arriving?</summary>
                <p>Not at the first stage: monitoring doesn't change how your mail is delivered. Later stages can affect senders that aren't set up properly, so we check your legitimate senders are passing before recommending each step.</p>
            </details>
            <details>
                <summary>What do I need?</summary>
                <p>A domain name, and access to its DNS settings (usually where you bought the domain or host your website). If someone else looks after that for you, you can pass them the records we give you.</p>
            </details>
            <details>
                <summary>How soon will I see something?</summary>
                <p>Once your DMARC record is published, the first reports usually arrive within 24 to 48 hours. We suggest at least 30 days of monitoring before you tighten the policy.</p>
            </details>
        </div>
    </div>
</section>

<section class="deep">
    <div class="wrap">
        <h2>Find out who is sending as you</h2>
        <div class="actions">
            <a class="button" href="{{ route('public.request') }}">Request a free account</a>
        </div>
    </div>
</section>
@endsection
