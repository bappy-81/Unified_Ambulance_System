@extends('layouts.app')

@section('title')
Trip cancellation requests | UEAS
@endsection

@section('content')
<main class="management-page">
    <a class="back-link" href="{{ route('admin.dashboard') }}">← Admin dashboard</a>
    <div class="page-heading">
        <div>
            <p class="tagline">ADMIN TRIP RESOLUTION</p>
            <h1>Trip cancellation requests</h1>
        </div>
    </div>
    <p class="form-intro">Drivers submit cancellation requests when a trip cannot be completed or confirmed by the patient. Click any request to view full trip details, contact numbers, and accept or reject.</p>

    <div class="table-scroll">
        <table class="management-table">
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Trip</th>
                    <th>Driver</th>
                    <th>Patient</th>
                    <th>Reason</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cancellationRequests as $cancellationRequest)
                    @php
                        $patientName = $cancellationRequest->patient?->name
                            ?? $cancellationRequest->emergencyRequest?->caller_name
                            ?? 'Unknown';
                    @endphp
                    <tr>
                        <td>#{{ $cancellationRequest->id }}</td>
                        <td>
                            <strong>{{ $cancellationRequest->tripReference() }}</strong>
                            <div style="font-size: 12px; color: #64748b;">{{ $cancellationRequest->ambulance?->vehicle_number }}</div>
                        </td>
                        <td>
                            <strong>{{ $cancellationRequest->driver?->name ?? '—' }}</strong>
                            <div style="font-size: 12px; color: #64748b;">{{ $cancellationRequest->driver?->phone ?? 'No phone' }}</div>
                        </td>
                        <td>
                            <strong>{{ $patientName }}</strong>
                            <div style="font-size: 12px; color: #64748b;">{{ $cancellationRequest->resolvedPatientPhone() ?? 'No phone' }}</div>
                        </td>
                        <td style="max-width: 260px;">{{ \Illuminate\Support\Str::limit($cancellationRequest->reason, 80) }}</td>
                        <td>{{ $cancellationRequest->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            <span class="status-badge status-{{ $cancellationRequest->status }}">
                                {{ ucfirst($cancellationRequest->status) }}
                            </span>
                        </td>
                        <td>
                            <a class="btn" style="padding: 6px 12px; font-size: 13px;" href="{{ route('admin.cancellation-requests.show', $cancellationRequest) }}">
                                Review details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">No trip cancellation requests have been submitted.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $cancellationRequests->links() }}
</main>
@endsection
