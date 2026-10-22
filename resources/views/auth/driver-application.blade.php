@extends('layouts.app')

@section('title')
Driver application | UEAS
@endsection

@section('body-class', 'auth-page')

@section('content')
<main class="auth-card auth-card-wide">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Apply as an ambulance driver</h1>
        <p class="auth-intro">An administrator will review your details and documents before creating your driver account.</p>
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
                    <div class="password-field">
                        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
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
                </div>
                <div>
                    <label for="password_confirmation">Confirm password</label>
                    <div class="password-field">
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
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
                </div>
            </div>
            <label for="vehicle_number">Ambulance registration number</label>
            <input id="vehicle_number" name="vehicle_number" value="{{ old('vehicle_number') }}" maxlength="50" required>
            <label for="vehicle_type">Ambulance type</label>
            <select id="vehicle_type" name="vehicle_type" required>
                <option value="">Select ambulance type</option>
                @foreach ($ambulanceTypes as $type)
                    <option value="{{ $type->value }}" @selected(old('vehicle_type') === $type->value)>{{ $type->value }} — {{ $type->description() }}</option>
                @endforeach
            </select>
            <label for="district_id">Primary district (Zilla)</label>
            <select id="district_id" name="district_id" required>
                <option value="">Select district</option>
                @foreach ($districts as $district)
                    <option value="{{ $district['id'] }}" @selected(old('district_id') === $district['id'])>{{ $district['name'] }} ({{ $district['bn_name'] }})</option>
                @endforeach
            </select>
            <label for="upazila_id">Primary upazila</label>
            <select id="upazila_id" name="upazila_id" required disabled>
                <option value="">Select a district first</option>
            </select>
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
    <script>
        const upazilasByDistrict = @json($upazilasByDistrict);
        const districtSelect = document.getElementById('district_id');
        const upazilaSelect = document.getElementById('upazila_id');
        const selectedUpazilaId = @json(old('upazila_id', ''));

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
@endsection
