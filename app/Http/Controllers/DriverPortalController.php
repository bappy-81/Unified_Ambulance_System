<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\AmbulanceBooking;
use App\Models\DriverProfileChangeRequest;
use App\Models\EmergencyRequest;
use App\Services\AmbulanceBookingNotifier;
use App\Services\AutoDispatchService;
use Illuminate\Http\JsonResponse;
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

        $incomingEmergencyRequest = EmergencyRequest::where('current_candidate_driver_id', $request->user()->id)
            ->where('auto_dispatch_status', 'searching')
            ->where('status', 'pending')
            ->latest()
            ->first();

        $activeEmergencyAssignments = AmbulanceAssignment::where('operator_id', $request->user()->id)
            ->whereNull('released_at')
            ->with(['emergencyRequest.user', 'ambulance'])
            ->latest('assigned_at')
            ->get();

        return view('driver.dashboard', [
            'ambulance' => $ambulance,
            'verificationUpdatePending' => DriverProfileChangeRequest::where('user_id', $request->user()->id)
                ->where('status', 'pending')
                ->where('is_first_time', false)
                ->exists(),
            'pendingBookings' => $ambulance->bookings()
                ->where('status', 'pending')
                ->with('patient')
                ->latest()
                ->get(),
            'acceptedBookings' => $ambulance->bookings()
                ->whereIn('status', ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'])
                ->with('patient')
                ->latest()
                ->get(),
            'incomingEmergencyRequest' => $incomingEmergencyRequest,
            'activeEmergencyAssignments' => $activeEmergencyAssignments,
        ]);
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,unavailable'],
            'latitude' => ['required_if:status,available', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:status,available', 'nullable', 'numeric', 'between:-180,180'],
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
                'latitude' => $validated['status'] === 'available' ? $validated['latitude'] : null,
                'longitude' => $validated['status'] === 'available' ? $validated['longitude'] : null,
                'location_updated_at' => $validated['status'] === 'available' ? now() : null,
            ]);
        });

        return redirect()->route('driver.dashboard')->with(
            'success',
            $validated['status'] === 'available'
                ? 'Your ambulance is available and sharing its live location.'
                : 'Your ambulance is unavailable and location sharing has stopped.'
        );
    }

    public function updateLiveLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $ambulance = DB::transaction(function () use ($request, $validated): ?Ambulance {
            $ambulance = Ambulance::query()
                ->lockForUpdate()
                ->where('driver_user_id', $request->user()->id)
                ->firstOrFail();

            if (! $ambulance->is_active || $ambulance->status !== 'available') {
                return null;
            }

            if (
                $ambulance->assignments()->whereNull('released_at')->exists()
                || $ambulance->bookings()->where('status', 'accepted')->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Location sharing is unavailable while your ambulance is assigned.',
                ]);
            }

            $this->ensureNoPendingVerificationUpdate($request->user()->id);

            $ambulance->update([
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'location_updated_at' => now(),
            ]);

            return $ambulance;
        });

        if ($ambulance === null) {
            return response()->json([
                'message' => 'Your ambulance is no longer available for location sharing.',
            ], 409);
        }

        return response()->json([
            'updated_at' => $ambulance->location_updated_at->toIso8601String(),
        ]);
    }

    public function bookings(Request $request): View
    {
        $ambulance = Ambulance::where('driver_user_id', $request->user()->id)->firstOrFail();

        return view('driver.bookings', [
            'bookings' => $ambulance->bookings()->with('patient')->latest()->paginate(15),
            'verificationUpdatePending' => $request->user()->driverProfileChangeRequests()
                ->where('status', 'pending')
                ->where('is_first_time', false)
                ->exists(),
        ]);
    }

    public function showBooking(Request $request, AmbulanceBooking $booking): View
    {
        $this->ensureOwnBooking($request, $booking);
        $booking->refresh()->load('patient');

        return view('driver.booking', [
            'booking' => $booking,
            'verificationUpdatePending' => $request->user()->driverProfileChangeRequests()
                ->where('status', 'pending')
                ->where('is_first_time', false)
                ->exists(),
        ]);
    }

    public function incomingRequests(Request $request, AutoDispatchService $autoDispatchService): JsonResponse
    {
        $ambulance = Ambulance::where('driver_user_id', $request->user()->id)->first();
        if (! $ambulance) {
            return response()->json(['has_incoming' => false]);
        }

        if ($request->user()->hasActiveTrip() || $ambulance->hasActiveTrip()) {
            return response()->json([
                'has_incoming' => false,
                'on_active_trip' => true,
            ]);
        }

        // 1. Check for incoming Auto-Dispatch SOS candidate
        $incomingSos = EmergencyRequest::where('current_candidate_driver_id', $request->user()->id)
            ->where('auto_dispatch_status', 'searching')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($incomingSos) {
            $remainingSeconds = $incomingSos->candidate_expires_at
                ? max(0, (int) now()->diffInSeconds($incomingSos->candidate_expires_at, false))
                : 20;
            $remainingSeconds = min(20, $remainingSeconds);

            $distanceKm = null;
            if ($ambulance->latitude && $ambulance->longitude && $incomingSos->latitude && $incomingSos->longitude) {
                $distanceKm = round($autoDispatchService->haversineDistance(
                    (float) $ambulance->latitude,
                    (float) $ambulance->longitude,
                    (float) $incomingSos->latitude,
                    (float) $incomingSos->longitude
                ), 1);
            }

            return response()->json([
                'has_incoming' => true,
                'type' => 'sos',
                'id' => $incomingSos->id,
                'caller_name' => $incomingSos->caller_name,
                'phone' => $incomingSos->phone,
                'emergency_type' => $incomingSos->emergency_type,
                'pickup_address' => $incomingSos->pickup_address,
                'pickup_latitude' => $incomingSos->latitude,
                'pickup_longitude' => $incomingSos->longitude,
                'distance_km' => $distanceKm,
                'remaining_seconds' => $remainingSeconds,
                'respond_url' => route('driver.emergency-requests.respond', $incomingSos),
                'google_maps_url' => "https://www.google.com/maps/dir/?api=1&destination={$incomingSos->latitude},{$incomingSos->longitude}&travelmode=driving",
            ]);
        }

        // 2. Check for pending direct booking
        $pendingBooking = $ambulance->bookings()
            ->where('status', 'pending')
            ->with('patient')
            ->latest()
            ->first();

        if ($pendingBooking) {
            $distanceKm = null;
            if ($ambulance->latitude && $ambulance->longitude && $pendingBooking->pickup_latitude && $pendingBooking->pickup_longitude) {
                $distanceKm = round($autoDispatchService->haversineDistance(
                    (float) $ambulance->latitude,
                    (float) $ambulance->longitude,
                    (float) $pendingBooking->pickup_latitude,
                    (float) $pendingBooking->pickup_longitude
                ), 1);
            }

            return response()->json([
                'has_incoming' => true,
                'type' => 'booking',
                'id' => $pendingBooking->id,
                'caller_name' => $pendingBooking->patient->name,
                'phone' => $pendingBooking->contact_phone,
                'emergency_type' => $pendingBooking->emergency_type ?: 'General Booking',
                'pickup_address' => $pendingBooking->pickup_address,
                'pickup_latitude' => $pendingBooking->pickup_latitude,
                'pickup_longitude' => $pendingBooking->pickup_longitude,
                'distance_km' => $distanceKm,
                'remaining_seconds' => 20,
                'respond_url' => route('driver.bookings.respond', $pendingBooking),
                'google_maps_url' => $pendingBooking->pickup_latitude && $pendingBooking->pickup_longitude
                    ? "https://www.google.com/maps/dir/?api=1&destination={$pendingBooking->pickup_latitude},{$pendingBooking->pickup_longitude}&travelmode=driving"
                    : null,
            ]);
        }

        return response()->json(['has_incoming' => false]);
    }

    public function respond(
        Request $request,
        AmbulanceBooking $booking,
        AmbulanceBookingNotifier $notifier
    ): RedirectResponse|JsonResponse {
        $this->ensureOwnBooking($request, $booking);

        $decision = $request->input('decision') ?? $request->input('response');
        if (! in_array($decision, ['accepted', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'The decision or response field must be accepted or rejected.',
            ]);
        }

        DB::transaction(function () use ($request, $booking, $decision): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedBooking->ambulance_id);

            $this->ensureNoPendingVerificationUpdate($request->user()->id);

            if ($lockedBooking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'This booking has already been handled.',
                ]);
            }

            if ($decision === 'accepted') {
                if ($ambulance->status !== 'available' || ! $ambulance->is_active || $request->user()->hasActiveTrip() || $ambulance->hasActiveTrip()) {
                    throw ValidationException::withMessages([
                        'decision' => 'You already have an active ongoing trip.',
                    ]);
                }

                $ambulance->update([
                    'status' => 'busy',
                    'location_updated_at' => null,
                ]);
            }

            $lockedBooking->update([
                'status' => $decision,
                'responded_at' => now(),
            ]);
        });

        $booking->refresh()->load('patient');
        $notifier->send(
            $booking->patient,
            $booking,
            $booking->status === 'accepted'
                ? 'The driver accepted your ambulance request. You can now contact the driver.'
                : 'The driver could not accept your ambulance request. Please search for another ambulance.'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $booking->status,
                'message' => 'Booking response saved.',
                'booking_id' => $booking->id,
            ]);
        }

        return redirect()->route('driver.bookings.show', $booking)->with('success', 'Booking response saved.');
    }

    public function completeBooking(
        Request $request,
        AmbulanceBooking $booking,
        AmbulanceBookingNotifier $notifier
    ): RedirectResponse|JsonResponse {
        $this->ensureOwnBooking($request, $booking);

        DB::transaction(function () use ($request, $booking): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedBooking->ambulance_id);

            $this->ensureNoPendingVerificationUpdate($request->user()->id);

            if (! in_array($lockedBooking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Only an active accepted trip can be completed.',
                ]);
            }

            $lockedBooking->update([
                'status' => 'completed',
            ]);

            $ambulance->update([
                'status' => 'available',
            ]);
        });

        $booking->refresh()->load('patient');
        $notifier->send(
            $booking->patient,
            $booking,
            'Your emergency ambulance trip has been completed successfully.'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => 'completed',
                'message' => 'Trip marked as completed. Ambulance is now available.',
                'booking_id' => $booking->id,
            ]);
        }

        return redirect()->route('driver.bookings.show', $booking)->with(
            'success',
            'Trip marked as completed. Ambulance is now available.'
        );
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
        $hasBlockingUpdate = DriverProfileChangeRequest::where('user_id', $driverId)
            ->where('status', 'pending')
            ->where('is_first_time', false)
            ->exists();

        if ($hasBlockingUpdate) {
            throw ValidationException::withMessages([
                'status' => 'Your ambulance is temporarily blocked while your verification update is under review.',
            ]);
        }
    }
}
