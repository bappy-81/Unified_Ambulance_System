<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient registration | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Create a patient account</h1>
        <p class="auth-intro">Register with your contact details and start using the service.</p>

        <form method="POST" action="{{ route('register.patient') }}">
            @csrf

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
            <input id="password" name="password" type="password" required autocomplete="new-password">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

            <button class="btn auth-submit" type="submit">Create patient account</button>
        </form>

        <p class="auth-switch">Wrong account type? <a href="{{ route('register') }}">Choose again</a></p>
        <p class="auth-switch">Already registered? <a href="{{ route('login', ['type' => 'patient']) }}">Log in</a></p>
    </main>
</body>
</html>
