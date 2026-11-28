@extends('layouts.app')

@section('title')
Patient dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">YOUR EMERGENCY REQUESTS</p>
        <h1>Patient dashboard</h1>
        <div class="management-actions" style="display: flex; align-items: center; flex-wrap: wrap; gap: 12px;">
            <button type="button" class="emergency-sos-pulse-btn js-open-emergency-sos-modal" aria-label="1-Tap Emergency SOS">
                <span class="sos-icon-pulse">🚨</span>
                <span class="sos-text">
                    <strong>1-TAP EMERGENCY SOS</strong>
                    <small>Auto-Dispatch Nearest Driver</small>
                </span>
            </button>
            <a class="btn" href="{{ route('marketplace.index') }}" style="background: #0284c7; color: #ffffff; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                <span>🚑</span> {{ __('Find an ambulance') }}
            </a>
            <a class="secondary-button" href="{{ route('live-map') }}" style="display: inline-flex; align-items: center; gap: 6px;">
                <span>📍</span> {{ __('Live Map') }}
            </a>
        </div>
        <p class="form-intro">Enter your pickup and destination locations with district, upazila, and contact number to find nearby available ambulances.</p>
        @if (isset($activeBookings) && $activeBookings->isNotEmpty())
            <section class="management-section" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #16a34a; border-radius: 12px; padding: 18px; margin-bottom: 22px;">
                <h2 style="margin: 0 0 10px 0; color: #14532d; font-size: 18px;">🚑 Active Ambulance Bookings ({{ $activeBookings->count() }})</h2>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($activeBookings as $activeBooking)
                        <div style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                            <div>
                                <strong>Booking #{{ $activeBooking->id }} · {{ $activeBooking->ambulance?->vehicle_number }}</strong>
                                <div style="font-size: 13px; color: #475569; margin-top: 2px;">
                                    Driver: {{ $activeBooking->ambulance?->driver?->name ?? '—' }} · Pickup: {{ $activeBooking->pickup_address }}
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <form method="POST" action="{{ route('bookings.complete', $activeBooking) }}" onsubmit="return confirm('{{ __('Confirm that this ambulance trip is completed?') }}');">
                                    @csrf
                                    <button type="submit" class="btn complete-trip-btn" style="background: #16a34a; font-weight: 700; font-size: 13px; padding: 8px 14px;">
                                        🏁 {{ __('Confirm Trip Completed') }}
                                    </button>
                                </form>
                                <a class="secondary-button" href="{{ route('bookings.show', $activeBooking) }}" style="font-size: 13px; padding: 8px 12px;">View Trip &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        @if ($recentNotifications->isNotEmpty())
            <section class="management-section">
                <div class="page-heading"><h2>Unread notifications</h2><a href="{{ route('notifications.index') }}">View all</a></div>
                <div class="notification-list">
                    @foreach ($recentNotifications as $notification)
                        <article class="notification-card is-unread">
                            <div>
                                <p>{{ $notification->data['message'] ?? 'You have a new notification.' }}</p>
                                <p class="notification-time">{{ $notification->created_at->format('F j, Y H:i') }}</p>
                            </div>
                            @if (! empty($notification->data['url']))
                                <a href="{{ $notification->data['url'] }}">View request</a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="management-section">
            <h2>My emergency requests</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Submitted</th><th>Emergency</th><th>Pickup</th><th>Status</th><th>Ambulance</th><th></th></tr></thead>
                <tbody>
                    @forelse ($emergencyRequests as $emergencyRequest)
                        @php($assignment = $emergencyRequest->assignments->first())
                        <tr>
                            <td>#{{ $emergencyRequest->id }}</td>
                            <td>{{ $emergencyRequest->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $emergencyRequest->emergency_type }}</td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($emergencyRequest->status)) }}</span></td>
                            <td>{{ $assignment?->ambulance->vehicle_number ?? 'Not assigned' }}</td>
                            <td><a href="{{ route('emergency-requests.show', $emergencyRequest) }}">View details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">You have not submitted an emergency request.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $emergencyRequests->links() }}
        </section>
    </main>
    @include('components.emergency-sos-modal')
@endsection
