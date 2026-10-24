@extends('layouts.app')

@section('title')
Dispatcher dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">DISPATCH OPERATIONS</p>
        <h1>Dispatcher dashboard</h1>
        <section class="management-section">
            <h2>Filter pending request queue</h2>
            <form method="GET" action="{{ route('dispatch.dashboard') }}" class="report-filters">
                <label>Emergency type
                    <select name="emergency_type">
                        <option value="">All types</option>
                        @foreach ($emergencyTypes as $type)
                            <option value="{{ $type }}" @selected(($filters['emergency_type'] ?? '') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
                <label>From date <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label>To date <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
                <button class="btn" type="submit">Filter requests</button>
            </form>
        </section>
        <section class="management-section">
            <h2>Pending request queue</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Caller</th><th>Emergency</th><th>Pickup</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($emergencyRequests as $emergencyRequest)
                        <tr>
                            <td>#{{ $emergencyRequest->id }}</td><td>{{ $emergencyRequest->caller_name }} · {{ $emergencyRequest->phone }}</td>
                            <td>{{ $emergencyRequest->emergency_type }}</td><td>{{ $emergencyRequest->pickup_address }}</td>
                            <td>{{ $emergencyRequest->created_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span></td>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">{{ $emergencyRequest->status === 'pending' ? 'Assign now' : 'Review / reassign' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No pending or assigned requests match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $emergencyRequests->links() }}
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Available ambulances ({{ $availableAmbulances->count() }})</h2><a href="{{ route('live-map.index') }}">Live fleet map</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Vehicle</th><th>Type</th><th>Hospital</th></tr></thead>
                <tbody>
                    @forelse ($availableAmbulances as $ambulance)
                        <tr><td>{{ $ambulance->vehicle_number }}</td><td>{{ $ambulance->type }}</td><td>{{ $ambulance->hospital?->name ?? '—' }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">No available ambulances.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        <section class="management-section">
            <h2>Active assignments</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Ambulance</th><th>Operator</th><th>Pickup</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($activeAssignments as $assignment)
                        <tr>
                            <td>#{{ $assignment->emergency_request_id }}</td><td>{{ $assignment->ambulance->vehicle_number }}</td>
                            <td>{{ $assignment->operator->name }}</td><td>{{ $assignment->emergencyRequest->pickup_address }}</td>
                            <td><span class="status-badge status-{{ $assignment->emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($assignment->emergencyRequest->status)) }}</span></td>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $assignment->emergencyRequest) }}">Details / map</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No active assignments.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $activeAssignments->links() }}
        </section>
    </main>
@endsection
