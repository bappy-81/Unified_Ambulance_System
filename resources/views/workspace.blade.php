<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
            <a href="{{ route('notifications.index') }}">
                Notifications
                @if ($unreadNotificationCount)
                    ({{ $unreadNotificationCount }})
                @endif
            </a>
            @if (in_array(auth()->user()->role, ['patient', 'citizen', 'driver'], true))
                <a href="{{ route('profile.show') }}">My profile</a>
            @endif
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.hospitals.index') }}">Hospitals</a>
                <a href="{{ route('admin.ambulances.index') }}">Ambulances</a>
                <a href="{{ route('admin.reports') }}">Reports</a>
                <a href="{{ route('dispatch.emergency-requests.index') }}">Emergency requests</a>
                <a href="{{ route('admin.driver-applications.index') }}">Driver applications</a>
            @elseif (auth()->user()->role === 'dispatcher')
                <a href="{{ route('dispatch.emergency-requests.index') }}">Emergency requests</a>
            @elseif (auth()->user()->role === 'citizen' || auth()->user()->role === 'patient')
                <a href="{{ route('marketplace.index') }}">Find an ambulance</a>
                <a href="{{ route('bookings.index') }}">My bookings</a>
            @elseif (auth()->user()->role === 'driver')
                <a href="{{ route('driver.bookings.index') }}">Booking requests</a>
            @endif
            <span>{{ auth()->user()->name }} · {{ str_replace('_', ' ', ucfirst(auth()->user()->role)) }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="link-button" type="submit">Log out</button>
            </form>
        </div>
    </nav>

    <main class="workspace">
        <p class="tagline">UNIFIED EMERGENCY AMBULANCE SYSTEM</p>
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
        @if (auth()->user()->role === 'admin')
            <div class="management-actions">
                <a class="btn" href="{{ route('admin.hospitals.index') }}">Manage hospitals</a>
                <a class="btn" href="{{ route('admin.ambulances.index') }}">Manage ambulances</a>
                <a class="btn" href="{{ route('dispatch.emergency-requests.index') }}">Review emergency requests</a>
                <a class="btn" href="{{ route('admin.driver-applications.index') }}">Verify driver applications</a>
                <a class="btn" href="{{ route('admin.driver-profile-updates.index') }}">Review driver profile updates</a>
            </div>
        @elseif (auth()->user()->role === 'dispatcher')
            <a class="btn" href="{{ route('dispatch.emergency-requests.index') }}">Review emergency requests</a>
        @elseif (auth()->user()->role === 'citizen' || auth()->user()->role === 'patient')
            <div class="management-actions">
                <a class="btn" href="{{ route('emergency-requests.create') }}">Request an ambulance</a>
                <a class="btn" href="{{ route('emergency-requests.index') }}">Track my requests</a>
                <a class="btn" href="{{ route('marketplace.index') }}">Find an available ambulance</a>
                <a class="btn" href="{{ route('bookings.index') }}">My bookings</a>
            </div>
        @elseif (auth()->user()->role === 'driver')
            <div class="management-actions">
                <a class="btn" href="{{ route('profile.show') }}">View my profile</a>
                <a class="btn" href="{{ route('driver.bookings.index') }}">View booking requests</a>
            </div>
        @endif
    </main>
</body>
</html>
