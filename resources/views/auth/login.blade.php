<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card {{ $accountType ? '' : 'auth-choice-card' }}">
        <a class="auth-brand" href="/">UEAS</a>
        @if ($accountType)
            <h1>Log in as {{ $accountType === 'patient' ? 'patient' : 'ambulance driver' }}</h1>
            <p class="auth-intro">Enter the email and password for your {{ $accountType }} account.</p>
            @if (session('status'))
                <p class="status-message">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="account_type" value="{{ $accountType }}">

                <label for="email">Email</label>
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

        <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create account</a></p>
    </main>
</body>
</html>
