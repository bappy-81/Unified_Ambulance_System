@extends('layouts.app')

@section('title')
Find an ambulance | UEAS
@endsection

@if ($ambulances !== null)
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @endpush
@endif

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <p class="tagline">PATIENT AMBULANCE SEARCH</p>
        <h1>Find an available ambulance</h1>

        @php($displayErrors = collect($searchErrors->all())->merge($errors->all())->unique())
        @php($hasSuccessfulSearch = $ambulances !== null && $displayErrors->isEmpty())
        @if ($displayErrors->isNotEmpty())
            <div class="validation-errors" role="alert">
                <ul>
                    @foreach ($displayErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($ambulances !== null)
            <p class="search-summary">
                <strong>Search:</strong> {{ $pickup['ambulance_type'] }} ·
                {{ $locations['pickup']['upazila'] }}, {{ $locations['pickup']['district'] }} to
                {{ $locations['dropoff']['upazila'] }}, {{ $locations['dropoff']['district'] }}
            </p>
            <button class="secondary-button modify-search-button" id="modify-search-trigger" type="button">Modify search</button>
            @if ($ambulances->isEmpty())
                <p class="status-message" role="status">{{ $pickup['ambulance_type'] }} is not currently available. Other available ambulance types are listed below.</p>
                <h2 class="results-heading">Others Available Ambulances ({{ $otherAmbulances->count() }})</h2>
            @else
                <h2 class="results-heading">Available {{ $pickup['ambulance_type'] }} ambulances near your pickup ({{ $ambulances->count() }})</h2>
            @endif
            @php($displayedAmbulances = $ambulances->isEmpty() ? $otherAmbulances : $ambulances)
            @if ($displayedAmbulances->isNotEmpty())
                <button class="secondary-button map-toggle" id="show-search-map" type="button" aria-expanded="false" aria-controls="ambulance-search-map">Show map</button>
                <div id="ambulance-search-map" class="location-map ambulance-search-map" role="region" aria-label="Map of pickup, destination, and available ambulances" hidden></div>
                <p class="upload-help">Driver locations are shown on the map only when you open it and update every 10 seconds while location sharing is active.</p>
            @endif
            <div class="driver-cards">
                @forelse ($displayedAmbulances as $ambulance)
                    <article class="driver-card">
                        @if ($ambulance->driver->profile_photo_path)
                            <img class="driver-photo" src="{{ route('drivers.photo', $ambulance->driver) }}" alt="{{ $ambulance->driver->name }}">
                        @else
                            <div class="driver-photo driver-photo-placeholder" aria-label="{{ $ambulance->driver->name }}">
                                {{ collect(explode(' ', $ambulance->driver->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}
                            </div>
                        @endif
                        <div class="driver-card-content">
                            <h2>{{ $ambulance->driver->name }}</h2>
                            <p>{{ $ambulance->type }} ambulance · {{ $ambulance->vehicle_number }}</p>
                            <p>Service area: {{ $ambulance->primary_service_area }}</p>
                            <button
                                class="secondary-button driver-live-location-toggle"
                                id="show-driver-location-{{ $ambulance->id }}"
                                type="button"
                                aria-expanded="false"
                                aria-controls="driver-live-location-{{ $ambulance->id }}"
                                data-location-url="{{ route('marketplace.ambulances.location', $ambulance) }}"
                                data-driver-label="{{ $ambulance->driver->name }} · {{ $ambulance->vehicle_number }}"
                            >Show live location</button>
                            <p class="field-error driver-live-location-status" id="driver-live-location-status-{{ $ambulance->id }}" role="status" aria-live="polite" hidden></p>
                            <div
                                id="driver-live-location-{{ $ambulance->id }}"
                                class="location-map driver-live-location-map"
                                role="region"
                                aria-label="Live location of {{ $ambulance->driver->name }}"
                                hidden
                            ></div>
                            <p>Driver contact details will be shared after the driver accepts your request.</p>
                            @if ($ambulance->hospital)<p>Based at {{ $ambulance->hospital->name }}</p>@endif
                            <form method="POST" action="{{ route('marketplace.book', $ambulance) }}">
                                @csrf
                                <input type="hidden" name="ambulance_type" value="{{ $pickup['ambulance_type'] }}">
                                <input type="hidden" name="pickup_district_id" value="{{ $pickup['pickup_district_id'] }}">
                                <input type="hidden" name="pickup_upazila_id" value="{{ $pickup['pickup_upazila_id'] }}">
                                <input type="hidden" name="pickup_address" value="{{ $pickup['pickup_address'] }}">
                                <input type="hidden" name="dropoff_district_id" value="{{ $pickup['dropoff_district_id'] }}">
                                <input type="hidden" name="dropoff_upazila_id" value="{{ $pickup['dropoff_upazila_id'] }}">
                                <input type="hidden" name="dropoff_address" value="{{ $pickup['dropoff_address'] }}">
                                <label for="contact_phone_{{ $ambulance->id }}">Your contact number</label>
                                <input id="contact_phone_{{ $ambulance->id }}" name="contact_phone" type="tel" maxlength="30" autocomplete="tel" value="{{ old('contact_phone', $pickup['contact_phone'] ?? auth()->user()->phone) }}" required>
                                <label for="emergency_type_{{ $ambulance->id }}">Emergency (optional)</label>
                                <input id="emergency_type_{{ $ambulance->id }}" name="emergency_type" maxlength="80" placeholder="Medical, accident...">
                                <button class="btn" type="submit">Request this ambulance</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="empty-state">No ambulances are currently available near this pickup. Try again later.</p>
                @endforelse
            </div>
        @endif

        <details class="modify-search" id="modify-search" @if (! $hasSuccessfulSearch) open @endif>
            <summary>{{ $hasSuccessfulSearch ? 'Modify search' : 'Search for an ambulance' }}</summary>
            <p class="upload-help">OpenStreetMap is used only to locate the selected upazilas for approximate distance sorting. Your local pickup/destination details and phone number are not sent to the map service.</p>
            <form class="management-form search-form" method="POST" action="{{ route('marketplace.search') }}">
                @csrf
                <label for="ambulance_type">Ambulance type</label>
                <select id="ambulance_type" name="ambulance_type" required>
                    <option value="">Select ambulance type</option>
                    @foreach ($ambulanceTypes as $type)
                        <option value="{{ $type->value }}" @selected(($pickup['ambulance_type'] ?? old('ambulance_type')) === $type->value)>{{ $type->value }} — {{ $type->description() }}</option>
                    @endforeach
                </select>
                <label for="contact_phone">Your contact number</label>
                <input id="contact_phone" name="contact_phone" type="tel" maxlength="30" autocomplete="tel" value="{{ old('contact_phone', $pickup['contact_phone'] ?? auth()->user()->phone) }}" required>

                <fieldset class="trip-location">
                    <legend>Pickup location</legend>
                    <label for="pickup_district_search">District (Zilla)</label>
                    <input id="pickup_district_search" type="text" list="pickup_district_options" data-selected-id="{{ $pickup['pickup_district_id'] ?? old('pickup_district_id', '') }}" placeholder="Type district name to search (A-Z)" autocomplete="off" required>
                    <datalist id="pickup_district_options">
                        @foreach ($districts as $district)
                            <option value="{{ $district['name'] }}" label="{{ $district['bn_name'] }}"></option>
                        @endforeach
                    </datalist>
                    <input id="pickup_district_id" name="pickup_district_id" type="hidden" value="{{ $pickup['pickup_district_id'] ?? old('pickup_district_id', '') }}">
                    <label for="pickup_upazila_search">Upazila</label>
                    <input id="pickup_upazila_search" type="text" list="pickup_upazila_options" data-selected-id="{{ $pickup['pickup_upazila_id'] ?? old('pickup_upazila_id', '') }}" placeholder="Select a district first" autocomplete="off" disabled required>
                    <datalist id="pickup_upazila_options"></datalist>
                    <input id="pickup_upazila_id" name="pickup_upazila_id" type="hidden" value="{{ $pickup['pickup_upazila_id'] ?? old('pickup_upazila_id', '') }}">
                    <label for="pickup_address">Local area, road, or landmark</label>
                    <textarea id="pickup_address" name="pickup_address" rows="2" maxlength="500" placeholder="Example: BAUST main gate, Saidpur" required>{{ $pickup['pickup_address'] ?? old('pickup_address', '') }}</textarea>
                </fieldset>

                <fieldset class="trip-location">
                    <legend>Destination</legend>
                    <label for="dropoff_district_search">District (Zilla)</label>
                    <input id="dropoff_district_search" type="text" list="dropoff_district_options" data-selected-id="{{ $pickup['dropoff_district_id'] ?? old('dropoff_district_id', '') }}" placeholder="Type district name to search (A-Z)" autocomplete="off" required>
                    <datalist id="dropoff_district_options">
                        @foreach ($districts as $district)
                            <option value="{{ $district['name'] }}" label="{{ $district['bn_name'] }}"></option>
                        @endforeach
                    </datalist>
                    <input id="dropoff_district_id" name="dropoff_district_id" type="hidden" value="{{ $pickup['dropoff_district_id'] ?? old('dropoff_district_id', '') }}">
                    <label for="dropoff_upazila_search">Upazila</label>
                    <input id="dropoff_upazila_search" type="text" list="dropoff_upazila_options" data-selected-id="{{ $pickup['dropoff_upazila_id'] ?? old('dropoff_upazila_id', '') }}" placeholder="Select a district first" autocomplete="off" disabled required>
                    <datalist id="dropoff_upazila_options"></datalist>
                    <input id="dropoff_upazila_id" name="dropoff_upazila_id" type="hidden" value="{{ $pickup['dropoff_upazila_id'] ?? old('dropoff_upazila_id', '') }}">
                    <label for="dropoff_address">Local area, road, or landmark</label>
                    <textarea id="dropoff_address" name="dropoff_address" rows="2" maxlength="500" placeholder="Enter the destination place or hospital" required>{{ $pickup['dropoff_address'] ?? old('dropoff_address', '') }}</textarea>
                </fieldset>

                <button class="btn" type="submit">Find nearby ambulances</button>
            </form>
        </details>
    </main>

    <script>
        const modifySearchTrigger = document.getElementById('modify-search-trigger');
        const modifySearch = document.getElementById('modify-search');

        modifySearchTrigger?.addEventListener('click', function () {
            modifySearch.open = true;
            modifySearch.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        const upazilasByDistrict = @json($upazilasByDistrict);

        const districts = @json($districts);

        function matchByName(items, value) {
            const normalizedValue = value.trim().toLocaleLowerCase();
            return items.find((item) => item.name.toLocaleLowerCase() === normalizedValue);
        }

        function connectLocationSearch(prefix) {
            const districtInput = document.getElementById(`${prefix}_district_search`);
            const districtIdInput = document.getElementById(`${prefix}_district_id`);
            const upazilaInput = document.getElementById(`${prefix}_upazila_search`);
            const upazilaIdInput = document.getElementById(`${prefix}_upazila_id`);
            const upazilaOptions = document.getElementById(`${prefix}_upazila_options`);

            function syncUpazila() {
                const upazilas = upazilasByDistrict[districtIdInput.value] || [];
                const matchingUpazila = matchByName(upazilas, upazilaInput.value);
                upazilaIdInput.value = matchingUpazila?.id || '';
                upazilaInput.setCustomValidity(
                    matchingUpazila ? '' : 'Choose an upazila from the suggestions.'
                );
            }

            function populateUpazilas(selectedId = '') {
                const upazilas = upazilasByDistrict[districtIdInput.value] || [];
                upazilaOptions.replaceChildren(...upazilas.map((upazila) => {
                    const option = document.createElement('option');
                    option.value = upazila.name;
                    option.label = upazila.bn_name;
                    return option;
                }));
                upazilaInput.disabled = upazilas.length === 0;
                upazilaInput.placeholder = upazilas.length
                    ? 'Type upazila name to search (A-Z)'
                    : 'Select a district first';

                const selectedUpazila = upazilas.find((upazila) => upazila.id === selectedId);
                upazilaInput.value = selectedUpazila?.name || '';
                syncUpazila();
            }

            function syncDistrict() {
                const matchingDistrict = matchByName(districts, districtInput.value);
                const previousDistrictId = districtIdInput.value;
                districtIdInput.value = matchingDistrict?.id || '';
                districtInput.setCustomValidity(
                    matchingDistrict ? '' : 'Choose a district from the suggestions.'
                );

                if (districtIdInput.value !== previousDistrictId) {
                    upazilaInput.value = '';
                    upazilaIdInput.value = '';
                }
                populateUpazilas();
            }

            const selectedDistrict = districts.find(
                (district) => district.id === districtInput.dataset.selectedId
            );
            districtInput.value = selectedDistrict?.name || '';
            districtIdInput.value = selectedDistrict?.id || '';
            districtInput.addEventListener('input', syncDistrict);
            districtInput.addEventListener('change', syncDistrict);
            upazilaInput.addEventListener('input', syncUpazila);
            upazilaInput.addEventListener('change', syncUpazila);
            populateUpazilas(upazilaInput.dataset.selectedId);
        }

        connectLocationSearch('pickup');
        connectLocationSearch('dropoff');
    </script>

    @if ($ambulances !== null && ($ambulances->isNotEmpty() || $otherAmbulances->isNotEmpty()))
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <p id="search-map-error" class="field-error" role="alert" hidden>Map could not be loaded. Please try again later.</p>
        <script>
            const driverLocationButtons = document.querySelectorAll('.driver-live-location-toggle');
            const driverLocationMaps = new Map();
            const driverLocationTimers = new Map();

            async function updateDriverLocation(button, mapState) {
                const status = document.getElementById(
                    `driver-live-location-status-${button.id.replace('show-driver-location-', '')}`
                );

                try {
                    const response = await fetch(button.dataset.locationUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    });
                    const location = await response.json();

                    if (!response.ok || !location.available) {
                        mapState.marker?.remove();
                        mapState.marker = null;
                        status.textContent = location.message || 'This driver is not currently sharing a live location.';
                        status.hidden = false;
                        return;
                    }

                    const point = [location.latitude, location.longitude];
                    if (mapState.marker) {
                        mapState.marker.setLatLng(point);
                    } else {
                        mapState.marker = L.marker(point)
                            .addTo(mapState.map)
                            .bindPopup(button.dataset.driverLabel)
                            .openPopup();
                    }
                    mapState.map.setView(point, 15);
                    status.hidden = true;
                } catch (error) {
                    status.textContent = 'Could not load this driver’s live location. Please try again.';
                    status.hidden = false;
                    console.error('Could not refresh a driver live location.', error);
                }
            }

            driverLocationButtons.forEach((button) => {
                button.addEventListener('click', function () {
                    const ambulanceId = button.id.replace('show-driver-location-', '');
                    const mapContainer = document.getElementById(`driver-live-location-${ambulanceId}`);
                    const status = document.getElementById(`driver-live-location-status-${ambulanceId}`);
                    const isExpanded = button.getAttribute('aria-expanded') === 'true';

                    if (isExpanded) {
                        mapContainer.hidden = true;
                        button.setAttribute('aria-expanded', 'false');
                        button.textContent = 'Show live location';
                        clearInterval(driverLocationTimers.get(ambulanceId));
                        driverLocationTimers.delete(ambulanceId);
                        return;
                    }

                    if (!window.L) {
                        status.textContent = 'Map could not be loaded. Please try again later.';
                        status.hidden = false;
                        return;
                    }

                    mapContainer.hidden = false;
                    button.setAttribute('aria-expanded', 'true');
                    button.textContent = 'Hide live location';

                    let mapState = driverLocationMaps.get(ambulanceId);
                    if (!mapState) {
                        mapState = {
                            map: L.map(mapContainer).setView([23.8103, 90.4125], 7),
                            marker: null
                        };
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
                        }).addTo(mapState.map);
                        driverLocationMaps.set(ambulanceId, mapState);
                    } else {
                        mapState.map.invalidateSize();
                    }

                    status.textContent = 'Loading live location...';
                    status.hidden = false;
                    updateDriverLocation(button, mapState);
                    driverLocationTimers.set(
                        ambulanceId,
                        setInterval(() => updateDriverLocation(button, mapState), 10000)
                    );
                });
            });

            const mapToggle = document.getElementById('show-search-map');
            const mapContainer = document.getElementById('ambulance-search-map');
            const mapError = document.getElementById('search-map-error');
            let searchMap = null;

            mapToggle.addEventListener('click', function () {
                const shouldShowMap = mapContainer.hidden;
                mapContainer.hidden = !shouldShowMap;
                mapToggle.setAttribute('aria-expanded', String(shouldShowMap));
                mapToggle.textContent = shouldShowMap ? 'Hide map' : 'Show map';

                if (!shouldShowMap) {
                    if (liveLocationTimer) {
                        clearInterval(liveLocationTimer);
                        liveLocationTimer = null;
                    }
                    return;
                }

                if (!window.L) {
                    mapContainer.hidden = true;
                    mapToggle.setAttribute('aria-expanded', 'false');
                    mapToggle.textContent = 'Show map';
                    mapError.hidden = false;
                    return;
                }

                if (!searchMap) {
                    searchMap = L.map(mapContainer).setView(
                        [{{ $locations['pickup']['latitude'] }}, {{ $locations['pickup']['longitude'] }}],
                        11
                    );
                    const mapPoints = [];
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
                    }).addTo(searchMap);

                    const pickupPoint = [{{ $locations['pickup']['latitude'] }}, {{ $locations['pickup']['longitude'] }}];
                    const dropoffPoint = [{{ $locations['dropoff']['latitude'] }}, {{ $locations['dropoff']['longitude'] }}];
                    L.marker(pickupPoint).addTo(searchMap)
                        .bindPopup('Pickup upazila: ' + @json($locations['pickup']['upazila'].', '.$locations['pickup']['district']));
                    L.marker(dropoffPoint).addTo(searchMap)
                        .bindPopup('Destination upazila: ' + @json($locations['dropoff']['upazila'].', '.$locations['dropoff']['district']));
                    mapPoints.push(pickupPoint, dropoffPoint);

                    searchMap.fitBounds(mapPoints, { padding: [24, 24] });
                } else {
                    searchMap.invalidateSize();
                }

                startLiveLocationUpdates();
            });

            const liveLocationAmbulances = @json($liveLocationAmbulances);
            const liveMarkers = new Map();
            let liveLocationTimer = null;

            async function refreshLiveLocations() {
                for (const ambulance of liveLocationAmbulances) {
                    try {
                        const response = await fetch(ambulance.url, {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin'
                        });
                        if (!response.ok) {
                            liveMarkers.get(ambulance.id)?.remove();
                            liveMarkers.delete(ambulance.id);
                            continue;
                        }
                        const location = await response.json();
                        const point = [location.latitude, location.longitude];
                        if (liveMarkers.has(ambulance.id)) {
                            liveMarkers.get(ambulance.id).setLatLng(point);
                        } else if (searchMap) {
                            const marker = L.marker(point).addTo(searchMap).bindPopup(ambulance.label);
                            liveMarkers.set(ambulance.id, marker);
                        }
                    } catch (error) {
                        mapError.hidden = false;
                    }
                }
            }

            function startLiveLocationUpdates() {
                if (liveLocationTimer) {
                    clearInterval(liveLocationTimer);
                }
                refreshLiveLocations();
                liveLocationTimer = setInterval(refreshLiveLocations, 10000);
            }
        </script>
    @endif
@endsection
