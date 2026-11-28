<header class="app-header">
    <nav class="app-navbar" aria-label="{{ __('Main navigation') }}">
        <a class="app-brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">
            <span class="app-brand-mark" aria-hidden="true">✚</span>
            <span><strong>UEAS</strong><small>{{ __('Unified Emergency Ambulance System') }}</small></span>
        </a>
        <button class="app-nav-toggle" type="button" aria-expanded="false" aria-controls="app-navigation">
            <span class="sr-only">{{ __('Toggle navigation') }}</span>
            <span aria-hidden="true">☰</span>
        </button>
        <div class="app-navigation" id="app-navigation">
            @auth
                @php($navigationRole = auth()->user()->role)
                <a class="{{ request()->routeIs('dashboard', 'admin.dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                @if ($navigationRole === 'admin')
                    <a class="{{ request()->routeIs('dispatch.emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('dispatch.emergency-requests.index') }}">{{ __('Dispatch queue') }} @if ($adminActionCounts['requests'])<span class="nav-count" aria-label="{{ $adminActionCounts['requests'] }} pending">{{ $adminActionCounts['requests'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.driver-applications.*') ? 'is-active' : '' }}" href="{{ route('admin.driver-applications.index') }}">{{ __('Driver applications') }} @if ($adminActionCounts['applications'])<span class="nav-count" aria-label="{{ $adminActionCounts['applications'] }} pending">{{ $adminActionCounts['applications'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.driver-profile-updates.*') ? 'is-active' : '' }}" href="{{ route('admin.driver-profile-updates.index') }}">{{ __('Profile updates') }} @if ($adminActionCounts['profile_updates'])<span class="nav-count" aria-label="{{ $adminActionCounts['profile_updates'] }} pending">{{ $adminActionCounts['profile_updates'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.cancellation-requests.*') ? 'is-active' : '' }}" href="{{ route('admin.cancellation-requests.index') }}">{{ __('Cancellation requests') }} @if ($adminActionCounts['cancellations'])<span class="nav-count" aria-label="{{ $adminActionCounts['cancellations'] }} pending">{{ $adminActionCounts['cancellations'] }}</span>@endif</a>
                    <a class="{{ request()->routeIs('admin.ambulances.*') ? 'is-active' : '' }}" href="{{ route('admin.ambulances.index') }}">{{ __('Ambulances') }}</a>
                    <a class="{{ request()->routeIs('admin.hospitals.*') ? 'is-active' : '' }}" href="{{ route('admin.hospitals.index') }}">{{ __('Hospitals') }}</a>
                    <a class="{{ request()->routeIs('admin.reports*') ? 'is-active' : '' }}" href="{{ route('admin.reports') }}">{{ __('Reports') }}</a>
                @elseif ($navigationRole === 'dispatcher')
                    <a class="{{ request()->routeIs('dispatch.emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('dispatch.emergency-requests.index') }}">{{ __('Dispatch queue') }}</a>
                @elseif (in_array($navigationRole, ['patient', 'citizen'], true))
                    <a class="{{ request()->routeIs('live-map') ? 'is-active' : '' }}" href="{{ route('live-map') }}">{{ __('Live Map') }}</a>
                    <a class="{{ request()->routeIs('emergency-requests.*') ? 'is-active' : '' }}" href="{{ route('emergency-requests.index') }}">{{ __('My requests') }}</a>
                    <a class="{{ request()->routeIs('marketplace.*') ? 'is-active' : '' }}" href="{{ route('marketplace.index') }}">{{ __('Find an ambulance') }}</a>
                    <a class="{{ request()->routeIs('bookings.*') ? 'is-active' : '' }}" href="{{ route('bookings.index') }}">{{ __('My bookings') }}</a>
                @elseif ($navigationRole === 'driver')
                    <a class="{{ request()->routeIs('driver.bookings.*') ? 'is-active' : '' }}" href="{{ route('driver.bookings.index') }}">{{ __('Booking requests') }}</a>
                @endif
                @if (in_array($navigationRole, ['patient', 'citizen', 'driver'], true))
                    <a class="{{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.show') }}">{{ __('My profile') }}</a>
                @endif
                @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                <a id="notification-nav-link" class="{{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}" data-latest-id="{{ auth()->user()->notifications()->latest()->value('id') ?? '' }}" data-unread-count="{{ $unreadNotificationCount }}">
                    {{ __('Notifications') }}
                    <span id="notification-unread-count">{{ $unreadNotificationCount ? '('.$unreadNotificationCount.')' : '' }}</span>
                </a>
                <span class="app-nav-user">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" data-confirm="{{ __('Are you sure you want to log out?') }}">
                    @csrf
                    <button class="app-nav-logout" type="submit">{{ __('Log out') }}</button>
                </form>
            @else
                <a href="{{ url('/') }}">{{ __('Home') }}</a>
                <a class="{{ request()->routeIs('live-map') ? 'is-active' : '' }}" href="{{ route('live-map') }}" style="color: #dc2626; font-weight: 600;">{{ __('Live Map') }}</a>
                <a href="{{ url('/#services') }}">{{ __('Services') }}</a>
                <a href="{{ url('/#how-it-works') }}">{{ __('How it works') }}</a>
                <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                <a class="app-nav-primary" href="{{ route('register.patient') }}">{{ __('Create account') }}</a>
            @endauth

            {{-- Clean Dark/Light Theme Toggle --}}
            <button type="button" id="theme-toggle-btn" class="theme-toggle-btn" aria-label="{{ __('Toggle Dark/Light Mode') }}" title="{{ __('Toggle Dark/Light Mode') }}">
                <span class="theme-icon theme-icon-moon" aria-hidden="true">🌙</span>
                <span class="theme-icon theme-icon-sun" aria-hidden="true">☀️</span>
                <span class="theme-toggle-label sr-only">{{ __('Toggle Theme') }}</span>
            </button>

            {{-- Clean Language Switcher (EN | বাংলা) toggle --}}
            <div class="app-lang-switcher" aria-label="{{ __('Language Switcher') }}">
                <a href="{{ route('language.switch', 'en') }}" class="lang-switch-btn {{ app()->getLocale() === 'en' ? 'is-active' : '' }}" title="English" aria-label="Switch to English">EN</a>
                <span class="lang-switch-divider" aria-hidden="true">|</span>
                <a href="{{ route('language.switch', 'bn') }}" class="lang-switch-btn {{ app()->getLocale() === 'bn' ? 'is-active' : '' }}" title="বাংলা" aria-label="বাংলা ভাষায় পরিবর্তন করুন">বাংলা</a>
            </div>
        </div>
    </nav>
</header>
