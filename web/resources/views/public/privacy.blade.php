@extends('public.layout')

@php
    $brand = config('app.name');
    $operator = config('dmarc.public_site.operator') ?: (config('dmarc.brand_name') ?: config('app.name'));
    $contact = config('dmarc.brand_contact');
    $retentionDays = (int) config('dmarc.default_retention_days', 395);
    $repo = config('dmarc.public_site.repo_url');
@endphp

@section('title', 'Privacy & data · '.$brand)

@push('head')
<style>
    .privacy { padding: clamp(40px, 6vw, 72px) 0; }
    .privacy .wrap { max-width: 780px; }
    .privacy h2 { font-size: 22px; margin: 36px 0 10px; }
    .privacy ul { padding-left: 22px; margin: 0 0 16px; }
    .privacy li { margin-bottom: 8px; }
</style>
@endpush

@section('content')
<section class="privacy">
    <div class="wrap">
        <h1>Privacy &amp; data</h1>
        <p class="intro">This hosted instance of {{ $brand }} is operated by {{ rtrim($operator, '.') }}. Here is what we collect, what we don't, and how long we keep it.</p>

        <h2>We never read your email</h2>
        <p>Your email does not pass through this service. DMARC aggregate reports (<code>rua</code>) are XML summaries sent by mailbox providers. They list sending server IP addresses, message counts, and authentication results — not message bodies, subjects, or attachments.</p>

        <h2>Public domain check</h2>
        <p>When you use the <a href="{{ route('public.check') }}">domain check tool</a>, we perform live public DNS lookups for DMARC and SPF records and show you the result. We do not store the domain you checked.</p>

        <h2>Account requests</h2>
        <p>When you submit the <a href="{{ route('public.request') }}">request a free account</a> form, we store:</p>
        <ul>
            <li>Your name, email address, organization, and the domains you list</li>
            <li>Any optional note you include</li>
            <li>Your IP address and browser user agent, to help prevent spam and abuse</li>
        </ul>
        @if (\App\AccountRequests\Turnstile::enabled())
            <p>The domain check tool and account request form use Cloudflare Turnstile to block automated abuse.</p>
        @endif

        <h2>Accounts &amp; DMARC reports</h2>
        <p>If your account is approved, we keep your account details, domain configuration, and incoming DMARC aggregate reports so you can review trends over time. Raw reports and detailed records are kept for up to <strong>{{ $retentionDays }} days</strong> by default unless an organization sets a shorter retention period.</p>

        <h2>Cookies &amp; analytics</h2>
        <p>The public pages don't use advertising trackers or third-party analytics. Essential session and security cookies are used only when you submit a form or sign in.</p>

        <h2>Your data &amp; deleting an account</h2>
        <p>We don't sell or share your data with advertisers. If you want a copy of your data or want your account and domains deleted, contact us{{ $contact ? ' at '.$contact : '' }}.</p>
        @if ($contact)
            <p class="muted">Operator: {{ $operator }} · {{ $contact }}</p>
        @else
            <p class="muted">Operator: {{ $operator }}</p>
        @endif

        <p style="margin-top: 32px;">Because {{ $brand }} is <a href="{{ $repo }}">open source</a>, you can inspect how it handles data or run your own instance on a server you control.</p>
    </div>
</section>
@endsection
