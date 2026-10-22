@extends('layouts.app')

@section('title')
Review driver application | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.driver-applications.index') }}">← Driver applications</a>
        <div class="page-heading">
            <div><p class="tagline">ADMIN VERIFICATION</p><h1>{{ $application->name }}</h1></div>
            <span class="status-badge status-{{ $application->status }}">{{ ucfirst($application->status) }}</span>
        </div>
        <dl class="details-grid">
            <dt>Email</dt><dd>{{ $application->email }}</dd><dt>Mobile</dt><dd>{{ $application->phone }}</dd>
            <dt>Address</dt><dd>{{ $application->address }}</dd><dt>Ambulance</dt><dd>{{ $application->vehicle_number }} · {{ $application->vehicle_type }}</dd>
            <dt>Primary service area</dt><dd>{{ app(\App\Services\BangladeshGeography::class)->district($application->district_id)['name'] ?? '—' }} · {{ app(\App\Services\BangladeshGeography::class)->upazila($application->upazila_id)['name'] ?? '—' }}</dd>
            <dt>Submitted</dt><dd>{{ $application->created_at->format('F j, Y H:i') }}</dd>
            @if ($application->admin_notes)<dt>Review notes</dt><dd>{{ $application->admin_notes }}</dd>@endif
        </dl>
        <h2>Private verification documents</h2>
        <div class="document-grid">
            @foreach (['profile_photo' => 'Applicant photo', 'driving_license' => 'Driving licence', 'nid' => 'NID', 'ambulance_photo' => 'Ambulance photo', 'ambulance_license' => 'Ambulance licence'] as $key => $label)
                <figure class="document-card">
                    <figcaption>{{ $label }}</figcaption>
                    <a href="{{ route('admin.driver-applications.document', [$application, $key]) }}" target="_blank" rel="noopener">
                        <img src="{{ route('admin.driver-applications.document', [$application, $key]) }}" alt="{{ $label }}">
                    </a>
                </figure>
            @endforeach
        </div>
        @if ($application->status === 'pending')
            <div class="review-actions">
                <form method="POST" action="{{ route('admin.driver-applications.approve', $application) }}">
                    @csrf
                    <button class="btn" type="submit">Approve and create driver account</button>
                </form>
                <form class="reject-form" method="POST" action="{{ route('admin.driver-applications.reject', $application) }}">
                    @csrf
                    <label for="admin_notes">Reason for rejection (optional)</label>
                    <textarea id="admin_notes" name="admin_notes" rows="2" maxlength="2000"></textarea>
                    @error('admin_notes')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="danger-button" type="submit">Reject application</button>
                </form>
            </div>
        @elseif ($application->user)
            <p class="status-message">Driver account: {{ $application->user->email }} · <a href="{{ route('admin.driver-profile-updates.index') }}">Review profile update requests</a></p>
        @endif
    </main>
@endsection
