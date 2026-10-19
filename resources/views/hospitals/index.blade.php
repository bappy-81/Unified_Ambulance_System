@extends('layouts.app')

@section('title')
Hospitals | UEAS
@endsection

@section('content')
<main class="management-page">
        <div class="page-heading">
            <div><p class="tagline">ADMINISTRATION</p><h1>Hospitals</h1></div>
            <a class="btn" href="{{ route('admin.hospitals.create') }}">Add hospital</a>
        </div>
        <div class="table-scroll">
            <table class="management-table">
                <thead><tr><th>Name</th><th>Address</th><th>Phone</th><th>Ambulances</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($hospitals as $hospital)
                        <tr>
                            <td>{{ $hospital->name }}</td><td>{{ $hospital->address }}</td><td>{{ $hospital->phone ?: '—' }}</td>
                            <td>{{ $hospital->ambulances_count }}</td><td>{{ $hospital->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="table-actions">
                                <a href="{{ route('admin.hospitals.show', $hospital) }}">View</a>
                                <a href="{{ route('admin.hospitals.edit', $hospital) }}">Edit</a>
                                @if ($hospital->is_active)
                                    <form method="POST" action="{{ route('admin.hospitals.destroy', $hospital) }}">@csrf @method('DELETE')<button class="text-button" type="submit">Deactivate</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No hospitals have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $hospitals->links() }}
    </main>
@endsection
