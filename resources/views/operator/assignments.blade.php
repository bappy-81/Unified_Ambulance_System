<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operator assignments | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <h1>{{ auth()->user()->role === 'operator' ? 'My assigned trips' : 'Operator assignments' }}</h1>
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Request</th><th>Ambulance</th><th>Pickup</th><th>Assigned</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($assignments as $assignment)
                    <tr>
                        <td>#{{ $assignment->emergency_request_id }}</td><td>{{ $assignment->ambulance->vehicle_number }}</td>
                        <td>{{ $assignment->emergencyRequest->pickup_address }}</td><td>{{ $assignment->assigned_at->format('Y-m-d H:i') }}</td>
                        <td><span class="status-badge status-{{ $assignment->emergencyRequest->status }}">{{ ucfirst($assignment->emergencyRequest->status) }}</span></td>
                        <td><a href="{{ route('operator.assignments.show', $assignment) }}">View trip</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No assignments found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $assignments->links() }}
    </main>
</body>
</html>
