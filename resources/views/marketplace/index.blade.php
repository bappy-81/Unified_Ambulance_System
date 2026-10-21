<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find an ambulance | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav"><a href="{{ route('bookings.index') }}">My bookings</a><a href="{{ route('dashboard') }}">Dashboard</a></div>
    </nav>
    <main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <p class="tagline">PATIENT AMBULANCE SEARCH</p>
        <h1>Available ambulances near you</h1>
        <p class="form-intro">Enter a pickup place name to see available drivers. Share your location or enter both coordinates to sort by distance; coordinates are optional.</p>
        <form class="management-form search-form" method="GET" action="{{ route('marketplace.index') }}">
            <label for="pickup_address">Pickup address</label>
            <input id="pickup_address" name="pickup_address" value="{{ $pickup['pickup_address'] ?? '' }}" maxlength="500" required>
            <div class="form-grid">
                <div><label for="latitude">Latitude (optional)</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ $pickup['latitude'] ?? '' }}"></div>
                <div><label for="longitude">Longitude (optional)</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ $pickup['longitude'] ?? '' }}"></div>
            </div>
            <button class="secondary-button" type="button" id="use-location">Use my current location</button>
            <button class="btn" type="submit">Search available ambulances</button>
        </form>
        @if ($errors->any())
            <div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @isset($ambulances)
            <h2 class="results-heading">Available drivers ({{ $ambulances->count() }})</h2>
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
                            @isset($ambulance->distance_km)
                                <p>{{ number_format($ambulance->distance_km, 1) }} km away</p>
                            @endisset
                            <p>Contact: <a href="tel:{{ $ambulance->driver->phone }}">{{ $ambulance->driver->phone }}</a></p>
                            @if ($ambulance->hospital)<p>Based at {{ $ambulance->hospital->name }}</p>@endif
                            <form method="POST" action="{{ route('marketplace.book', $ambulance) }}">
                                @csrf
                                <input type="hidden" name="pickup_address" value="{{ $pickup['pickup_address'] }}">
                                <input type="hidden" name="pickup_latitude" value="{{ $pickup['latitude'] ?? '' }}">
                                <input type="hidden" name="pickup_longitude" value="{{ $pickup['longitude'] ?? '' }}">
                                <label for="emergency_type_{{ $ambulance->id }}">Emergency (optional)</label>
                                <input id="emergency_type_{{ $ambulance->id }}" name="emergency_type" maxlength="80" placeholder="Medical, accident...">
                                <button class="btn" type="submit">Request booking</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="empty-state">No verified drivers are currently available. Try again later.</p>
                @endforelse
            </div>
        @endisset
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
</body>
</html>
