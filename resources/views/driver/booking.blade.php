@extends('layouts.app')

@section('title')
Review booking #{{ $booking->id }} | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('driver.bookings.index') }}">← Booking requests</a>
        <div class="page-heading"><div><p class="tagline">PATIENT BOOKING REQUEST</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <dl class="details-grid">
            <dt>Patient</dt><dd>{{ $booking->patient->name }}</dd>
            <dt>Contact</dt><dd>
                @if ($booking->status === 'accepted')
                    <a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a>
                @else
                    Shared after you accept the booking
                @endif
            </dd>
            <dt>Pickup address</dt><dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $booking->pickup_latitude ?? '—' }}, {{ $booking->pickup_longitude ?? '—' }}</dd>
            <dt>Destination</dt><dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>
            <dt>Destination coordinates</dt><dd>{{ $booking->dropoff_latitude ?? '—' }}, {{ $booking->dropoff_longitude ?? '—' }}</dd>
            <dt>Emergency type</dt><dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>
            <dt>Notes</dt><dd>{{ $booking->notes ?: 'None' }}</dd>
            <dt>Requested</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
        </dl>

        <section class="management-section">
            <h2>Trip route map</h2>
            <div id="driver-trip-map" class="location-map" role="region" aria-label="Trip pickup and destination map"></div>
            @php
                $isTransporting = $booking->status === 'transporting';
                $navLat = ($isTransporting && $booking->dropoff_latitude) ? $booking->dropoff_latitude : $booking->pickup_latitude;
                $navLng = ($isTransporting && $booking->dropoff_longitude) ? $booking->dropoff_longitude : $booking->pickup_longitude;
                $navLabel = $isTransporting ? 'To Hospital/Dropoff' : 'To Patient Pickup';
            @endphp
            @if ($booking->status === 'accepted' || $booking->status === 'transporting')
                @if ($navLat && $navLng)
                    <div class="management-actions" style="margin-top: 1.25rem;">
                        <a class="btn google-maps-voice-nav-btn"
                           href="https://www.google.com/maps/dir/?api=1&destination={{ (float) $navLat }},{{ (float) $navLng }}&travelmode=driving"
                           target="_blank"
                           rel="noopener"
                           style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%); color: #ffffff; display: inline-flex; align-items: center; gap: 10px; font-weight: 700; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 14px rgba(37, 99, 235, 0.4); text-decoration: none; font-size: 15px;">
                            <span style="font-size: 20px;">🗺️</span>
                            <span>Start Google Maps Turn-by-Turn Voice Navigation ({{ $navLabel }}) ↗</span>
                        </a>
                    </div>
                @endif
            @elseif ($booking->pickup_latitude && $booking->pickup_longitude)
                <div class="management-actions" style="margin-top: 1rem;">
                    <a class="btn" href="https://www.google.com/maps/dir/?api=1&destination={{ (float) $booking->pickup_latitude }},{{ (float) $booking->pickup_longitude }}&travelmode=driving" target="_blank" rel="noopener">Open in Google Maps Navigation ↗</a>
                </div>
            @endif
        </section>

        @if ($booking->status === 'pending')
            @if ($verificationUpdatePending)
                <p class="status-message">Booking controls are temporarily blocked while your verification update is under admin review.</p>
            @else
            <div class="review-actions">
                <form method="POST" action="{{ route('driver.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="accepted"><button class="btn" type="submit">Accept booking</button></form>
                <form method="POST" action="{{ route('driver.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="rejected"><button class="danger-button" type="submit">Reject booking</button></form>
            </div>
            @endif
        @endif
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const pickupLat = @json($booking->pickup_latitude !== null ? (float) $booking->pickup_latitude : null);
            const pickupLng = @json($booking->pickup_longitude !== null ? (float) $booking->pickup_longitude : null);
            const dropoffLat = @json($booking->dropoff_latitude !== null ? (float) $booking->dropoff_latitude : null);
            const dropoffLng = @json($booking->dropoff_longitude !== null ? (float) $booking->dropoff_longitude : null);

            const defaultCenter = pickupLat && pickupLng ? [pickupLat, pickupLng] : [23.8103, 90.4125];
            const map = L.map('driver-trip-map').setView(defaultCenter, pickupLat && pickupLng ? 13 : 7);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
            }).addTo(map);

            const bounds = [];

            if (pickupLat && pickupLng) {
                const pickupPoint = [pickupLat, pickupLng];
                bounds.push(pickupPoint);
                L.marker(pickupPoint)
                    .addTo(map)
                    .bindPopup('<b>Patient Pickup</b><br>{{ addslashes($booking->pickup_address) }}')
                    .openPopup();
            }

            if (dropoffLat && dropoffLng) {
                const dropoffPoint = [dropoffLat, dropoffLng];
                bounds.push(dropoffPoint);
                L.marker(dropoffPoint)
                    .addTo(map)
                    .bindPopup('<b>Destination Hospital/Dropoff</b><br>{{ addslashes($booking->dropoff_address) }}');
            }

            if (bounds.length > 1) {
                L.polyline(bounds, { color: '#e11d48', weight: 4, dashArray: '6, 8' }).addTo(map);
                map.fitBounds(bounds, { padding: [40, 40] });
            }

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function (pos) {
                    const myPoint = [pos.coords.latitude, pos.coords.longitude];
                    L.circleMarker(myPoint, { radius: 8, color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 0.9 })
                        .addTo(map)
                        .bindPopup('<b>Your Current Location (Driver)</b>');
                });
            }
        })();
    </script>
@endsection
