<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <span>{{ auth()->user()->name }} · Notifications</span>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <div class="page-heading"><div><p class="tagline">ACCOUNT UPDATES</p><h1>Notifications</h1></div></div>
        @if (session('success'))<p class="status-message">{{ session('success') }}</p>@endif
        <div class="notification-list">
            @forelse ($notifications as $notification)
                <article class="notification-card {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                    <div>
                        <p>{{ $notification->data['message'] ?? 'You have a new notification.' }}</p>
                        @if (! empty($notification->data['status']))
                            <span class="status-badge status-{{ $notification->data['status'] }}">{{ str_replace('_', ' ', ucfirst($notification->data['status'])) }}</span>
                        @endif
                        <p class="notification-time">{{ $notification->created_at->format('F j, Y H:i') }}</p>
                    </div>
                    <div class="notification-actions">
                        @if (! empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}">View request</a>
                        @endif
                        @unless ($notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button class="text-button" type="submit">Mark as read</button>
                            </form>
                        @endunless
                    </div>
                </article>
            @empty
                <p class="empty-state">You do not have any notifications yet.</p>
            @endforelse
        </div>
        {{ $notifications->links() }}
    </main>
</body>
</html>
