<?php

namespace App\Providers;

use App\Models\DriverApplication;
use App\Models\DriverProfileChangeRequest;
use App\Models\EmergencyRequest;
use App\Models\TripCancellationRequest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.navigation', function ($view): void {
            if (! auth()->check() || auth()->user()->role !== 'admin') {
                return;
            }

            $view->with('adminActionCounts', [
                'requests' => EmergencyRequest::where('status', 'pending')->count(),
                'applications' => DriverApplication::where('status', 'pending')->count(),
                'profile_updates' => DriverProfileChangeRequest::where('status', 'pending')->count(),
                'cancellations' => TripCancellationRequest::where('status', 'pending')->count(),
            ]);
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(
                Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip())
            );
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by(
                Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip())
            );
        });

        RateLimiter::for('driver-application', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
