<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reviewQueue ? 'Emergency request review' : 'My emergency requests' }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <span>{{ auth()->user()->name }} · {{ str_replace('_', ' ', ucfirst(auth()->user()->role)) }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <div class="page-heading">
            <div>
                <p class="tagline">{{ $reviewQueue ? 'DISPATCH REVIEW' : 'CITIZEN TRACKING' }}</p>
                <h1>{{ $reviewQueue ? 'Emergency requests' : 'My emergency requests' }}</h1>
            </div>
            @unless ($reviewQueue)
                <a class="btn" href="{{ route('emergency-requests.create') }}">New emergency request</a>
            @endunless
        </div>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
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
</body>
</html>
