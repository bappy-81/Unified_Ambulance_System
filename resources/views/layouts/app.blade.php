<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f7f9">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UEAS')</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('ueas-theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', savedTheme);
            if (savedTheme === 'dark') document.documentElement.classList.add('dark-theme');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('body-class')">
    @include('layouts.navigation')
    @include('layouts.flash-messages')
    @auth
        <p id="notification-toast" class="status-message" role="status" aria-live="polite" hidden>
            <span id="notification-toast-message"></span>
            <a id="notification-toast-link" href="{{ route('notifications.index') }}">{{ __('View notification') }}</a>
            <button id="notification-toast-dismiss" class="text-button" type="button">{{ __('Dismiss') }}</button>
        </p>
    @endauth
    <div class="app-page-content">
        @yield('content')
    </div>
    @include('layouts.footer')
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
    @auth
        <script>
            (function () {
                const notificationLink = document.getElementById('notification-nav-link');
                const unreadCount = document.getElementById('notification-unread-count');
                const toast = document.getElementById('notification-toast');
                const toastMessage = document.getElementById('notification-toast-message');
                const toastLink = document.getElementById('notification-toast-link');
                let latestNotificationId = notificationLink.dataset.latestId;
                let previousUnreadCount = Number(notificationLink.dataset.unreadCount);

                document.getElementById('notification-toast-dismiss').addEventListener('click', function () {
                    toast.hidden = true;
                });

                async function refreshNotifications() {
                    try {
                        const response = await fetch(@json(route('notifications.summary')), {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin'
                        });
                        if (!response.ok) {
                            throw new Error(`Notification check failed with status ${response.status}.`);
                        }
                        const summary = await response.json();
                        const hasNewNotification = summary.unread_count > previousUnreadCount
                            || (summary.latest && summary.latest.id !== latestNotificationId);
                        previousUnreadCount = summary.unread_count;
                        unreadCount.textContent = summary.unread_count ? `(${summary.unread_count})` : '';
                        if (summary.latest && hasNewNotification) {
                            latestNotificationId = summary.latest.id;
                            toastMessage.textContent = summary.latest.message;
                            toastLink.href = summary.latest.url;
                            toast.hidden = false;
                        }
                    } catch (error) {
                        console.error('Could not refresh notifications.', error);
                    }
                }

                setInterval(refreshNotifications, 10000);
            })();
        </script>
    @endauth
    @if (auth()->check() && auth()->user()->role === 'driver')
        <script>
            (function () {
                const availabilityForm = document.getElementById('availability-form');
                const availabilitySelect = document.getElementById('status');
                const latitudeInput = document.getElementById('latitude');
                const longitudeInput = document.getElementById('longitude');
                const sharingStatus = document.getElementById('location-sharing-status');
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                const currentStatus = @json(auth()->user()->ambulance?->status);
                let locationWatchId = null;
                let locationHeartbeatId = null;
                let lastLocationSentAt = 0;
                let latestPosition = null;
                let shutdownStarted = false;
                let screenWakeLock = null;
                let screenWakeLockRequest = null;

                async function keepScreenAwake() {
                    if (
                        !navigator.wakeLock
                        || document.visibilityState !== 'visible'
                        || screenWakeLock
                        || screenWakeLockRequest
                    ) {
                        return;
                    }

                    screenWakeLockRequest = navigator.wakeLock.request('screen')
                        .then((wakeLock) => {
                            screenWakeLock = wakeLock;
                            wakeLock.addEventListener('release', function () {
                                if (screenWakeLock === wakeLock) {
                                    screenWakeLock = null;
                                }
                            });
                        })
                        .catch((error) => {
                            console.warn('Could not keep the screen awake during location sharing.', error);
                        })
                        .finally(() => {
                            screenWakeLockRequest = null;
                        });

                    await screenWakeLockRequest;
                }

                function stopLocationWatch() {
                    if (locationWatchId !== null && navigator.geolocation) {
                        navigator.geolocation.clearWatch(locationWatchId);
                        locationWatchId = null;
                    }
                    if (locationHeartbeatId !== null) {
                        clearInterval(locationHeartbeatId);
                        locationHeartbeatId = null;
                    }
                    if (screenWakeLock) {
                        const wakeLock = screenWakeLock;
                        screenWakeLock = null;
                        wakeLock.release().catch((error) => {
                            console.warn('Could not release the screen wake lock.', error);
                        });
                    }
                }

                function turnAvailabilityOff(message) {
                    if (shutdownStarted) {
                        return;
                    }
                    shutdownStarted = true;
                    stopLocationWatch();
                    if (sharingStatus) {
                        sharingStatus.textContent = message;
                    }

                    if (availabilityForm) {
                        availabilitySelect.value = 'unavailable';
                        latitudeInput.value = '';
                        longitudeInput.value = '';
                        availabilityForm.submit();
                        return;
                    }

                    fetch(@json(route('driver.availability.update')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ status: 'unavailable' })
                    }).then((response) => {
                        if (!response.ok) {
                            console.error('Could not stop driver location sharing.', response.status);
                        }
                    }).catch((error) => {
                        console.error('Could not stop driver location sharing.', error);
                    });
                }

                function shareLocation(position) {
                    const now = Date.now();
                    if (now - lastLocationSentAt < 5000) {
                        return;
                    }
                    lastLocationSentAt = now;
                    fetch(@json(route('driver.location.update')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        })
                    }).then((response) => {
                        if (response.status === 409) {
                            stopLocationWatch();
                            if (sharingStatus) {
                                sharingStatus.textContent = 'Location sharing stopped because your ambulance is no longer available.';
                            }
                        } else if (!response.ok) {
                            turnAvailabilityOff('Location sharing stopped because your ambulance is no longer available.');
                        } else if (sharingStatus) {
                            sharingStatus.textContent = 'Sharing your live location with patient search.';
                        }
                    }).catch(() => {
                        turnAvailabilityOff('Location sharing stopped because the server could not receive your location.');
                    });
                }

                function startLocationWatch() {
                    if (!navigator.geolocation) {
                        turnAvailabilityOff('This browser does not support location sharing. Your ambulance is being set to unavailable.');
                        return;
                    }
                    keepScreenAwake();
                    if (sharingStatus) {
                        sharingStatus.textContent = 'Waiting for your device location...';
                    }
                    locationWatchId = navigator.geolocation.watchPosition(
                        function (position) {
                            latestPosition = position;
                            shareLocation(position);
                        },
                        () => turnAvailabilityOff('Location permission or GPS was disabled. Your ambulance is being set to unavailable.'),
                        { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
                    );
                    locationHeartbeatId = setInterval(function () {
                        if (latestPosition) {
                            shareLocation(latestPosition);
                        }
                    }, 15000);
                }

                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState !== 'visible' || (currentStatus !== 'available' && currentStatus !== 'booked')) {
                        return;
                    }

                    keepScreenAwake();
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            function (position) {
                                latestPosition = position;
                                lastLocationSentAt = 0;
                                shareLocation(position);
                            },
                            function (error) {
                                console.warn('Could not refresh driver location after returning to the browser.', error);
                            },
                            { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
                        );
                    }
                });

                if (availabilityForm) {
                    availabilitySelect.addEventListener('change', function () {
                        if (availabilitySelect.value === 'unavailable') {
                            stopLocationWatch();
                            latitudeInput.value = '';
                            longitudeInput.value = '';
                            availabilityForm.submit();
                        }
                    });
                    availabilityForm.addEventListener('submit', function (event) {
                        stopLocationWatch();
                        if (availabilitySelect.value !== 'available') {
                            latitudeInput.value = '';
                            longitudeInput.value = '';
                            return;
                        }

                        event.preventDefault();
                        if (!navigator.geolocation) {
                            turnAvailabilityOff('This browser does not support location sharing. Your ambulance is being set to unavailable.');
                            return;
                        }
                        sharingStatus.textContent = 'Requesting location permission...';
                        navigator.geolocation.getCurrentPosition(
                            function (position) {
                                latitudeInput.value = position.coords.latitude;
                                longitudeInput.value = position.coords.longitude;
                                availabilityForm.submit();
                            },
                            function () {
                                turnAvailabilityOff('Location permission is required. Your ambulance will remain unavailable.');
                            },
                            { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
                        );
                    });
                }

                if (currentStatus === 'available' || currentStatus === 'booked') {
                    startLocationWatch();
                }
            })();
        </script>
    @endif
</body>
</html>
