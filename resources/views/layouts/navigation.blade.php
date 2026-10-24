<header class="app-header">
    <nav class="app-navbar" aria-label="Main navigation">
        <a class="app-brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">
            <span class="app-brand-mark" aria-hidden="true">✚</span>
            <span><strong>UEAS</strong><small>Unified Emergency Ambulance System</small></span>
        </a>
        <button class="app-nav-toggle" type="button" aria-expanded="false" aria-controls="app-navigation">
            <span class="sr-only">Toggle navigation</span>
            <span aria-hidden="true">☰</span>
        </button>
        <div class="app-navigation" id="app-navigation">
            @auth
                @php($navigationRole = auth()->user()->role)
                <a href="{{ route('dashboard') }}">Dashboard</a>
                @if ($navigationRole === 'admin')
                    <span class="app-nav-section">Operations</span>
                    <a href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue @if ($adminActionCounts['requests'])<span class="nav-count" aria-label="{{ $adminActionCounts['requests'] }} pending">{{ $adminActionCounts['requests'] }}</span>@endif</a>
                    <span class="app-nav-section">Verification</span>
                    <a href="{{ route('admin.driver-applications.index') }}">Driver applications @if ($adminActionCounts['applications'])<span class="nav-count" aria-label="{{ $adminActionCounts['applications'] }} pending">{{ $adminActionCounts['applications'] }}</span>@endif</a>
                    <a href="{{ route('admin.driver-profile-updates.index') }}">Profile updates @if ($adminActionCounts['profile_updates'])<span class="nav-count" aria-label="{{ $adminActionCounts['profile_updates'] }} pending">{{ $adminActionCounts['profile_updates'] }}</span>@endif</a>
                    <span class="app-nav-section">Fleet</span>
                    <a href="{{ route('admin.ambulances.index') }}">Ambulances</a>
                    <a href="{{ route('admin.hospitals.index') }}">Hospitals</a>
                    <span class="app-nav-section">Analytics</span>
                    <a href="{{ route('admin.reports') }}">Reports</a>
                @elseif ($navigationRole === 'dispatcher')
                    <a href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a>
                @elseif (in_array($navigationRole, ['patient', 'citizen'], true))
                    <a href="{{ route('emergency-requests.index') }}">My requests</a>
                    <a href="{{ route('marketplace.index') }}">Find an ambulance</a>
                    <a href="{{ route('live-map.index') }}">Live map</a>
                    <a href="{{ route('bookings.index') }}">My bookings</a>
                @elseif ($navigationRole === 'driver')
                    <a href="{{ route('driver.bookings.index') }}">Booking requests</a>
                @endif
                @if (in_array($navigationRole, ['patient', 'citizen', 'driver'], true))
                    <a href="{{ route('profile.show') }}">My profile</a>
                @endif
                @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                <a id="notification-nav-link" href="{{ route('notifications.index') }}" data-latest-id="{{ auth()->user()->notifications()->latest()->value('id') ?? '' }}" data-unread-count="{{ $unreadNotificationCount }}">
                    Notifications
                    <span id="notification-unread-count">{{ $unreadNotificationCount ? '('.$unreadNotificationCount.')' : '' }}</span>
                </a>
                <span class="app-nav-user">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" data-confirm="Are you sure you want to log out?">
                    @csrf
                    <button class="app-nav-logout" type="submit">Log out</button>
                </form>
            @else
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ route('live-map.index') }}">Live map</a>
                <a href="{{ url('/#services') }}">Services</a>
                <a href="{{ url('/#how-it-works') }}">How it works</a>
                <a href="{{ route('login') }}">Log in</a>
                <a class="app-nav-primary" href="{{ route('register.patient') }}">Create account</a>
            @endauth
        </div>
    </nav>
</header>
