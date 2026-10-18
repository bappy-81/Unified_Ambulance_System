<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AmbulanceController;
use App\Http\Controllers\HospitalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login');

    Route::get('/admin/login', [AuthenticatedSessionController::class, 'createAdmin'])
        ->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'storeAdmin'])
        ->middleware('throttle:admin-login');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function () {
        $dashboardRoutes = [
            'admin' => 'admin.dashboard',
            'dispatcher' => 'dispatch.dashboard',
            'operator' => 'operator.dashboard',
            'hospital_staff' => 'hospital.dashboard',
            'citizen' => 'citizen.dashboard',
        ];

        return redirect()->route($dashboardRoutes[auth()->user()->role] ?? 'citizen.dashboard');
    })->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::view('/dashboard', 'workspace', [
            'title' => 'Admin Dashboard',
            'description' => 'Manage system users, roles, and overall operations.',
        ])->name('dashboard');

        Route::resource('hospitals', HospitalController::class);
        Route::resource('ambulances', AmbulanceController::class);
    });

    Route::prefix('dispatch')->name('dispatch.')->middleware('role:admin,dispatcher')->group(function () {
        Route::view('/dashboard', 'workspace', [
            'title' => 'Dispatch Dashboard',
            'description' => 'Review emergency requests and coordinate ambulance assignments.',
        ])->name('dashboard');
    });

    Route::prefix('operator')->name('operator.')->middleware('role:admin,operator')->group(function () {
        Route::view('/dashboard', 'workspace', [
            'title' => 'Operator Dashboard',
            'description' => 'Manage assigned ambulance jobs and trip updates.',
        ])->name('dashboard');
    });

    Route::prefix('hospital')->name('hospital.')->middleware('role:admin,hospital_staff')->group(function () {
        Route::view('/dashboard', 'workspace', [
            'title' => 'Hospital Dashboard',
            'description' => 'View hospital-related coordination information.',
        ])->name('dashboard');
    });

    Route::prefix('citizen')->name('citizen.')->middleware('role:admin,citizen')->group(function () {
        Route::view('/dashboard', 'workspace', [
            'title' => 'Citizen Dashboard',
            'description' => 'Create emergency requests and track your own requests.',
        ])->name('dashboard');
    });
});
