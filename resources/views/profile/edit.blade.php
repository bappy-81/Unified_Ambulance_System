@extends('layouts.app')

@section('title')
Edit profile | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('profile.show') }}">← My profile</a>
        <p class="tagline">ACCOUNT SETTINGS</p>
        <h1>Edit profile</h1>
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
            @if ($user->role === 'driver')
                <label for="district_id">Primary district (Zilla)</label>
                <select id="district_id" name="district_id">
                    <option value="">Select district</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district['id'] }}" @selected(old('district_id', $user->ambulance?->primary_district_id ?? $user->driverApplication?->district_id) === $district['id'])>{{ $district['name'] }} ({{ $district['bn_name'] }})</option>
                    @endforeach
                </select>
                <label for="upazila_id">Primary upazila</label>
                <select id="upazila_id" name="upazila_id" disabled>
                    <option value="">Select a district first</option>
                </select>
            @endif
            <div id="password-section" style="margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                <label for="password">Change password <small style="color: #64748b; font-weight: normal;">(leave blank to keep current password)</small></label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="New password (at least 8 characters)">

                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Confirm new password">
            </div>
            <button class="btn" type="submit">Save profile</button>
        </form>

        @if ($user->role === 'driver' && $user->driverApplication)
            @php($isFirstTimeVerification = ! (bool) $user->initial_verification_completed)
            <h2>{{ $isFirstTimeVerification ? 'Submit verification documents' : 'Request document or ambulance update' }}</h2>
            <p class="form-intro">
                @if ($isFirstTimeVerification)
                    Your account was added directly by an administrator. Please upload your verification documents (driving licence, NID, etc.) below for administrative verification. <strong>Your ambulance and booking controls will NOT be blocked during this initial submission.</strong>
                @else
                    Changes to your profile identity details above are immediate. Replacement verification documents or ambulance details need admin approval. After you submit, your ambulance will be temporarily unavailable and you cannot manage bookings until the admin reviews your update. It will automatically return to its previous availability after approval or rejection.
                @endif
            </p>
            @if ($pendingChangeRequest)
                <p class="status-message">Update request #{{ $pendingChangeRequest->id }} is pending. You can submit another request after it has been reviewed.</p>
            @else
                <form class="management-form" method="POST" action="{{ route('driver.profile.verification-update') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="vehicle_number">New ambulance registration number</label>
                    <input id="vehicle_number" name="vehicle_number" maxlength="50" value="{{ old('vehicle_number') }}">
                    <label for="vehicle_type">New ambulance type</label>
                    <select id="vehicle_type" name="vehicle_type">
                        <option value="">No change</option>
                        @foreach ($ambulanceTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('vehicle_type') === $type->value)>{{ $type->value }}</option>
                        @endforeach
                    </select>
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
                    @if ($isFirstTimeVerification)
                        <div style="margin: 12px 0; padding: 10px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46; font-size: 13px;">
                            ✚ <strong>First-time submission guarantee:</strong> Your ambulance and booking capabilities will remain active while the administrator verifies your documents.
                        </div>
                    @else
                        <label class="checkbox-label" for="confirm_temporary_block">
                            <input id="confirm_temporary_block" name="confirm_temporary_block" type="checkbox" value="1" required @checked(old('confirm_temporary_block'))>
                            I understand that submitting this update will temporarily block my ambulance and booking controls until admin review.
                        </label>
                    @endif
                    <button class="secondary-button" type="submit">Submit for admin approval</button>
                </form>
            @endif
        @elseif ($user->role === 'driver')
            <h2>Verification documents</h2>
            <p class="form-intro">This demo driver account has no verification documents to update.</p>
        @endif
    </main>
    @if ($user->role === 'driver')
        <script>
            const upazilasByDistrict = @json($upazilasByDistrict);
            const districtSelect = document.getElementById('district_id');
            const upazilaSelect = document.getElementById('upazila_id');
            const selectedUpazilaId = @json(old('upazila_id', $user->ambulance?->primary_upazila_id ?? $user->driverApplication?->upazila_id ?? ''));

            function populateUpazilas() {
                const upazilas = upazilasByDistrict[districtSelect.value] || [];
                upazilaSelect.replaceChildren(new Option(
                    upazilas.length ? 'Select upazila' : 'Select a district first',
                    ''
                ));
                upazilas.forEach((upazila) => {
                    upazilaSelect.add(new Option(
                        `${upazila.name} (${upazila.bn_name})`,
                        upazila.id,
                        false,
                        upazila.id === selectedUpazilaId
                    ));
                });
                upazilaSelect.disabled = upazilas.length === 0;
            }

            districtSelect.addEventListener('change', populateUpazilas);
            populateUpazilas();
        </script>
    @endif
@endsection
