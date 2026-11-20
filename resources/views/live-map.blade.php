@extends('layouts.app')

@section('title')
{{ __('Live Ambulance Map') }} | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .livemap-container {
        display: grid;
        grid-template-columns: 380px 1fr;
        height: calc(100vh - 72px);
        min-height: 600px;
        background: #f8fafc;
        position: relative;
        overflow: hidden;
    }

    @media (max-width: 900px) {
        .livemap-container {
            display: block;
            position: relative;
            height: calc(100vh - 64px);
            min-height: 500px;
            overflow: hidden;
        }

        .livemap-view {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .livemap-sidebar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1000;
            background: #ffffff;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -8px 28px rgba(15, 23, 42, 0.18);
            border: 1px solid #e2e8f0;
            border-bottom: none;
            max-height: 80vh;
            height: auto;
            transform: translateY(calc(100% - 72px));
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
        }

        .livemap-sidebar.is-expanded {
            transform: translateY(0);
        }

        .livemap-header {
            padding: 10px 18px 12px 18px;
            cursor: pointer;
            touch-action: pan-y;
            user-select: none;
        }

        .livemap-handle-bar {
            width: 42px;
            height: 4.5px;
            background: #cbd5e1;
            border-radius: 3px;
            margin: 0 auto 8px auto;
        }

        .livemap-sheet-toggle-hint {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11.5px;
            color: #0284c7;
            font-weight: 700;
            margin-top: 4px;
        }
    }

    @media (min-width: 901px) {
        .livemap-handle-bar,
        .livemap-sheet-toggle-hint {
            display: none;
        }
    }

    /* Sidebar */
    .livemap-sidebar {
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow-y: auto;
        z-index: 10;
        box-shadow: 2px 0 12px rgba(0,0,0,0.04);
    }

    .livemap-header {
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .livemap-header h1 {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 6px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .live-pulse {
        display: inline-block;
        width: 10px;
        height: 10px;
        background: #10b981;
        border-radius: 50%;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulse-ring 1.8s infinite;
    }

    @keyframes pulse-ring {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .livemap-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        line-height: 1.4;
    }

    /* Location Status Box */
    .location-banner {
        margin: 16px;
        padding: 16px;
        border-radius: 10px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .location-banner.unauthorized {
        background: #fffbeb;
        border-color: #fde68a;
    }

    .location-banner.error {
        background: #fef2f2;
        border-color: #fecaca;
    }

    .location-banner-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .location-banner-desc {
        font-size: 13px;
        color: #475569;
        margin: 0;
        line-height: 1.4;
    }

    .btn-locate {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 16px;
        background: #0284c7;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: background 0.15s ease, transform 0.1s ease;
    }

    .btn-locate:hover {
        background: #0369a1;
    }

    .btn-locate:active {
        transform: scale(0.98);
    }

    /* Drivers list */
    .drivers-list-container {
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        flex-grow: 1;
    }

    .driver-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        gap: 10px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .driver-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 10px rgba(0,0,0,0.06);
        transform: translateY(-1px);
    }

    .driver-item-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
    }

    .driver-name {
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 2px 0;
    }

    .driver-vehicle {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }

    .badge-type {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 20px;
        background: #e0f2fe;
        color: #0369a1;
        white-space: nowrap;
    }

    .driver-details-meta {
        font-size: 12px;
        color: #475569;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .driver-distance-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #059669;
        background: #ecfdf5;
        padding: 2px 8px;
        border-radius: 4px;
        align-self: flex-start;
    }

    .driver-actions {
        display: flex;
        gap: 8px;
        margin-top: 4px;
    }

    .btn-request {
        flex: 1;
        padding: 8px 12px;
        background: #dc2626;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
        text-align: center;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: background 0.15s ease;
    }

    .btn-request:hover {
        background: #b91c1c;
        color: #ffffff;
    }

    .btn-center-map {
        padding: 8px 12px;
        background: #f1f5f9;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-center-map:hover {
        background: #e2e8f0;
    }

    /* Map container */
    .livemap-view {
        position: relative;
        width: 100%;
        height: 100%;
        min-height: 400px;
    }

    #live-available-map {
        width: 100%;
        height: 100%;
    }

    /* Floating location controls on map */
    .map-floating-bar {
        position: absolute;
        top: 16px;
        right: 16px;
        z-index: 1000;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        padding: 8px 14px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 13px;
        color: #1e293b;
        font-weight: 500;
    }

    .empty-drivers {
        text-align: center;
        padding: 30px 16px;
        color: #64748b;
    }

    .empty-drivers svg {
        margin-bottom: 8px;
        stroke: #94a3b8;
    }

    /* Marker styles */
    .user-marker-pin {
        width: 18px;
        height: 18px;
        background: #0284c7;
        border: 3px solid #ffffff;
        border-radius: 50%;
        box-shadow: 0 0 0 6px rgba(2, 132, 199, 0.35);
    }

    .ambulance-marker-pin {
        background: #dc2626;
        color: #ffffff;
        padding: 6px 8px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
<div class="livemap-container">
    {{-- Sidebar (Desktop Left Column & Mobile Bottom Sheet Drawer) --}}
    <aside class="livemap-sidebar" id="liveMapSidebar" role="region" aria-label="{{ __('Live Available Ambulances') }}">
        <div class="livemap-header" id="liveMapHeader">
            <div class="livemap-handle-bar"></div>
            <h1><span class="live-pulse" aria-hidden="true"></span> {{ __('Live Available Ambulances') }}</h1>
            <p class="livemap-subtitle">{{ __('View active drivers in real-time and request an ambulance instantly.') }}</p>
            <span class="livemap-sheet-toggle-hint" id="liveMapToggleHint">▲ {{ __('Swipe up to view details') }}</span>
        </div>

        {{-- Device Location Box --}}
        <div class="location-banner unauthorized" id="location-banner">
            <div class="location-banner-title">
                <span>📍</span>
                <span id="loc-status-title">{{ __('Device Location Required') }}</span>
            </div>
            <p class="location-banner-desc" id="loc-status-desc">
                {{ __('Please turn on device location to calculate exact distance and find the nearest emergency ambulance.') }}
            </p>
            <button class="btn-locate" id="btn-request-location" type="button">
                <span>📍</span>
                <span id="loc-btn-text">{{ __('Turn On Device Location') }}</span>
            </button>
        </div>

        {{-- Available Ambulances List --}}
        <div class="drivers-list-container" id="drivers-list">
            <div class="empty-drivers">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <p>{{ __('Loading available ambulances...') }}</p>
            </div>
        </div>
    </aside>

    {{-- Map Container --}}
    <main class="livemap-view">
        <div class="map-floating-bar" id="map-counter-bar">
            <span class="live-pulse" aria-hidden="true"></span>
            <span id="live-driver-count">0 {{ __('Available Driver(s)') }}</span>
            <button class="btn-locate" id="btn-recenter" style="padding: 4px 10px; font-size: 12px;" type="button">{{ __('Center Me') }}</button>
        </div>
        <div id="live-available-map"></div>
    </main>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map = null;
    let userMarker = null;
    let ambulanceMarkers = {};
    let userCoords = null;
    let availableAmbulances = [];

    const defaultCenter = [23.8103, 90.4125]; // Dhaka fallback
    const defaultZoom = 8;

    // Elements
    const locBanner = document.getElementById('location-banner');
    const locStatusTitle = document.getElementById('loc-status-title');
    const locStatusDesc = document.getElementById('loc-status-desc');
    const btnRequestLoc = document.getElementById('btn-request-location');
    const locBtnText = document.getElementById('loc-btn-text');
    const driversList = document.getElementById('drivers-list');
    const driverCountEl = document.getElementById('live-driver-count');
    const btnRecenter = document.getElementById('btn-recenter');
    const sidebar = document.getElementById('liveMapSidebar');
    const header = document.getElementById('liveMapHeader');
    const toggleHint = document.getElementById('liveMapToggleHint');

    function initMap() {
        map = L.map('live-available-map', {
            zoomControl: true
        }).setView(defaultCenter, defaultZoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        btnRecenter.addEventListener('click', () => {
            if (userCoords) {
                map.setView([userCoords.lat, userCoords.lng], 14, { animate: true });
            } else {
                requestDeviceLocation();
            }
        });

        btnRequestLoc.addEventListener('click', requestDeviceLocation);

        // Try getting location right away
        requestDeviceLocation();

        initMobileSheetGestures();
    }

    function initMobileSheetGestures() {
        if (!sidebar || !header) return;

        let startY = 0;
        let currentY = 0;
        let isTouching = false;

        header.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            isTouching = true;
        }, { passive: true });

        header.addEventListener('touchmove', (e) => {
            if (!isTouching) return;
            currentY = e.touches[0].clientY;
        }, { passive: true });

        header.addEventListener('touchend', () => {
            if (!isTouching) return;
            isTouching = false;
            const diffY = currentY - startY;
            if (currentY !== 0) {
                if (diffY < -30) {
                    sidebar.classList.add('is-expanded');
                    if (toggleHint) toggleHint.textContent = '▼ ' + @json(__('Swipe down to minimize'));
                } else if (diffY > 30) {
                    sidebar.classList.remove('is-expanded');
                    if (toggleHint) toggleHint.textContent = '▲ ' + @json(__('Swipe up to view details'));
                }
            }
            startY = 0;
            currentY = 0;
        });

        header.addEventListener('click', (e) => {
            if (e.target.closest('button, a')) return;
            if (window.innerWidth <= 900) {
                sidebar.classList.toggle('is-expanded');
                if (sidebar.classList.contains('is-expanded')) {
                    if (toggleHint) toggleHint.textContent = '▼ ' + @json(__('Swipe down to minimize'));
                } else {
                    if (toggleHint) toggleHint.textContent = '▲ ' + @json(__('Swipe up to view details'));
                }
            }
        });
    }

    function requestDeviceLocation() {
        if (!navigator.geolocation) {
            updateLocationBanner('error', @json(__('Unsupported')), @json(__('Geolocation is not supported by your browser.')));
            fetchAmbulances();
            return;
        }

        locBtnText.textContent = @json(__('Detecting location...'));
        btnRequestLoc.disabled = true;

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                userCoords = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude
                };

                updateLocationBanner('success', @json(__('Location Detected')), @json(__('GPS location active. Showing closest ambulances first.')));
                locBtnText.textContent = @json(__('Location Active (Refresh)'));
                btnRequestLoc.disabled = false;

                // Center map on user
                map.setView([userCoords.lat, userCoords.lng], 13);

                // Add or update user marker
                if (userMarker) {
                    userMarker.setLatLng([userCoords.lat, userCoords.lng]);
                } else {
                    const userIcon = L.divIcon({
                        className: 'user-marker-container',
                        html: '<div class="user-marker-pin"></div>',
                        iconSize: [20, 20],
                        iconAnchor: [10, 10]
                    });
                    userMarker = L.marker([userCoords.lat, userCoords.lng], { icon: userIcon })
                        .addTo(map)
                        .bindPopup('<strong>📍 ' + @json(__('Your Location')) + '</strong>')
                        .openPopup();
                }

                fetchAmbulances();
            },
            (err) => {
                console.warn('Geolocation error:', err);
                let message = @json(__('Location access was denied or timed out. You can still view available drivers.'));
                if (err.code === 1) {
                    message = @json(__('Please allow location permission in your browser to see distance.'));
                }
                updateLocationBanner('unauthorized', @json(__('Location Disabled')), message);
                locBtnText.textContent = @json(__('Turn On Device Location'));
                btnRequestLoc.disabled = false;

                fetchAmbulances();
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
        );
    }

    function updateLocationBanner(status, title, desc) {
        locBanner.className = 'location-banner ' + status;
        locStatusTitle.textContent = title;
        locStatusDesc.textContent = desc;
    }

    function fetchAmbulances() {
        let url = '{{ route('public.available-ambulances') }}';
        if (userCoords) {
            url += `?lat=${userCoords.lat}&lng=${userCoords.lng}`;
        }

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    availableAmbulances = data.ambulances || [];
                    renderAmbulanceList(availableAmbulances);
                    renderAmbulanceMarkers(availableAmbulances);
                }
            })
            .catch(err => {
                console.error('Failed to load ambulances:', err);
                driversList.innerHTML = '<div class="empty-drivers"><p>' + @json(__('Could not load ambulances. Please check your connection.')) + '</p></div>';
            });
    }

    function renderAmbulanceList(ambulances) {
        driverCountEl.textContent = `${ambulances.length} ` + @json(__('Available Driver(s)'));

        if (ambulances.length === 0) {
            driversList.innerHTML = `
                <div class="empty-drivers">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                    <p>${@json(__('No available ambulances found at this moment.'))}</p>
                </div>
            `;
            return;
        }

        let html = '';
        ambulances.forEach(amb => {
            let etaMinutes = '';
            if (amb.distance_km !== null) {
                const estM = Math.max(1, Math.round((amb.distance_km / 30) * 60));
                etaMinutes = ` • Est. ${estM} min${estM > 1 ? 's' : ''}`;
            }

            const distanceBadge = amb.distance_km !== null 
                ? `<span class="driver-distance-badge">🟢 ${amb.distance_km} km away${etaMinutes}</span>`
                : (amb.service_area ? `<span class="driver-distance-badge" style="color: #475569; background: #f1f5f9;">📍 ${amb.service_area}</span>` : '');

            const hospitalText = amb.hospital_name ? `<span>🏥 Based at ${amb.hospital_name}</span>` : '';

            html += `
                <article class="driver-item" id="driver-card-${amb.id}">
                    <div class="driver-item-top">
                        <div>
                            <h2 class="driver-name">${amb.driver_name}</h2>
                            <p class="driver-vehicle">${amb.vehicle_number}</p>
                        </div>
                        <span class="badge-type">${amb.type}</span>
                    </div>

                    <div class="driver-details-meta">
                        ${distanceBadge}
                        ${hospitalText}
                        <span>Coverage: ${amb.service_area}</span>
                    </div>

                    <div class="driver-actions">
                        <a class="btn-request" href="${amb.request_url}">
                            <span>🚑 ${@json(__('Request Ambulance'))}</span>
                        </a>
                        ${amb.has_coordinates ? `<button class="btn-center-map" type="button" onclick="focusAmbulance(${amb.id})">Map</button>` : ''}
                    </div>
                </article>
            `;
        });

        driversList.innerHTML = html;
    }

    function renderAmbulanceMarkers(ambulances) {
        // Clear previous markers
        Object.values(ambulanceMarkers).forEach(m => map.removeLayer(m));
        ambulanceMarkers = {};

        const bounds = userMarker ? L.latLngBounds([userMarker.getLatLng()]) : L.latLngBounds([]);

        ambulances.forEach(amb => {
            if (!amb.has_coordinates) return;

            const icon = L.divIcon({
                className: 'amb-marker-wrapper',
                html: `<div class="ambulance-marker-pin">🚑 ${amb.type}</div>`,
                iconSize: [120, 32],
                iconAnchor: [60, 16]
            });

            const marker = L.marker([amb.latitude, amb.longitude], { icon })
                .addTo(map)
                .bindPopup(`
                    <div style="min-width: 180px; padding: 4px;">
                        <h4 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 700; color: #0f172a;">${amb.driver_name}</h4>
                        <div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">${amb.type} · ${amb.vehicle_number}</div>
                        ${amb.distance_km !== null ? `<div style="font-size: 12px; font-weight: 600; color: #059669; margin-bottom: 8px;">🟢 ${amb.distance_km} km away</div>` : ''}
                        <a href="${amb.request_url}" style="display: block; width: 100%; text-align: center; padding: 6px 12px; background: #dc2626; color: #fff; font-size: 12px; font-weight: 600; text-decoration: none; border-radius: 4px;">${@json(__('Request This Ambulance'))}</a>
                    </div>
                `);

            ambulanceMarkers[amb.id] = marker;
            bounds.extend([amb.latitude, amb.longitude]);
        });

        // If user and ambulances are plotted, zoom to contain
        if (bounds.isValid() && ambulances.some(a => a.has_coordinates)) {
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 14 });
        }
    }

    window.focusAmbulance = function(ambId) {
        const marker = ambulanceMarkers[ambId];
        if (marker) {
            map.setView(marker.getLatLng(), 15, { animate: true });
            marker.openPopup();
        }
        const card = document.getElementById(`driver-card-${ambId}`);
        if (card) {
            if (window.innerWidth <= 900) {
                sidebar.classList.add('is-expanded');
            }
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            card.style.borderColor = '#0284c7';
            setTimeout(() => { card.style.borderColor = '#e2e8f0'; }, 2000);
        }
    };

    // Auto-refresh locations every 20 seconds
    setInterval(() => {
        fetchAmbulances();
    }, 20000);

    document.addEventListener('DOMContentLoaded', initMap);
</script>
@endpush
