@extends('public.layout')

@section('title', 'Request a free account · '.config('app.name'))

@php($limit = number_format(config('dmarc.public_site.free_monthly_emails')))

@push('head')
    @if (\App\AccountRequests\Turnstile::enabled())
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <style>
        .request-page { padding: clamp(40px, 6vw, 72px) 0; }
        .request-page h1 { font-size: clamp(32px, 4.4vw, 46px); }
        .columns { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 32px 56px; align-items: start; }
        .panel { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: clamp(20px, 3vw, 36px); }
        .pair label { margin-top: 0; }
        .pair { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 20px; }
        textarea { min-height: 104px; resize: vertical; display: block; }
        .check { display: flex; gap: 12px; align-items: flex-start; font-weight: 500; padding: 14px 16px; background: var(--tint); border-radius: 10px; cursor: pointer; }
        .check input { flex: none; width: 20px; height: 20px; margin: 2px 0 0; accent-color: var(--accent); }
        .turnstile { margin-top: 20px; min-height: 65px; }
        .hp { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
        .problems { background: var(--danger-soft); color: var(--danger); border-radius: 10px; padding: 14px 16px; margin-bottom: 24px; font-weight: 600; }
        aside h2 { font-size: 20px; }
        aside ol { margin: 0 0 28px; padding-left: 22px; }
        aside li { margin-bottom: 10px; padding-left: 4px; }
        .panel .button { margin-top: 24px; }
        @media (max-width: 860px) { .columns { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 560px) { .panel .button { width: 100%; } }
    </style>
@endpush

@section('content')
<section class="request-page tint">
    <div class="wrap">
        <h1>Request a free account</h1>
        <p class="intro">Anybody is welcome to ask. We review every request within {{ config('dmarc.public_site.review_hours') }} hours and email you an invitation to get started.</p>

        <div class="columns">
        <form class="panel" method="post" action="{{ route('public.request.store') }}">
            @csrf
            @if ($errors->any())
                <div class="problems" role="alert">Your request hasn't been sent yet. Please check the {{ $errors->count() === 1 ? 'highlighted answer' : $errors->count().' highlighted answers' }} below.</div>
            @endif
            <div class="hp" aria-hidden="true">
                <label for="website">Leave this empty</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="pair">
                <div>
                    <label for="name">Your name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<div class="error" id="name-error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" aria-describedby="email-hint @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror>
                    <div class="hint" id="email-hint">Your invitation will be sent here.</div>
                    @error('email')<div class="error" id="email-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <label for="organisation">Organization</label>
            <input type="text" id="organisation" name="organisation" value="{{ old('organisation') }}" required maxlength="255" autocomplete="organization" aria-describedby="organisation-hint @error('organisation') organisation-error @enderror" @error('organisation') aria-invalid="true" @enderror>
            <div class="hint" id="organisation-hint">Your company, charity, club or just your own name.</div>
            @error('organisation')<div class="error" id="organisation-error">{{ $message }}</div>@enderror

            <label for="domains">Domains to protect</label>
            <textarea id="domains" name="domains" required maxlength="2000" placeholder="example.com&#10;mail.example.com" autocapitalize="none" spellcheck="false" aria-describedby="domains-hint @error('domains') domains-error @enderror" @error('domains') aria-invalid="true" @enderror>{{ old('domains') }}</textarea>
            <div class="hint" id="domains-hint">One per line. It's the part after the @ in your email address.</div>
            @error('domains')<div class="error" id="domains-error">{{ $message }}</div>@enderror

            <label for="message">Anything else? <span class="muted">(optional)</span></label>
            <textarea id="message" name="message" maxlength="2000" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
            @error('message')<div class="error" id="message-error">{{ $message }}</div>@enderror

            <label class="check"><input type="checkbox" name="volume" value="1" required @checked(old('volume')) aria-describedby="volume-hint @error('volume') volume-error @enderror" @error('volume') aria-invalid="true" @enderror> <span>My domains send no more than {{ $limit }} emails a month in total.</span></label>
            <div class="hint" id="volume-hint">This uses the honour system, though we reserve the right to begin throttling in the future. Sending more? We suggest <a href="{{ config('dmarc.public_site.repo_url') }}">running your own copy</a> instead.</div>
            @error('volume')<div class="error" id="volume-error">{{ $message }}</div>@enderror

            @if (\App\AccountRequests\Turnstile::enabled())
                <div class="turnstile">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="{{ \App\AccountRequests\Turnstile::ACTION }}" data-theme="auto"></div>
                </div>
                @error('turnstile')<div class="error" role="alert">{{ $message }}</div>@enderror
            @endif

            <button class="button" type="submit">Send request</button>
        </form>

        <aside>
            <h2>What happens next</h2>
            <ol>
                <li>A real person reviews your request.</li>
                <li>You get an email invitation to set up your sign-in.</li>
                <li>The setup wizard gives you the records to publish, step by step.</li>
            </ol>
            <h2>Good to know</h2>
            <p>You'll need access to the DNS settings for your domains, or to someone who has it.</p>
            <p>The free service doesn't include tech support.</p>
            <p><a href="{{ route('public.privacy') }}">Privacy &amp; how we handle your data</a></p>
        </aside>
        </div>
    </div>
</section>
@endsection
