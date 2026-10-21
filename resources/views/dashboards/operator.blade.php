<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operator dashboard | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <a href="{{ route('notifications.index') }}">Notifications ({{ auth()->user()->unreadNotifications()->count() }})</a>
            <span>{{ auth()->user()->name }} · Operator</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <p class="tagline">YOUR CURRENT WORK</p>
        <h1>Operator dashboard</h1>
        <section class="management-section">
            <h2>Assigned active trips</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Ambulance</th><th>Pickup</th><th>Emergency contact</th><th>Assigned</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td>#{{ $assignment->emergency_request_id }}</td>
                            <td>{{ $assignment->ambulance->vehicle_number }}</td>
                            <td>{{ $assignment->emergencyRequest->pickup_address }}</td>
                            <td><a href="tel:{{ $assignment->emergencyRequest->phone }}">{{ $assignment->emergencyRequest->caller_name }} · {{ $assignment->emergencyRequest->phone }}</a></td>
                            <td>{{ $assignment->assigned_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $assignment->emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($assignment->emergencyRequest->status)) }}</span></td>
                            <td><a href="{{ route('operator.assignments.show', $assignment) }}">Open trip</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">You have no active trips assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>            </div>
            {{ $assignments->links() }}
        </section>
    </main>
</body>
</html>
