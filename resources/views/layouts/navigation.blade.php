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
                <a class="{{ request()->routeIs('dashboard', 'admin.dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                @if ($navigationRole === 'admin')
                    <a class="{{ request()->routeIs('dispatch.emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue @if ($adminActionCounts['requests'])<span class="nav-count" aria-label="{{ $adminActionCounts['requests'] }} pending">{{ $adminActionCounts['requests'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.driver-applications.*') ? 'is-active' : '' }}" href="{{ route('admin.driver-applications.index') }}">Driver applications @if ($adminActionCounts['applications'])<span class="nav-count" aria-label="{{ $adminActionCounts['applications'] }} pending">{{ $adminActionCounts['applications'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.driver-profile-updates.*') ? 'is-active' : '' }}" href="{{ route('admin.driver-profile-updates.index') }}">Profile updates @if ($adminActionCounts['profile_updates'])<span class="nav-count" aria-label="{{ $adminActionCounts['profile_updates'] }} pending">{{ $adminActionCounts['profile_updates'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.ambulances.*') ? 'is-active' : '' }}" href="{{ route('admin.ambulances.index') }}">Ambulances</a>
                    <a class="{{ request()->routeIs('admin.hospitals.*') ? 'is-active' : '' }}" href="{{ route('admin.hospitals.index') }}">Hospitals</a>
                    <a class="{{ request()->routeIs('admin.reports*') ? 'is-active' : '' }}" href="{{ route('admin.reports') }}">Reports</a>
                @elseif ($navigationRole === 'dispatcher')
                    <a class="{{ request()->routeIs('dispatch.emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a>
                @elseif (in_array($navigationRole, ['patient', 'citizen'], true))
                    <a class="{{ request()->routeIs('live-map') ? 'is-active' : '' }}" href="{{ route('live-map') }}">Live Map</a>
                    <a class="{{ request()->routeIs('emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('emergency-requests.index') }}">My requests</a>
                    <a class="{{ request()->routeIs('marketplace.*') ? 'is-active' : '' }}" href="{{ route('marketplace.index') }}">Find an ambulance</a>
                    <a class="{{ request()->routeIs('bookings.*') ? 'is-active' : '' }}" href="{{ route('bookings.index') }}">My bookings</a>
                @elseif ($navigationRole === 'driver')
                    <a class="{{ request()->routeIs('driver.bookings.*') ? 'is-active' : '' }}" href="{{ route('driver.bookings.index') }}">Booking requests</a>
                @endif
                @if (in_array($navigationRole, ['patient', 'citizen', 'driver'], true))
                    <a class="{{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.show') }}">My profile</a>
                @endif
                @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                <a id="notification-nav-link" class="{{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}" data-latest-id="{{ auth()->user()->notifications()->latest()->value('id') ?? '' }}" data-unread-count="{{ $unreadNotificationCount }}">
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
                <a class="{{ request()->routeIs('live-map') ? 'is-active' : '' }}" href="{{ route('live-map') }}" style="color: #dc2626; font-weight: 600;">Live Map</a>
                <a href="{{ url('/#services') }}">Services</a>
                <a href="{{ url('/#how-it-works') }}">How it works</a>
                <a href="{{ route('login') }}">Log in</a>
                <a class="app-nav-primary" href="{{ route('register.patient') }}">Create account</a>
            @endauth
        </div>
    </nav>
</header>
