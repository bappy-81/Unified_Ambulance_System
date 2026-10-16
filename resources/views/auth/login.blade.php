<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Welcome back</h1>
        <p class="auth-intro">Log in to your ambulance system account.</p>

        <form method="POST" action="{{ route('login') }}">
            @csrf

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

        <p class="auth-switch">New to UEAS? <a href="{{ route('register') }}">Create an account</a></p>
    </main>
</body>
</html>
