@extends('layouts.app')

@section('title')
Driver bookings | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('driver.dashboard') }}">← Driver dashboard</a>
        <h1>Booking requests</h1>
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Booking</th><th>Patient</th><th>Mobile</th><th>Pickup</th><th>Requested</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>#{{ $booking->id }}</td><td>{{ $booking->patient->name }}</td>
                        <td>{{ $booking->status === 'accepted' ? $booking->contact_phone : 'Shared after acceptance' }}</td>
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
@endsection
