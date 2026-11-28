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

        @php
            $isTransporting = $booking->status === 'transporting';
            $isActiveTrip = in_array($booking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true);
            $navLat = ($isTransporting && $booking->dropoff_latitude) ? $booking->dropoff_latitude : $booking->pickup_latitude;
            $navLng = ($isTransporting && $booking->dropoff_longitude) ? $booking->dropoff_longitude : $booking->pickup_longitude;
            $navLabel = $isTransporting ? __('To Hospital/Dropoff') : __('To Patient Pickup');
        @endphp

        @if ($isActiveTrip)
            <section class="active-trip-hud" style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%); border: 2px solid #10b981; border-radius: 12px; padding: 20px; margin-top: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.15);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 26px;">🚑</span>
                        <div>
                            <h2 style="color: #065f46; margin: 0; font-size: 18px; font-weight: 800;">{{ __('Active Trip HUD') }}</h2>
                            <p style="color: #047857; margin: 2px 0 0 0; font-size: 13px;">{{ __('Trip in progress — Ambulance locked to this trip') }}</p>
                        </div>
                    </div>
                    <span class="status-badge status-{{ $booking->status }}" style="background: #10b981; color: #fff; font-weight: 800; font-size: 12px; padding: 6px 14px; border-radius: 20px;">
                        {{ ucfirst($booking->status) }}
                    </span>
                </div>

                <div class="hud-actions" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    @if ($navLat && $navLng)
                        <a class="btn google-maps-voice-nav-btn"
                           href="https://www.google.com/maps/dir/?api=1&destination={{ (float) $navLat }},{{ (float) $navLng }}&travelmode=driving"
                           target="_blank"
                           rel="noopener"
                           style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%); color: #ffffff; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 12px 18px; border-radius: 8px; box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35); text-decoration: none; font-size: 14px;">
                            <span>🗺️</span>
                            <span>{{ __('Start Google Navigation') }} ({{ $navLabel }}) ↗</span>
                        </a>
                    @endif

                    @if ($booking->contact_phone)
                        <a href="tel:{{ $booking->contact_phone }}"
                           class="btn"
                           style="background: #0284c7; color: #ffffff; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 12px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.35);">
                            <span>📞</span>
                            <span>{{ __('Call Patient') }}: {{ $booking->contact_phone }}</span>
                        </a>
                    @endif

                    <span class="status-badge" style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 13px; padding: 10px 14px; border-radius: 8px;">
                        ⏳ {{ __('Waiting for patient confirmation to complete trip') }}
                    </span>
                </div>

                @php
                    $latestCancellation = $booking->latestCancellationRequest;
                @endphp
                <div style="margin-top: 18px; padding-top: 16px; border-top: 1px dashed #6ee7b7;">
                    @if ($latestCancellation && $latestCancellation->status === 'pending')
                        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; color: #92400e;">
                            <strong>📩 {{ __('Cancellation request sent to Admin (Pending Review)') }}</strong>
                            <p style="margin: 4px 0 0 0; font-size: 13px;">{{ __('Reason') }}: {{ $latestCancellation->reason }}</p>
                        </div>
                    @else
                        @if ($latestCancellation && $latestCancellation->status === 'rejected')
                            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 14px; margin-bottom: 12px; color: #991b1b; font-size: 13px;">
                                <strong>{{ __('Previous cancellation request was rejected by Admin.') }}</strong>
                                @if ($latestCancellation->admin_notes)
                                    <span>{{ __('Note') }}: {{ $latestCancellation->admin_notes }}</span>
                                @endif
                            </div>
                        @endif
                        <details>
                            <summary style="cursor: pointer; font-weight: 700; color: #b91c1c; font-size: 14px;">
                                ⚠️ {{ __('Problem with trip or patient not confirming? Request cancellation from Admin') }}
                            </summary>
                            <form method="POST" action="{{ route('driver.bookings.cancellation-request', $booking) }}" class="management-form" style="margin-top: 12px; background: #ffffff; border: 1px solid #fecaca; border-radius: 8px; padding: 14px;">
                                @csrf
                                <label for="booking_cancellation_reason">{{ __('Reason for cancellation request') }}</label>
                                <textarea id="booking_cancellation_reason" name="reason" rows="3" required minlength="5" maxlength="2000" placeholder="{{ __('Explain the trip issue or why the patient cannot confirm completion...') }}"></textarea>
                                @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                                <button type="submit" class="danger-button" style="margin-top: 8px;">
                                    📩 {{ __('Send Cancellation Request to Admin') }}
                                </button>
                            </form>
                        </details>
                    @endif
                </div>
            </section>
        @endif

        <section class="management-section">
            <h2>{{ __('Trip route map') }}</h2>
            <div id="driver-trip-map" class="location-map" role="region" aria-label="Trip pickup and destination map"></div>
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
