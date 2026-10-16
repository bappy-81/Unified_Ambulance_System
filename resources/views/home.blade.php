<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Unified Emergency Ambulance System</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

    <nav class="navbar">
        <h2>UEAS</h2>

        <div>
            <a href="/">Home</a>
            <a href="#services">Services</a>
            <a href="#about">About</a>
            <a href="#contact">Contact</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <form class="nav-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button" type="submit">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('admin.login') }}">Admin login</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <p class="tagline">UNIFIED EMERGENCY AMBULANCE SYSTEM</p>

            <h1>Every Second Matters.</h1>

            <p>
                A centralized platform for emergency requests,
                ambulance coordination and dispatch management.
            </p>

            <a href="#services" class="btn">
                Explore Services
            </a>
        </div>
    </section>

    <section id="services" class="services">
        <h2>Our Services</h2>

        <div class="service-container">
            <div class="service-card">
                <h3>Ambulance Management</h3>
                <p>Manage vehicles and their availability.</p>
            </div>

            <div class="service-card">
                <h3>Emergency Requests</h3>
                <p>Record and monitor emergency requests.</p>
            </div>

            <div class="service-card">
                <h3>Dispatch Management</h3>
                <p>Coordinate ambulances and assignments.</p>
            </div>
        </div>
    </section>

    <footer id="contact">
        <p>Unified Emergency Ambulance System</p>
        <p>Emergency coordination and monitoring platform</p>
    </footer>

</body>
</html>
