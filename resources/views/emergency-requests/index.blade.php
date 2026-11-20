@extends('layouts.app')

@section('title')
{{ $reviewQueue ? 'Emergency request review' : 'My emergency requests' }} | UEAS
@endsection

@section('content')
<main class="management-page">
        <div class="page-heading">
            <div>
                <p class="tagline">{{ $reviewQueue ? 'DISPATCH REVIEW' : 'CITIZEN TRACKING' }}</p>
                <h1>{{ $reviewQueue ? 'Emergency requests' : 'My emergency requests' }}</h1>
            </div>
            @unless ($reviewQueue)
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <button type="button" class="btn js-open-emergency-sos-modal" style="background: #dc2626; color: #ffffff; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <span>🚨</span> {{ __('1-Tap Emergency SOS') }}
                    </button>
                    <a class="btn" href="{{ route('marketplace.index') }}" style="background: #0284c7; color: #ffffff; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <span>🚑</span> {{ __('Find an ambulance') }}
                    </a>
                </div>
            @endunless
        </div>
        <div class="table-scroll">
            <table class="management-table">
                <thead><tr><th>Request</th><th>Submitted</th><th>Emergency</th><th>Pickup address</th><th>Destination</th><th>Status</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse ($emergencyRequests as $emergencyRequest)
                        <tr>
                            <td>#{{ $emergencyRequest->id }}</td>
                            <td>{{ $emergencyRequest->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $emergencyRequest->emergency_type }}</td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td>{{ $emergencyRequest->destinationHospital?->name ?: '—' }}</td>
                            <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span></td>
                            <td><a href="{{ $reviewQueue ? route('dispatch.emergency-requests.show', $emergencyRequest) : route('emergency-requests.show', $emergencyRequest) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">{{ $reviewQueue ? 'There are no emergency requests to review.' : 'You have not submitted an emergency request.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $emergencyRequests->links() }}
    </main>
    @unless ($reviewQueue)
        @include('components.emergency-sos-modal')
    @endunless
@endsection
