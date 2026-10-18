<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver applications | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('admin.dashboard') }}">← Admin dashboard</a>
        <div class="page-heading"><div><p class="tagline">ADMIN VERIFICATION</p><h1>Driver applications</h1></div><a class="btn" href="{{ route('admin.driver-profile-updates.index') }}">Profile/document updates</a></div>
        @if (session('status'))<p class="status-message">{{ session('status') }}</p>@endif
        <div class="table-scroll">
            <table class="management-table">
                <thead><tr><th>Applicant</th><th>Email</th><th>Mobile</th><th>Ambulance</th><th>Applied</th><th>Status</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>{{ $application->name }}</td><td>{{ $application->email }}</td><td>{{ $application->phone }}</td>
                            <td>{{ $application->vehicle_number }} · {{ $application->vehicle_type }}</td>
                            <td>{{ $application->created_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $application->status }}">{{ ucfirst($application->status) }}</span></td>
                            <td><a href="{{ route('admin.driver-applications.show', $application) }}">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No driver applications have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $applications->links() }}
    </main>
</body>
</html>
