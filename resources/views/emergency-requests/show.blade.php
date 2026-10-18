<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency request #{{ $emergencyRequest->id }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            @if (auth()->user()->role === 'citizen')
                <a href="{{ route('emergency-requests.index') }}">My requests</a>
            @else
                <a href="{{ route('dispatch.emergency-requests.index') }}">Review queue</a>
            @endif
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <a class="back-link" href="{{ auth()->user()->role === 'citizen' ? route('emergency-requests.index') : route('dispatch.emergency-requests.index') }}">← {{ auth()->user()->role === 'citizen' ? 'My requests' : 'Review queue' }}</a>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="page-heading">
            <div><p class="tagline">REQUEST TRACKING</p><h1>Emergency request #{{ $emergencyRequest->id }}</h1></div>
            <span class="status-badge status-{{ $emergencyRequest->status }}">{{ ucfirst($emergencyRequest->status) }}</span>
        </div>
        <p class="form-intro">Submitted {{ $emergencyRequest->created_at->format('F j, Y \a\t H:i') }}. A dispatcher will review this request.</p>
        <dl class="details-grid emergency-details">
            <dt>Caller</dt><dd>{{ $emergencyRequest->caller_name }}</dd>
            <dt>Phone</dt><dd>{{ $emergencyRequest->phone }}</dd>
            <dt>Emergency type</dt><dd>{{ $emergencyRequest->emergency_type }}</dd>
            <dt>Patient count</dt><dd>{{ $emergencyRequest->patient_count ?? 'Not specified' }}</dd>
            <dt>Pickup address</dt><dd>{{ $emergencyRequest->pickup_address }}</dd>
            <dt>Pickup coordinates</dt><dd>{{ $emergencyRequest->latitude ?? '—' }}, {{ $emergencyRequest->longitude ?? '—' }}</dd>
            <dt>Destination hospital</dt><dd>{{ $emergencyRequest->destinationHospital?->name ?: 'Not selected' }}</dd>
            <dt>Additional notes</dt><dd>{{ $emergencyRequest->notes ?: 'None' }}</dd>
        </dl>
    </main>
</body>
</html>
