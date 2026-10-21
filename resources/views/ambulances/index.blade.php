<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambulances | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('admin.dashboard') }}">UEAS Admin</a>
        <div class="workspace-nav">
            <a href="{{ route('admin.hospitals.index') }}">Hospitals</a>
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <div class="page-heading">
            <div><p class="tagline">ADMINISTRATION</p><h1>Ambulances</h1></div>
            <a class="btn" href="{{ route('admin.ambulances.create') }}">Add ambulance</a>
        </div>
        @if (session('status'))<p class="status-message">{{ session('status') }}</p>@endif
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
                                    <form method="POST" action="{{ route('admin.ambulances.destroy', $ambulance) }}">@csrf @method('DELETE')<button class="text-button" type="submit">Deactivate</button></form>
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
</body>
</html>
