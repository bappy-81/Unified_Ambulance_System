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
        <a class="workspace-brand" href="/">UEAS</a>
        <div class="workspace-nav">
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.hospitals.index') }}">Hospitals</a>
                <a href="{{ route('admin.ambulances.index') }}">Ambulances</a>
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
            </div>
        @endif
        <a class="btn" href="/">Back to home</a>
    </main>
</body>
</html>
