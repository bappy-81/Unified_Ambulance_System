<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $ambulance->vehicle_number }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('admin.ambulances.index') }}">← Ambulances</a>
        <div class="page-heading"><div><p class="tagline">AMBULANCE DETAILS</p><h1>{{ $ambulance->vehicle_number }}</h1></div><a class="btn" href="{{ route('admin.ambulances.edit', $ambulance) }}">Edit ambulance</a></div>
        @if (session('status'))<p class="status-message">{{ session('status') }}</p>@endif
        <dl class="details-grid">
            <dt>Type</dt><dd>{{ $ambulance->type }}</dd><dt>Status</dt><dd>{{ ucfirst($ambulance->status) }}</dd>
            <dt>Hospital</dt><dd>{{ $ambulance->hospital?->name ?: 'Not assigned' }}</dd>
            <dt>Coordinates</dt><dd>{{ $ambulance->latitude ?? '—' }}, {{ $ambulance->longitude ?? '—' }}</dd>
            <dt>Active</dt><dd>{{ $ambulance->is_active ? 'Yes' : 'No' }}</dd>
        </dl>
    </main>
</body>
</html>
