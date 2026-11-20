<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function createPatient(): View
    {
        return view('auth.register-patient');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'],
        ]);
        $user->role = 'patient';
        $user->save();

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        $ambulanceId = $request->input('request_ambulance')
            ?: $request->session()->pull('pending_request_ambulance_id');

        if ($ambulanceId) {
            return redirect()->route('marketplace.direct-request', ['ambulance' => $ambulanceId]);
        }

        return redirect()->route('citizen.dashboard');
    }
}
