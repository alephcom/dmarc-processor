@extends('public.layout')

@section('title', 'Request received · '.(config('dmarc.brand_name') ?: config('app.name')))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
<section>
    <div class="wrap" style="max-width: 720px;">
        <svg viewBox="0 0 64 64" width="64" height="64" aria-hidden="true" style="margin-bottom: 20px;"><circle cx="32" cy="32" r="32" fill="#16a34a"/><path d="M19 33l9 9 18-19" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <h1>Thanks, we've got your request.</h1>
        <p class="intro">We'll review it within {{ config('dmarc.public_site.review_hours') }} hours. Once it's approved you'll get an email invitation to set up your sign-in and add your domains. If you don't see it, check your spam folder.</p>
        <h2 style="font-size: 22px;">While you wait</h2>
        <p>Find out who looks after DNS for your domains: that's where you'll publish the DMARC record. It's usually the company you bought the domain from, or your web host.</p>
        <div class="actions"><a class="button secondary" href="{{ route('public.home') }}">Back to home</a></div>
    </div>
</section>
@endsection
