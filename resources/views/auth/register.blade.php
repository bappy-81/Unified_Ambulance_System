@extends('layouts.app')

@section('title')
Create an account | UEAS
@endsection

@section('body-class', 'auth-page')

@section('content')
<main class="auth-card auth-choice-card">
        <a class="auth-brand" href="/">UEAS</a>
        <h1>Create an account</h1>
        <p class="auth-intro">Choose the type of account you want to create.</p>

        <div class="auth-choice-list">
            <a class="auth-choice" href="{{ route('register.patient') }}">
                <span class="auth-choice-icon" aria-hidden="true">P</span>
                <span><strong>Patient account</strong><small>Register and use the service right away</small></span>
                <span class="auth-choice-arrow" aria-hidden="true">›</span>
            </a>
            <a class="auth-choice" href="{{ route('register.driver') }}">
                <span class="auth-choice-icon" aria-hidden="true">D</span>
                <span><strong>Ambulance driver</strong><small>Apply with your details and documents for admin approval</small></span>
                <span class="auth-choice-arrow" aria-hidden="true">›</span>
            </a>
        </div>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </main>
@endsection
