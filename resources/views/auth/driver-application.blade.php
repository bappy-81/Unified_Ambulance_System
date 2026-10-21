<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver application | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card auth-card-wide">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Apply as an ambulance driver</h1>
        <p class="auth-intro">An administrator will review your details and documents before creating your driver account.</p>
        @if ($errors->any())
            <div class="validation-errors"><p>Please correct the following:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form class="management-form" method="POST" action="{{ route('driver-application.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="name">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autocomplete="name">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email">
            <label for="phone">Mobile number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" required autocomplete="tel">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2" maxlength="500" required>{{ old('address') }}</textarea>
            <div class="form-grid">
                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
                </div>
                <div>
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <label for="vehicle_number">Ambulance registration number</label>
            <input id="vehicle_number" name="vehicle_number" value="{{ old('vehicle_number') }}" maxlength="50" required>
            <label for="vehicle_type">Ambulance type</label>
            <input id="vehicle_type" name="vehicle_type" value="{{ old('vehicle_type') }}" maxlength="50" placeholder="Basic, Advanced..." required>
            <p class="upload-help">Upload clear JPG, PNG, or WebP images. Each file must be 4 MB or smaller. Documents are stored privately and only admins can review them.</p>
            <label for="profile_photo">Your photo</label>
            <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
            <label for="driving_license">Driving licence photo</label>
            <input id="driving_license" name="driving_license" type="file" accept="image/jpeg,image/png,image/webp" required>
            <label for="nid">NID photo</label>
            <input id="nid" name="nid" type="file" accept="image/jpeg,image/png,image/webp" required>
            <label for="ambulance_photo">Ambulance photo</label>
            <input id="ambulance_photo" name="ambulance_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
            <label for="ambulance_license">Ambulance registration/licence photo</label>
            <input id="ambulance_license" name="ambulance_license" type="file" accept="image/jpeg,image/png,image/webp" required>
            <button class="btn auth-submit" type="submit">Submit for admin verification</button>
        </form>
        <p class="auth-switch">Already approved? <a href="{{ route('login') }}">Log in</a></p>
    </main>
</body>
</html>
