<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip #{{ $assignment->emergency_request_id }} | UEAS</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('operator.dashboard') }}">← My assigned trips</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        @if ($errors->any())<div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="page-heading">
            <div><p class="tagline">ASSIGNED TRIP · {{ $assignment->ambulance->vehicle_number }}</p><h1>Emergency request #{{ $assignment->emergency_request_id }}</h1></div>
            <span class="status-badge status-{{ $assignment->emergencyRequest->status }}">{{ ucfirst($assignment->emergencyRequest->status) }}</span>
        </div>
        <dl class="details-grid">
            <dt>Caller</dt><dd>{{ $assignment->emergencyRequest->caller_name }}</dd>
            <dt>Contact</dt><dd><a href="tel:{{ $assignment->emergencyRequest->phone }}">{{ $assignment->emergencyRequest->phone }}</a></dd>
            <dt>Emergency</dt><dd>{{ $assignment->emergencyRequest->emergency_type }}</dd>
            <dt>Pickup</dt><dd>{{ $assignment->emergencyRequest->pickup_address }}</dd>
            <dt>Destination</dt><dd>{{ $assignment->emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>
            <dt>Notes</dt><dd>{{ $assignment->emergencyRequest->notes ?: 'None' }}</dd>
        </dl>
        @if ($assignment->released_at)
            <p class="form-intro">This assignment was released on {{ $assignment->released_at->format('Y-m-d H:i') }}.</p>
        @elseif ($allowedTransitions)
            <form method="POST" action="{{ route('operator.assignments.status', $assignment) }}" class="management-form">
                @csrf
                <label for="status">Next trip status</label>
                <select id="status" name="status" required>
                    @foreach ($allowedTransitions as $status)
                        <option value="{{ $status }}">{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                    @endforeach
                </select>
                <button class="btn" type="submit">Update trip status</button>
            </form>
        @else
            <p class="form-intro">This trip has no further status transitions.</p>
        @endif
        @if (! $assignment->released_at && in_array($assignment->emergencyRequest->status, ['accepted', 'en_route', 'arrived', 'transporting'], true))
            <section class="management-section">
                <h2>Share ambulance location</h2>
                <p class="form-intro">Location is shared with dispatch and the citizen who submitted this request. Updates are sent about every 15 seconds while this page remains open.</p>
                <div class="location-actions">
                    <button class="btn" id="start-location-sharing" type="button">Start location sharing</button>
                    <button class="secondary-button" id="stop-location-sharing" type="button" disabled>Stop sharing</button>
                    <span id="location-sharing-status" class="form-intro" role="status">Location sharing is off.</span>
                </div>
                <div id="operator-map" class="location-map" role="region" aria-label="Current ambulance location map"></div>
            </section>
        @endif
        <section class="management-section">
            <h2>Status history</h2>
            @forelse ($assignment->emergencyRequest->statusHistories as $history)
                <p>{{ $history->created_at->format('Y-m-d H:i') }} · {{ $history->from_status ? ucfirst($history->from_status).' → ' : '' }}{{ ucfirst($history->to_status) }} · {{ $history->user->name }}</p>
            @empty
                <p>No status changes recorded.</p>
            @endforelse
        </section>
    </main>
    @if (! $assignment->released_at && in_array($assignment->emergencyRequest->status, ['accepted', 'en_route', 'arrived', 'transporting'], true))
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            const locationStatus = document.getElementById('location-sharing-status');
            const startSharingButton = document.getElementById('start-location-sharing');
            const stopSharingButton = document.getElementById('stop-location-sharing');
            const locationMap = L.map('operator-map').setView(
                [{{ $assignment->latitude ?? 25.75 }}, {{ $assignment->longitude ?? 88.9 }}],
                {{ $assignment->latitude !== null && $assignment->longitude !== null ? 14 : 7 }}
            );
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
            }).addTo(locationMap);

            let locationMarker = null;
            @if ($assignment->latitude !== null && $assignment->longitude !== null)
                locationMarker = L.marker([{{ (float) $assignment->latitude }}, {{ (float) $assignment->longitude }}])
                    .addTo(locationMap)
                    .bindPopup('Last shared location');
            @endif

            let watchId = null;
            let lastSentAt = 0;
            let sendingLocation = false;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                || @json(csrf_token());
            const locationEndpoint = @json(route('operator.assignments.location', $assignment));

            async function sendLocation(position) {
                if (sendingLocation || Date.now() - lastSentAt < 15000) return;
                sendingLocation = true;
                locationStatus.textContent = 'Sending current location…';
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                try {
                    const response = await fetch(locationEndpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ latitude, longitude })
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        locationStatus.textContent = result.message || 'The server rejected this location update.';
                        return;
                    }
                    lastSentAt = Date.now();
                    if (locationMarker) {
                        locationMarker.setLatLng([latitude, longitude]);
                    } else {
                        locationMarker = L.marker([latitude, longitude]).addTo(locationMap);
                    }
                    locationMap.setView([latitude, longitude], Math.max(locationMap.getZoom(), 14));
                    locationStatus.textContent = `Location shared at ${new Date(result.updated_at).toLocaleTimeString()}.`;
                } catch {
                    locationStatus.textContent = 'Could not send location. Check your connection and try again.';
                } finally {
                    sendingLocation = false;
                }
            }

            startSharingButton.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    locationStatus.textContent = 'Location is not supported by this browser.';
                    return;
                }
                if (!window.isSecureContext) {
                    locationStatus.textContent = 'Location sharing requires HTTPS or localhost.';
                    return;
                }

                locationStatus.textContent = 'Waiting for location permission…';
                watchId = navigator.geolocation.watchPosition(
                    sendLocation,
                    (error) => {
                        const messages = {
                            1: 'Location permission denied. Enable permission or contact dispatch.',
                            2: 'Current location is unavailable. Check GPS and try again.',
                            3: 'Location request timed out. Trying again when a new position is available.'
                        };
                        locationStatus.textContent = messages[error.code] || 'Could not read the current location.';
                    },
                    { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 }
                );
                startSharingButton.disabled = true;
                stopSharingButton.disabled = false;
            });

            function stopLocationSharing() {
                if (watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
                startSharingButton.disabled = false;
                stopSharingButton.disabled = true;
                locationStatus.textContent = 'Location sharing stopped. The last shared point remains visible with its timestamp.';
            }

            stopSharingButton.addEventListener('click', stopLocationSharing);
            window.addEventListener('pagehide', stopLocationSharing, { once: true });
        </script>
    @endif
</body>
</html>
