<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review booking #{{ $booking->id }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('driver.bookings.index') }}">← Booking requests</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        @if ($errors->any())<div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="page-heading"><div><p class="tagline">PATIENT BOOKING REQUEST</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <dl class="details-grid">
            <dt>Patient</dt><dd>{{ $booking->patient->name }}</dd><dt>Contact</dt><dd><a href="tel:{{ $booking->patient->phone }}">{{ $booking->patient->phone }}</a></dd>
            <dt>Pickup address</dt><dd>{{ $booking->pickup_address }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $booking->pickup_latitude }}, {{ $booking->pickup_longitude }}</dd>
            <dt>Emergency type</dt><dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>
            <dt>Notes</dt><dd>{{ $booking->notes ?: 'None' }}</dd>
            <dt>Requested</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
        </dl>
        @if ($booking->status === 'pending')
            @if ($verificationUpdatePending)
                <p class="status-message">Booking controls are temporarily blocked while your verification update is under admin review.</p>
            @else
            <div class="review-actions">
                <form method="POST" action="{{ route('driver.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="accepted"><button class="btn" type="submit">Accept booking</button></form>
                <form method="POST" action="{{ route('driver.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="rejected"><button class="danger-button" type="submit">Reject booking</button></form>
            </div>
            @endif
        @endif
    </main>
</body>
</html>
