@extends('layouts.app')

@section('title')
Driver dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">VERIFIED AMBULANCE DRIVER</p>
        <h1>Driver dashboard</h1>
        @if ($verificationUpdatePending)
            <p class="status-message">Your verification update is under admin review. Your ambulance and booking controls are temporarily blocked and will be restored automatically after review.</p>
        @endif
        <dl class="details-grid">
            <dt>Ambulance</dt><dd>{{ $ambulance->vehicle_number }} · {{ $ambulance->type }}</dd>
            <dt>Availability</dt><dd><span class="status-badge availability-indicator availability-indicator--{{ $ambulance->status === 'available' ? 'available' : 'unavailable' }}">{{ ucfirst($ambulance->status) }}</span></dd>
            <dt>Live location</dt><dd>{{ $ambulance->location_updated_at ? 'Sharing while available' : 'Not sharing' }}</dd>
        </dl>
        @unless ($verificationUpdatePending)
        <h2>Update availability and location</h2>
        <p class="form-intro">When you choose Available, your browser will ask for location permission. Keep this page open to share live updates; choosing Unavailable stops sharing and removes your current coordinates.</p>
        <form class="management-form" id="availability-form" method="POST" action="{{ route('driver.availability.update') }}">
            @csrf
            <label for="status">Availability</label>
            <select id="status" name="status" required>
                <option value="available" @selected($ambulance->status === 'available')>Available — visible in patient search</option>
                <option value="unavailable" @selected($ambulance->status !== 'available')>Unavailable — hidden from patient search</option>
            </select>
            <input id="latitude" name="latitude" type="hidden">
            <input id="longitude" name="longitude" type="hidden">
            <p id="location-sharing-status" class="status-message" role="status" aria-live="polite"></p>
            <button class="btn" id="availability-submit" type="submit">Save availability</button>
        </form>
        @endunless
        <h2>Pending booking requests ({{ $pendingBookings->count() }})</h2>
        <ul class="related-list">
            @forelse ($pendingBookings as $booking)
                <li><a href="{{ route('driver.bookings.show', $booking) }}">Booking #{{ $booking->id }}</a> — {{ $booking->patient->name }} · {{ $booking->pickup_address }}</li>
            @empty
                <li>No pending booking requests.</li>
            @endforelse
        </ul>
    </main>
@endsection
