@extends('layouts.app')

@section('title')
Booking #{{ $booking->id }} | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('bookings.index') }}">← My bookings</a>
        <div class="page-heading"><div><p class="tagline">DRIVER CONFIRMATION</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <p class="form-intro">{{ $booking->status === 'pending' ? 'Waiting for the driver to accept or reject your request.' : 'Booking status: '.ucfirst($booking->status) }}</p>
        <dl class="details-grid">
            <dt>Driver</dt><dd>{{ $booking->ambulance->driver->name }}</dd>
            <dt>Ambulance</dt><dd>{{ $booking->ambulance->vehicle_number }} · {{ $booking->ambulance->type }}</dd>
            @if ($booking->status === 'accepted')
                <dt>Driver contact</dt><dd><a href="tel:{{ $booking->ambulance->driver->phone }}">{{ $booking->ambulance->driver->phone }}</a></dd>
            @elseif ($booking->status === 'pending')
                <dt>Driver contact</dt><dd>Shared after the driver accepts your request</dd>
            @endif
            <dt>Your contact number</dt><dd><a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a></dd>
            <dt>Pickup</dt><dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>
            <dt>Destination</dt><dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>
            <dt>Emergency</dt><dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>
            <dt>Notes</dt><dd>{{ $booking->notes ?: 'None' }}</dd>
            <dt>Requested</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
        </dl>

        <section class="management-section">
            <h2>Live trip & ambulance location</h2>
            <div id="booking-map" class="location-map" role="region" aria-label="Trip and ambulance map"></div>
            <p id="ambulance-live-status" class="form-intro" role="status">Loading live location...</p>
        </section>

        @if (in_array($booking->status, ['pending', 'accepted'], true))
            <form class="booking-cancel-form" method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="Cancel this booking?">
                @csrf
                <button class="danger-button" type="submit">Cancel booking</button>
            </form>
        @endif
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const pickupLat = @json($booking->pickup_latitude !== null ? (float) $booking->pickup_latitude : null);
            const pickupLng = @json($booking->pickup_longitude !== null ? (float) $booking->pickup_longitude : null);
            const dropoffLat = @json($booking->dropoff_latitude !== null ? (float) $booking->dropoff_latitude : null);
            const dropoffLng = @json($booking->dropoff_longitude !== null ? (float) $booking->dropoff_longitude : null);
            const statusEl = document.getElementById('ambulance-live-status');

            const defaultCenter = pickupLat && pickupLng ? [pickupLat, pickupLng] : [23.8103, 90.4125];
            const map = L.map('booking-map').setView(defaultCenter, pickupLat && pickupLng ? 13 : 7);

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
                    .bindPopup('<b>Pickup Point</b><br>{{ addslashes($booking->pickup_address) }}')
                    .openPopup();
            }

            if (dropoffLat && dropoffLng) {
                const dropoffPoint = [dropoffLat, dropoffLng];
                bounds.push(dropoffPoint);
                L.marker(dropoffPoint)
                    .addTo(map)
                    .bindPopup('<b>Destination</b><br>{{ addslashes($booking->dropoff_address) }}');
            }

            if (bounds.length > 1) {
                L.polyline(bounds, { color: '#0284c7', weight: 4, dashArray: '6, 8' }).addTo(map);
                map.fitBounds(bounds, { padding: [40, 40] });
            }

            let ambulanceMarker = null;

            async function refreshBookingLocation() {
                try {
                    const response = await fetch(@json(route('bookings.location', $booking)), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const data = await response.json();

                    if (!data.active) {
                        statusEl.textContent = 'Trip tracking ended (Booking status: ' + data.status + ').';
                        if (intervalId) clearInterval(intervalId);
                        return;
                    }

                    if (data.ambulance && data.ambulance.latitude && data.ambulance.longitude) {
                        const ambPoint = [data.ambulance.latitude, data.ambulance.longitude];
                        const label = '<b>Ambulance ' + (data.ambulance.vehicle_number || '') + '</b><br>' +
                                      (data.ambulance.driver_name ? 'Driver: ' + data.ambulance.driver_name + '<br>' : '') +
                                      'Live Location';

                        if (!ambulanceMarker) {
                            ambulanceMarker = L.marker(ambPoint).addTo(map).bindPopup(label);
                        } else {
                            ambulanceMarker.setLatLng(ambPoint);
                        }

                        const updateTime = data.ambulance.updated_at ? new Date(data.ambulance.updated_at).toLocaleTimeString() : '';
                        statusEl.textContent = 'Live location active. Last updated: ' + (updateTime || 'just now') + '. Refreshing every 10 seconds.';
                    } else {
                        statusEl.textContent = 'Waiting for driver GPS location signal...';
                    }
                } catch (err) {
                    statusEl.textContent = 'Could not refresh live location. Retrying shortly...';
                }
            }

            refreshBookingLocation();
            const intervalId = setInterval(refreshBookingLocation, 10000);
            window.addEventListener('pagehide', () => clearInterval(intervalId), { once: true });
        })();
    </script>
@endsection
