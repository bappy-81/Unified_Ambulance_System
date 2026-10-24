@extends('layouts.app')

@section('title')
Live Ambulance Map | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .live-map-container {
        position: relative;
        width: 100%;
        margin-top: 1rem;
    }
    .live-map-canvas {
        height: 600px;
        width: 100%;
        border-radius: 12px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08);
        z-index: 1;
    }
    .live-map-controls {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1rem;
        align-items: center;
        background: #f8fafc;
        padding: 1rem;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
    .live-map-control-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        flex: 1 1 180px;
    }
    .live-map-control-item label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
    }
    .live-map-control-item select,
    .live-map-control-item input {
        padding: 0.45rem 0.65rem;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 0.875rem;
        background: #fff;
    }
    .live-map-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .live-map-badge-available { background: #dcfce7; color: #166534; }
    .live-map-badge-booked { background: #dbeafe; color: #1e40af; }
    .live-map-badge-emergency { background: #ffe4e6; color: #9f1239; }

    .pulse-dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        position: relative;
    }
    .pulse-dot::after {
        content: '';
        position: absolute;
        top: -4px; left: -4px; right: -4px; bottom: -4px;
        border-radius: 50%;
        animation: map-pulse 1.8s infinite cubic-bezier(0.4, 0, 0.6, 1);
    }
    .pulse-dot.available { background-color: #10b981; }
    .pulse-dot.available::after { border: 2px solid #10b981; }
    .pulse-dot.booked { background-color: #3b82f6; }
    .pulse-dot.booked::after { border: 2px solid #3b82f6; }
    .pulse-dot.emergency { background-color: #ef4444; }
    .pulse-dot.emergency::after { border: 2px solid #ef4444; }

    @keyframes map-pulse {
        0% { transform: scale(0.9); opacity: 1; }
        70% { transform: scale(2.2); opacity: 0; }
        100% { transform: scale(2.4); opacity: 0; }
    }

    .map-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        margin-top: 0.75rem;
        font-size: 0.85rem;
        color: #334155;
    }
    .map-legend-item {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .legend-color {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
    }
    .legend-available { background: #10b981; }
    .legend-booked { background: #3b82f6; }
    .legend-emergency { background: #ef4444; }
</style>
@endpush

@section('content')
<main class="management-page">
    <div class="page-heading">
        <div>
            <p class="tagline">REAL-TIME AMBULANCE FLEET TRACKING</p>
            <h1>Live Ambulance Map</h1>
        </div>
        <div class="management-actions">
            <button id="locate-me-btn" class="secondary-button" type="button">📍 Locate Me</button>
            <a href="{{ route('marketplace.index') }}" class="btn">Find & Book Ambulance</a>
        </div>
    </div>

    <div class="dashboard-stats dashboard-stats-compact">
        <article>
            <span>Total Active Fleet</span>
            <strong id="stat-total">{{ number_format($fleetCounts['total']) }}</strong>
        </article>
        <article>
            <span>Available for Dispatch</span>
            <strong id="stat-available" style="color: #166534;">{{ number_format($fleetCounts['available']) }}</strong>
        </article>
        <article>
            <span>On Active Trip / Booked</span>
            <strong id="stat-booked" style="color: #1e40af;">{{ number_format($fleetCounts['booked']) }}</strong>
        </article>
        <article>
            <span>Active Emergency Trips</span>
            <strong id="stat-active-trips" style="color: #9f1239;">{{ number_format($fleetCounts['active_trips']) }}</strong>
        </article>
    </div>

    <div class="live-map-controls">
        <div class="live-map-control-item">
            <label for="filter-status">Status</label>
            <select id="filter-status">
                <option value="">All statuses</option>
                <option value="available" selected>Available only</option>
                <option value="booked">Booked / En route</option>
            </select>
        </div>
        <div class="live-map-control-item">
            <label for="filter-type">Ambulance Type</label>
            <select id="filter-type">
                <option value="">All ambulance types</option>
                @foreach ($ambulanceTypes as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div class="live-map-control-item">
            <label for="filter-district">District / Division</label>
            <select id="filter-district">
                <option value="">Whole Bangladesh</option>
                @foreach ($districts as $district)
                    <option value="{{ $district['id'] }}">{{ $district['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="live-map-control-item" style="flex: 2 1 200px;">
            <label for="search-input">Quick Search</label>
            <input type="text" id="search-input" placeholder="Search vehicle number, hospital, or driver...">
        </div>
    </div>

    <div class="live-map-container">
        <div id="live-fleet-map" class="live-map-canvas" role="region" aria-label="Real-time live ambulance map"></div>
    </div>

    <div class="map-legend">
        <div class="map-legend-item">
            <span class="legend-color legend-available"></span> Available Ambulance
        </div>
        <div class="map-legend-item">
            <span class="legend-color legend-booked"></span> On Active Trip / Booked
        </div>
        <div class="map-legend-item">
            <span class="legend-color legend-emergency"></span> Emergency Pickup Request
        </div>
        <div class="map-legend-item" style="margin-left: auto; font-style: italic; color: #64748b;" id="last-refresh-time">
            Live auto-refresh every 10 seconds
        </div>
    </div>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        const map = L.map('live-fleet-map').setView([24.2, 89.9], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(map);

        const markersLayer = L.layerGroup().addTo(map);
        let userMarker = null;

        function createPulsingIcon(type) {
            return L.divIcon({
                className: 'custom-pulse-marker',
                html: `<div class="pulse-dot ${type}"></div>`,
                iconSize: [14, 14],
                iconAnchor: [7, 7],
                popupAnchor: [0, -9]
            });
        }

        async function fetchFleetData() {
            const status = document.getElementById('filter-status').value;
            const type = document.getElementById('filter-type').value;
            const districtId = document.getElementById('filter-district').value;
            const query = document.getElementById('search-input').value.toLowerCase().trim();

            const params = new URLSearchParams();
            if (status) params.append('status', status);
            if (type) params.append('type', type);
            if (districtId) params.append('district_id', districtId);

            try {
                const res = await fetch(`{{ route('live-map.data') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();

                markersLayer.clearLayers();
                const bounds = [];

                data.ambulances.forEach((amb) => {
                    const textContent = `${amb.vehicle_number} ${amb.type} ${amb.hospital || ''} ${amb.driver || ''}`.toLowerCase();
                    if (query && !textContent.includes(query)) return;

                    const point = [amb.latitude, amb.longitude];
                    bounds.push(point);

                    const markerClass = amb.status === 'available' ? 'available' : 'booked';
                    const marker = L.marker(point, { icon: createPulsingIcon(markerClass) });

                    const statusBadgeClass = amb.status === 'available' ? 'live-map-badge-available' : 'live-map-badge-booked';
                    const popupHtml = `
                        <div style="min-width: 200px; font-family: inherit;">
                            <h3 style="margin: 0 0 4px; font-size: 1rem; color: #0f172a;">${amb.vehicle_number}</h3>
                            <div style="margin-bottom: 6px;">
                                <span class="live-map-badge ${statusBadgeClass}">${amb.status.toUpperCase()}</span>
                                <span style="font-size: 0.75rem; color: #475569; margin-left: 4px;">${amb.type}</span>
                            </div>
                            <p style="margin: 3px 0; font-size: 0.8rem; color: #334155;"><strong>Hospital:</strong> ${amb.hospital || 'Private fleet'}</p>
                            <p style="margin: 3px 0; font-size: 0.8rem; color: #334155;"><strong>Driver:</strong> ${amb.driver || 'Assigned driver'}</p>
                            <p style="margin: 3px 0; font-size: 0.8rem; color: #334155;"><strong>Area:</strong> ${amb.location_area}</p>
                            <p style="margin: 3px 0 8px; font-size: 0.75rem; color: #64748b;">Updated: ${amb.location_updated_at}</p>
                            <a href="{{ route('marketplace.index') }}" style="display: block; text-align: center; background: #0284c7; color: #fff; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; font-weight: 600;">Request Ambulance</a>
                        </div>
                    `;

                    marker.bindPopup(popupHtml).addTo(markersLayer);
                });

                if (data.active_requests) {
                    data.active_requests.forEach((req) => {
                        const point = [req.latitude, req.longitude];
                        const marker = L.marker(point, { icon: createPulsingIcon('emergency') });
                        const popupHtml = `
                            <div style="min-width: 180px;">
                                <h4 style="margin: 0 0 4px; color: #9f1239;">🚨 Emergency Request #${req.id}</h4>
                                <p style="margin: 2px 0; font-size: 0.8rem;"><strong>Caller:</strong> ${req.caller_name}</p>
                                <p style="margin: 2px 0; font-size: 0.8rem;"><strong>Emergency:</strong> ${req.emergency_type}</p>
                                <p style="margin: 2px 0; font-size: 0.8rem;"><strong>Pickup:</strong> ${req.pickup_address}</p>
                                <span class="live-map-badge live-map-badge-emergency">${req.status.toUpperCase()}</span>
                            </div>
                        `;
                        marker.bindPopup(popupHtml).addTo(markersLayer);
                    });
                }

                document.getElementById('last-refresh-time').textContent = 'Last updated: ' + new Date().toLocaleTimeString();
            } catch (err) {
                console.error('Failed to load fleet map data', err);
            }
        }

        document.getElementById('filter-status').addEventListener('change', fetchFleetData);
        document.getElementById('filter-type').addEventListener('change', fetchFleetData);
        document.getElementById('filter-district').addEventListener('change', fetchFleetData);
        document.getElementById('search-input').addEventListener('input', fetchFleetData);

        document.getElementById('locate-me-btn').addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }
            navigator.geolocation.getCurrentPosition((pos) => {
                const userPoint = [pos.coords.latitude, pos.coords.longitude];
                if (userMarker) {
                    userMarker.setLatLng(userPoint);
                } else {
                    userMarker = L.circleMarker(userPoint, {
                        radius: 10,
                        color: '#0284c7',
                        fillColor: '#38bdf8',
                        fillOpacity: 0.9,
                        weight: 3
                    }).addTo(map).bindPopup('<b>You are here</b>').openPopup();
                }
                map.setView(userPoint, 13);
            }, () => {
                alert('Could not access your location. Please check browser permissions.');
            });
        });

        fetchFleetData();
        const liveInterval = setInterval(fetchFleetData, 10000);
        window.addEventListener('pagehide', () => clearInterval(liveInterval), { once: true });
    })();
</script>
@endsection
