@extends('layouts.app')

@section('title')
Driver dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <p class="tagline" style="margin: 0;">VERIFIED AMBULANCE DRIVER</p>
            <div id="audio-control-wrap" style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="toggleAudioBtn" class="secondary-button" style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; border-radius: 20px; padding: 6px 14px; background: #f0fdf4; border-color: #86efac; color: #166534; cursor: pointer;">
                    <span id="audioStatusIcon">🔊</span>
                    <span id="audioStatusText">Siren Alert: Active (Click to Test)</span>
                </button>
            </div>
        </div>
        <h1>Driver dashboard</h1>
        @if (auth()->user()->must_change_password)
            <div class="status-banner" style="display: flex; align-items: center; justify-content: space-between; gap: 14px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px;">
                <div>
                    <strong>Action required: Please change your initial password.</strong>
                    <div style="font-size: 13px; margin-top: 4px;">Your account was created with a temporary password by an administrator. Please update your password to secure your account.</div>
                </div>
                <a class="btn" style="background: #d97706; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-size: 13px; white-space: nowrap;" href="{{ route('profile.edit') }}#password-section">Change password</a>
            </div>
        @endif
        @if ($verificationUpdatePending)
            <p class="status-message">Your verification update is under admin review. Your ambulance and booking controls are temporarily blocked and will be restored automatically after review.</p>
        @elseif (auth()->user()->driverProfileChangeRequests()->where('status', 'pending')->where('is_first_time', true)->exists())
            <p class="status-message" style="background: #eff6ff; color: #1e40af; border-color: #bfdbfe;">
                Your initial verification documents have been submitted and are waiting for administrator review. Your ambulance remains active and available for bookings.
            </p>
        @endif
        @if (isset($incomingEmergencyRequest) && $incomingEmergencyRequest)
            <div class="incoming-sos-card" style="background: linear-gradient(135deg, #fef2f2 0%, #fff1f2 100%); border: 2px solid #ef4444; border-radius: 12px; padding: 18px; margin-bottom: 22px; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 26px; animation: sosWiggle 1s infinite;">🚨</span>
                        <div>
                            <h2 style="color: #991b1b; margin: 0; font-size: 18px; font-weight: 800;">INCOMING 1-TAP EMERGENCY SOS</h2>
                            <p style="color: #b91c1c; margin: 2px 0 0 0; font-size: 13px;">You are the closest available ambulance candidate!</p>
                        </div>
                    </div>
                    <span style="background: #dc2626; color: #fff; font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 20px;">25s WINDOW ACTIVE</span>
                </div>

                <div style="background: #ffffff; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; border: 1px solid #fecaca;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block;">Caller / Patient:</span>
                            <strong style="font-size: 14px; color: #0f172a;">{{ $incomingEmergencyRequest->caller_name }}</strong>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block;">Patient Contact Phone:</span>
                            <a href="tel:{{ $incomingEmergencyRequest->phone }}" style="font-size: 15px; font-weight: 800; color: #16a34a; text-decoration: underline;">
                                📞 {{ $incomingEmergencyRequest->phone }}
                            </a>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block;">Emergency Nature:</span>
                            <span style="color: #dc2626; font-weight: 700;">{{ $incomingEmergencyRequest->emergency_type }}</span>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block;">Pickup Location:</span>
                            <span style="color: #334155; font-size: 13px;">{{ $incomingEmergencyRequest->pickup_address }}</span>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                    <form method="POST" action="{{ route('driver.emergency-requests.respond', $incomingEmergencyRequest) }}" style="display: inline;">
                        @csrf
                        <input type="hidden" name="decision" value="accepted">
                        <button type="submit" class="btn" style="background: #16a34a; font-weight: 800; padding: 10px 20px;">
                            ✓ Accept Emergency SOS & Call Patient
                        </button>
                    </form>
                    <form method="POST" action="{{ route('driver.emergency-requests.respond', $incomingEmergencyRequest) }}" style="display: inline;">
                        @csrf
                        <input type="hidden" name="decision" value="declined">
                        <button type="submit" class="danger-button" style="padding: 10px 18px;">
                            ✕ Decline (Pass to Next Driver)
                        </button>
                    </form>
                    <a href="tel:{{ $incomingEmergencyRequest->phone }}" class="secondary-button" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                        📞 Call {{ $incomingEmergencyRequest->phone }}
                    </a>
                </div>
            </div>
        @endif

        @if (isset($activeEmergencyAssignments) && $activeEmergencyAssignments->isNotEmpty())
            <div class="active-sos-section" style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
                <h2 style="color: #166534; margin: 0 0 10px 0; font-size: 17px; display: flex; align-items: center; gap: 8px;">
                    <span>🚑</span> Active Emergency SOS Trips ({{ $activeEmergencyAssignments->count() }})
                </h2>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($activeEmergencyAssignments as $assignment)
                        @php
                            $req = $assignment->emergencyRequest;
                            $isTransporting = $req->status === 'transporting';
                            $navLat = ($isTransporting && $req->destinationHospital && $req->destinationHospital->latitude)
                                ? $req->destinationHospital->latitude
                                : $req->latitude;
                            $navLng = ($isTransporting && $req->destinationHospital && $req->destinationHospital->longitude)
                                ? $req->destinationHospital->longitude
                                : $req->longitude;
                            $navLabel = $isTransporting ? ($req->destinationHospital?->name ?? 'Hospital') : 'Patient Pickup';
                        @endphp
                        <div style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                            <div>
                                <h3 style="margin: 0; font-size: 15px; color: #0f172a;">
                                    Emergency Trip #{{ $assignment->emergency_request_id }} · {{ $req->caller_name }}
                                </h3>
                                <p style="margin: 3px 0 0 0; font-size: 13px; color: #475569;">
                                    📍 Pickup: <strong>{{ $req->pickup_address }}</strong>
                                </p>
                                @if ($req->destinationHospital)
                                    <p style="margin: 2px 0 0 0; font-size: 12px; color: #0369a1;">
                                        🏥 Destination: <strong>{{ $req->destinationHospital->name }}</strong>
                                    </p>
                                @endif
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <a href="tel:{{ $req->phone }}" class="btn" style="background: #16a34a; font-weight: 700; font-size: 13px; text-decoration: none; padding: 7px 12px;">
                                    📞 Call Patient: {{ $req->phone }}
                                </a>
                                @if ($navLat && $navLng)
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ (float) $navLat }},{{ (float) $navLng }}&travelmode=driving"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn google-maps-voice-nav-btn"
                                       style="background: #2563eb; color: #fff; font-weight: 700; font-size: 13px; text-decoration: none; padding: 7px 12px; display: inline-flex; align-items: center; gap: 5px;">
                                        <span>🗺️</span>
                                        <span>Start Google Maps Turn-by-Turn Voice Navigation ({{ $navLabel }}) ↗</span>
                                    </a>
                                @endif
                                <a href="{{ route('emergency-requests.show', $req) }}" class="secondary-button" style="font-size: 13px; text-decoration: none; padding: 7px 12px;">
                                    Trip Details &rarr;
                                </a>
                            </div>
                            @php
                                $emergencyCancellation = $req->latestCancellationRequest;
                            @endphp
                            <div style="width: 100%; padding-top: 8px; border-top: 1px dashed #bbf7d0; font-size: 13px;">
                                @if ($emergencyCancellation && $emergencyCancellation->status === 'pending')
                                    <span style="color: #92400e; font-weight: 700;">⏳ Cancellation request pending Admin review ({{ $emergencyCancellation->reason }})</span>
                                @else
                                    <details>
                                        <summary style="cursor: pointer; color: #b91c1c; font-weight: 700;">⚠️ Request Cancellation from Admin (Patient not confirming / Trip issue)</summary>
                                        <form method="POST" action="{{ route('driver.emergency-requests.cancellation-request', $req) }}" class="management-form" style="margin-top: 8px;">
                                            @csrf
                                            <textarea name="reason" rows="2" required minlength="5" maxlength="2000" placeholder="Write the issue/reason for admin..." style="width: 100%;"></textarea>
                                            <button type="submit" class="danger-button" style="margin-top: 6px; padding: 7px 14px; font-size: 13px;">📩 Send Cancellation Request to Admin</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (isset($acceptedBookings) && $acceptedBookings->isNotEmpty())
            <div class="accepted-bookings-section" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
                <h2 style="color: #1e40af; margin: 0 0 10px 0; font-size: 17px; display: flex; align-items: center; gap: 8px;">
                    <span>🚕</span> Active Accepted Bookings ({{ $acceptedBookings->count() }})
                </h2>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($acceptedBookings as $booking)
                        @php
                            $isTransporting = $booking->status === 'transporting';
                            $navLat = ($isTransporting && $booking->dropoff_latitude) ? $booking->dropoff_latitude : $booking->pickup_latitude;
                            $navLng = ($isTransporting && $booking->dropoff_longitude) ? $booking->dropoff_longitude : $booking->pickup_longitude;
                            $navLabel = $isTransporting ? ($booking->dropoff_address ?: 'Hospital/Dropoff') : 'Patient Pickup';
                        @endphp
                        <div style="background: #ffffff; border: 1px solid #dbeafe; border-radius: 8px; padding: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                            <div>
                                <h3 style="margin: 0; font-size: 15px; color: #0f172a; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span>Booking #{{ $booking->id }} · {{ $booking->patient->name }}</span>
                                    <span style="background: #10b981; color: #ffffff; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 12px;">{{ __('Active Trip HUD') }}</span>
                                </h3>
                                <p style="margin: 3px 0 0 0; font-size: 13px; color: #475569;">
                                    📍 Pickup: <strong>{{ $booking->pickup_address }}</strong>
                                </p>
                                @if ($booking->dropoff_address)
                                    <p style="margin: 2px 0 0 0; font-size: 12px; color: #0369a1;">
                                        🏥 Destination: <strong>{{ $booking->dropoff_address }}</strong>
                                    </p>
                                @endif
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                @if ($booking->contact_phone)
                                    <a href="tel:{{ $booking->contact_phone }}" class="btn" style="background: #16a34a; font-weight: 700; font-size: 13px; text-decoration: none; padding: 7px 12px;">
                                        📞 {{ __('Call Patient') }}: {{ $booking->contact_phone }}
                                    </a>
                                @endif
                                @if ($navLat && $navLng)
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ (float) $navLat }},{{ (float) $navLng }}&travelmode=driving"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn google-maps-voice-nav-btn"
                                       style="background: #2563eb; color: #fff; font-weight: 700; font-size: 13px; text-decoration: none; padding: 7px 12px; display: inline-flex; align-items: center; gap: 5px;">
                                        <span>🗺️</span>
                                        <span>Start Google Maps Turn-by-Turn Voice Navigation ({{ $navLabel }}) ↗</span>
                                    </a>
                                @endif
                                <span style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 12px; padding: 7px 12px; border-radius: 6px;">
                                    ⏳ {{ __('Waiting for Patient Confirmation') }}
                                </span>
                                <a href="{{ route('driver.bookings.show', $booking) }}" class="secondary-button" style="font-size: 13px; text-decoration: none; padding: 7px 12px;">
                                    Manage Trip &rarr;
                                </a>
                            </div>
                            @php
                                $bookingCancellation = $booking->latestCancellationRequest;
                            @endphp
                            <div style="width: 100%; padding-top: 8px; border-top: 1px dashed #bfdbfe; font-size: 13px;">
                                @if ($bookingCancellation && $bookingCancellation->status === 'pending')
                                    <span style="color: #92400e; font-weight: 700;">📩 {{ __('Cancellation request sent to Admin (Pending Review)') }} — {{ $bookingCancellation->reason }}</span>
                                @else
                                    @if ($bookingCancellation && $bookingCancellation->status === 'rejected')
                                        <p style="margin: 0 0 6px 0; color: #991b1b; font-size: 12.5px;">
                                            <strong>Previous cancellation request rejected.</strong> {{ $bookingCancellation->admin_notes ? 'Note: '.$bookingCancellation->admin_notes : '' }}
                                        </p>
                                    @endif
                                    <details>
                                        <summary style="cursor: pointer; color: #b91c1c; font-weight: 700;">⚠️ {{ __('Request Cancellation from Admin') }}</summary>
                                        <form method="POST" action="{{ route('driver.bookings.cancellation-request', $booking) }}" class="management-form" style="margin-top: 8px;">
                                            @csrf
                                            <textarea name="reason" rows="2" required minlength="5" maxlength="2000" placeholder="{{ __('Write the issue/reason for admin...') }}" style="width: 100%;"></textarea>
                                            <button type="submit" class="danger-button" style="margin-top: 6px; padding: 7px 14px; font-size: 13px;">📩 {{ __('Send Cancellation Request to Admin') }}</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        <dl class="details-grid">
            <dt>Ambulance</dt><dd>{{ $ambulance->vehicle_number }} · {{ $ambulance->type }}</dd>
            <dt>Availability</dt><dd><span class="status-badge availability-indicator availability-indicator--{{ $ambulance->status === 'available' ? 'available' : 'unavailable' }}">{{ ucfirst($ambulance->status) }}</span></dd>
            <dt>Live location</dt><dd>{{ $ambulance->location_updated_at ? 'Sharing while available' : 'Not sharing' }}</dd>
        </dl>
        @unless ($verificationUpdatePending)
        <h2>Update availability and location</h2>
        <p class="form-intro availability-help">Keep your browser or mobile open to share live updates.</p>
        <form class="management-form" id="availability-form" method="POST" action="{{ route('driver.availability.update') }}">
            @csrf
            <label for="status">Availability</label>
            <select id="status" name="status" required>
                <option value="available" @selected($ambulance->status === 'available')>Available — visible in patient search</option>
                <option value="unavailable" @selected($ambulance->status !== 'available')>Unavailable — hidden from patient search</option>
            </select>
            <input id="latitude" name="latitude" type="hidden">
            <input id="longitude" name="longitude" type="hidden">
            <p id="location-sharing-status" class="status-message" role="status" aria-live="polite"></p>
            <button class="btn" id="availability-submit" type="submit">Save availability</button>
        </form>
        @endunless
        <h2>Pending booking requests ({{ $pendingBookings->count() }})</h2>
        <ul class="related-list">
            @forelse ($pendingBookings as $booking)
                <li><a href="{{ route('driver.bookings.show', $booking) }}">Booking #{{ $booking->id }}</a> — {{ $booking->patient->name }} · {{ $booking->pickup_address }}</li>
            @empty
                <li>No pending booking requests.</li>
            @endforelse
        </ul>
    </main>

    <!-- Phase 2: High-Urgency Emergency Request Modal & 20s Siren Countdown -->
    <div id="driverEmergencyModalBackdrop" class="driver-modal-backdrop" style="display: none;" aria-hidden="true">
        <div class="driver-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="driverModalTitle">
            <div class="driver-modal-header">
                <div class="siren-light-anim">🚨</div>
                <div>
                    <h2 id="driverModalTitle" style="margin: 0; font-size: 19px; font-weight: 800; color: #ffffff;">NEW EMERGENCY REQUEST</h2>
                    <p style="margin: 2px 0 0 0; font-size: 13px; color: #fecaca;">Respond within 20 seconds before auto-cascade</p>
                </div>
            </div>

            <div class="driver-modal-body">
                <!-- Circular/Linear 20s Countdown Widget -->
                <div class="countdown-widget-container">
                    <div class="countdown-circle-wrap">
                        <div class="countdown-big-number" id="demCountdownNumber">20</div>
                        <span class="countdown-unit">SECONDS</span>
                    </div>
                    <div class="countdown-progress-track">
                        <div class="countdown-progress-fill" id="demProgressBar" style="width: 100%;"></div>
                    </div>
                </div>

                <!-- Emergency Details Card -->
                <div class="emergency-summary-box">
                    <div class="summary-line">
                        <span class="summary-label">Emergency Type:</span>
                        <strong id="demEmergencyType" class="summary-val-highlight">Cardiac / Trauma</strong>
                    </div>
                    <div class="summary-line">
                        <span class="summary-label">Patient / Caller:</span>
                        <span id="demCallerName" style="color: #0f172a; font-weight: 700;">Loading...</span>
                    </div>
                    <div class="summary-line">
                        <span class="summary-label">Contact Phone:</span>
                        <a id="demPhoneLink" href="#" style="color: #16a34a; font-weight: 800; font-size: 15px; text-decoration: underline;">
                            📞 <span id="demPhoneNumber">017XXXXXXXX</span>
                        </a>
                    </div>
                    <div class="summary-line">
                        <span class="summary-label">Pickup Address:</span>
                        <span id="demPickupAddress" style="color: #334155; font-size: 13.5px;">Detecting pickup location...</span>
                    </div>
                    <div class="summary-line">
                        <span class="summary-label">Distance from you:</span>
                        <strong id="demDistance" style="color: #0284c7; font-size: 14px;">Calculating...</strong>
                    </div>
                </div>

                <!-- Action Buttons: Accept / Decline -->
                <div class="modal-buttons-row">
                    <button type="button" id="demAcceptBtn" class="btn-modal-accept">
                        <span>✓ Accept Booking</span>
                    </button>
                    <button type="button" id="demDeclineBtn" class="btn-modal-decline">
                        <span>✕ Decline (Auto-Cascade)</span>
                    </button>
                </div>

                <p id="demStatusNotice" style="margin: 12px 0 0 0; text-align: center; font-size: 12px; color: #64748b;">
                    🔊 Ambulance siren playing. Timer auto-declines upon expiration.
                </p>
            </div>
        </div>
    </div>

    <style>
        .driver-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(8px);
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            animation: dmFadeIn 0.2s ease-out;
        }
        @keyframes dmFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .driver-modal-dialog {
            background: #ffffff;
            border-radius: 16px;
            max-width: 480px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 25px 60px -10px rgba(220, 38, 38, 0.4);
            border: 2px solid #ef4444;
        }
        .driver-modal-header {
            background: linear-gradient(135deg, #b91c1c 0%, #dc2626 60%, #991b1b 100%);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .siren-light-anim {
            font-size: 32px;
            animation: sirenFlash 0.8s infinite alternate;
        }
        @keyframes sirenFlash {
            from { transform: scale(1); filter: drop-shadow(0 0 4px #ffedd5); }
            to { transform: scale(1.2); filter: drop-shadow(0 0 16px #f87171); }
        }
        .driver-modal-body {
            padding: 22px 20px;
        }
        .countdown-widget-container {
            text-align: center;
            margin-bottom: 18px;
        }
        .countdown-circle-wrap {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: #fef2f2;
            border: 3px solid #ef4444;
            box-shadow: 0 0 16px rgba(239, 68, 68, 0.3);
            margin-bottom: 10px;
        }
        .countdown-big-number {
            font-size: 34px;
            font-weight: 800;
            color: #dc2626;
            line-height: 1;
        }
        .countdown-unit {
            font-size: 9px;
            font-weight: 800;
            color: #991b1b;
            letter-spacing: 0.5px;
        }
        .countdown-progress-track {
            height: 6px;
            background: #f1f5f9;
            border-radius: 3px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .countdown-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #f59e0b, #ef4444);
            transition: width 1s linear;
        }
        .emergency-summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            font-size: 13.5px;
        }
        .summary-label {
            color: #64748b;
            font-weight: 600;
            flex-shrink: 0;
            font-size: 12.5px;
        }
        .summary-val-highlight {
            color: #b91c1c;
            font-weight: 800;
            background: #fee2e2;
            padding: 2px 8px;
            border-radius: 4px;
        }
        .modal-buttons-row {
            display: flex;
            gap: 12px;
        }
        .btn-modal-accept {
            flex: 2;
            background: linear-gradient(135deg, #15803d 0%, #16a34a 100%);
            color: #ffffff;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.4);
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .btn-modal-accept:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(22, 163, 74, 0.55);
        }
        .btn-modal-decline {
            flex: 1;
            background: #f8fafc;
            color: #dc2626;
            border: 2px solid #fca5a5;
            padding: 14px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-modal-decline:hover {
            background: #fee2e2;
            border-color: #ef4444;
        }
    </style>

    <script>
    (function () {
        // --- Web Audio API Ambulance Siren Synthesizer ---
        class WebAudioSiren {
            constructor() {
                this.audioCtx = null;
                this.oscillator = null;
                this.gainNode = null;
                this.isPlaying = false;
                this.sirenInterval = null;
            }

            init() {
                if (!this.audioCtx) {
                    const AudioContext = window.AudioContext || window.webkitAudioContext;
                    if (AudioContext) {
                        this.audioCtx = new AudioContext();
                    }
                }
                if (this.audioCtx && this.audioCtx.state === 'suspended') {
                    this.audioCtx.resume();
                }
            }

            start() {
                if (this.isPlaying) return;
                this.init();
                if (!this.audioCtx) return;

                this.isPlaying = true;
                try {
                    this.oscillator = this.audioCtx.createOscillator();
                    this.gainNode = this.audioCtx.createGain();

                    // Classic emergency siren sawtooth sound
                    this.oscillator.type = 'sawtooth';
                    this.gainNode.gain.setValueAtTime(0.12, this.audioCtx.currentTime);

                    const now = this.audioCtx.currentTime;
                    this.oscillator.frequency.setValueAtTime(650, now);

                    this.oscillator.connect(this.gainNode);
                    this.gainNode.connect(this.audioCtx.destination);
                    this.oscillator.start();

                    let isHighPitch = false;
                    this.sirenInterval = setInterval(() => {
                        if (!this.isPlaying || !this.audioCtx) return;
                        const t = this.audioCtx.currentTime;
                        const nextFreq = isHighPitch ? 650 : 960;
                        this.oscillator.frequency.exponentialRampToValueAtTime(nextFreq, t + 0.55);
                        isHighPitch = !isHighPitch;
                    }, 600);
                } catch (e) {
                    console.warn('Audio Siren initiation notice:', e);
                }
            }

            stop() {
                this.isPlaying = false;
                if (this.sirenInterval) {
                    clearInterval(this.sirenInterval);
                    this.sirenInterval = null;
                }
                if (this.oscillator) {
                    try {
                        this.oscillator.stop();
                        this.oscillator.disconnect();
                    } catch (e) {}
                    this.oscillator = null;
                }
            }
        }

        const siren = new WebAudioSiren();

        // Audio test toggle on dashboard
        const toggleAudioBtn = document.getElementById('toggleAudioBtn');
        const audioStatusText = document.getElementById('audioStatusText');
        if (toggleAudioBtn) {
            toggleAudioBtn.addEventListener('click', function () {
                siren.init();
                if (!siren.isPlaying) {
                    siren.start();
                    audioStatusText.textContent = '🔊 Testing Siren... Click to Mute';
                    setTimeout(() => {
                        if (siren.isPlaying && !activeIncomingRequest) {
                            siren.stop();
                            audioStatusText.textContent = '🔊 Siren Alert: Active';
                        }
                    }, 3000);
                } else {
                    siren.stop();
                    audioStatusText.textContent = '🔊 Siren Alert: Active';
                }
            });
        }

        // --- Emergency Request Modal & 20s Countdown ---
        const backdrop = document.getElementById('driverEmergencyModalBackdrop');
        const countNumber = document.getElementById('demCountdownNumber');
        const progressBar = document.getElementById('demProgressBar');
        const emergencyType = document.getElementById('demEmergencyType');
        const callerName = document.getElementById('demCallerName');
        const phoneLink = document.getElementById('demPhoneLink');
        const phoneNumber = document.getElementById('demPhoneNumber');
        const pickupAddress = document.getElementById('demPickupAddress');
        const distanceEl = document.getElementById('demDistance');
        const acceptBtn = document.getElementById('demAcceptBtn');
        const declineBtn = document.getElementById('demDeclineBtn');

        let activeIncomingRequest = null;
        let countdownTimer = null;
        let remainingSeconds = 20;

        function openIncomingModal(req) {
            if (activeIncomingRequest && activeIncomingRequest.id === req.id && activeIncomingRequest.type === req.type) {
                return; // already displaying this request
            }

            activeIncomingRequest = req;
            remainingSeconds = req.remaining_seconds ? Math.min(20, req.remaining_seconds) : 20;

            // Fill Details
            emergencyType.textContent = req.emergency_type || 'Emergency Ambulance';
            callerName.textContent = req.caller_name || 'Patient';
            phoneNumber.textContent = req.phone || 'Unavailable';
            phoneLink.href = req.phone ? 'tel:' + req.phone : '#';
            pickupAddress.textContent = req.pickup_address || 'Address provided';
            distanceEl.textContent = req.distance_km ? req.distance_km + ' km away' : 'Nearby (Within radius)';

            // Open Dialog & Sound Siren
            backdrop.style.display = 'flex';
            siren.start();

            // Start 20s countdown
            updateCountdownUI();
            if (countdownTimer) clearInterval(countdownTimer);
            countdownTimer = setInterval(function () {
                remainingSeconds--;
                updateCountdownUI();

                if (remainingSeconds <= 0) {
                    clearInterval(countdownTimer);
                    autoTimeoutDecline();
                }
            }, 1000);
        }

        function updateCountdownUI() {
            countNumber.textContent = Math.max(0, remainingSeconds);
            const percentage = Math.max(0, (remainingSeconds / 20) * 100);
            progressBar.style.width = percentage + '%';
            if (remainingSeconds <= 5) {
                countNumber.style.color = '#b91c1c';
                progressBar.style.background = '#ef4444';
            } else {
                countNumber.style.color = '#dc2626';
            }
        }

        function closeIncomingModal() {
            siren.stop();
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
            backdrop.style.display = 'none';
            activeIncomingRequest = null;
        }

        function submitResponse(decision) {
            if (!activeIncomingRequest) return;
            const req = activeIncomingRequest;
            closeIncomingModal();

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || '{{ csrf_token() }}';

            fetch(req.respond_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    decision: decision,
                    response: decision === 'accepted' ? 'accepted' : 'rejected'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (decision === 'accepted') {
                    if (req.google_maps_url) {
                        window.open(req.google_maps_url, '_blank');
                    }
                    window.location.reload();
                } else {
                    // Declined
                    console.log('Declined, cascade triggered.');
                    window.location.reload();
                }
            })
            .catch(err => {
                console.warn('Response error:', err);
                window.location.reload();
            });
        }

        function autoTimeoutDecline() {
            console.log('20s acceptance window expired. Auto-declining and cascading to next candidate...');
            submitResponse('declined');
        }

        if (acceptBtn) {
            acceptBtn.addEventListener('click', function () {
                submitResponse('accepted');
            });
        }

        if (declineBtn) {
            declineBtn.addEventListener('click', function () {
                submitResponse('declined');
            });
        }

        // --- Real-time Polling for Incoming Requests ---
        function pollForIncoming() {
            fetch('{{ route("driver.incoming-requests") }}', {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.has_incoming) {
                    openIncomingModal(data);
                } else if (!data.has_incoming && activeIncomingRequest) {
                    // Handled elsewhere or cancelled
                    closeIncomingModal();
                }
            })
            .catch(err => console.warn('Poll error:', err));
        }

        // Initial check immediately, then poll every 3 seconds
        pollForIncoming();
        setInterval(pollForIncoming, 3000);
    })();
    </script>

@endsection
