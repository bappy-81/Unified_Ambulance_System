@extends('layouts.app')

@section('title')
{{ $title }} | UEAS
@endsection

@section('content')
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
@endsection
