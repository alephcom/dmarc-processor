@extends('invitations.layout')
@section('title', 'Two-factor authentication')
@section('content')
    <h1>Two-factor authentication</h1>
    <p>Enter the code from your authenticator app, or one of your recovery codes.</p>
    <form method="post" action="{{ route('sso.verify') }}">
        @csrf
        <label for="code">Code</label>
        <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code" maxlength="64">
        @error('code')<div class="error" role="alert">{{ $message }}</div>@enderror
        <button class="button" type="submit">Verify</button>
    </form>
@endsection
