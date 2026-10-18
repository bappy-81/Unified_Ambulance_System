<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My bookings | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <div class="page-heading"><div><p class="tagline">AMBULANCE SERVICE</p><h1>My bookings</h1></div><a class="btn" href="{{ route('marketplace.index') }}">Find an ambulance</a></div>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Booking</th><th>Driver</th><th>Ambulance</th><th>Pickup</th><th>Requested</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>#{{ $booking->id }}</td><td>{{ $booking->ambulance->driver->name }}</td>
                        <td>{{ $booking->ambulance->vehicle_number }}</td><td>{{ $booking->pickup_address }}</td>
                        <td>{{ $booking->created_at->format('Y-m-d H:i') }}</td>
                        <td><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                        <td><a href="{{ route('bookings.show', $booking) }}">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">You have not requested an ambulance booking.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $bookings->links() }}
    </main>
</body>
</html>
