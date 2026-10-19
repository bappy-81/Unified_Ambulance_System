@extends('layouts.app')

@section('title')
Operator dashboard | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">YOUR CURRENT WORK</p>
        <h1>Operator dashboard</h1>
        <section class="management-section">
            <h2>Assigned active trips</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Request</th><th>Ambulance</th><th>Pickup</th><th>Emergency contact</th><th>Assigned</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td>#{{ $assignment->emergency_request_id }}</td>
                            <td>{{ $assignment->ambulance->vehicle_number }}</td>
                            <td>{{ $assignment->emergencyRequest->pickup_address }}</td>
                            <td><a href="tel:{{ $assignment->emergencyRequest->phone }}">{{ $assignment->emergencyRequest->caller_name }} · {{ $assignment->emergencyRequest->phone }}</a></td>
                            <td>{{ $assignment->assigned_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $assignment->emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($assignment->emergencyRequest->status)) }}</span></td>
                            <td><a href="{{ route('operator.assignments.show', $assignment) }}">Open trip</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">You have no active trips assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>            </div>
            {{ $assignments->links() }}
        </section>
    </main>
@endsection
