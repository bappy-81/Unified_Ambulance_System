@extends('layouts.app')

@section('title')
Patient registration | UEAS
@endsection

@section('body-class', 'auth-page')

@section('content')
<main class="auth-card">
        <a class="auth-brand" href="/">UEAS</a>
        @php($reqAmbulance = request('request_ambulance', session('pending_request_ambulance_id')))
        <h1>Create a patient account</h1>
        <p class="auth-intro">Register with your contact details and start using the service.</p>

        @if ($reqAmbulance)
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; border-radius: 8px; padding: 12px; margin-bottom: 16px; color: #065f46; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 18px;">🚑</span>
                <div>
                    <strong>Fast-Track Ambulance Request:</strong>
                    <div>Create your patient account to immediately request this driver.</div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('register.patient') }}">
            @csrf
            @if ($reqAmbulance)
                <input type="hidden" name="request_ambulance" value="{{ $reqAmbulance }}">
            @endif

            <label for="name">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="phone">Mobile number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" required autocomplete="tel">
            @error('phone')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" required autocomplete="new-password">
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

            <label for="password_confirmation">Confirm password</label>
            <div class="password-field">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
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

            <button class="btn auth-submit" type="submit">Create patient account</button>
        </form>

        <p class="auth-switch">Wrong account type? <a href="{{ route('register') }}">Choose again</a></p>
        @if (!empty($reqAmbulance))
            <p class="auth-switch">Already registered? <a href="{{ route('login', ['type' => 'patient', 'request_ambulance' => $reqAmbulance]) }}">Log in</a></p>
        @else
            <p class="auth-switch">Already registered? <a href="{{ route('login', ['type' => 'patient']) }}">Log in</a></p>
        @endif
    </main>
@endsection
