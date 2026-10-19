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
            <input id="password" name="password" type="password" required autocomplete="current-password">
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
