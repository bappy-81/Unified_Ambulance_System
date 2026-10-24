@extends('layouts.app')

@section('title')
Admin dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">SYSTEM OVERVIEW</p>
        <h1>Admin dashboard</h1>
        <section class="management-section" aria-labelledby="action-needed-heading">
            <div class="page-heading">
                <h2 id="action-needed-heading">Action needed</h2>
                <a href="{{ route('dispatch.emergency-requests.index') }}">Open dispatch queue</a>
            </div>
            <div class="dashboard-stats dashboard-stats-compact action-stats">
                <a href="{{ route('dispatch.emergency-requests.index') }}">
                    <span>Unassigned emergency requests</span>
                    <strong>{{ number_format($pendingRequests) }}</strong>
                </a>
                <a href="{{ route('admin.driver-applications.index') }}">
                    <span>Driver applications awaiting review</span>
                    <strong>{{ number_format($pendingDriverApplicationCount) }}</strong>
                </a>
                <a href="{{ route('admin.driver-profile-updates.index') }}">
                    <span>Driver profile updates awaiting review</span>
                    <strong>{{ number_format($pendingProfileUpdateCount) }}</strong>
                </a>
            </div>
        </section>
        <div class="dashboard-stats">
            <article><span>Total requests</span><strong>{{ number_format($totalRequests) }}</strong></article>
            <article><span>Pending requests</span><strong>{{ number_format($pendingRequests) }}</strong></article>
            <article><span>Active trips</span><strong>{{ number_format($activeTrips) }}</strong></article>
            <article><span>Completed requests</span><strong>{{ number_format($completedRequests) }}</strong></article>
            <article><span>Active ambulance fleet</span><strong>{{ number_format($totalActiveAmbulances) }}</strong></article>
            <article><span>Available ambulances</span><strong>{{ number_format($fleetStatusCounts['available']) }}</strong></article>
            <article><span>Booked ambulances</span><strong>{{ number_format($fleetStatusCounts['booked']) }}</strong></article>
            <article><span>Unavailable ambulances</span><strong>{{ number_format($fleetStatusCounts['unavailable']) }}</strong></article>
            <article><span>Maintenance ambulances</span><strong>{{ number_format($fleetStatusCounts['maintenance']) }}</strong></article>
            <article><span>Registered hospitals</span><strong>{{ number_format($registeredHospitals) }}</strong></article>
        </div>
        <section class="management-section">
            <div class="page-heading"><h2>Active trip stages</h2><a href="{{ route('admin.reports') }}">Full reports</a></div>
            <div class="dashboard-stats dashboard-stats-compact">
                @foreach (['assigned' => 'Assigned', 'accepted' => 'Accepted', 'en_route' => 'En route', 'arrived' => 'Arrived', 'transporting' => 'Transporting'] as $status => $label)
                    <article><span>{{ $label }}</span><strong>{{ number_format($activeTripStatusCounts[$status]) }}</strong></article>
                @endforeach
            </div>
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Emergency requests · last 7 days</h2><a href="{{ route('admin.reports') }}">Full reports</a></div>
            @php($dailyRequestMaximum = max($dailyRequests->max('count'), 1))
            <div class="request-chart" role="img" aria-label="Daily emergency request counts over the last seven days">
                @foreach ($dailyRequests as $day)
                    <div class="request-chart-day" title="{{ $day['date'] }}: {{ $day['count'] }} requests">
                        <span>{{ number_format($day['count']) }}</span>
                        <div class="request-chart-track"><div class="request-chart-bar" style="height: {{ $day['count'] ? max(8, (int) round($day['count'] / $dailyRequestMaximum * 100)) : 0 }}%"></div></div>
                        <time datetime="{{ $day['date'] }}">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('M j') }}</time>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Unassigned emergency requests ({{ number_format($pendingRequests) }})</h2><a href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Caller</th><th>Emergency</th><th>Pickup</th><th>Waiting</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($unassignedRequests as $emergencyRequest)
                        <tr>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">#{{ $emergencyRequest->id }}</a></td>
                            <td>{{ $emergencyRequest->caller_name }}</td><td>{{ $emergencyRequest->emergency_type }}</td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td>{{ $emergencyRequest->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">Assign now</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No unassigned emergency requests.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $unassignedRequests->links() }}
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Active trips ({{ number_format($activeTrips) }})</h2><a href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Ambulance</th><th>Operator</th><th>Pickup</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($activeTripRequests as $emergencyRequest)
                        @php($assignment = $emergencyRequest->assignments->first())
                        <tr>
                            <td>#{{ $emergencyRequest->id }}</td>
                            <td>{{ $assignment?->ambulance->vehicle_number ?? '—' }}</td>
                            <td>{{ $assignment?->operator->name ?? '—' }}</td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($emergencyRequest->status)) }}</span></td>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">View trip / map</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">There are no active trips.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $activeTripRequests->links() }}
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Driver verification queue</h2><a href="{{ route('admin.driver-applications.index') }}">All applications</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Driver / applicant</th><th>Review type</th><th>Submitted</th><th></th></tr></thead>
                <tbody>
                    @foreach ($pendingDriverApplications as $application)
                        <tr>
                            <td>{{ $application->name }}</td><td>New driver application</td>
                            <td>{{ $application->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('admin.driver-applications.show', $application) }}">Review application</a></td>
                        </tr>
                    @endforeach
                    @foreach ($pendingProfileUpdates as $changeRequest)
                        <tr>
                            <td>{{ $changeRequest->user->name }}</td><td>Profile / document update</td>
                            <td>{{ $changeRequest->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('admin.driver-profile-updates.show', $changeRequest) }}">Review update</a></td>
                        </tr>
                    @endforeach
                    @if ($pendingDriverApplications->isEmpty() && $pendingProfileUpdates->isEmpty())
                        <tr><td colspan="4" class="empty-state">No driver verification items are waiting for review.</td></tr>
                    @endif
                </tbody>
            </table></div>
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Fleet health</h2><a href="{{ route('admin.ambulances.index') }}">Manage ambulances</a></div>
            <p class="status-message">
                {{ number_format($staleAvailableDriverAmbulances) }} available driver ambulance(s) have no location update within the last 60 seconds.
            </p>
            <div class="dashboard-stats dashboard-stats-compact">
                @foreach (['available' => 'Available', 'booked' => 'Booked', 'unavailable' => 'Unavailable', 'maintenance' => 'Maintenance'] as $status => $label)
                    <article><span>{{ $label }}</span><strong>{{ number_format($fleetStatusCounts[$status]) }}</strong></article>
                @endforeach
            </div>
        </section>
        <div class="management-actions">
            <a class="btn" href="{{ route('live-map.index') }}">Live fleet map</a>
            <a class="btn" href="{{ route('admin.hospitals.index') }}">Manage hospitals</a>
            <a class="btn" href="{{ route('admin.ambulances.index') }}">Manage fleet</a>
            <a class="btn" href="{{ route('admin.reports') }}">Open reports</a>
        </div>
    </main>
@endsection
