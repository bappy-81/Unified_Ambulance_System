<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver profile updates | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('admin.dashboard') }}">← Admin dashboard</a>
        <div class="page-heading"><div><p class="tagline">ADMIN VERIFICATION</p><h1>Driver profile updates</h1></div><a class="secondary-button" href="{{ route('admin.driver-applications.index') }}">Driver applications</a></div>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="table-scroll">
            <table class="management-table">
                <thead><tr><th>Driver</th><th>Email</th><th>Requested changes</th><th>Submitted</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                    @forelse ($changeRequests as $changeRequest)
                        <tr>
                            <td>{{ $changeRequest->user->name }}</td><td>{{ $changeRequest->user->email }}</td>
                            <td>
                                @if ($changeRequest->vehicle_number)Vehicle number @endif
                                @if ($changeRequest->vehicle_type) Vehicle type @endif
                                @foreach (['profile_photo_path' => 'Profile photo', 'driving_license_photo_path' => 'Driving licence', 'nid_photo_path' => 'NID', 'ambulance_photo_path' => 'Ambulance photo', 'ambulance_license_photo_path' => 'Ambulance licence'] as $column => $label)
                                    @if ($changeRequest->{$column}) {{ $label }} @endif
                                @endforeach
                            </td>
                            <td>{{ $changeRequest->created_at->format('Y-m-d H:i') }}</td>
                            <td><span class="status-badge status-{{ $changeRequest->status }}">{{ ucfirst($changeRequest->status) }}</span></td>
                            <td><a href="{{ route('admin.driver-profile-updates.show', $changeRequest) }}">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No driver profile update requests have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $changeRequests->links() }}
    </main>
</body>
</html>
