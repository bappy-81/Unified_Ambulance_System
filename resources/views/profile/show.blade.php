@extends('layouts.app')

@section('title')
My profile | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        @if ($errors->has('verification'))<p class="validation-errors">{{ $errors->first('verification') }}</p>@endif
        <div class="page-heading">
            <div><p class="tagline">ACCOUNT</p><h1>My profile</h1></div>
            <a class="btn" href="{{ route('profile.edit') }}">Edit profile</a>
        </div>
        <dl class="details-grid">
            <dt>Account type</dt><dd>{{ $user->role === 'driver' ? 'Verified ambulance driver' : 'Patient' }}</dd>
            <dt>Name</dt><dd>{{ $user->name }}</dd>
            <dt>Email</dt><dd>{{ $user->email }}</dd>
            <dt>Mobile</dt><dd>{{ $user->phone ?: '—' }}</dd>
            <dt>Address</dt><dd>{{ $user->address ?: '—' }}</dd>
            @if ($user->role === 'driver' && $user->ambulance)
                <dt>Ambulance</dt><dd>{{ $user->ambulance->vehicle_number }} · {{ $user->ambulance->type }}</dd>
                <dt>Availability</dt><dd>{{ ucfirst($user->ambulance->status) }}</dd>
                <dt>Primary district</dt><dd>{{ $primaryDistrict['name'] ?? '—' }}</dd>
                <dt>Primary upazila</dt><dd>{{ $primaryUpazila['name'] ?? '—' }}</dd>
            @endif
        </dl>

        @if ($user->role === 'driver')
            <h2>Verified documents</h2>
            @if ($user->driverApplication)
                <p class="form-intro">Only you and authorized administrators can view your private documents.</p>
                <div class="document-grid">
                    @foreach (['profile_photo' => 'Profile photo', 'driving_license' => 'Driving licence', 'nid' => 'NID', 'ambulance_photo' => 'Ambulance photo', 'ambulance_license' => 'Ambulance licence'] as $key => $label)
                        <figure class="document-card">
                            <figcaption>{{ $label }}</figcaption>
                            <a href="{{ route('driver.profile.documents.show', $key) }}" target="_blank" rel="noopener">View document</a>
                        </figure>
                    @endforeach
                </div>
            @else
                <p class="form-intro">Verification documents are not available for this demo driver account.</p>
            @endif
            @if ($pendingChangeRequest)
                <p class="status-message">Your document/vehicle update request #{{ $pendingChangeRequest->id }} is awaiting admin approval. Your ambulance is temporarily unavailable until review; your current verified details remain active.</p>
            @endif
        @endif
    </main>
@endsection
