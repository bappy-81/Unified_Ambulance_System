<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospitals | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('admin.dashboard') }}">UEAS Admin</a>
        <div class="workspace-nav">
            <a href="{{ route('admin.ambulances.index') }}">Ambulances</a>
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <div class="page-heading">
            <div><p class="tagline">ADMINISTRATION</p><h1>Hospitals</h1></div>
            <a class="btn" href="{{ route('admin.hospitals.create') }}">Add hospital</a>
        </div>
        @if (session('status'))<p class="status-message">{{ session('status') }}</p>@endif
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
</body>
</html>
