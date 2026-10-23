@extends('layouts.app')

@section('title')
Review booking #{{ $booking->id }} | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('driver.bookings.index') }}">← Booking requests</a>
        <div class="page-heading"><div><p class="tagline">PATIENT BOOKING REQUEST</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <dl class="details-grid">
            <dt>Patient</dt><dd>{{ $booking->patient->name }}</dd>
            <dt>Contact</dt><dd>
                @if ($booking->status === 'accepted')
                    <a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a>
                @else
                    Shared after you accept the booking
                @endif
            </dd>
            <dt>Pickup address</dt><dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $booking->pickup_latitude }}, {{ $booking->pickup_longitude }}</dd>
            <dt>Destination</dt><dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>
            <dt>Destination coordinates</dt><dd>{{ $booking->dropoff_latitude }}, {{ $booking->dropoff_longitude }}</dd>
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
@endsection
