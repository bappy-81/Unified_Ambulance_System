<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\DriverProfileChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DriverPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $ambulance = Ambulance::where('driver_user_id', $request->user()->id)
            ->with('hospital')
            ->firstOrFail();

        return view('driver.dashboard', [
            'ambulance' => $ambulance,
            'verificationUpdatePending' => DriverProfileChangeRequest::where('user_id', $request->user()->id)
                ->where('status', 'pending')
                ->exists(),
            'pendingBookings' => $ambulance->bookings()
                ->where('status', 'pending')
                ->with('patient')
                ->latest()
                ->get(),
        ]);
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,unavailable'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $ambulance = Ambulance::query()
                ->lockForUpdate()
                ->where('driver_user_id', $request->user()->id)
                ->firstOrFail();

            if ($ambulance->assignments()->whereNull('released_at')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Your ambulance is reserved for an active emergency dispatch.',
                ]);
            }

            $this->ensureNoPendingVerificationUpdate($request->user()->id);

            if ($validated['status'] === 'available' && $ambulance->bookings()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Finish or cancel the active booking before becoming available.',
                ]);
            }

            $ambulance->update([
                'status' => $validated['status'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);
        });

        return redirect()->route('driver.dashboard')->with('success', 'Availability and location updated.');
    }

    public function bookings(Request $request): View
    {
        $ambulance = Ambulance::where('driver_user_id', $request->user()->id)->firstOrFail();

        return view('driver.bookings', [
            'bookings' => $ambulance->bookings()->with('patient')->latest()->paginate(15),
            'verificationUpdatePending' => $request->user()->driverProfileChangeRequests()
                ->where('status', 'pending')
                ->exists(),
        ]);
    }

    public function showBooking(Request $request, AmbulanceBooking $booking): View
    {
        $this->ensureOwnBooking($request, $booking);
        $booking->load('patient');

        return view('driver.booking', [
            'booking' => $booking,
            'verificationUpdatePending' => $request->user()->driverProfileChangeRequests()
                ->where('status', 'pending')
                ->exists(),
        ]);
    }

    public function respond(Request $request, AmbulanceBooking $booking): RedirectResponse
    {
        $this->ensureOwnBooking($request, $booking);

        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,rejected'],
        ]);

        DB::transaction(function () use ($request, $booking, $validated): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedBooking->ambulance_id);

            $this->ensureNoPendingVerificationUpdate($request->user()->id);

            if ($lockedBooking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'This booking has already been handled.',
                ]);
            }

            if ($validated['decision'] === 'accepted') {
                if ($ambulance->status !== 'available' || ! $ambulance->is_active) {
                    throw ValidationException::withMessages([
                        'decision' => 'Your ambulance is not currently available.',
                    ]);
                }

                $ambulance->update(['status' => 'booked']);
            }

            $lockedBooking->update([
                'status' => $validated['decision'],
                'responded_at' => now(),
            ]);
        });

        return redirect()->route('driver.bookings.show', $booking)->with('success', 'Booking response saved.');
    }

    private function ensureOwnBooking(Request $request, AmbulanceBooking $booking): void
    {
        abort_unless(
            Ambulance::where('driver_user_id', $request->user()->id)
                ->whereKey($booking->ambulance_id)
                ->exists(),
            404
        );
    }

    private function ensureNoPendingVerificationUpdate(int $driverId): void
    {
        if (DriverProfileChangeRequest::where('user_id', $driverId)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Your ambulance is temporarily blocked while your verification update is under review.',
            ]);
        }
    }
}
