<?php

use App\Http\Controllers\AmbulanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\DriverApplicationController;
use App\Http\Controllers\DriverPortalController;
use App\Http\Controllers\EmergencyRequestController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\LiveMapController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\TripCancellationRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/language/{locale}', function (string $locale) {
    if (! in_array($locale, ['en', 'bn'], true)) {
        abort(400, 'Unsupported locale.');
    }

    session(['locale' => $locale]);
    cookie()->queue('locale', $locale, 60 * 24 * 365);

    $previous = url()->previous();
    if (! $previous || str_contains($previous, '/language/')) {
        return redirect('/');
    }

    return redirect()->back(fallback: '/');
})->name('language.switch');

Route::get('/', function () {
    if (auth()->check()) {
        $dashboardRoutes = [
            'admin' => 'admin.dashboard',
            'dispatcher' => 'dispatch.dashboard',
            'operator' => 'operator.dashboard',
            'driver' => 'driver.dashboard',
            'patient' => 'citizen.dashboard',
            'citizen' => 'citizen.dashboard',
        ];

        return redirect()->route($dashboardRoutes[auth()->user()->role] ?? 'dashboard');
    }

    return view('home');
});

Route::get('/live-map', [MarketplaceController::class, 'publicLiveMap'])->name('live-map');
Route::get('/live-fleet-map', [LiveMapController::class, 'index'])->name('live-map.index');
Route::get('/live-map/data', [LiveMapController::class, 'data'])->name('live-map.data');
Route::get('/public/available-ambulances', [MarketplaceController::class, 'publicAvailableAmbulances'])->name('public.available-ambulances');
Route::get('/marketplace/ambulances/{ambulance}/request', [MarketplaceController::class, 'directRequest'])->name('marketplace.direct-request');
Route::post('/emergency-requests/auto-dispatch', [EmergencyRequestController::class, 'autoDispatch'])->name('emergency-requests.auto-dispatch');
Route::get('/emergency-requests/{emergencyRequest}/auto-status', [EmergencyRequestController::class, 'autoStatus'])->name('emergency-requests.auto-status');
Route::get('/track/{share_token}', [PublicTrackingController::class, 'show'])->name('public.track');
Route::get('/track/{share_token}/data', [PublicTrackingController::class, 'liveData'])
    ->middleware('throttle:120,1')
    ->name('public.track.data');
Route::get('/track/{share_token}/photo', [PublicTrackingController::class, 'driverPhoto'])
    ->name('public.track.photo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login');

    Route::get('/admin/login', [AuthenticatedSessionController::class, 'createAdmin'])
        ->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'storeAdmin'])
        ->middleware('throttle:admin-login');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::get('/register/patient', [RegisteredUserController::class, 'createPatient'])
        ->name('register.patient');
    Route::post('/register/patient', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register');
    Route::get('/register/driver', fn () => redirect()->route('driver-application.create'))
        ->name('register.driver');
    Route::get('/driver/apply', [DriverApplicationController::class, 'create'])->name('driver-application.create');
    Route::post('/driver/apply', [DriverApplicationController::class, 'store'])
        ->middleware('throttle:driver-application')
        ->name('driver-application.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/summary', [NotificationController::class, 'unreadSummary'])
        ->middleware('throttle:60,1')
        ->name('notifications.summary');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::get('/dashboard', function () {
        $dashboardRoutes = [
            'admin' => 'admin.dashboard',
            'dispatcher' => 'dispatch.dashboard',
            'operator' => 'operator.dashboard',
            'driver' => 'driver.dashboard',
            'patient' => 'citizen.dashboard',
            'citizen' => 'citizen.dashboard',
        ];

        return redirect()->route($dashboardRoutes[auth()->user()->role] ?? 'citizen.dashboard');
    })->name('dashboard');

    Route::middleware('role:patient,citizen,driver')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });

    Route::middleware('role:patient,citizen')->group(function () {
        Route::resource('emergency-requests', EmergencyRequestController::class)
            ->only(['index', 'create', 'store', 'show']);
        Route::post('/emergency-requests/{emergencyRequest}/complete', [EmergencyRequestController::class, 'completeTrip'])
            ->name('emergency-requests.complete');
        Route::get('/emergency-requests/{emergencyRequest}/ambulance-location', [DispatchController::class, 'requestLocation'])
            ->middleware('throttle:120,1')
            ->name('emergency-requests.location');

        Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
        Route::get('/marketplace/search', [MarketplaceController::class, 'index'])->name('marketplace.search.form');
        Route::post('/marketplace/search', [MarketplaceController::class, 'index'])->name('marketplace.search');
        Route::get('/marketplace/ambulances/{ambulance}/location', [MarketplaceController::class, 'liveLocation'])
            ->middleware('throttle:120,1')
            ->name('marketplace.ambulances.location');
        Route::post('/marketplace/ambulances/{ambulance}/book', [MarketplaceController::class, 'storeBooking'])
            ->name('marketplace.book');
        Route::get('/bookings', [MarketplaceController::class, 'bookings'])->name('bookings.index');
        Route::get('/bookings/{booking}', [MarketplaceController::class, 'showBooking'])->name('bookings.show');
        Route::get('/bookings/{booking}/location', [MarketplaceController::class, 'bookingLocation'])
            ->middleware('throttle:120,1')
            ->name('bookings.location');
        Route::post('/bookings/{booking}/complete', [MarketplaceController::class, 'completeBooking'])
            ->name('bookings.complete');
        Route::post('/bookings/{booking}/cancel', [MarketplaceController::class, 'cancelBooking'])
            ->name('bookings.cancel');
    });

    Route::middleware('role:admin,dispatcher')->group(function () {
        Route::get('/dispatch/emergency-requests', [DispatchController::class, 'index'])
            ->name('dispatch.emergency-requests.index');
        Route::get('/dispatch/emergency-requests/{emergencyRequest}', [DispatchController::class, 'show'])
            ->name('dispatch.emergency-requests.show');
        Route::post('/dispatch/emergency-requests/{emergencyRequest}/assign', [DispatchController::class, 'assign'])
            ->name('dispatch.emergency-requests.assign');
        Route::post('/dispatch/emergency-requests/{emergencyRequest}/cancel', [DispatchController::class, 'cancelRequest'])
            ->name('dispatch.emergency-requests.cancel');
        Route::post('/dispatch/assignments/{assignment}/cancel', [DispatchController::class, 'cancelAssignment'])
            ->name('dispatch.assignments.cancel');
        Route::get('/dispatch/assignments/{assignment}/location', [DispatchController::class, 'assignmentLocation'])
            ->middleware('throttle:120,1')
            ->name('dispatch.assignments.location');
    });

    Route::get('/drivers/{driver}/photo', [DriverApplicationController::class, 'profilePhoto'])
        ->middleware('role:patient,citizen')
        ->name('drivers.photo');

    Route::prefix('driver')->name('driver.')->middleware('role:driver')->group(function () {
        Route::get('/dashboard', [DriverPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/incoming-requests', [DriverPortalController::class, 'incomingRequests'])->name('incoming-requests');
        Route::post('/profile/verification-update', [ProfileController::class, 'requestDriverVerificationUpdate'])
            ->name('profile.verification-update');
        Route::get('/profile/documents/{document}', [ProfileController::class, 'driverDocument'])
            ->name('profile.documents.show');
        Route::post('/availability', [DriverPortalController::class, 'updateAvailability'])
            ->name('availability.update');
        Route::post('/location', [DriverPortalController::class, 'updateLiveLocation'])
            ->middleware('throttle:120,1')
            ->name('location.update');
        Route::get('/bookings', [DriverPortalController::class, 'bookings'])->name('bookings.index');
        Route::get('/bookings/{booking}', [DriverPortalController::class, 'showBooking'])
            ->name('bookings.show');
        Route::post('/bookings/{booking}/respond', [DriverPortalController::class, 'respond'])
            ->name('bookings.respond');
        Route::post('/bookings/{booking}/complete', [DriverPortalController::class, 'completeBooking'])
            ->name('bookings.complete');
        Route::post('/bookings/{booking}/cancellation-request', [DriverPortalController::class, 'requestBookingCancellation'])
            ->name('bookings.cancellation-request');
        Route::post('/emergency-requests/{emergencyRequest}/respond', [EmergencyRequestController::class, 'respondAutoDispatch'])
            ->name('emergency-requests.respond');
        Route::post('/emergency-requests/{emergencyRequest}/cancellation-request', [DriverPortalController::class, 'requestEmergencyCancellation'])
            ->name('emergency-requests.cancellation-request');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');

        Route::resource('hospitals', HospitalController::class);
        Route::get('/ambulances/{ambulance}/photo', [AmbulanceController::class, 'photo'])
            ->name('ambulances.photo');
        Route::resource('ambulances', AmbulanceController::class);
        Route::get('/driver-applications', [DriverApplicationController::class, 'adminIndex'])
            ->name('driver-applications.index');
        Route::get('/driver-applications/{driverApplication}', [DriverApplicationController::class, 'adminShow'])
            ->name('driver-applications.show');
        Route::get('/driver-applications/{driverApplication}/documents/{document}', [DriverApplicationController::class, 'document'])
            ->name('driver-applications.document');
        Route::post('/driver-applications/{driverApplication}/approve', [DriverApplicationController::class, 'approve'])
            ->name('driver-applications.approve');
        Route::post('/driver-applications/{driverApplication}/reject', [DriverApplicationController::class, 'reject'])
            ->name('driver-applications.reject');
        Route::get('/driver-profile-updates', [ProfileController::class, 'adminUpdateIndex'])
            ->name('driver-profile-updates.index');
        Route::get('/driver-profile-updates/{changeRequest}', [ProfileController::class, 'adminUpdateShow'])
            ->name('driver-profile-updates.show');
        Route::get('/driver-profile-updates/{changeRequest}/documents/{document}', [ProfileController::class, 'adminUpdateDocument'])
            ->name('driver-profile-updates.documents.show');
        Route::post('/driver-profile-updates/{changeRequest}/approve', [ProfileController::class, 'approveDriverUpdate'])
            ->name('driver-profile-updates.approve');
        Route::post('/driver-profile-updates/{changeRequest}/reject', [ProfileController::class, 'rejectDriverUpdate'])
            ->name('driver-profile-updates.reject');

        Route::get('/cancellation-requests', [TripCancellationRequestController::class, 'index'])
            ->name('cancellation-requests.index');
        Route::get('/cancellation-requests/{cancellationRequest}', [TripCancellationRequestController::class, 'show'])
            ->name('cancellation-requests.show');
        Route::post('/cancellation-requests/{cancellationRequest}/accept', [TripCancellationRequestController::class, 'accept'])
            ->name('cancellation-requests.accept');
        Route::post('/cancellation-requests/{cancellationRequest}/reject', [TripCancellationRequestController::class, 'reject'])
            ->name('cancellation-requests.reject');
    });

    Route::prefix('dispatch')->name('dispatch.')->middleware('role:admin,dispatcher')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dispatcher'])->name('dashboard');

    });

    Route::prefix('operator')->name('operator.')->middleware('role:admin,operator')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'operator'])->name('dashboard');
        Route::get('/assignments/{assignment}', [DispatchController::class, 'operatorShow'])
            ->middleware('role:operator')
            ->name('assignments.show');
        Route::post('/assignments/{assignment}/status', [DispatchController::class, 'updateStatus'])
            ->middleware('role:operator')
            ->name('assignments.status');
        Route::post('/assignments/{assignment}/location', [DispatchController::class, 'updateLocation'])
            ->middleware(['role:operator', 'throttle:30,1'])
            ->name('assignments.location');
    });

    Route::prefix('hospital')->name('hospital.')->middleware('role:admin,hospital_staff')->group(function () {
        Route::get('/dashboard', fn () => redirect()->route('dashboard'))->name('dashboard');
    });

    Route::prefix('citizen')->name('citizen.')->middleware('role:admin,patient,citizen')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'citizen'])->name('dashboard');
    });
});
