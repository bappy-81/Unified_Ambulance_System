@extends('layouts.app')

@section('title')
Request an ambulance | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('emergency-requests.index') }}">← My requests</a>
        <p class="tagline">EMERGENCY INTAKE</p>
        <h1>Request an ambulance</h1>
        <p class="form-intro">Submit an emergency request. A dispatcher will review it as soon as possible.</p>
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <strong style="color: #991b1b; display: block; font-size: 14px;">🚨 Need immediate emergency ambulance dispatch?</strong>
                <span style="color: #7f1d1d; font-size: 13px;">Use 1-Tap Emergency SOS or browse live ambulances for instant nearest driver matching with siren alert and live GPS tracking.</span>
            </div>
            <div style="display: flex; gap: 8px;">
                <a class="btn" href="{{ route('citizen.dashboard') }}" style="background: #dc2626; color: #ffffff; font-size: 13px; font-weight: 700; text-decoration: none; padding: 6px 12px; border-radius: 6px;">🚨 1-Tap SOS</a>
                <a class="btn" href="{{ route('marketplace.index') }}" style="background: #0284c7; color: #ffffff; font-size: 13px; font-weight: 600; text-decoration: none; padding: 6px 12px; border-radius: 6px;">🚑 Live Map</a>
            </div>
        </div>
        <form class="management-form" method="POST" action="{{ route('emergency-requests.store') }}">
            @csrf
            <label for="caller_name">Caller name</label>
            <input id="caller_name" name="caller_name" value="{{ old('caller_name', auth()->user()->name) }}" maxlength="120" required>
            <label for="phone">Phone number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="+880 1XXXXXXXXX" required>
            <label for="emergency_type">Emergency type</label>
            <input id="emergency_type" name="emergency_type" value="{{ old('emergency_type') }}" maxlength="80" placeholder="Medical, accident, ..." required>
            <label for="patient_count">Patient count (optional)</label>
            <input id="patient_count" name="patient_count" type="number" min="1" max="50" value="{{ old('patient_count') }}">
            <label for="pickup_address">Pickup address</label>
            <textarea id="pickup_address" name="pickup_address" rows="3" maxlength="500" placeholder="Type a location name or full address" required>{{ old('pickup_address') }}</textarea>
            <p class="upload-help">You can enter the location name without sharing your coordinates.</p>
            <div class="form-grid">
                <div><label for="latitude">Pickup latitude (optional)</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude') }}"></div>
                <div><label for="longitude">Pickup longitude (optional)</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude') }}"></div>
            </div>
            <div class="location-actions">
                <button class="secondary-button" id="use-current-location" type="button">Use my current location</button>
                <span id="location-message" class="form-intro" role="status">Location permission is optional. You can enter an address without sharing coordinates.</span>
            </div>
            <div id="pickup-map" class="location-map" role="region" aria-label="Choose pickup location on map"></div>
            <p class="upload-help">Click the map to set pickup coordinates. If location permission is denied, use the map or address fields instead.</p>
            <label for="destination_hospital_id">Destination hospital (optional)</label>
            <select id="destination_hospital_id" name="destination_hospital_id">
                <option value="">Not selected</option>
                @foreach ($hospitals as $hospital)
                    <option value="{{ $hospital->id }}" @selected((string) old('destination_hospital_id') === (string) $hospital->id)>{{ $hospital->name }} — {{ $hospital->address }}</option>
                @endforeach
            </select>
            <label for="notes">Additional notes (optional)</label>
            <textarea id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea>
            <button class="btn" type="submit">Submit emergency request</button>
        </form>
    </main>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const locationMessage = document.getElementById('location-message');
        const currentLatitude = Number(latitudeInput.value);
        const currentLongitude = Number(longitudeInput.value);
        const hasPickupCoordinates = latitudeInput.value !== '' && longitudeInput.value !== ''
            && Number.isFinite(currentLatitude) && Number.isFinite(currentLongitude);
        const pickupMap = L.map('pickup-map').setView(
            hasPickupCoordinates ? [currentLatitude, currentLongitude] : [25.75, 88.9],
            hasPickupCoordinates ? 14 : 7
        );
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(pickupMap);

        let pickupMarker = hasPickupCoordinates
            ? L.marker([currentLatitude, currentLongitude]).addTo(pickupMap)
            : null;

        function setPickupLocation(latitude, longitude) {
            const point = [latitude, longitude];
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);

            if (pickupMarker) {
                pickupMarker.setLatLng(point);
            } else {
                pickupMarker = L.marker(point).addTo(pickupMap);
            }

            pickupMap.setView(point, Math.max(pickupMap.getZoom(), 14));
        }

        pickupMap.on('click', (event) => {
            setPickupLocation(event.latlng.lat, event.latlng.lng);
            locationMessage.textContent = 'Pickup coordinates selected on the map.';
        });

        document.getElementById('use-current-location').addEventListener('click', () => {
            if (!navigator.geolocation) {
                locationMessage.textContent = 'Location is not supported by this browser. Select a map point or enter an address.';
                return;
            }

            locationMessage.textContent = 'Waiting for location permission…';
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    setPickupLocation(position.coords.latitude, position.coords.longitude);
                    locationMessage.textContent = 'Current coordinates added. You can adjust the marker on the map.';
                },
                () => {
                    locationMessage.textContent = 'Location was unavailable or permission was denied. Select a map point or enter an address.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
            );
        });
    </script>
@endsection
