@extends('layouts.app')

@section('title')
Admin login | UEAS
@endsection

@section('body-class', 'auth-page')

@section('content')
<main class="auth-card">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Admin login</h1>
        <p class="auth-intro">Sign in with an administrator account.</p>

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf

            <label for="email">Admin email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" required autocomplete="current-password">
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                    <svg class="password-toggle-show" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg class="password-toggle-hide" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label class="remember-option" for="remember">
                <input id="remember" name="remember" type="checkbox">
                Remember me
            </label>

            <button class="btn auth-submit" type="submit">Log in as admin</button>
        </form>

        <p class="auth-switch">Not an admin? <a href="{{ route('login') }}">Choose another login</a></p>
        <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create account</a></p>
    </main>
@endsection
