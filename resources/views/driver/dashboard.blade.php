@extends('layouts.app')

@section('title')
Driver dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">VERIFIED AMBULANCE DRIVER</p>
        <h1>Driver dashboard</h1>
        @if ($verificationUpdatePending)
            <p class="status-message">Your verification update is under admin review. Your ambulance and booking controls are temporarily blocked and will be restored automatically after review.</p>
        @endif
        <dl class="details-grid">
            <dt>Ambulance</dt><dd>{{ $ambulance->vehicle_number }} · {{ $ambulance->type }}</dd>
            <dt>Availability</dt><dd><span class="status-badge status-{{ $ambulance->status }}">{{ ucfirst($ambulance->status) }}</span></dd>
            <dt>Current coordinates</dt><dd>{{ $ambulance->latitude ?? 'Not set' }}, {{ $ambulance->longitude ?? 'Not set' }}</dd>
        </dl>
        @unless ($verificationUpdatePending)
        <h2>Update availability and location</h2>
        <p class="form-intro">Patients can find your ambulance in search only while it is marked available. Set it to unavailable whenever you are off duty.</p>
        <form class="management-form" method="POST" action="{{ route('driver.availability.update') }}">
            @csrf
            <label for="status">Availability</label>
            <select id="status" name="status" required>
                <option value="available" @selected($ambulance->status === 'available')>Available — visible in patient search</option>
                <option value="unavailable" @selected($ambulance->status !== 'available')>Unavailable — hidden from patient search</option>
            </select>
            <div class="form-grid">
                <div><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $ambulance->latitude) }}" required></div>
                <div><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $ambulance->longitude) }}" required></div>
            </div>
            <button class="secondary-button" id="use-location" type="button">Use my current location</button>
            <button class="btn" type="submit">Save availability and location</button>
        </form>
        @endunless
        <h2>Pending booking requests ({{ $pendingBookings->count() }})</h2>
        <ul class="related-list">
            @forelse ($pendingBookings as $booking)
                <li><a href="{{ route('driver.bookings.show', $booking) }}">Booking #{{ $booking->id }}</a> — {{ $booking->patient->name }} · {{ $booking->pickup_address }}</li>
            @empty
                <li>No pending booking requests.</li>
            @endforelse
        </ul>
    </main>
    <script>
        document.getElementById('use-location').addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Location is not supported by this browser.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    document.getElementById('latitude').value = position.coords.latitude;
                    document.getElementById('longitude').value = position.coords.longitude;
                },
                function () {
                    alert('Unable to get your location. Please enter coordinates manually.');
                }
            );
        });
    </script>
@endsection
