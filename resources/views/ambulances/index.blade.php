@extends('layouts.app')

@section('title')
Ambulances | UEAS
@endsection

@section('content')
<main class="management-page">
        <div class="page-heading">
            <div><p class="tagline">ADMINISTRATION</p><h1>Ambulances</h1></div>
            <a class="btn" href="{{ route('admin.ambulances.create') }}">Add ambulance</a>
        </div>
        <div class="table-scroll">
            <table class="management-table">
                <thead><tr><th>Vehicle number</th><th>Type</th><th>Status</th><th>Hospital</th><th>Coordinates</th><th>Active</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($ambulances as $ambulance)
                        <tr>
                            <td>{{ $ambulance->vehicle_number }}</td><td>{{ $ambulance->type }}</td><td>{{ ucfirst($ambulance->status) }}</td>
                            <td>{{ $ambulance->hospital?->name ?: '—' }}</td><td>{{ $ambulance->latitude ?? '—' }}, {{ $ambulance->longitude ?? '—' }}</td>
                            <td>{{ $ambulance->is_active ? 'Yes' : 'No' }}</td>
                            <td class="table-actions">
                                <a href="{{ route('admin.ambulances.show', $ambulance) }}">View</a>
                                <a href="{{ route('admin.ambulances.edit', $ambulance) }}">Edit</a>
                                @if ($ambulance->is_active)
                                    <form method="POST" action="{{ route('admin.ambulances.destroy', $ambulance) }}" data-confirm="Deactivate this ambulance? It will no longer appear in patient search.">@csrf @method('DELETE')<button class="text-button" type="submit">Deactivate</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No ambulances have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $ambulances->links() }}
    </main>
@endsection
