<form class="management-form" method="POST" action="{{ $hospital->exists ? route('admin.hospitals.update', $hospital) : route('admin.hospitals.store') }}">
    @csrf
    @if ($hospital->exists) @method('PUT') @endif
    @if ($errors->any())
        <div class="validation-errors"><p>Please correct the following:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <label for="name">Hospital name</label>
    <input id="name" name="name" value="{{ old('name', $hospital->name) }}" maxlength="255" required>
    <label for="address">Address</label>
    <input id="address" name="address" value="{{ old('address', $hospital->address) }}" maxlength="255" required>
    <label for="phone">Phone</label>
    <input id="phone" name="phone" type="tel" value="{{ old('phone', $hospital->phone) }}" maxlength="30">
    <div class="form-grid">
        <div><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $hospital->latitude) }}"></div>
        <div><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $hospital->longitude) }}"></div>
    </div>
    <label class="checkbox-label" for="is_active"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $hospital->exists ? $hospital->is_active : true))> Active</label>
    <button class="btn" type="submit">{{ $hospital->exists ? 'Save changes' : 'Create hospital' }}</button>
</form>
