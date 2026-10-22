@extends('layouts.app')

@section('title')
Notifications | UEAS
@endsection

@section('content')
<main class="management-page">
        <div class="page-heading"><div><p class="tagline">ACCOUNT UPDATES</p><h1>Notifications</h1></div></div>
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
@endsection
