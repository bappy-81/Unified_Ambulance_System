@extends('layouts.app')

@section('title')
Log in | UEAS
@endsection

@section('body-class', 'auth-page')

@section('content')
<main class="auth-card {{ $accountType ? '' : 'auth-choice-card' }}">
        <a class="auth-brand" href="/">UEAS</a>
        @if ($accountType)
            @php($reqAmbulance = request('request_ambulance', session('pending_request_ambulance_id')))
            <h1>Log in as {{ $accountType === 'patient' ? 'patient' : 'ambulance driver' }}</h1>
            <p class="auth-intro">Enter the email and password for your {{ $accountType }} account.</p>

            @if ($reqAmbulance)
                <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; border-radius: 8px; padding: 12px; margin-bottom: 16px; color: #065f46; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 18px;">🚑</span>
                    <div>
                        <strong>Fast-Track Ambulance Request:</strong>
                        <div>Log in to send your request directly to this driver.</div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="account_type" value="{{ $accountType }}">
                @if ($reqAmbulance)
                    <input type="hidden" name="request_ambulance" value="{{ $reqAmbulance }}">
                @endif

                <label for="email">Email</label>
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

                <button class="btn auth-submit" type="submit">Log in</button>
            </form>

            <p class="auth-switch">Wrong account type? <a href="{{ route('login') }}">Choose again</a></p>
        @else
            <h1>Log in</h1>
            <p class="auth-intro">Choose the account you want to log in to.</p>
            <div class="auth-choice-list">
                <a class="auth-choice" href="{{ route('login', ['type' => 'patient']) }}">
                    <span class="auth-choice-icon" aria-hidden="true">P</span>
                    <span><strong>Patient</strong><small>Find and book an ambulance</small></span>
                    <span class="auth-choice-arrow" aria-hidden="true">›</span>
                </a>
                <a class="auth-choice" href="{{ route('login', ['type' => 'driver']) }}">
                    <span class="auth-choice-icon" aria-hidden="true">D</span>
                    <span><strong>Ambulance driver</strong><small>Manage your ambulance and bookings</small></span>
                    <span class="auth-choice-arrow" aria-hidden="true">›</span>
                </a>
                <a class="auth-choice" href="{{ route('admin.login') }}">
                    <span class="auth-choice-icon auth-choice-admin" aria-hidden="true">A</span>
                    <span><strong>Admin</strong><small>System administration</small></span>
                    <span class="auth-choice-arrow" aria-hidden="true">›</span>
                </a>
            </div>
        @endif

        @if (!empty($reqAmbulance))
            <p class="auth-switch">Don't have an account? <a href="{{ route('register.patient', ['request_ambulance' => $reqAmbulance]) }}">Create patient account</a></p>
        @else
            <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create account</a></p>
        @endif
    </main>
@endsection
