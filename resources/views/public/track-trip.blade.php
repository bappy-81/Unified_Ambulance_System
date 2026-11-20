<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#dc2626">
    <title>Live Ambulance Tracking | Unified Emergency Ambulance System</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('ueas-theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', savedTheme);
            if (savedTheme === 'dark') document.documentElement.classList.add('dark-theme');
        })();
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root {
            --primary-red: #dc2626;
            --primary-red-hover: #b91c1c;
            --emerald-green: #10b981;
            --emerald-dark: #059669;
            --slate-bg: #0f172a;
            --card-bg: #ffffff;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f1f5f9;
            color: var(--text-dark);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Top Header Bar */
        .track-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1000;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .track-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-logo-icon {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.3);
        }

        .brand-text h1 {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .brand-text p {
            font-size: 11px;
            color: #64748b;
        }

        .live-pulse-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fee2e2;
            color: #b91c1c;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background-color: #ef4444;
            border-radius: 50%;
            display: inline-block;
            animation: beaconPulse 1.5s infinite;
        }

        @keyframes beaconPulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { transform: scale(1.15); box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        /* Map Container */
        .map-viewport {
            flex: 1;
            position: relative;
            width: 100%;
            background: #e2e8f0;
        }

        #tracking-map {
            width: 100%;
            height: 100%;
        }

        /* Floating ETA Chip */
        .floating-eta-container {
            position: absolute;
            top: 14px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 999;
            width: calc(100% - 32px);
            max-width: 440px;
            pointer-events: none;
        }

        .live-eta-chip {
            pointer-events: auto;
            background: rgba(15, 23, 42, 0.94);
            backdrop-filter: blur(8px);
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 13.5px;
            font-weight: 600;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.15);
            text-align: center;
        }

        .eta-beacon {
            width: 10px;
            height: 10px;
            background: #10b981;
            border-radius: 50%;
            flex-shrink: 0;
            animation: beaconPulseGreen 1.5s infinite;
        }

        @keyframes beaconPulseGreen {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1.2); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Bottom Floating Cards Container */
        .floating-bottom-drawer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 999;
            background: #ffffff;
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15);
            padding: 16px;
            max-width: 580px;
            margin: 0 auto;
            max-height: 48vh;
            overflow-y: auto;
        }

        .drawer-handle {
            width: 36px;
            height: 4px;
            background: #cbd5e1;
            border-radius: 2px;
            margin: 0 auto 12px auto;
        }

        /* Driver Info Card */
        .driver-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            margin-bottom: 12px;
            gap: 12px;
        }

        .driver-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 0;
        }

        .driver-photo {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #0284c7;
            background: #e0f2fe;
            flex-shrink: 0;
        }

        .driver-details {
            min-width: 0;
        }

        .driver-name {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .vehicle-plate-badge {
            display: inline-block;
            background: #fef08a;
            border: 1px solid #ca8a04;
            color: #854d0e;
            font-family: monospace;
            font-weight: 800;
            font-size: 11.5px;
            padding: 2px 7px;
            border-radius: 4px;
            margin: 3px 0;
            letter-spacing: 0.5px;
        }

        .ambulance-category {
            font-size: 12px;
            color: #64748b;
        }

        .call-driver-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            padding: 10px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.35);
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .call-driver-btn:hover {
            background: linear-gradient(135deg, #059669, #047857);
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* Action Buttons Row */
        .action-buttons-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }

        .call-999-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: #ffffff;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.35);
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .call-999-btn:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* Trip Address & Status Details */
        .trip-summary-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12.5px;
        }

        .trip-point-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 8px;
        }

        .trip-point-row:last-child {
            margin-bottom: 0;
        }

        .point-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .point-dot-pickup { background: #10b981; border: 2px solid #a7f3d0; }
        .point-dot-dropoff { background: #ef4444; border: 2px solid #fecaca; }

        .point-content {
            flex: 1;
        }

        .point-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
        }

        .point-address {
            font-weight: 600;
            color: #1e293b;
            line-height: 1.3;
        }

        /* Marker Styles */
        .pulse-ambulance-icon {
            background: #dc2626;
            color: #ffffff;
            border: 2px solid #ffffff;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 0 0 6px rgba(220, 38, 38, 0.35);
            animation: ambPulse 2s infinite;
        }

        @keyframes ambPulse {
            0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.6); }
            70% { box-shadow: 0 0 0 14px rgba(220, 38, 38, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }

        .custom-pin {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            color: #fff;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
            border: 2px solid #fff;
        }
        .pin-pickup { background: #10b981; font-size: 15px; }
        .pin-dest { background: #ef4444; font-size: 15px; }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="track-header">
        <div class="track-brand">
            <div class="brand-logo-icon">🚑</div>
            <div class="brand-text">
                <h1>Emergency Trip Tracking</h1>
                <p>Unified Ambulance System • Public Live Share</p>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <button type="button" class="theme-toggle-btn" aria-label="Toggle Dark/Light Mode" title="Toggle Dark/Light Mode">
                <span class="theme-icon theme-icon-moon" aria-hidden="true">🌙</span>
                <span class="theme-icon theme-icon-sun" aria-hidden="true">☀️</span>
            </button>
            <div class="live-pulse-badge">
                <span class="live-dot"></span>
                <span id="tripStatusText">{{ $status_label }}</span>
            </div>
        </div>
    </header>

    <!-- Map Area -->
    <main class="map-viewport">
        <!-- Floating Live ETA Chip -->
        <div class="floating-eta-container">
            <div id="liveEtaChip" class="live-eta-chip" role="status" aria-live="polite">
                <span class="eta-beacon"></span>
                <span id="etaStatusText">{{ $eta['text'] }}</span>
            </div>
        </div>

        <div id="tracking-map"></div>

        <!-- Bottom Drawer: Driver Card, Call 999, Trip details -->
        <div class="floating-bottom-drawer">
            <div class="drawer-handle"></div>

            <!-- Driver Card -->
            <div class="driver-card">
                <div class="driver-profile">
                    <img src="{{ $driver['photo_url'] }}" alt="{{ $driver['name'] }}" class="driver-photo">
                    <div class="driver-details">
                        <div class="driver-name">{{ $driver['name'] }}</div>
                        <div class="vehicle-plate-badge">{{ $ambulance['vehicle_number'] }}</div>
                        <div class="ambulance-category">{{ $ambulance['type'] }}</div>
                    </div>
                </div>
                @if ($driver['phone'])
                    <a href="tel:{{ $driver['phone'] }}" class="call-driver-btn" id="callDriverBtn">
                        <span>📞</span> <span>Call Driver</span>
                    </a>
                @endif
            </div>

            <!-- Emergency 999 Button -->
            <div class="action-buttons-grid">
                <a href="tel:999" class="call-999-btn" id="call999Btn">
                    <span>🚨</span> <span>Call 999 (National Emergency)</span>
                </a>
            </div>

            <!-- Trip Addresses Summary -->
            <div class="trip-summary-box">
                <div class="trip-point-row">
                    <span class="point-dot point-dot-pickup"></span>
                    <div class="point-content">
                        <div class="point-label">Patient Pickup</div>
                        <div class="point-address" id="pickupAddressText">{{ $pickup['address'] }}</div>
                    </div>
                </div>
                @if (!empty($destination['address']))
                    <div class="trip-point-row">
                        <span class="point-dot point-dot-dropoff"></span>
                        <div class="point-content">
                            <div class="point-label">Destination Hospital</div>
                            <div class="point-address" id="dropoffAddressText">{{ $destination['address'] }}</div>
                        </div>
                    </div>
                @endif
                <div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #e2e8f0; display: flex; justify-content: space-between; font-size: 11px; color: #64748b;">
                    <span>Emergency: <strong>{{ $emergency_type }}</strong></span>
                    <span id="lastRefreshedAt">Updating live...</span>
                </div>
            </div>
        </div>
    </main>

    <!-- Leaflet Script -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            const shareToken = @json($share_token);
            const liveDataUrl = @json(route('public.track.data', $share_token));

            let pickupLat = @json($pickup['latitude']);
            let pickupLng = @json($pickup['longitude']);
            let dropoffLat = @json($destination['latitude']);
            let dropoffLng = @json($destination['longitude']);
            let ambulanceLat = @json($ambulance['latitude']);
            let ambulanceLng = @json($ambulance['longitude']);

            const defaultCenter = (pickupLat && pickupLng) ? [pickupLat, pickupLng] : [23.8103, 90.4125];
            const map = L.map('tracking-map', {
                zoomControl: false,
                attributionControl: false
            }).setView(defaultCenter, (pickupLat && pickupLng) ? 14 : 7);

            L.control.zoom({ position: 'topright' }).addTo(map);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19
            }).addTo(map);

            // Custom Icon Creators
            function createAmbulanceIcon() {
                return L.divIcon({
                    className: 'custom-amb-wrapper',
                    html: '<div class="pulse-ambulance-icon">🚑</div>',
                    iconSize: [40, 40],
                    iconAnchor: [20, 20],
                    popupAnchor: [0, -20]
                });
            }

            function createPickupIcon() {
                return L.divIcon({
                    className: 'custom-pin-wrapper',
                    html: '<div class="custom-pin pin-pickup">📍</div>',
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                    popupAnchor: [0, -16]
                });
            }

            function createDropoffIcon() {
                return L.divIcon({
                    className: 'custom-pin-wrapper',
                    html: '<div class="custom-pin pin-dest">🏥</div>',
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                    popupAnchor: [0, -16]
                });
            }

            let pickupMarker = null;
            let dropoffMarker = null;
            let ambulanceMarker = null;
            let routeLine = null;

            function updateMapMarkers() {
                const boundsPoints = [];

                if (pickupLat && pickupLng) {
                    const point = [pickupLat, pickupLng];
                    boundsPoints.push(point);
                    if (!pickupMarker) {
                        pickupMarker = L.marker(point, { icon: createPickupIcon() })
                            .addTo(map)
                            .bindPopup('<b>Patient Pickup Point</b><br>' + document.getElementById('pickupAddressText').textContent);
                    } else {
                        pickupMarker.setLatLng(point);
                    }
                }

                if (dropoffLat && dropoffLng) {
                    const point = [dropoffLat, dropoffLng];
                    boundsPoints.push(point);
                    if (!dropoffMarker) {
                        dropoffMarker = L.marker(point, { icon: createDropoffIcon() })
                            .addTo(map)
                            .bindPopup('<b>Destination Hospital</b>');
                    } else {
                        dropoffMarker.setLatLng(point);
                    }
                }

                if (ambulanceLat && ambulanceLng) {
                    const point = [ambulanceLat, ambulanceLng];
                    boundsPoints.push(point);
                    if (!ambulanceMarker) {
                        ambulanceMarker = L.marker(point, { icon: createAmbulanceIcon(), zIndexOffset: 1000 })
                            .addTo(map)
                            .bindPopup('<b>Ambulance Live Location</b>');
                    } else {
                        ambulanceMarker.setLatLng(point);
                    }
                }

                if (boundsPoints.length > 1) {
                    if (routeLine) {
                        map.removeLayer(routeLine);
                    }
                    routeLine = L.polyline(boundsPoints, {
                        color: '#dc2626',
                        weight: 4,
                        opacity: 0.8,
                        dashArray: '8, 8'
                    }).addTo(map);

                    map.fitBounds(boundsPoints, {
                        padding: [60, 60],
                        maxZoom: 16
                    });
                }
            }

            updateMapMarkers();

            // Real-time Polling Engine
            async function pollLiveTripData() {
                try {
                    const res = await fetch(liveDataUrl, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-cache'
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    // Update ETA Text
                    if (data.eta && data.eta.text) {
                        document.getElementById('etaStatusText').textContent = data.eta.text;
                    }

                    // Update Status text
                    if (data.status_label) {
                        document.getElementById('tripStatusText').textContent = data.status_label;
                    }

                    // Update Ambulance Position
                    if (data.ambulance && data.ambulance.latitude && data.ambulance.longitude) {
                        ambulanceLat = parseFloat(data.ambulance.latitude);
                        ambulanceLng = parseFloat(data.ambulance.longitude);

                        if (ambulanceMarker) {
                            ambulanceMarker.setLatLng([ambulanceLat, ambulanceLng]);
                        } else {
                            ambulanceMarker = L.marker([ambulanceLat, ambulanceLng], { icon: createAmbulanceIcon(), zIndexOffset: 1000 })
                                .addTo(map)
                                .bindPopup('<b>Ambulance Live Location</b>');
                        }
                    }

                    document.getElementById('lastRefreshedAt').textContent = 'Live: ' + new Date().toLocaleTimeString();

                    // If trip completed or cancelled, slow polling
                    if (!data.active && pollInterval) {
                        clearInterval(pollInterval);
                    }
                } catch (e) {
                    console.warn('Live tracking polling error:', e);
                }
            }

            // Poll every 5 seconds
            const pollInterval = setInterval(pollLiveTripData, 5000);
            window.addEventListener('pagehide', () => clearInterval(pollInterval), { once: true });
        })();
    </script>
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
