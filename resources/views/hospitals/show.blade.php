@extends('layouts.app')

@section('title')
{{ $hospital->name }} | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.hospitals.index') }}">← Hospitals</a>
        <div class="page-heading"><div><p class="tagline">HOSPITAL DETAILS</p><h1>{{ $hospital->name }}</h1></div><a class="btn" href="{{ route('admin.hospitals.edit', $hospital) }}">Edit hospital</a></div>
        <dl class="details-grid">
            <dt>Address</dt><dd>{{ $hospital->address }}</dd><dt>Phone</dt><dd>{{ $hospital->phone ?: '—' }}</dd>
            <dt>Coordinates</dt><dd>{{ $hospital->latitude ?? '—' }}, {{ $hospital->longitude ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $hospital->is_active ? 'Active' : 'Inactive' }}</dd>
        </dl>
        <h2>Assigned ambulances</h2>
        <ul class="related-list">
            @forelse ($hospital->ambulances as $ambulance)
                <li><a href="{{ route('admin.ambulances.show', $ambulance) }}">{{ $ambulance->vehicle_number }}</a> — {{ ucfirst($ambulance->status) }}{{ $ambulance->is_active ? '' : ' (inactive)' }}</li>
            @empty
                <li>No ambulances assigned.</li>
            @endforelse
        </ul>
    </main>
@endsection
