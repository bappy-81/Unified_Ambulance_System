<form class="management-form" method="POST" action="{{ $ambulance->exists ? route('admin.ambulances.update', $ambulance) : route('admin.ambulances.store') }}">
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
    <div class="form-grid">
        <div><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $ambulance->latitude) }}"></div>
        <div><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $ambulance->longitude) }}"></div>
    </div>
    <label class="checkbox-label" for="is_active"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $ambulance->exists ? $ambulance->is_active : true))> Active</label>
    <button class="btn" type="submit">{{ $ambulance->exists ? 'Save changes' : 'Create ambulance' }}</button>
</form>
