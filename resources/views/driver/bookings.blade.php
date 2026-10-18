<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver bookings | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('driver.dashboard') }}">← Driver dashboard</a>
        <h1>Booking requests</h1>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Booking</th><th>Patient</th><th>Mobile</th><th>Pickup</th><th>Requested</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>#{{ $booking->id }}</td><td>{{ $booking->patient->name }}</td><td>{{ $booking->patient->phone }}</td>
                        <td>{{ $booking->pickup_address }}</td><td>{{ $booking->created_at->format('Y-m-d H:i') }}</td>
                        <td><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                        <td><a href="{{ route('driver.bookings.show', $booking) }}">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No booking requests have been received.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $bookings->links() }}
    </main>
</body>
</html>
