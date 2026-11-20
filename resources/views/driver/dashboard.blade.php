@extends('layouts.app')

@section('title')
Driver dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">VERIFIED AMBULANCE DRIVER</p>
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
                        <div style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                            <div>
                                <h3 style="margin: 0; font-size: 15px; color: #0f172a;">
                                    Emergency Trip #{{ $assignment->emergency_request_id }} · {{ $assignment->emergencyRequest->caller_name }}
                                </h3>
                                <p style="margin: 3px 0 0 0; font-size: 13px; color: #475569;">
                                    📍 Pickup: <strong>{{ $assignment->emergencyRequest->pickup_address }}</strong>
                                </p>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                <a href="tel:{{ $assignment->emergencyRequest->phone }}" class="btn" style="background: #16a34a; font-weight: 700; font-size: 13px; text-decoration: none; padding: 6px 12px;">
                                    📞 Call Patient: {{ $assignment->emergencyRequest->phone }}
                                </a>
                                <a href="{{ route('emergency-requests.show', $assignment->emergencyRequest) }}" class="secondary-button" style="font-size: 13px; text-decoration: none; padding: 6px 12px;">
                                    View Trip Route Map &rarr;
                                </a>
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
@endsection
