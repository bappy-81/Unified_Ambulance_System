<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit profile | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('profile.show') }}">← My profile</a>
        <p class="tagline">ACCOUNT SETTINGS</p>
        <h1>Edit profile</h1>
        @if ($errors->any())
            <div class="validation-errors"><p>Please correct the following:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form class="management-form" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
            <label for="phone">Mobile number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="30" required autocomplete="tel">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="3" maxlength="500">{{ old('address', $user->address) }}</textarea>
            <button class="btn" type="submit">Save profile</button>
        </form>

        @if ($user->role === 'driver' && $user->driverApplication)
            <h2>Request document or ambulance update</h2>
            <p class="form-intro">Changes to your profile identity details above are immediate. Replacement verification documents or ambulance details need admin approval. After you submit, your ambulance will be temporarily unavailable and you cannot manage bookings until the admin reviews your update. It will automatically return to its previous availability after approval or rejection.</p>
            @if ($pendingChangeRequest)
                <p class="status-message">Update request #{{ $pendingChangeRequest->id }} is pending. You can submit another request after it has been reviewed.</p>
            @else
                <form class="management-form" method="POST" action="{{ route('driver.profile.verification-update') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="vehicle_number">New ambulance registration number (optional)</label>
                    <input id="vehicle_number" name="vehicle_number" maxlength="50" value="{{ old('vehicle_number') }}">
                    <label for="vehicle_type">New ambulance type (optional)</label>
                    <input id="vehicle_type" name="vehicle_type" maxlength="50" value="{{ old('vehicle_type') }}">
                    <p class="upload-help">Leave unchanged documents empty. JPG, PNG, or WebP only; maximum 4 MB per file.</p>
                    <label for="profile_photo">Replacement profile photo</label>
                    <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp">
                    <label for="driving_license">Replacement driving licence</label>
                    <input id="driving_license" name="driving_license" type="file" accept="image/jpeg,image/png,image/webp">
                    <label for="nid">Replacement NID</label>
                    <input id="nid" name="nid" type="file" accept="image/jpeg,image/png,image/webp">
                    <label for="ambulance_photo">Replacement ambulance photo</label>
                    <input id="ambulance_photo" name="ambulance_photo" type="file" accept="image/jpeg,image/png,image/webp">
                    <label for="ambulance_license">Replacement ambulance licence</label>
                    <input id="ambulance_license" name="ambulance_license" type="file" accept="image/jpeg,image/png,image/webp">
                    <label class="checkbox-label" for="confirm_temporary_block">
                        <input id="confirm_temporary_block" name="confirm_temporary_block" type="checkbox" value="1" required @checked(old('confirm_temporary_block'))>
                        I understand that submitting this update will temporarily block my ambulance and booking controls until admin review.
                    </label>
                    <button class="secondary-button" type="submit">Submit for admin approval</button>
                </form>
            @endif
        @elseif ($user->role === 'driver')
            <h2>Verification documents</h2>
            <p class="form-intro">This demo driver account has no verification documents to update.</p>
        @endif
    </main>
</body>
</html>
