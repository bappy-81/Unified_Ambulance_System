<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f9f7">

    <title>{{ __('Unified Emergency Ambulance System') }}</title>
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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="landing-page">
    <header class="landing-header">
        <nav class="landing-nav" aria-label="{{ __('Main navigation') }}">
            <a class="landing-brand" href="/" aria-label="UEAS home">
                <span class="landing-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M3 12h4l2.1-5 4.1 10 2.1-5H21" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span><strong>UEAS</strong><small>{{ __('Unified Emergency Ambulance System') }}</small></span>
            </a>

            <div class="landing-nav-links">
                <a class="landing-nav-current" href="/">{{ __('Home') }}</a>
                <a href="{{ route('live-map') }}" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; color: #dc2626;"><span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#10b981;"></span> {{ __('Live Map') }}</a>
                <a href="#services">{{ __('Services') }}</a>
                <a href="#how-it-works">{{ __('How it works') }}</a>
                @auth
                    <a class="landing-button landing-button-primary landing-nav-action" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                    <form method="POST" action="{{ route('logout') }}" data-confirm="{{ __('Are you sure you want to log out?') }}">
                        @csrf
                        <button class="landing-nav-login" type="submit">{{ __('Log out') }}</button>
                    </form>
                @else
                    <a class="landing-nav-login" href="{{ route('login') }}">{{ __('Log in') }}</a>
                    <a class="landing-button landing-button-primary landing-nav-action" href="{{ route('register') }}">{{ __('Create account') }}</a>
                @endauth

                {{-- Clean Dark/Light Theme Toggle --}}
                <button type="button" class="theme-toggle-btn landing-theme-toggle" aria-label="{{ __('Toggle Dark/Light Mode') }}" title="{{ __('Toggle Dark/Light Mode') }}">
                    <span class="theme-icon theme-icon-moon" aria-hidden="true">🌙</span>
                    <span class="theme-icon theme-icon-sun" aria-hidden="true">☀️</span>
                    <span class="theme-toggle-label sr-only">{{ __('Toggle Theme') }}</span>
                </button>

                {{-- Clean Language Switcher (EN | বাংলা) toggle --}}
                <div class="app-lang-switcher landing-lang-switcher" aria-label="{{ __('Language Switcher') }}">
                    <a href="{{ route('language.switch', 'en') }}" class="lang-switch-btn {{ app()->getLocale() === 'en' ? 'is-active' : '' }}" title="English" aria-label="Switch to English">EN</a>
                    <span class="lang-switch-divider" aria-hidden="true">|</span>
                    <a href="{{ route('language.switch', 'bn') }}" class="lang-switch-btn {{ app()->getLocale() === 'bn' ? 'is-active' : '' }}" title="বাংলা" aria-label="বাংলা ভাষায় পরিবর্তন করুন">বাংলা</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="landing-hero">
            <div class="landing-hero-inner">
                <div class="landing-hero-copy">
                    <p class="landing-eyebrow">{{ __('UNIFIED EMERGENCY AMBULANCE SYSTEM') }}</p>
                    <h1>{{ __('Every Second') }}<br>{{ __('Matters!') }}</h1>
                    <p class="landing-hero-description">
                        {{ __('A centralized platform for emergency requests, ambulance coordination and dispatch management.') }}
                    </p>
                    <div class="landing-actions" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                        <button type="button" class="emergency-sos-pulse-btn js-open-emergency-sos-modal" aria-label="{{ __('1-TAP EMERGENCY SOS') }}">
                            <span class="sos-icon-pulse">🚨</span>
                            <span class="sos-text">
                                <strong>{{ __('1-TAP EMERGENCY SOS') }}</strong>
                                <small>{{ __('Instant Nearest Ambulance Cascade') }}</small>
                            </span>
                        </button>
                        <a class="landing-button" href="{{ route('live-map') }}" style="background: #dc2626; color: #ffffff; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.35);">
                            <span style="display:inline-block; width:9px; height:9px; border-radius:50%; background:#10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.4);"></span>
                            <span>{{ __('Live Ambulance Map') }}</span>
                            <span aria-hidden="true">📍</span>
                        </a>
                        <a class="landing-button landing-button-light" href="{{ route('marketplace.index') }}">
                            {{ __('Find an ambulance') }} <span aria-hidden="true">→</span>
                        </a>
                    </div>
                    <ul class="landing-trust-list" aria-label="Service principles">
                        <li><span aria-hidden="true">✓</span> {{ __('Patient focused') }}</li>
                        <li><span aria-hidden="true">✓</span> {{ __('Connected care') }}</li>
                    </ul>
                </div>

                <figure class="landing-hero-visual">
                    <img
                        src="{{ asset('images/ambulance-hero.png') }}"
                        alt="Ambulance ready to respond"
                        fetchpriority="high"
                    >
                    <figcaption class="landing-visual-caption">
                        <span class="landing-caption-icon" aria-hidden="true">✚</span>
                        <span><strong>{{ __('One system. Better coordination.') }}</strong><small>{{ __('For patients, drivers and administrators.') }}</small></span>
                        <span class="landing-caption-arrow" aria-hidden="true">↗</span>
                    </figcaption>
                </figure>
            </div>
        </section>

        <section class="landing-services" id="services">
            <div class="landing-section-heading">
                <div>
                    <p class="landing-eyebrow">{{ __('OUR SERVICES') }}</p>
                    <h2>{{ __('Built around the people in care.') }}</h2>
                </div>
                <p>{{ __('Three connected roles. One place to make ambulance coordination simpler.') }}</p>
            </div>

            <div class="landing-service-grid">
                <article class="landing-service-card">
                    <span class="landing-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 7h11v11H3zM14 11h4l3 3v4h-7zM7 18a2 2 0 1 0 0 .01M18 18a2 2 0 1 0 0 .01" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <p class="landing-card-label">{{ __('For patients') }}</p>
                    <h3>{{ __('Emergency Requests') }}</h3>
                    <p>{{ __('Record and monitor emergency requests.') }}</p>
                    <a href="{{ route('marketplace.index') }}">{{ __('Find an ambulance') }} <span aria-hidden="true">→</span></a>
                </article>

                <article class="landing-service-card">
                    <span class="landing-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM5 20a7 7 0 0 1 14 0M3 4h18v16H3z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <p class="landing-card-label">{{ __('For ambulance drivers') }}</p>
                    <h3>{{ __('Ambulance Management') }}</h3>
                    <p>{{ __('Manage vehicles and their availability.') }}</p>
                    <a href="{{ route('login', ['type' => 'driver']) }}">{{ __('Driver log in') }} <span aria-hidden="true">→</span></a>
                </article>

                <article class="landing-service-card">
                    <span class="landing-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 4h16v16H4zM4 10h16M10 20V10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <p class="landing-card-label">{{ __('For administrators') }}</p>
                    <h3>{{ __('Dispatch Management') }}</h3>
                    <p>{{ __('Coordinate ambulances and assignments.') }}</p>
                    <a href="{{ route('admin.login') }}">{{ __('Admin log in') }} <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </section>

        <section class="landing-how" id="how-it-works">
            <div class="landing-how-inner">
                <div class="landing-how-heading">
                    <div>
                        <p class="landing-eyebrow">{{ __('HOW IT WORKS') }}</p>
                        <h2>{{ __('A simple start to connected care.') }}</h2>
                    </div>
                    <p><span aria-hidden="true">♧</span> {{ __('Your journey with UEAS') }}</p>
                </div>
                <ol class="landing-steps">
                    <li>
                        <span class="landing-step-number">01</span>
                        <h3>{{ __('Choose your account') }}</h3>
                        <p>{{ __('Select Patient to find and book an ambulance, or choose your driver or admin account.') }}</p>
                    </li>
                    <li>
                        <span class="landing-step-number">02</span>
                        <h3>{{ __('Log in or create an account') }}</h3>
                        <p>{{ __('Use your email and password to access the workspace that matches your role.') }}</p>
                    </li>
                    <li>
                        <span class="landing-step-number">03</span>
                        <h3>{{ __('Take the next step') }}</h3>
                        <p>{{ __('Find an ambulance as a patient, manage bookings as a driver, or administer the system.') }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section class="landing-cta" id="about">
            <div>
                <p class="landing-cta-label">{{ __('YOUR NEXT STEP') }}</p>
                <h2>{{ __('Care starts with a connection.') }}</h2>
                <p>{{ __('Create your account or log in to continue with UEAS.') }}</p>
            </div>
            <div class="landing-actions">
                <a class="landing-button landing-button-primary" href="{{ route('register') }}">{{ __('Create account') }} <span aria-hidden="true">→</span></a>
                <a class="landing-button landing-button-light" href="{{ route('login') }}">{{ __('Log in') }}</a>
            </div>
        </section>
    </main>

    <footer class="landing-footer" id="contact">
        <div class="landing-footer-main">
            <div class="landing-footer-about">
                <a class="landing-brand" href="/" aria-label="UEAS home">
                    <span class="landing-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 12h4l2.1-5 4.1 10 2.1-5H21" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><strong>UEAS</strong><small>{{ __('Unified Emergency Ambulance System') }}</small></span>
                </a>
                <p>{{ __('Bringing patients, ambulance drivers and administrators together for better coordination.') }}</p>
            </div>
            <div class="landing-footer-links">
                <h2>{{ __('Explore UEAS') }}</h2>
                <a href="/">{{ __('Home') }}</a>
                <a href="#services">{{ __('Services') }}</a>
                <a href="#how-it-works">{{ __('How it works') }}</a>
            </div>
            <div class="landing-footer-links">
                <h2>{{ __('Your account') }}</h2>
                <a href="{{ route('register.patient') }}">{{ __('Patient account') }}</a>
                <a href="{{ route('login', ['type' => 'driver']) }}">{{ __('Ambulance driver log in') }}</a>
                <a href="{{ route('admin.login') }}">{{ __('Admin log in') }}</a>
            </div>
        </div>
        <p class="landing-emergency-note"><span aria-hidden="true">ⓘ</span> {{ __('If someone is in immediate danger, contact your local emergency services directly.') }}</p>
        <div class="landing-footer-bottom"><span>© {{ date('Y') }} UEAS. {{ __('All rights reserved.') }}</span><span>{{ __('Unified Emergency Ambulance System') }}</span></div>
    </footer>
    @include('components.emergency-sos-modal')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
