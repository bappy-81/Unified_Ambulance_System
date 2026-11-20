<form class="management-form" method="POST" action="{{ $ambulance->exists ? route('admin.ambulances.update', $ambulance) : route('admin.ambulances.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($ambulance->exists) @method('PUT') @endif
    <label for="vehicle_number">Vehicle number</label>
    <input id="vehicle_number" name="vehicle_number" value="{{ old('vehicle_number', $ambulance->vehicle_number) }}" maxlength="50" required>
    <label for="type">Type</label>
    <select id="type" name="type" required>
        <option value="">Select ambulance type</option>
        @if ($ambulance->exists && ! in_array($ambulance->type, \App\Enums\AmbulanceType::values(), true))
            <option value="{{ $ambulance->type }}" @selected(old('type', $ambulance->type) === $ambulance->type)>{{ $ambulance->type }} (current type)</option>
        @endif
        @foreach ($ambulanceTypes as $type)
            <option value="{{ $type->value }}" @selected(old('type', $ambulance->type) === $type->value)>{{ $type->value }}</option>
        @endforeach
    </select>
    <label for="status">Status</label>
    <select id="status" name="status" required>
        @foreach (['available' => 'Available', 'maintenance' => 'Maintenance', 'unavailable' => 'Unavailable'] as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $ambulance->status ?: 'available') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <label for="hospital_id">Hospital</label>
    <select id="hospital_id" name="hospital_id">
        <option value="">No hospital assigned</option>
        @foreach ($hospitals as $hospital)
            <option value="{{ $hospital->id }}" @selected((string) old('hospital_id', $ambulance->hospital_id) === (string) $hospital->id)>{{ $hospital->name }}{{ $hospital->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>

    <label for="ambulance_photo">Ambulance photo (Pic)</label>
    <input id="ambulance_photo" name="ambulance_photo" type="file" accept="image/jpeg,image/png,image/webp">
    @if ($ambulance->ambulance_photo_path)
        <p class="upload-help">Current photo: <a href="{{ route('admin.ambulances.photo', $ambulance) }}" target="_blank">View ambulance photo</a></p>
    @endif

    <div class="form-grid">
        <div>
            <label for="primary_district_id">Primary district (Zilla)</label>
            <select id="primary_district_id" name="primary_district_id">
                <option value="">Select district</option>
                @foreach ($districts as $district)
                    <option value="{{ $district['id'] }}" @selected(old('primary_district_id', $ambulance->primary_district_id) === $district['id'])>{{ $district['name'] }} ({{ $district['bn_name'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="primary_upazila_id">Primary upazila</label>
            <select id="primary_upazila_id" name="primary_upazila_id" disabled>
                <option value="">Select a district first</option>
            </select>
        </div>
    </div>

    @if (! $ambulance->exists)
        <div class="form-section-card" style="margin: 20px 0; padding: 18px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc;">
            <h3 style="margin-top: 0; margin-bottom: 8px; font-size: 16px; color: #0f766e;">Driver account details (Direct driver creation)</h3>
            <p class="form-intro" style="margin-bottom: 14px; font-size: 13px; color: #64748b;">
                Fill these fields to directly create and assign a driver account. Upon their first login, the driver will receive a security notification to change their initial password and can later submit their verification documents.
            </p>

            <label for="driver_name">Driver name</label>
            <input id="driver_name" name="driver_name" value="{{ old('driver_name') }}" maxlength="255" placeholder="e.g. Mohammad Rahim">

            <label for="driver_email">Driver email</label>
            <input id="driver_email" name="driver_email" type="email" value="{{ old('driver_email') }}" maxlength="255" placeholder="driver@example.com">

            <label for="initial_password">Initial password</label>
            <input id="initial_password" name="initial_password" type="password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters">

            <label for="driver_phone">Driver mobile number</label>
            <input id="driver_phone" name="driver_phone" type="tel" value="{{ old('driver_phone') }}" maxlength="30" placeholder="017xxxxxxxx">
        </div>
    @else
        @if ($ambulance->driver)
            <div style="margin: 16px 0; padding: 12px; background: #f1f5f9; border-radius: 6px;">
                <strong>Assigned driver:</strong> {{ $ambulance->driver->name }} ({{ $ambulance->driver->email }})
            </div>
        @endif
    @endif

    <label class="checkbox-label" for="is_active"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $ambulance->exists ? $ambulance->is_active : true))> Active</label>
    <button class="btn" type="submit">{{ $ambulance->exists ? 'Save changes' : 'Create ambulance' }}</button>
</form>

<script>
    const upazilasByDistrict = @json($upazilasByDistrict ?? []);
    const districtSelect = document.getElementById('primary_district_id');
    const upazilaSelect = document.getElementById('primary_upazila_id');
    const selectedUpazilaId = @json(old('primary_upazila_id', $ambulance->primary_upazila_id ?? ''));

    function populateUpazilas() {
        if (!districtSelect || !upazilaSelect) return;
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

    if (districtSelect) {
        districtSelect.addEventListener('change', populateUpazilas);
        populateUpazilas();
    }
</script>
