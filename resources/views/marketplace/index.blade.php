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
        <p class="form-intro">Enter your pickup and destination district, upazila, and local address. We will map both locations and sort available ambulances by distance from your pickup point.</p>

        @php($displayErrors = collect($searchErrors->all())->merge($errors->all())->unique())
        @if ($displayErrors->isNotEmpty())
            <div class="status-message" role="alert">
                <ul>
                    @foreach ($displayErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="upload-help">Location lookup uses OpenStreetMap Nominatim. Only the location text you enter is sent to the map service; your phone number is not sent.</p>

        <form class="management-form search-form" method="POST" action="{{ route('marketplace.search') }}">
            @csrf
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

        @if ($ambulances !== null)
            <h2 class="results-heading">Available ambulances near your pickup ({{ $ambulances->count() }})</h2>
            <p class="form-intro">Check the map to confirm the pickup and destination points. Ambulances are ordered by straight-line distance from your pickup point.</p>
            <div id="ambulance-search-map" class="location-map ambulance-search-map" role="region" aria-label="Map of pickup, destination, and available ambulances"></div>
            <div class="driver-cards">
                @forelse ($ambulances as $ambulance)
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
                            <p>{{ number_format($ambulance->distance_km, 1) }} km from pickup</p>
                            <p>Driver contact: <a href="tel:{{ $ambulance->driver->phone }}">{{ $ambulance->driver->phone }}</a></p>
                            @if ($ambulance->hospital)<p>Based at {{ $ambulance->hospital->name }}</p>@endif
                            <form method="POST" action="{{ route('marketplace.book', $ambulance) }}">
                                @csrf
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
                    <p class="empty-state">No verified ambulances are currently available near this pickup. Try again later.</p>
                @endforelse
            </div>
        @endif
    </main>

    <script>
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

    @if ($ambulances !== null)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            const searchMap = L.map('ambulance-search-map').setView(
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
                .bindPopup('Pickup: ' + @json($locations['pickup']['address']));
            L.marker(dropoffPoint).addTo(searchMap)
                .bindPopup('Destination: ' + @json($locations['dropoff']['address']));
            mapPoints.push(pickupPoint, dropoffPoint);

            @foreach ($ambulances as $ambulance)
                const ambulancePoint{{ $ambulance->id }} = [{{ (float) $ambulance->latitude }}, {{ (float) $ambulance->longitude }}];
                L.marker(ambulancePoint{{ $ambulance->id }}).addTo(searchMap)
                    .bindPopup(@json($ambulance->driver->name.' · '.$ambulance->vehicle_number));
                mapPoints.push(ambulancePoint{{ $ambulance->id }});
            @endforeach

            searchMap.fitBounds(mapPoints, { padding: [24, 24] });
        </script>
    @endif
@endsection
