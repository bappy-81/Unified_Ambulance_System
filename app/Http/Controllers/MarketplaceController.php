<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        if (
            ! $request->query->has('latitude')
            && ! $request->query->has('longitude')
            && ! $request->query->has('pickup_address')
        ) {
            return view('marketplace.index', [
                'ambulances' => null,
                'pickup' => [],
            ]);
        }

        $validated = $request->validate([
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'pickup_address' => ['required', 'string', 'max:500'],
        ]);

        $ambulances = Ambulance::query()
            ->where('is_active', true)
            ->where('status', 'available')
            ->whereNotNull('driver_user_id')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('vehicle_number')
            ->with('driver')
            ->get();

        if (isset($validated['latitude'], $validated['longitude'])) {
            $ambulances = $ambulances
                ->map(function (Ambulance $ambulance) use ($validated): Ambulance {
                    $ambulance->distance_km = $this->distanceInKilometers(
                        (float) $validated['latitude'],
                        (float) $validated['longitude'],
                        (float) $ambulance->latitude,
                        (float) $ambulance->longitude,
                    );

                    return $ambulance;
                })
                ->sortBy('distance_km')
                ->values();
        }

        return view('marketplace.index', [
            'ambulances' => $ambulances,
            'pickup' => $validated,
        ]);
    }

    public function storeBooking(Request $request, Ambulance $ambulance): RedirectResponse
    {
        $validated = $request->validate([
            'pickup_address' => ['required', 'string', 'max:500'],
            'pickup_latitude' => ['nullable', 'required_with:pickup_longitude', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'required_with:pickup_latitude', 'numeric', 'between:-180,180'],
            'emergency_type' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = DB::transaction(function () use ($request, $ambulance, $validated): AmbulanceBooking {
            $lockedAmbulance = Ambulance::query()->lockForUpdate()->findOrFail($ambulance->id);

            if (
                ! $lockedAmbulance->is_active
                || $lockedAmbulance->status !== 'available'
                || ! $lockedAmbulance->driver_user_id
            ) {
                throw ValidationException::withMessages([
                    'ambulance' => 'This ambulance is no longer available. Please search again.',
                ]);
            }

            if ($lockedAmbulance->driver_user_id === $request->user()->id) {
                throw ValidationException::withMessages([
                    'ambulance' => 'You cannot book your own ambulance.',
                ]);
            }

            if ($lockedAmbulance->bookings()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'ambulance' => 'This ambulance already has an active booking.',
                ]);
            }

            return $request->user()->ambulanceBookings()->create([
                'ambulance_id' => $lockedAmbulance->id,
                ...$validated,
                'status' => 'pending',
            ]);
        });

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking request sent. It will be confirmed when the driver accepts.');
    }

    public function bookings(Request $request): View
    {
        return view('marketplace.bookings', [
            'bookings' => $request->user()->ambulanceBookings()
                ->with(['ambulance.driver'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function showBooking(Request $request, AmbulanceBooking $booking): View
    {
        abort_unless($booking->patient_user_id === $request->user()->id, 404);

        $booking->load(['ambulance.driver']);

        return view('marketplace.booking', compact('booking'));
    }

    public function cancelBooking(Request $request, AmbulanceBooking $booking): RedirectResponse
    {
        abort_unless($booking->patient_user_id === $request->user()->id, 404);

        DB::transaction(function () use ($booking): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($lockedBooking->status, ['pending', 'accepted'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking can no longer be cancelled.',
                ]);
            }

            $wasAccepted = $lockedBooking->status === 'accepted';
            $lockedBooking->update([
                'status' => 'cancelled',
                'responded_at' => now(),
            ]);

            if ($wasAccepted) {
                $lockedBooking->ambulance()->update(['status' => 'available']);
            }
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking cancelled.');
    }

    private function distanceInKilometers(float $latitude, float $longitude, float $targetLatitude, float $targetLongitude): float
    {
        $earthRadius = 6371;
        $latitudeDelta = deg2rad($targetLatitude - $latitude);
        $longitudeDelta = deg2rad($targetLongitude - $longitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($targetLatitude))
            * sin($longitudeDelta / 2) ** 2;
        $a = min(1, max(0, $a));

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
