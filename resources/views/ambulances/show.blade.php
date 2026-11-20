@extends('layouts.app')

@section('title')
{{ $ambulance->vehicle_number }} | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.ambulances.index') }}">← Ambulances</a>
        <div class="page-heading"><div><p class="tagline">AMBULANCE DETAILS</p><h1>{{ $ambulance->vehicle_number }}</h1></div><a class="btn" href="{{ route('admin.ambulances.edit', $ambulance) }}">Edit ambulance</a></div>
        <dl class="details-grid">
            <dt>Type</dt><dd>{{ $ambulance->type }}</dd><dt>Status</dt><dd>{{ ucfirst($ambulance->status) }}</dd>
            <dt>Hospital</dt><dd>{{ $ambulance->hospital?->name ?: 'Not assigned' }}</dd>
            <dt>Driver</dt><dd>{{ $ambulance->driver ? $ambulance->driver->name.' ('.$ambulance->driver->email.')' : 'No driver assigned' }}</dd>
            <dt>Service area</dt><dd>{{ $ambulance->primary_district_id ? ucfirst($ambulance->primary_district_id).' / '.ucfirst($ambulance->primary_upazila_id) : 'Not assigned' }}</dd>
            <dt>Coordinates</dt><dd>{{ $ambulance->latitude ?? '—' }}, {{ $ambulance->longitude ?? '—' }}</dd>
            <dt>Active</dt><dd>{{ $ambulance->is_active ? 'Yes' : 'No' }}</dd>
            @if ($ambulance->ambulance_photo_path)
                <dt>Photo</dt><dd><a class="btn-sm" href="{{ route('admin.ambulances.photo', $ambulance) }}" target="_blank">View photo</a></dd>
            @endif
        </dl>
    </main>
@endsection
