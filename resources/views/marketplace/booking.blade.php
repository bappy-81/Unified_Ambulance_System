@extends('layouts.app')

@section('title')
{{ __('Booking') }} #{{ $booking->id }} | UEAS
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@php
    $tripPin = sprintf('%04d', ($booking->id * 3571 + 1024) % 9000 + 1000);
@endphp

@section('content')
<main class="management-page">
    <a class="back-link" href="{{ route('bookings.index') }}">← {{ __('My bookings') }}</a>
    <div class="page-heading">
        <div>
            <p class="tagline">{{ __('DRIVER CONFIRMATION') }}</p>
            <h1>{{ __('Booking') }} #{{ $booking->id }}</h1>
        </div>
        <span class="status-badge status-{{ $booking->status }}">{{ ucfirst(__($booking->status)) }}</span>
    </div>

    <p class="form-intro">
        {{ $booking->status === 'pending' ? __('Waiting for the driver to accept or reject your request.') : __('Booking status: ').ucfirst(__($booking->status)) }}
    </p>

    @php
        $isActiveBooking = in_array($booking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true);
        $latestCancellation = $booking->latestCancellationRequest;
    @endphp

    @if ($isActiveBooking)
        <section class="management-section" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #16a34a; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                <div style="max-width: 560px;">
                    <h2 style="margin: 0 0 6px 0; color: #14532d; font-size: 18px;">✅ {{ __('Patient Trip Confirmation') }}</h2>
                    <p style="margin: 0; font-size: 14px; color: #166534; line-height: 1.5;">
                        {{ __('Once the ambulance has safely dropped you off, press Complete Trip below to confirm completion and make the driver available again.') }}
                    </p>
                    @if ($latestCancellation && $latestCancellation->status === 'pending')
                        <p style="margin: 10px 0 0 0; padding: 8px 12px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; color: #92400e; font-size: 13px;">
                            ⚠️ {{ __('The driver submitted a trip cancellation request to the admin. If the trip actually finished, you can confirm completion below.') }}
                        </p>
                    @endif
                </div>
                <form method="POST" action="{{ route('bookings.complete', $booking) }}" onsubmit="return confirm('{{ __('Confirm that this ambulance trip is completed? This will mark the booking completed and release the driver.') }}');">
                    @csrf
                    <button type="submit" class="btn complete-trip-btn" style="background: linear-gradient(135deg, #15803d 0%, #16a34a 100%); color: #ffffff; font-weight: 800; padding: 13px 22px; border-radius: 10px; border: none; cursor: pointer; font-size: 15px; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.35);">
                        🏁 {{ __('Confirm Trip Completed') }}
                    </button>
                </form>
            </div>
        </section>
    @endif

    <dl class="details-grid">
        <dt>{{ __('Driver') }}</dt><dd>{{ $booking->ambulance->driver->name }}</dd>
        <dt>{{ __('Ambulance') }}</dt><dd>{{ $booking->ambulance->vehicle_number }} · {{ $booking->ambulance->type }}</dd>
        @if ($booking->status === 'accepted')
            <dt>{{ __('Driver contact') }}</dt><dd><a href="tel:{{ $booking->ambulance->driver->phone }}">{{ $booking->ambulance->driver->phone }}</a></dd>
        @elseif ($booking->status === 'pending')
            <dt>{{ __('Driver contact') }}</dt><dd>{{ __('Shared after the driver accepts your request') }}</dd>
        @endif
        <dt>{{ __('Emergency PIN') }}</dt><dd><strong style="color: #b91c1c; font-size: 16px; letter-spacing: 2px;">{{ $tripPin }}</strong> <small style="color: #64748b;">({{ __('Share with driver at pickup') }})</small></dd>
        <dt>{{ __('Live ETA') }}</dt><dd id="desktop-live-eta" style="color: #15803d; font-weight: 700;">{{ __('Calculating Live ETA...') }}</dd>
        <dt>{{ __('Your contact number') }}</dt><dd><a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a></dd>
        <dt>{{ __('Pickup') }}</dt><dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>
        <dt>{{ __('Destination') }}</dt><dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>
        <dt>{{ __('Emergency') }}</dt><dd>{{ $booking->emergency_type ? __($booking->emergency_type) : __('Not specified') }}</dd>
        <dt>{{ __('Notes') }}</dt><dd>{{ $booking->notes ?: __('None') }}</dd>
        <dt>{{ __('Requested') }}</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
    </dl>

    {{-- Share Live Trip with Family / WhatsApp Section --}}
    <section class="management-section" style="background: linear-gradient(to right, #f0fdf4, #f8fafc); border: 1px solid #bbf7d0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div style="max-width: 520px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span style="font-size: 22px;">📲</span>
                    <h2 style="font-size: 18px; font-weight: 700; color: #166534; margin: 0;">{{ __('Share Live Trip with Family') }}</h2>
                </div>
                <p style="font-size: 13.5px; color: #374151; margin: 0 0 12px 0; line-height: 1.4;">
                    {{ __('Share real-time GPS tracking and live ETA with your family or caregivers via WhatsApp or direct link. No login required.') }}
                </p>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="text" id="shareTrackingLinkInput" readonly value="{{ route('public.track', $booking->share_token) }}" style="padding: 8px 12px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; color: #1e293b; width: 280px; max-width: 100%;">
                    <button type="button" id="copyShareLinkBtn" onclick="copyTripTrackingLink()" style="background: #0284c7; color: #ffffff; border: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <span id="copyShareLinkIcon">📋</span>
                        <span id="copyShareLinkText">{{ __('Copy Tracking Link') }}</span>
                    </button>
                </div>
            </div>
            <div>
                <a href="https://wa.me/?text={{ urlencode('Track my emergency ambulance trip live: ' . route('public.track', $booking->share_token)) }}" target="_blank" rel="noopener noreferrer" style="background: #25d366; color: #ffffff; text-decoration: none; padding: 11px 20px; border-radius: 10px; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 6px rgba(37, 211, 102, 0.4);">
                    <span style="font-size: 18px;">💬</span>
                    <span>{{ __('Share via WhatsApp') }}</span>
                </a>
            </div>
        </div>
    </section>

    <section class="management-section">
        <h2>{{ __('Live trip & ambulance location') }}</h2>
        <div id="booking-map" class="location-map" role="region" aria-label="{{ __('Live trip & ambulance location') }}"></div>
        <p id="ambulance-live-status" class="form-intro" role="status">{{ __('Loading live location...') }}</p>
    </section>

    @if (in_array($booking->status, ['pending', 'accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true))
        <form class="booking-cancel-form" method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="{{ __('Cancel this booking?') }}">
            @csrf
            <button class="danger-button" type="submit">{{ __('Cancel booking') }}</button>
        </form>
    @endif
</main>

{{-- Modern Mobile Sliding Bottom Sheet (Drawer) --}}
<div class="bottom-sheet-container">
    <div class="bottom-sheet-drawer" id="mobileBookingDrawer" role="region" aria-label="{{ __('Trip Details & Driver') }}">
        {{-- Floating collapsed pill header --}}
        <div class="bottom-sheet-pill-header" id="mobileBookingDrawerHandle" aria-expanded="false" role="button" tabindex="0">
            <div class="bottom-sheet-handle-bar"></div>
            <div class="bottom-sheet-pill-summary">
                <div class="bottom-sheet-pill-info">
                    <span class="bottom-sheet-pill-icon">🚑</span>
                    <div>
                        <p class="bottom-sheet-pill-title">{{ $booking->ambulance->driver->name }}</p>
                        <p class="bottom-sheet-pill-meta">{{ $booking->ambulance->vehicle_number }} · <span id="mobilePillEta" style="color: #15803d; font-weight: 700;">{{ __('Calculating Live ETA...') }}</span></p>
                    </div>
                </div>
                <div class="bottom-sheet-pill-action">
                    <span id="drawerToggleIcon">▲</span>
                    <span id="drawerToggleText">{{ __('Details') }}</span>
                </div>
            </div>
        </div>

        {{-- Expanded Drawer Content --}}
        <div class="bottom-sheet-body">
            {{-- Live ETA Card --}}
            <div class="drawer-eta-card">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #166534; display: block;">{{ __('Live ETA') }}</span>
                    <div class="drawer-eta-val" id="mobileDrawerEta">
                        <span>⏱️</span>
                        <span id="mobileDrawerEtaText">{{ __('Calculating...') }}</span>
                    </div>
                </div>
                <div class="drawer-eta-sub" id="mobileDrawerDistance">
                    {{ __('Tracking live coordinates') }}
                </div>
            </div>

            {{-- Emergency PIN Card --}}
            <div class="drawer-pin-card">
                <div class="drawer-pin-header">
                    <span>🔐</span>
                    <span>{{ __('Trip Emergency PIN') }}</span>
                </div>
                <div class="drawer-pin-code">{{ $tripPin }}</div>
                <p class="drawer-pin-desc">{{ __('Share this 4-digit PIN with your driver to verify pickup.') }}</p>
            </div>

            {{-- Driver Profile Card --}}
            <div class="drawer-driver-card">
                <div class="drawer-avatar">
                    <span>👨‍✈️</span>
                </div>
                <div class="drawer-driver-info">
                    <h3 class="drawer-driver-name">{{ $booking->ambulance->driver->name }}</h3>
                    <span class="drawer-driver-badge">✓ {{ __('Verified Driver') }}</span>
                </div>
            </div>

            {{-- Vehicle Details Card --}}
            <div class="drawer-vehicle-card">
                <div>
                    <p class="drawer-vehicle-plate">{{ $booking->ambulance->vehicle_number }}</p>
                    <small style="color: #64748b;">{{ $booking->ambulance->hospital?->name ?? __('Emergency Standby') }}</small>
                </div>
                <span class="drawer-vehicle-type">{{ $booking->ambulance->type }}</span>
            </div>

            {{-- Primary Action Call Button --}}
            @if ($isActiveBooking)
                <form method="POST" action="{{ route('bookings.complete', $booking) }}" onsubmit="return confirm('{{ __('Confirm that this ambulance trip is completed?') }}');" style="margin-bottom: 10px;">
                    @csrf
                    <button type="submit" class="btn" style="width: 100%; background: #16a34a; color: #ffffff; font-weight: 800; padding: 12px 16px; border-radius: 12px; border: none; cursor: pointer;">
                        🏁 {{ __('Confirm Trip Completed') }}
                    </button>
                </form>
            @endif

            @if ($booking->status === 'accepted')
                <a href="tel:{{ $booking->ambulance->driver->phone }}" class="drawer-call-btn">
                    <span>📞</span>
                    <span>{{ __('Call Driver') }} ({{ $booking->ambulance->driver->phone }})</span>
                </a>
            @else
                <button type="button" class="drawer-call-btn is-disabled" disabled title="{{ __('Shared after the driver accepts your request') }}">
                    <span>📞</span>
                    <span>{{ __('Call Driver (Shared upon acceptance)') }}</span>
                </button>
            @endif

            {{-- WhatsApp Share Shortcut --}}
            <a href="https://wa.me/?text={{ urlencode('Track my emergency ambulance trip live: ' . route('public.track', $booking->share_token)) }}" target="_blank" rel="noopener noreferrer" style="background: #25d366; color: #ffffff; text-decoration: none; padding: 11px 16px; border-radius: 12px; font-size: 13.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                <span>💬</span>
                <span>{{ __('Share via WhatsApp') }}</span>
            </a>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        const pickupLat = @json($booking->pickup_latitude !== null ? (float) $booking->pickup_latitude : null);
        const pickupLng = @json($booking->pickup_longitude !== null ? (float) $booking->pickup_longitude : null);
        const dropoffLat = @json($booking->dropoff_latitude !== null ? (float) $booking->dropoff_latitude : null);
        const dropoffLng = @json($booking->dropoff_longitude !== null ? (float) $booking->dropoff_longitude : null);
        const statusEl = document.getElementById('ambulance-live-status');

        const defaultCenter = pickupLat && pickupLng ? [pickupLat, pickupLng] : [23.8103, 90.4125];
        const map = L.map('booking-map').setView(defaultCenter, pickupLat && pickupLng ? 13 : 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(map);

        const bounds = [];

        if (pickupLat && pickupLng) {
            const pickupPoint = [pickupLat, pickupLng];
            bounds.push(pickupPoint);
            L.marker(pickupPoint)
                .addTo(map)
                .bindPopup('<b>{{ __("Pickup") }}</b><br>{{ addslashes($booking->pickup_address) }}')
                .openPopup();
        }

        if (dropoffLat && dropoffLng) {
            const dropoffPoint = [dropoffLat, dropoffLng];
            bounds.push(dropoffPoint);
            L.marker(dropoffPoint)
                .addTo(map)
                .bindPopup('<b>{{ __("Destination") }}</b><br>{{ addslashes($booking->dropoff_address) }}');
        }

        if (bounds.length > 1) {
            L.polyline(bounds, { color: '#0284c7', weight: 4, dashArray: '6, 8' }).addTo(map);
            map.fitBounds(bounds, { padding: [40, 40] });
        }

        let ambulanceMarker = null;

        function getHaversineKm(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        async function refreshBookingLocation() {
            try {
                const response = await fetch(@json(route('bookings.location', $booking)), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                if (!response.ok) return;
                const data = await response.json();

                if (!data.active) {
                    statusEl.textContent = 'Trip tracking ended (Booking status: ' + data.status + ').';
                    if (intervalId) clearInterval(intervalId);
                    return;
                }

                if (data.ambulance && data.ambulance.latitude && data.ambulance.longitude) {
                    const ambPoint = [data.ambulance.latitude, data.ambulance.longitude];
                    const label = '<b>Ambulance ' + (data.ambulance.vehicle_number || '') + '</b><br>' +
                                  (data.ambulance.driver_name ? 'Driver: ' + data.ambulance.driver_name + '<br>' : '') +
                                  'Live Location';

                    if (!ambulanceMarker) {
                        ambulanceMarker = L.marker(ambPoint).addTo(map).bindPopup(label);
                    } else {
                        ambulanceMarker.setLatLng(ambPoint);
                    }

                    // Calculate ETA if pickup is known
                    if (pickupLat && pickupLng) {
                        const distKm = getHaversineKm(data.ambulance.latitude, data.ambulance.longitude, pickupLat, pickupLng);
                        const estMins = Math.max(1, Math.round((distKm / 30) * 60));
                        const etaStr = estMins + ' min' + (estMins > 1 ? 's' : '') + ' (' + distKm.toFixed(1) + ' km)';

                        const pillEta = document.getElementById('mobilePillEta');
                        if (pillEta) pillEta.textContent = etaStr;

                        const drawerEta = document.getElementById('mobileDrawerEtaText');
                        if (drawerEta) drawerEta.textContent = estMins + ' mins';

                        const drawerDist = document.getElementById('mobileDrawerDistance');
                        if (drawerDist) drawerDist.textContent = distKm.toFixed(1) + ' km away';

                        const desktopEta = document.getElementById('desktop-live-eta');
                        if (desktopEta) desktopEta.textContent = etaStr;
                    }

                    const updateTime = data.ambulance.updated_at ? new Date(data.ambulance.updated_at).toLocaleTimeString() : '';
                    statusEl.textContent = 'Live location active. Last updated: ' + (updateTime || 'just now') + '. Refreshing every 10 seconds.';
                } else {
                    statusEl.textContent = 'Waiting for driver GPS location signal...';
                }
            } catch (err) {
                statusEl.textContent = 'Could not refresh live location. Retrying shortly...';
            }
        }

        refreshBookingLocation();
        const intervalId = setInterval(refreshBookingLocation, 10000);
        window.addEventListener('pagehide', () => clearInterval(intervalId), { once: true });
    })();

    // Mobile Bottom Sheet Sliding & Touch Logic
    (function initMobileDrawer() {
        const drawer = document.getElementById('mobileBookingDrawer');
        const handle = document.getElementById('mobileBookingDrawerHandle');
        const toggleIcon = document.getElementById('drawerToggleIcon');
        const toggleText = document.getElementById('drawerToggleText');
        if (!drawer || !handle) return;

        let startY = 0;
        let currentY = 0;
        let isTouch = false;

        handle.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            isTouch = true;
        }, { passive: true });

        handle.addEventListener('touchmove', (e) => {
            if (!isTouch) return;
            currentY = e.touches[0].clientY;
        }, { passive: true });

        handle.addEventListener('touchend', () => {
            if (!isTouch) return;
            isTouch = false;
            const diffY = currentY - startY;
            if (currentY !== 0) {
                if (diffY < -30) {
                    expandDrawer();
                } else if (diffY > 30) {
                    collapseDrawer();
                }
            }
            startY = 0;
            currentY = 0;
        });

        handle.addEventListener('click', (e) => {
            if (e.target.closest('a, button')) return;
            if (drawer.classList.contains('is-expanded')) {
                collapseDrawer();
            } else {
                expandDrawer();
            }
        });

        function expandDrawer() {
            drawer.classList.add('is-expanded');
            handle.setAttribute('aria-expanded', 'true');
            if (toggleIcon) toggleIcon.textContent = '▼';
            if (toggleText) toggleText.textContent = @json(__('Collapse'));
        }

        function collapseDrawer() {
            drawer.classList.remove('is-expanded');
            handle.setAttribute('aria-expanded', 'false');
            if (toggleIcon) toggleIcon.textContent = '▲';
            if (toggleText) toggleText.textContent = @json(__('Details'));
        }
    })();

    function copyTripTrackingLink() {
        const input = document.getElementById('shareTrackingLinkInput');
        const textEl = document.getElementById('copyShareLinkText');
        const iconEl = document.getElementById('copyShareLinkIcon');
        const originalText = textEl.textContent;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(() => {
                textEl.textContent = @json(__('Copied to Clipboard!'));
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
                textEl.textContent = @json(__('Copied!'));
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
