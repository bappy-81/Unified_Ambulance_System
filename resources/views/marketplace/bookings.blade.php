@extends('layouts.app')

@section('title')
My bookings | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <div class="page-heading"><div><p class="tagline">AMBULANCE SERVICE</p><h1>My bookings</h1></div><a class="btn" href="{{ route('marketplace.index') }}">Find an ambulance</a></div>
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Booking</th><th>Driver</th><th>Ambulance</th><th>Pickup</th><th>Destination</th><th>Requested</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>#{{ $booking->id }}</td><td>{{ $booking->ambulance->driver->name }}</td>
                        <td>{{ $booking->ambulance->vehicle_number }}</td>
                        <td>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</td>
                        <td>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</td>
                        <td>{{ $booking->created_at->format('Y-m-d H:i') }}</td>
                        <td><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                        <td><a href="{{ route('bookings.show', $booking) }}">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">You have not requested an ambulance booking.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $bookings->links() }}
    </main>
@endsection
