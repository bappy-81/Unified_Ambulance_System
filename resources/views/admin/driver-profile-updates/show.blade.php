@extends('layouts.app')

@section('title')
Review driver profile update | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.driver-profile-updates.index') }}">← Driver profile updates</a>
        <div class="page-heading">
            <div><p class="tagline">ADMIN VERIFICATION</p><h1>{{ $changeRequest->user->name }} — Update #{{ $changeRequest->id }}</h1></div>
            <span class="status-badge status-{{ $changeRequest->status }}">{{ ucfirst($changeRequest->status) }}</span>
        </div>
        <h2>Current and requested vehicle details</h2>
        <dl class="details-grid">
            <dt>Current vehicle number</dt><dd>{{ $changeRequest->user->ambulance?->vehicle_number }}</dd>
            <dt>Requested vehicle number</dt><dd>{{ $changeRequest->vehicle_number ?: 'No change' }}</dd>
            <dt>Current vehicle type</dt><dd>{{ $changeRequest->user->ambulance?->type }}</dd>
            <dt>Requested vehicle type</dt><dd>{{ $changeRequest->vehicle_type ?: 'No change' }}</dd>
            @if ($changeRequest->admin_notes)<dt>Admin notes</dt><dd>{{ $changeRequest->admin_notes }}</dd>@endif
        </dl>
        <h2>Requested replacement documents</h2>
        <div class="document-grid">
            @foreach (['profile_photo' => 'Profile photo', 'driving_license' => 'Driving licence', 'nid' => 'NID', 'ambulance_photo' => 'Ambulance photo', 'ambulance_license' => 'Ambulance licence'] as $key => $label)
                @php($column = ['profile_photo' => 'profile_photo_path', 'driving_license' => 'driving_license_photo_path', 'nid' => 'nid_photo_path', 'ambulance_photo' => 'ambulance_photo_path', 'ambulance_license' => 'ambulance_license_photo_path'][$key])
                @if ($changeRequest->{$column})
                    <figure class="document-card">
                        <figcaption>{{ $label }}</figcaption>
                        <a href="{{ route('admin.driver-profile-updates.documents.show', ['changeRequest' => $changeRequest, 'document' => $key]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('admin.driver-profile-updates.documents.show', ['changeRequest' => $changeRequest, 'document' => $key]) }}" alt="Requested {{ $label }}">
                        </a>
                    </figure>
                @endif
            @endforeach
        </div>
        @if ($changeRequest->status === 'pending')
            <div class="review-actions">
                <form method="POST" action="{{ route('admin.driver-profile-updates.approve', $changeRequest) }}">@csrf<button class="btn" type="submit">Approve update</button></form>
                <form class="reject-form" method="POST" action="{{ route('admin.driver-profile-updates.reject', $changeRequest) }}">
                    @csrf
                    <label for="admin_notes">Reason for rejection (required)</label>
                    <textarea id="admin_notes" name="admin_notes" rows="2" maxlength="2000" required>{{ old('admin_notes') }}</textarea>
                    @error('admin_notes')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="danger-button" type="submit">Reject update</button>
                </form>
            </div>
        @endif
    </main>
@endsection
