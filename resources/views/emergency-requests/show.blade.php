<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency request #{{ $emergencyRequest->id }} | UEAS</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <a href="{{ route('notifications.index') }}">Notifications</a>
            @if (auth()->user()->role === 'citizen')
                <a href="{{ route('emergency-requests.index') }}">My requests</a>
            @else
                <a href="{{ route('dispatch.emergency-requests.index') }}">Review queue</a>
            @endif
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <a class="back-link" href="{{ auth()->user()->role === 'citizen' ? route('emergency-requests.index') : route('dispatch.emergency-requests.index') }}">← {{ auth()->user()->role === 'citizen' ? 'My requests' : 'Review queue' }}</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="page-heading">
            <div><p class="tagline">REQUEST TRACKING</p><h1>Emergency request #{{ $emergencyRequest->id }}</h1></div>
            <span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span>
        </div>
        <p class="form-intro">Submitted {{ $emergencyRequest->created_at->format('F j, Y \a\t H:i') }}. A dispatcher will review this request.</p>
        <dl class="details-grid emergency-details">
            <dt>Caller</dt><dd>{{ $emergencyRequest->caller_name }}</dd>
            <dt>Phone</dt><dd>{{ $emergencyRequest->phone }}</dd>
            <dt>Emergency type</dt><dd>{{ $emergencyRequest->emergency_type }}</dd>
            <dt>Patient count</dt><dd>{{ $emergencyRequest->patient_count ?? 'Not specified' }}</dd>
            <dt>Pickup address</dt><dd>{{ $emergencyRequest->pickup_address }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $emergencyRequest->latitude ?? '—' }}, {{ $emergencyRequest->longitude ?? '—' }}</dd>
            <dt>Destination hospital</dt><dd>{{ $emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>
            <dt>Additional notes</dt><dd>{{ $emergencyRequest->notes ?: 'None' }}</dd>
        </dl>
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
</body>
</html>
