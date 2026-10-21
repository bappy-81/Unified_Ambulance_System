@extends('layouts.app')

@section('title')
Booking #{{ $booking->id }} | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('bookings.index') }}">← My bookings</a>
        <div class="page-heading"><div><p class="tagline">DRIVER CONFIRMATION</p><h1>Booking #{{ $booking->id }}</h1></div><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        <p class="form-intro">{{ $booking->status === 'pending' ? 'Waiting for the driver to accept or reject your request.' : 'Booking status: '.ucfirst($booking->status) }}</p>
        <dl class="details-grid">
            <dt>Driver</dt><dd>{{ $booking->ambulance->driver->name }}</dd>
            <dt>Ambulance</dt><dd>{{ $booking->ambulance->vehicle_number }} · {{ $booking->ambulance->type }}</dd>
            @if ($booking->status === 'accepted')
                <dt>Driver contact</dt><dd><a href="tel:{{ $booking->ambulance->driver->phone }}">{{ $booking->ambulance->driver->phone }}</a></dd>
            @elseif ($booking->status === 'pending')
                <dt>Driver contact</dt><dd>Shared after the driver accepts your request</dd>
            @endif
            <dt>Your contact number</dt><dd><a href="tel:{{ $booking->contact_phone }}">{{ $booking->contact_phone }}</a></dd>
            <dt>Pickup</dt><dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>
            <dt>Destination</dt><dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>
            <dt>Emergency</dt><dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>
            <dt>Notes</dt><dd>{{ $booking->notes ?: 'None' }}</dd>
            <dt>Requested</dt><dd>{{ $booking->created_at->format('F j, Y H:i') }}</dd>
        </dl>
        @if (in_array($booking->status, ['pending', 'accepted'], true))
            <form class="booking-cancel-form" method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="Cancel this booking?">
                @csrf
                <button class="danger-button" type="submit">Cancel booking</button>
            </form>
        @endif
    </main>
@endsection
