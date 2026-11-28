@extends('layouts.app')

@section('title')
Cancellation request #{{ $cancellationRequest->id }} | UEAS
@endsection

@section('content')
<main class="management-page">
    <a class="back-link" href="{{ route('admin.cancellation-requests.index') }}">← Cancellation requests</a>

    <div class="page-heading">
        <div>
            <p class="tagline">ADMIN TRIP RESOLUTION · {{ strtoupper($cancellationRequest->tripReference()) }}</p>
            <h1>Cancellation request #{{ $cancellationRequest->id }}</h1>
        </div>
        <span class="status-badge status-{{ $cancellationRequest->status }}">{{ ucfirst($cancellationRequest->status) }}</span>
    </div>

    @php
        $booking = $cancellationRequest->booking;
        $emergencyRequest = $cancellationRequest->emergencyRequest;
        $patientPhone = $cancellationRequest->resolvedPatientPhone();
        $driverPhone = $cancellationRequest->driver?->phone;
        $patientName = $cancellationRequest->patient?->name
            ?? $emergencyRequest?->caller_name
            ?? 'Not available';
    @endphp

    <section class="management-section" style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 18px 20px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 8px 0; color: #92400e; font-size: 16px;">Driver's Cancellation Reason / Message</h2>
        <p style="margin: 0; color: #78350f; font-size: 15px; line-height: 1.6; white-space: pre-line;">{{ $cancellationRequest->reason }}</p>
        <p style="margin: 8px 0 0 0; font-size: 12.5px; color: #a16207;">
            Submitted by {{ $cancellationRequest->driver?->name ?? 'Driver' }} on {{ $cancellationRequest->created_at->format('F j, Y H:i') }}
        </p>
    </section>

    <section class="management-section">
        <h2>Contact Information (Patient &amp; Driver)</h2>
        <dl class="details-grid">
            <dt>Patient name</dt>
            <dd>{{ $patientName }}</dd>

            <dt>Patient phone number</dt>
            <dd>
                @if ($patientPhone)
                    <a href="tel:{{ $patientPhone }}" style="font-weight: 700; color: #0284c7; text-decoration: underline;">
                        📞 {{ $patientPhone }}
                    </a>
                @else
                    Not provided
                @endif
            </dd>

            <dt>Patient email</dt>
            <dd>{{ $cancellationRequest->patient?->email ?? '—' }}</dd>

            <dt>Driver name</dt>
            <dd>{{ $cancellationRequest->driver?->name ?? '—' }}</dd>

            <dt>Driver phone number</dt>
            <dd>
                @if ($driverPhone)
                    <a href="tel:{{ $driverPhone }}" style="font-weight: 700; color: #0f766e; text-decoration: underline;">
                        📞 {{ $driverPhone }}
                    </a>
                @else
                    Not provided
                @endif
            </dd>

            <dt>Ambulance</dt>
            <dd>{{ $cancellationRequest->ambulance?->vehicle_number ?? '—' }} · {{ $cancellationRequest->ambulance?->type ?? '—' }} (Current status: {{ ucfirst($cancellationRequest->ambulance?->status ?? 'unknown') }})</dd>
        </dl>
    </section>

    <section class="management-section">
        <h2>Trip Information</h2>
        <dl class="details-grid">
            <dt>Trip reference</dt>
            <dd>{{ $cancellationRequest->tripReference() }}</dd>

            @if ($booking)
                <dt>Trip type</dt>
                <dd>Direct Marketplace Booking</dd>

                <dt>Booking status</dt>
                <dd><span class="status-badge status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></dd>

                <dt>Pickup address</dt>
                <dd>{{ $booking->pickup_address }}, {{ $booking->pickup_upazila }}, {{ $booking->pickup_district }}</dd>

                <dt>Destination address</dt>
                <dd>{{ $booking->dropoff_address }}, {{ $booking->dropoff_upazila }}, {{ $booking->dropoff_district }}</dd>

                <dt>Emergency type</dt>
                <dd>{{ $booking->emergency_type ?: 'Not specified' }}</dd>

                <dt>Booking notes</dt>
                <dd>{{ $booking->notes ?: 'None' }}</dd>

                <dt>Accepted at</dt>
                <dd>{{ $booking->responded_at?->format('F j, Y H:i') ?? '—' }}</dd>
            @elseif ($emergencyRequest)
                <dt>Trip type</dt>
                <dd>Emergency Request / 1-Tap SOS</dd>

                <dt>Request status</dt>
                <dd><span class="status-badge status-{{ $emergencyRequest->status }}">{{ str_replace('_', ' ', ucfirst($emergencyRequest->status)) }}</span></dd>

                <dt>Pickup address</dt>
                <dd>{{ $emergencyRequest->pickup_address }}</dd>

                <dt>Destination hospital</dt>
                <dd>{{ $emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>

                <dt>Emergency type</dt>
                <dd>{{ $emergencyRequest->emergency_type }}</dd>

                <dt>Request notes</dt>
                <dd>{{ $emergencyRequest->notes ?: 'None' }}</dd>

                <dt>Submitted at</dt>
                <dd>{{ $emergencyRequest->created_at->format('F j, Y H:i') }}</dd>
            @endif
        </dl>
    </section>

    @if ($cancellationRequest->status === 'pending')
        <section class="management-section">
            <h2>Admin Decision</h2>
            <p class="form-intro">
                Verify the situation with the patient or driver if needed, then either <strong>Accept</strong> (cancels the trip and releases the ambulance as available) or <strong>Reject</strong> (keeps the trip active until the patient confirms completion).
            </p>
            <div class="review-actions" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; align-items: start;">
                <form method="POST" action="{{ route('admin.cancellation-requests.accept', $cancellationRequest) }}" class="management-form" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 18px;" onsubmit="return confirm('Accept this cancellation request? The trip will be cancelled and the driver\'s ambulance will become available.');">
                    @csrf
                    <h3 style="margin: 0 0 8px 0; color: #166534;">Accept Cancellation</h3>
                    <label for="accept_admin_notes">Admin note (optional)</label>
                    <textarea id="accept_admin_notes" name="admin_notes" rows="3" maxlength="2000" placeholder="Optional note for driver and audit log..."></textarea>
                    @error('admin_notes')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="btn" type="submit" style="margin-top: 10px; background: #16a34a;">
                        ✓ Accept &amp; Release Ambulance
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.cancellation-requests.reject', $cancellationRequest) }}" class="management-form" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 18px;" onsubmit="return confirm('Reject this cancellation request? The trip will remain active.');">
                    @csrf
                    <h3 style="margin: 0 0 8px 0; color: #991b1b;">Reject Cancellation</h3>
                    <label for="reject_admin_notes">Reason / Admin note (optional)</label>
                    <textarea id="reject_admin_notes" name="admin_notes" rows="3" maxlength="2000" placeholder="Explain why the cancellation request was rejected..."></textarea>
                    @error('admin_notes')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="danger-button" type="submit" style="margin-top: 10px;">
                        ✕ Reject Request
                    </button>
                </form>
            </div>
        </section>
    @else
        <section class="management-section">
            <h2>Resolution Summary</h2>
            <dl class="details-grid">
                <dt>Decision</dt>
                <dd><span class="status-badge status-{{ $cancellationRequest->status }}">{{ ucfirst($cancellationRequest->status) }}</span></dd>

                <dt>Reviewed by</dt>
                <dd>{{ $cancellationRequest->reviewer?->name ?? 'System' }}</dd>

                <dt>Reviewed at</dt>
                <dd>{{ $cancellationRequest->reviewed_at?->format('F j, Y H:i') ?? '—' }}</dd>

                <dt>Admin notes</dt>
                <dd>{{ $cancellationRequest->admin_notes ?: 'None' }}</dd>
            </dl>
        </section>
    @endif
</main>
@endsection
