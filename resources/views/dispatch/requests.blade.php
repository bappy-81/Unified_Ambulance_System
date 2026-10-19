@extends('layouts.app')

@section('title')
Dispatch queue | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('dispatch.dashboard') }}">← Dispatcher dashboard</a>
        <div class="page-heading"><div><p class="tagline">DISPATCH QUEUE</p><h1>Pending and assigned requests</h1></div></div>
        <div class="table-scroll"><table class="management-table">
            <thead><tr><th>Request</th><th>Caller</th><th>Emergency</th><th>Pickup</th><th>Status</th><th>Assignment</th><th></th></tr></thead>
            <tbody>
                @forelse ($emergencyRequests as $emergencyRequest)
                    @php($assignment = $emergencyRequest->assignments->first())
                    <tr>
                        <td>#{{ $emergencyRequest->id }}</td><td>{{ $emergencyRequest->caller_name }}<br>{{ $emergencyRequest->phone }}</td>
                        <td>{{ $emergencyRequest->emergency_type }}</td><td>{{ $emergencyRequest->pickup_address }}</td>
                        <td><span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span></td>
                        <td>{{ $assignment ? $assignment->ambulance->vehicle_number.' / '.$assignment->operator->name : 'Unassigned' }}</td>
                        <td><a href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">Review / assign</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No pending or assigned emergency requests.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $emergencyRequests->links() }}
    </main>
@endsection
