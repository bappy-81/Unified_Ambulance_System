<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient dashboard | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <a href="{{ route('notifications.index') }}">Notifications ({{ auth()->user()->unreadNotifications()->count() }})</a>
            <a href="{{ route('profile.show') }}">My profile</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <p class="tagline">YOUR EMERGENCY REQUESTS</p>
        <h1>Patient dashboard</h1>
        <div class="management-actions">
            <a class="btn" href="{{ route('emergency-requests.create') }}">Request an ambulance</a>
            <a class="secondary-button" href="{{ route('marketplace.index') }}">Find an available ambulance</a>
        </div>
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
</body>
</html>
