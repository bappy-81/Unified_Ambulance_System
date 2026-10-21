<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin dashboard | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <a href="{{ route('notifications.index') }}">Notifications ({{ auth()->user()->unreadNotifications()->count() }})</a>
            <a href="{{ route('admin.reports') }}">Reports</a>
            <a href="{{ route('admin.ambulances.index') }}">Ambulances</a>
            <a href="{{ route('admin.hospitals.index') }}">Hospitals</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <p class="tagline">SYSTEM OVERVIEW</p>
        <h1>Admin dashboard</h1>
        <div class="dashboard-stats">
            <article><span>Total requests</span><strong>{{ number_format($totalRequests) }}</strong></article>
            <article><span>Pending requests</span><strong>{{ number_format($pendingRequests) }}</strong></article>
            <article><span>Active trips</span><strong>{{ number_format($activeTrips) }}</strong></article>
            <article><span>Completed requests</span><strong>{{ number_format($completedRequests) }}</strong></article>
            <article><span>Available ambulances</span><strong>{{ number_format($availableAmbulances) }}</strong></article>
            <article><span>Maintenance ambulances</span><strong>{{ number_format($maintenanceAmbulances) }}</strong></article>
            <article><span>Registered hospitals</span><strong>{{ number_format($registeredHospitals) }}</strong></article>
        </div>
        <section class="management-section">
            <div class="page-heading"><h2>Daily requests · last 7 days</h2><a href="{{ route('admin.reports') }}">Full reports</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Date</th><th>Requests</th></tr></thead>
                <tbody>
                    @foreach ($dailyRequests as $day)
                        <tr><td>{{ $day['date'] }}</td><td>{{ number_format($day['count']) }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>
        <section class="management-section">
            <div class="page-heading"><h2>Recent emergency requests</h2><a href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a></div>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Patient</th><th>Emergency</th><th>Submitted</th><th>Status</th><th>Ambulance</th></tr></thead>
                <tbody>
                    @forelse ($recentRequests as $emergencyRequest)
                        @php($assignment = $emergencyRequest->assignments->first())
                        <tr>
                            <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">#{{ $emergencyRequest->id }}</a></td>
                            <td>{{ $emergencyRequest->caller_name }}</td><td>{{ $emergencyRequest->emergency_type }}</td>
                            <td>{{ $emergencyRequest->created_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($emergencyRequest->status)) }}</span></td>
                            <td>{{ $assignment?->ambulance->vehicle_number ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No emergency requests have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $recentRequests->links() }}
        </section>
        <div class="management-actions">
            <a class="btn" href="{{ route('admin.driver-applications.index') }}">Driver applications</a>
            <a class="btn" href="{{ route('admin.driver-profile-updates.index') }}">Driver profile updates</a>
        </div>
    </main>
</body>
</html>
