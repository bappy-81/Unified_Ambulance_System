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
