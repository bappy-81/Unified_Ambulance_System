<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispatch request #{{ $emergencyRequest->id }} | UEAS</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('dispatch.emergency-requests.index') }}">← Dispatch queue</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        @if ($errors->any())<div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="page-heading">
            <div><p class="tagline">DISPATCH REQUEST</p><h1>Emergency request #{{ $emergencyRequest->id }}</h1></div>
            <span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span>
        </div>
        <dl class="details-grid">
            <dt>Caller</dt><dd>{{ $emergencyRequest->caller_name }}</dd>
            <dt>Contact</dt><dd><a href="tel:{{ $emergencyRequest->phone }}">{{ $emergencyRequest->phone }}</a></dd>
            <dt>Emergency</dt><dd>{{ $emergencyRequest->emergency_type }} · {{ $emergencyRequest->patient_count ?? 'Patient count not specified' }}</dd>
            <dt>Pickup</dt><dd>{{ $emergencyRequest->pickup_address }}</dd>
            <dt>Coordinates</dt><dd>{{ $emergencyRequest->latitude ?? '—' }}, {{ $emergencyRequest->longitude ?? '—' }}</dd>
            <dt>Destination</dt><dd>{{ $emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>
            <dt>Notes</dt><dd>{{ $emergencyRequest->notes ?: 'None' }}</dd>
        </dl>
        <section class="management-section">
            <h2>Pickup and ambulance location</h2>
            <div id="dispatch-map" class="location-map" role="region" aria-label="Pickup and ambulance map"></div>
            @if ($activeAssignment)
                <p id="ambulance-location-status" class="form-intro" role="status">Waiting for the operator to share a location. Map refreshes periodically while the trip is active.</p>
            @elseif ($emergencyRequest->latitude === null || $emergencyRequest->longitude === null)
                <p class="form-intro">No pickup coordinates were provided. The map will show an ambulance marker if one is shared.</p>
            @else
                <p class="form-intro">Pickup marker shows the coordinates supplied with the request.</p>
            @endif
        </section>

        @if (in_array($emergencyRequest->status, ['pending', 'assigned'], true))
            <section class="management-section">
                <h2>{{ $activeAssignment ? 'Reassign ambulance and operator' : 'Assign ambulance and operator' }}</h2>
                <form method="POST" action="{{ route('dispatch.emergency-requests.assign', $emergencyRequest) }}" class="management-form">
                    @csrf
                    <label for="ambulance_id">Available ambulance</label>
                    <select id="ambulance_id" name="ambulance_id" required>
                        <option value="">Choose an ambulance</option>
                        @foreach ($ambulances as $ambulance)
                            <option value="{{ $ambulance->id }}" @selected(old('ambulance_id') == $ambulance->id)>
                                {{ $ambulance->vehicle_number }} · {{ $ambulance->type }}{{ $ambulance->hospital ? ' · '.$ambulance->hospital->name : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('ambulance_id')<p class="field-error">{{ $message }}</p>@enderror
                    <label for="operator_id">Operator</label>
                    <select id="operator_id" name="operator_id" required>
                        <option value="">Choose an operator</option>
                        @foreach ($operators as $operator)
                            <option value="{{ $operator->id }}" @selected(old('operator_id') == $operator->id)>{{ $operator->name }} · {{ $operator->email }}</option>
                        @endforeach
                    </select>
                    @error('operator_id')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="btn" type="submit" @disabled($ambulances->isEmpty() || $operators->isEmpty())>Assign</button>
                    @if ($ambulances->isEmpty())<p class="form-intro">No available ambulances can be assigned right now.</p>@endif
                    @if ($operators->isEmpty())<p class="form-intro">No operator accounts are available to assign.</p>@endif
                </form>
            </section>
            @if ($activeAssignment)
                <form method="POST" action="{{ route('dispatch.assignments.cancel', $activeAssignment) }}" class="review-actions">
                    @csrf
                    <button class="danger-button" type="submit">Cancel assignment and return request to pending</button>
                </form>
            @endif
            <form method="POST" action="{{ route('dispatch.emergency-requests.cancel', $emergencyRequest) }}" class="review-actions">
                @csrf
                <button class="danger-button" type="submit">Cancel emergency request</button>
            </form>
        @endif

        <section class="management-section">
            <h2>Assignment history</h2>
            @forelse ($emergencyRequest->assignments as $assignment)
                <p>
                    {{ $assignment->assigned_at->format('Y-m-d H:i') }}:
                    {{ $assignment->ambulance->vehicle_number }} assigned to {{ $assignment->operator->name }}
                    by {{ $assignment->dispatcher->name }}
                    @if ($assignment->released_at) (released {{ $assignment->released_at->format('Y-m-d H:i') }}) @else (active) @endif
                </p>
            @empty
                <p>No ambulance has been assigned.</p>
            @endforelse
        </section>

        <section class="management-section">
            <h2>Status history</h2>
            @forelse ($emergencyRequest->statusHistories as $history)
                <p>{{ $history->created_at->format('Y-m-d H:i') }} · {{ $history->from_status ? ucfirst($history->from_status).' → ' : '' }}{{ ucfirst($history->to_status) }} · {{ $history->user->name }}</p>
            @empty
                <p>No status changes recorded.</p>
            @endforelse
        </section>
    </main>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const pickupLatitude = @json($emergencyRequest->latitude === null ? null : (float) $emergencyRequest->latitude);
        const pickupLongitude = @json($emergencyRequest->longitude === null ? null : (float) $emergencyRequest->longitude);
        const dispatchMap = L.map('dispatch-map').setView(
            pickupLatitude !== null && pickupLongitude !== null ? [pickupLatitude, pickupLongitude] : [25.75, 88.9],
            pickupLatitude !== null && pickupLongitude !== null ? 14 : 7
        );
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(dispatchMap);

        if (pickupLatitude !== null && pickupLongitude !== null) {
            L.marker([pickupLatitude, pickupLongitude]).addTo(dispatchMap).bindPopup('Pickup location');
        }

        @if ($activeAssignment)
            const ambulanceMarker = L.marker([0, 0]);
            let hasAmbulanceLocation = false;
            const locationStatus = document.getElementById('ambulance-location-status');

            async function refreshAmbulanceLocation() {
                try {
                    const response = await fetch(@json(route('dispatch.assignments.location', $activeAssignment)), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) {
                        locationStatus.textContent = 'Could not refresh the trip location. Retrying shortly.';
                        return;
                    }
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
                        ambulanceMarker.addTo(dispatchMap).bindPopup('Last shared ambulance location');
                        hasAmbulanceLocation = true;
                        if (pickupLatitude === null || pickupLongitude === null) {
                            dispatchMap.setView(point, 14);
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
</body>
</html>
