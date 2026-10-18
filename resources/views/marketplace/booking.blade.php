<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking #{{ $booking->id }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('bookings.index') }}">← My bookings</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        @if ($errors->any())<div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="page-heading"><div><p class="tagline">DRIVER CONFIRMATION</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <p class="form-intro">{{ $booking->status === 'pending' ? 'Waiting for the driver to accept or reject your request.' : 'Booking status: '.ucfirst($booking->status) }}</p>
        <dl class="details-grid">
            <dt>Driver</dt><dd>{{ $booking->ambulance->driver->name }}</dd>
            <dt>Ambulance</dt><dd>{{ $booking->ambulance->vehicle_number }} · {{ $booking->ambulance->type }}</dd>
            @if ($booking->status === 'accepted')
                <dt>Driver contact</dt><dd><a href="tel:{{ $booking->ambulance->driver->phone }}">{{ $booking->ambulance->driver->phone }}</a></dd>
            @endif
            <dt>Pickup</dt><dd>{{ $booking->pickup_address }}</dd>
            <dt>Emergency</dt><dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>
            <dt>Notes</dt><dd>{{ $booking->notes ?: 'None' }}</dd>
            <dt>Requested</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
        </dl>
        @if (in_array($booking->status, ['pending', 'accepted'], true))
            <form class="booking-cancel-form" method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                @csrf
                <button class="danger-button" type="submit">Cancel booking</button>
            </form>
        @endif
    </main>
</body>
</html>
