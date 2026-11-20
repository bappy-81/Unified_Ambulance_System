@extends('layouts.app')

@section('title')
Emergency request #{{ $emergencyRequest->id }} | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ auth()->user()->role === 'citizen' ? route('emergency-requests.index') : route('dispatch.emergency-requests.index') }}">← {{ auth()->user()->role === 'citizen' ? 'My requests' : 'Review queue' }}</a>
        <div class="page-heading">
            <div><p class="tagline">REQUEST TRACKING</p><h1>Emergency request #{{ $emergencyRequest->id }}</h1></div>
            <span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span>
        </div>
        <p class="form-intro">Submitted {{ $emergencyRequest->created_at->format('F j, Y \a\t H:i') }}. A dispatcher will review this request.</p>
        <dl class="details-grid emergency-details">
            <dt>Caller</dt><dd>{{ $emergencyRequest->caller_name }}</dd>
            <dt>Phone</dt><dd><a href="tel:{{ $emergencyRequest->phone }}" style="font-weight: 700; color: #16a34a; text-decoration: underline;">📞 {{ $emergencyRequest->phone }} (Click to call)</a></dd>
            <dt>Emergency type</dt><dd>{{ $emergencyRequest->emergency_type }}</dd>
            <dt>Patient count</dt><dd>{{ $emergencyRequest->patient_count ?? 'Not specified' }}</dd>
            <dt>Pickup address</dt><dd>{{ $emergencyRequest->pickup_address }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $emergencyRequest->latitude ?? '—' }}, {{ $emergencyRequest->longitude ?? '—' }}</dd>
            <dt>Destination hospital</dt><dd>{{ $emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>
            <dt>Additional notes</dt><dd>{{ $emergencyRequest->notes ?: 'None' }}</dd>
        </dl>

        {{-- Share Live Trip with Family / WhatsApp Section --}}
        <section class="management-section" style="background: linear-gradient(to right, #f0fdf4, #f8fafc); border: 1px solid #bbf7d0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                <div style="max-width: 520px;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="font-size: 22px;">📲</span>
                        <h2 style="font-size: 18px; font-weight: 700; color: #166534; margin: 0;">Share Live Trip with Family</h2>
                    </div>
                    <p style="font-size: 13.5px; color: #374151; margin: 0 0 12px 0; line-height: 1.4;">
                        Share real-time GPS tracking and live ETA with your family or caregivers via WhatsApp or direct link. No login required.
                    </p>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="shareTrackingLinkInput" readonly value="{{ route('public.track', $emergencyRequest->share_token) }}" style="padding: 8px 12px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; color: #1e293b; width: 280px; max-width: 100%;">
                        <button type="button" id="copyShareLinkBtn" onclick="copyTripTrackingLink()" style="background: #0284c7; color: #ffffff; border: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <span id="copyShareLinkIcon">📋</span>
                            <span id="copyShareLinkText">Copy Tracking Link</span>
                        </button>
                    </div>
                </div>
                <div>
                    <a href="https://wa.me/?text={{ urlencode('Track my emergency ambulance trip live: ' . route('public.track', $emergencyRequest->share_token)) }}" target="_blank" rel="noopener noreferrer" style="background: #25d366; color: #ffffff; text-decoration: none; padding: 11px 20px; border-radius: 10px; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 6px rgba(37, 211, 102, 0.4);">
                        <span style="font-size: 18px;">💬</span>
                        <span>Share via WhatsApp</span>
                    </a>
                </div>
            </div>
        </section>

        @if ($emergencyRequest->latitude !== null || $activeAssignment)
            <section class="management-section">
                <h2>Pickup and ambulance location</h2>
                <div id="request-map" class="location-map" role="region" aria-label="Pickup and ambulance map"></div>
                @if ($activeAssignment)
                    <p id="ambulance-location-status" class="form-intro" role="status">Waiting for the operator to share a location. Map refreshes periodically while the trip is active.</p>
                @else
                    <p class="form-intro">Pickup marker shows the coordinates provided with this request.</p>
                @endif
            </section>
        @endif
    </main>
    @if ($emergencyRequest->latitude !== null || $activeAssignment)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            const pickupLatitude = @json($emergencyRequest->latitude === null ? null : (float) $emergencyRequest->latitude);
            const pickupLongitude = @json($emergencyRequest->longitude === null ? null : (float) $emergencyRequest->longitude);
            const requestMap = L.map('request-map').setView(
                pickupLatitude !== null && pickupLongitude !== null ? [pickupLatitude, pickupLongitude] : [25.75, 88.9],
                pickupLatitude !== null && pickupLongitude !== null ? 14 : 7
            );
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
            }).addTo(requestMap);

            if (pickupLatitude !== null && pickupLongitude !== null) {
                L.marker([pickupLatitude, pickupLongitude]).addTo(requestMap).bindPopup('Pickup location');
            }

            @if ($activeAssignment)
                const ambulanceMarker = L.marker([0, 0]);
                let hasAmbulanceLocation = false;
                const locationStatus = document.getElementById('ambulance-location-status');

                async function refreshAmbulanceLocation() {
                    try {
                        const response = await fetch(@json(route('emergency-requests.location', $emergencyRequest)), {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin'
                        });
                        if (!response.ok) return;
                        const data = await response.json();
                        if (!data.active) {
                            locationStatus.textContent = 'Trip location sharing has ended.';
                            window.clearInterval(locationPolling);
                            return;
                        }
                        if (!data.location) return;

                        const point = [data.location.latitude, data.location.longitude];
                        ambulanceMarker.setLatLng(point);
                        if (!hasAmbulanceLocation) {
                            ambulanceMarker.addTo(requestMap).bindPopup('Last shared ambulance location');
                            hasAmbulanceLocation = true;
                            if (pickupLatitude === null || pickupLongitude === null) {
                                requestMap.setView(point, 14);
                            }
                        }
                        locationStatus.textContent = data.location.updated_at
                            ? `Last location update: ${new Date(data.location.updated_at).toLocaleString()}. Refreshing every 15 seconds.`
                            : 'Ambulance location received.';
                    } catch {
                        locationStatus.textContent = 'Could not refresh the trip location. Retrying shortly.';
                    }
                }

                refreshAmbulanceLocation();
                const locationPolling = window.setInterval(refreshAmbulanceLocation, 15000);
                window.addEventListener('pagehide', () => window.clearInterval(locationPolling), { once: true });
            @endif
        </script>
    @endif

    <script>
        function copyTripTrackingLink() {
            const input = document.getElementById('shareTrackingLinkInput');
            const textEl = document.getElementById('copyShareLinkText');
            const iconEl = document.getElementById('copyShareLinkIcon');
            const originalText = textEl.textContent;

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(() => {
                    textEl.textContent = 'Copied to Clipboard!';
                    iconEl.textContent = '✅';
                    setTimeout(() => {
                        textEl.textContent = originalText;
                        iconEl.textContent = '📋';
                    }, 2500);
                }).catch(() => fallbackCopy());
            } else {
                fallbackCopy();
            }

            function fallbackCopy() {
                input.select();
                input.setSelectionRange(0, 99999);
                try {
                    document.execCommand('copy');
                    textEl.textContent = 'Copied!';
                    iconEl.textContent = '✅';
                    setTimeout(() => {
                        textEl.textContent = originalText;
                        iconEl.textContent = '📋';
                    }, 2500);
                } catch (e) {
                    alert('Tracking URL: ' + input.value);
                }
            }
        }
    </script>
@endsection
