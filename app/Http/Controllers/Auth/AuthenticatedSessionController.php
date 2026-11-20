<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        $accountType = $request->query('type');

        return view('auth.login', [
            'accountType' => in_array($accountType, ['patient', 'driver'], true) ? $accountType : null,
        ]);
    }

    public function createAdmin(): View
    {
        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_type' => ['required', 'in:patient,driver'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = Auth::user();
        $allowedRoles = $validated['account_type'] === 'patient' ? ['patient', 'citizen'] : ['driver'];

        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match the selected account type.',
            ]);
        }

        $request->session()->regenerate();

        if (in_array($user->role, ['patient', 'citizen'], true)) {
            $ambulanceId = $request->input('request_ambulance')
                ?: $request->session()->pull('pending_request_ambulance_id');

            if ($ambulanceId) {
                return redirect()->route('marketplace.direct-request', ['ambulance' => $ambulanceId]);
            }
        }

        $dashboardRoutes = [
            'patient' => 'citizen.dashboard',
            'citizen' => 'citizen.dashboard',
            'driver' => 'driver.dashboard',
        ];

        return redirect()->route($dashboardRoutes[$user->role] ?? 'dashboard');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an administrator account.',
            ]);
        }

        if (Auth::user()?->role !== 'admin') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an administrator account.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
