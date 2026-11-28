<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Exceptions\LocationLookupException;
use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\TripCancellationRequest;
use App\Services\AmbulanceBookingNotifier;
use App\Services\BangladeshGeography;
use App\Services\LocationGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function publicLiveMap(BangladeshGeography $geography): View
    {
        return view('live-map', [
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
            'ambulanceTypes' => AmbulanceType::cases(),
        ]);
    }

    public function publicAvailableAmbulances(Request $request, BangladeshGeography $geography): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $hasCoordinates = is_numeric($lat) && is_numeric($lng);

        $userLat = $hasCoordinates ? (float) $lat : null;
        $userLng = $hasCoordinates ? (float) $lng : null;

        $ambulances = Ambulance::query()
            ->where('is_active', true)
            ->where('status', 'available')
            ->whereNotNull('driver_user_id')
            ->with(['driver', 'hospital'])
            ->get();

        $ambulanceData = $ambulances->map(function (Ambulance $ambulance) use ($userLat, $userLng, $geography): array {
            $ambLat = $ambulance->latitude !== null ? (float) $ambulance->latitude : null;
            $ambLng = $ambulance->longitude !== null ? (float) $ambulance->longitude : null;

            $distanceKm = null;
            if ($userLat !== null && $userLng !== null && $ambLat !== null && $ambLng !== null) {
                $distanceKm = round($this->distanceInKilometers($userLat, $userLng, $ambLat, $ambLng), 1);
            }

            $district = $ambulance->primary_district_id
                ? $geography->district((string) $ambulance->primary_district_id)
                : null;
            $upazila = $ambulance->primary_upazila_id
                ? $geography->upazila((string) $ambulance->primary_upazila_id)
                : null;
            $serviceArea = $district && $upazila
                ? $upazila['name'].', '.$district['name']
                : ($district ? $district['name'] : 'Bangladesh');

            $hasFreshLocation = $ambulance->location_updated_at !== null
                && $ambulance->location_updated_at->gte(now()->subSeconds(60));

            return [
                'id' => $ambulance->id,
                'vehicle_number' => $ambulance->vehicle_number,
                'type' => $ambulance->type,
                'driver_name' => $ambulance->driver?->name ?? 'Assigned Driver',
                'hospital_name' => $ambulance->hospital?->name,
                'latitude' => $ambLat,
                'longitude' => $ambLng,
                'has_coordinates' => $ambLat !== null && $ambLng !== null,
                'distance_km' => $distanceKm,
                'has_fresh_location' => $hasFreshLocation,
                'service_area' => $serviceArea,
                'request_url' => route('marketplace.direct-request', [
                    'ambulance' => $ambulance->id,
                    'lat' => $userLat,
                    'lng' => $userLng,
                ]),
            ];
        });

        if ($userLat !== null && $userLng !== null) {
            $ambulanceData = $ambulanceData->sort(function ($a, $b) {
                if ($a['distance_km'] !== null && $b['distance_km'] !== null) {
                    return $a['distance_km'] <=> $b['distance_km'];
                }
                if ($a['distance_km'] !== null) return -1;
                if ($b['distance_km'] !== null) return 1;
                return strcmp($a['vehicle_number'], $b['vehicle_number']);
            })->values();
        }

        $request->session()->put(
            'marketplace.live_location_ids',
            $ambulances->pluck('id')->all()
        );

        return response()->json([
            'success' => true,
            'count' => $ambulanceData->count(),
            'ambulances' => $ambulanceData,
        ]);
    }

    public function directRequest(
        Request $request,
        Ambulance $ambulance,
        BangladeshGeography $geography
    ): View|RedirectResponse {
        if (! auth()->check()) {
            $request->session()->put('pending_request_ambulance_id', $ambulance->id);
            if ($request->filled('lat') && $request->filled('lng')) {
                $request->session()->put('pending_pickup_lat', $request->input('lat'));
                $request->session()->put('pending_pickup_lng', $request->input('lng'));
            }

            return redirect()->route('login', [
                'type' => 'patient',
                'request_ambulance' => $ambulance->id,
                'lat' => $request->input('lat'),
                'lng' => $request->input('lng'),
            ]);
        }

        $user = $request->user();
        if (! in_array($user->role, ['patient', 'citizen'], true)) {
            abort(403, 'Only patients and citizens can book ambulances.');
        }

        $ambulance->load(['driver', 'hospital']);

        $pickupDistrictId = $request->input('pickup_district_id', $ambulance->primary_district_id ?? '');
        $pickupUpazilaId = $request->input('pickup_upazila_id', $ambulance->primary_upazila_id ?? '');

        return view('marketplace.direct-request', [
            'ambulance' => $ambulance,
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
            'pickupDistrictId' => $pickupDistrictId,
            'pickupUpazilaId' => $pickupUpazilaId,
            'initialPhone' => $user->phone ?: '',
            'initialLat' => $request->input('lat', session('pending_pickup_lat')),
            'initialLng' => $request->input('lng', session('pending_pickup_lng')),
        ]);
    }
    public function index(
        Request $request,
        BangladeshGeography $geography,
        LocationGeocoder $geocoder
    ): View {
        $searchFields = [
            'contact_phone',
            'ambulance_type',
            'pickup_district_id',
            'pickup_upazila_id',
            'pickup_address',
            'dropoff_address',
            'dropoff_district_id',
            'dropoff_upazila_id',
        ];
        $input = $request->isMethod('POST') ? $request->all() : [];
        $hasSearchInput = $request->isMethod('POST');
        if ($hasSearchInput) {
            $request->session()->forget('marketplace.live_location_ids');
        }
        $ambulances = null;
        $otherAmbulances = collect();
        $locations = [];
        $errors = [];
        $pickup = array_intersect_key($input, array_flip($searchFields));
        foreach ($pickup as $field => $value) {
            if (! is_string($value)) {
                $pickup[$field] = '';
            }
        }

        if ($hasSearchInput) {
            $validator = Validator::make(
                $input,
                $this->searchRules($geography, $input)
            );

            if ($validator->fails()) {
                $errors = $validator->errors()->toArray();
            } else {
                $validated = $validator->validated();

                foreach (['pickup', 'dropoff'] as $prefix) {
                    $district = $geography->district($validated[$prefix.'_district_id']);
                    $upazila = $geography->upazila($validated[$prefix.'_upazila_id']);
                    $query = $this->geocodingQuery($upazila['name'], $district['name']);

                    try {
                        $coordinates = $geocoder->geocode($query);
                    } catch (LocationLookupException $exception) {
                        Log::warning('Marketplace location lookup failed.', [
                            'location_type' => $prefix,
                            'exception' => $exception::class,
                        ]);
                        $errors[$prefix.'_address'][] = $exception->getMessage();
                        break;
                    }

                    if ($coordinates === null) {
                        $errors[$prefix.'_upazila_id'][] = 'We could not locate the selected upazila on the map. Please check your district and upazila selection.';
                        break;
                    }

                    $locations[$prefix] = [
                        ...$coordinates,
                        'upazila' => $upazila['name'],
                        'district' => $district['name'],
                    ];
                }

                if ($errors === []) {
                    $availableAmbulances = Ambulance::query()
                        ->where('is_active', true)
                        ->where('status', 'available')
                        ->whereNotNull('driver_user_id')
                        ->orderBy('vehicle_number')
                        ->with('driver')
                        ->get()
                        ->map(function (Ambulance $ambulance) use ($locations): Ambulance {
                            $hasCoordinates = $ambulance->latitude !== null
                                && $ambulance->longitude !== null;
                            $ambulance->distance_km = $hasCoordinates
                                ? $this->distanceInKilometers(
                                    $locations['pickup']['latitude'],
                                    $locations['pickup']['longitude'],
                                    (float) $ambulance->latitude,
                                    (float) $ambulance->longitude,
                                )
                                : null;
                            $ambulance->has_fresh_live_location = $hasCoordinates
                                && $ambulance->location_updated_at !== null
                                && $ambulance->location_updated_at->gte(now()->subSeconds(60));

                            return $ambulance;
                        })
                        ->sort(fn (Ambulance $first, Ambulance $second): int => $this->compareAmbulanceLocations(
                            $first,
                            $second,
                            $validated['pickup_district_id'],
                            $validated['pickup_upazila_id']
                        ))
                        ->values();
                    $ambulances = $availableAmbulances
                        ->where('type', $validated['ambulance_type'])
                        ->values();

                    if ($ambulances->isEmpty()) {
                        $otherAmbulances = $availableAmbulances
                            ->where('type', '!=', $validated['ambulance_type'])
                            ->values();
                    }
                    $displayedAmbulances = $ambulances->isEmpty() ? $otherAmbulances : $ambulances;
                    $request->session()->put(
                        'marketplace.live_location_ids',
                        $displayedAmbulances->pluck('id')->all()
                    );
                }
            }
        }

        foreach ($ambulances ?? collect() as $ambulance) {
            $district = $ambulance->primary_district_id
                ? $geography->district((string) $ambulance->primary_district_id)
                : null;
            $upazila = $ambulance->primary_upazila_id
                ? $geography->upazila((string) $ambulance->primary_upazila_id)
                : null;
            $ambulance->primary_service_area = $district && $upazila
                ? $upazila['name'].', '.$district['name']
                : 'Area not provided';
        }
        foreach ($otherAmbulances as $ambulance) {
            $district = $ambulance->primary_district_id
                ? $geography->district((string) $ambulance->primary_district_id)
                : null;
            $upazila = $ambulance->primary_upazila_id
                ? $geography->upazila((string) $ambulance->primary_upazila_id)
                : null;
            $ambulance->primary_service_area = $district && $upazila
                ? $upazila['name'].', '.$district['name']
                : 'Area not provided';
        }
        $displayedAmbulances = $ambulances !== null && $ambulances->isEmpty()
            ? $otherAmbulances
            : ($ambulances ?? collect());
        $liveLocationAmbulances = $displayedAmbulances->map(fn (Ambulance $ambulance): array => [
            'id' => $ambulance->id,
            'label' => $ambulance->driver->name.' · '.$ambulance->vehicle_number,
            'url' => route('marketplace.ambulances.location', $ambulance),
        ])->values();

        $view = view('marketplace.index', [
            'ambulances' => $ambulances,
            'otherAmbulances' => $otherAmbulances,
            'liveLocationAmbulances' => $liveLocationAmbulances,
            'pickup' => $pickup,
            'locations' => $locations,
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
            'ambulanceTypes' => AmbulanceType::cases(),
            'searchErrors' => new MessageBag($errors),
        ]);

        return $view;
    }

    public function storeBooking(
        Request $request,
        Ambulance $ambulance,
        BangladeshGeography $geography,
        LocationGeocoder $geocoder,
        AmbulanceBookingNotifier $notifier
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            ...$this->searchRules($geography, $request->all()),
            'emergency_type' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $validated = $validator->validate();
        $pickupDistrict = $geography->district($validated['pickup_district_id']);
        $pickupUpazila = $geography->upazila($validated['pickup_upazila_id']);
        $dropoffDistrict = $geography->district($validated['dropoff_district_id']);
        $dropoffUpazila = $geography->upazila($validated['dropoff_upazila_id']);

        try {
            $pickupCoordinates = $geocoder->geocode($this->geocodingQuery(
                $pickupUpazila['name'],
                $pickupDistrict['name']
            ));
            $dropoffCoordinates = $geocoder->geocode($this->geocodingQuery(
                $dropoffUpazila['name'],
                $dropoffDistrict['name']
            ));
        } catch (LocationLookupException $exception) {
            Log::warning('Booking location verification failed.', ['exception' => $exception::class]);
            abort(503, $exception->getMessage());
        }

        if ($pickupCoordinates === null || $dropoffCoordinates === null) {
            throw ValidationException::withMessages([
                $pickupCoordinates === null ? 'pickup_upazila_id' : 'dropoff_upazila_id' => 'We could not locate the selected upazila on the map. Please check your district and upazila selection.',
            ]);
        }

        $booking = DB::transaction(function () use (
            $request,
            $ambulance,
            $validated,
            $pickupDistrict,
            $pickupUpazila,
            $dropoffDistrict,
            $dropoffUpazila,
            $pickupCoordinates,
            $dropoffCoordinates,
        ): AmbulanceBooking {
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
                'contact_phone' => $validated['contact_phone'],
                'pickup_address' => $validated['pickup_address'],
                'pickup_district' => $pickupDistrict['name'],
                'pickup_upazila' => $pickupUpazila['name'],
                'pickup_latitude' => $pickupCoordinates['latitude'],
                'pickup_longitude' => $pickupCoordinates['longitude'],
                'dropoff_address' => $validated['dropoff_address'],
                'dropoff_district' => $dropoffDistrict['name'],
                'dropoff_upazila' => $dropoffUpazila['name'],
                'dropoff_latitude' => $dropoffCoordinates['latitude'],
                'dropoff_longitude' => $dropoffCoordinates['longitude'],
                'emergency_type' => $validated['emergency_type'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);
        });

        $booking->load('ambulance.driver');
        $notifier->send(
            $booking->ambulance->driver,
            $booking,
            'A patient has requested your ambulance. Review the booking to respond.'
        );

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking request sent. It will be confirmed when the driver accepts.');
    }

    public function liveLocation(Request $request, Ambulance $ambulance): JsonResponse
    {
        $searchedAmbulanceIds = $request->session()->get('marketplace.live_location_ids', []);
        abort_unless(
            is_array($searchedAmbulanceIds)
            && in_array($ambulance->id, array_map('intval', $searchedAmbulanceIds), true),
            404
        );

        if (
            ! $ambulance->is_active
            || $ambulance->status !== 'available'
            || $ambulance->latitude === null
            || $ambulance->longitude === null
            || $ambulance->location_updated_at === null
            || $ambulance->location_updated_at->lt(now()->subSeconds(60))
        ) {
            return response()->json([
                'available' => false,
                'message' => 'The driver is no longer sharing a live location.',
            ], 409);
        }

        return response()->json([
            'available' => true,
            'latitude' => (float) $ambulance->latitude,
            'longitude' => (float) $ambulance->longitude,
            'updated_at' => $ambulance->location_updated_at->toIso8601String(),
        ]);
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

        $booking->load(['ambulance.driver', 'latestCancellationRequest']);

        return view('marketplace.booking', compact('booking'));
    }

    public function bookingLocation(Request $request, AmbulanceBooking $booking): JsonResponse
    {
        abort_unless($booking->patient_user_id === $request->user()->id, 404);

        $ambulance = $booking->ambulance;
        $isActiveTrip = in_array($booking->status, ['pending', 'accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true);

        return response()->json([
            'active' => $isActiveTrip,
            'status' => $booking->status,
            'pickup' => [
                'latitude' => $booking->pickup_latitude !== null ? (float) $booking->pickup_latitude : null,
                'longitude' => $booking->pickup_longitude !== null ? (float) $booking->pickup_longitude : null,
                'address' => $booking->pickup_address.', '.$booking->pickup_upazila.', '.$booking->pickup_district,
            ],
            'dropoff' => [
                'latitude' => $booking->dropoff_latitude !== null ? (float) $booking->dropoff_latitude : null,
                'longitude' => $booking->dropoff_longitude !== null ? (float) $booking->dropoff_longitude : null,
                'address' => $booking->dropoff_address.', '.$booking->dropoff_upazila.', '.$booking->dropoff_district,
            ],
            'ambulance' => $ambulance ? [
                'latitude' => $ambulance->latitude !== null ? (float) $ambulance->latitude : null,
                'longitude' => $ambulance->longitude !== null ? (float) $ambulance->longitude : null,
                'vehicle_number' => $ambulance->vehicle_number,
                'type' => $ambulance->type,
                'driver_name' => $ambulance->driver?->name,
                'updated_at' => $ambulance->location_updated_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function cancelBooking(Request $request, AmbulanceBooking $booking): RedirectResponse
    {
        abort_unless($booking->patient_user_id === $request->user()->id, 404);

        DB::transaction(function () use ($booking): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($lockedBooking->status, ['pending', 'accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking can no longer be cancelled.',
                ]);
            }

            $wasAccepted = in_array($lockedBooking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true);
            $lockedBooking->update([
                'status' => 'cancelled',
                'responded_at' => now(),
            ]);

            if ($wasAccepted) {
                $lockedBooking->ambulance()->update(['status' => 'available']);
            }

            TripCancellationRequest::where('ambulance_booking_id', $lockedBooking->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'admin_notes' => 'Automatically closed because the patient cancelled the booking.',
                    'reviewed_at' => now(),
                ]);
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking cancelled.');
    }

    public function completeBooking(
        Request $request,
        AmbulanceBooking $booking,
        AmbulanceBookingNotifier $notifier
    ): RedirectResponse {
        abort_unless($booking->patient_user_id === $request->user()->id, 404);

        DB::transaction(function () use ($booking): void {
            $lockedBooking = AmbulanceBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedBooking->ambulance_id);

            if (! in_array($lockedBooking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Only an active accepted trip can be confirmed as completed.',
                ]);
            }

            $lockedBooking->update([
                'status' => 'completed',
            ]);

            $ambulance->update([
                'status' => 'available',
            ]);

            TripCancellationRequest::where('ambulance_booking_id', $lockedBooking->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'admin_notes' => 'Automatically closed because the patient confirmed trip completion.',
                    'reviewed_at' => now(),
                ]);
        });

        $booking->refresh()->load('ambulance.driver');
        if ($booking->ambulance?->driver) {
            $notifier->send(
                $booking->ambulance->driver,
                $booking,
                "The patient confirmed trip completion for Booking #{$booking->id}. Your ambulance is now available."
            );
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Trip confirmed as completed. The driver and ambulance are now available.');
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

    private function locationPriority(Ambulance $ambulance, string $districtId, string $upazilaId): int
    {
        if ($ambulance->primary_district_id === $districtId) {
            return $ambulance->primary_upazila_id === $upazilaId ? 0 : 1;
        }

        return 2;
    }

    private function compareAmbulanceLocations(
        Ambulance $first,
        Ambulance $second,
        string $districtId,
        string $upazilaId
    ): int {
        if ($first->has_fresh_live_location !== $second->has_fresh_live_location) {
            return $first->has_fresh_live_location ? -1 : 1;
        }

        if ($first->has_fresh_live_location) {
            return ($first->distance_km <=> $second->distance_km)
                ?: ($this->locationPriority($first, $districtId, $upazilaId)
                    <=> $this->locationPriority($second, $districtId, $upazilaId))
                ?: strcmp($first->vehicle_number, $second->vehicle_number);
        }

        $firstPriority = $this->locationPriority($first, $districtId, $upazilaId);
        $secondPriority = $this->locationPriority($second, $districtId, $upazilaId);

        return ($firstPriority <=> $secondPriority)
            ?: strcmp($first->vehicle_number, $second->vehicle_number);
    }

    private function searchRules(BangladeshGeography $geography, array $input): array
    {
        $rules = [
            'ambulance_type' => ['required', Rule::in(AmbulanceType::values())],
            'contact_phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        ! is_string($value)
                        || ! preg_match('/^\+?[0-9][0-9\s().-]{6,28}$/', $value)
                        || preg_match_all('/[0-9]/', $value) < 7
                    ) {
                        $fail('Enter a valid contact number.');
                    }
                },
            ],
        ];
        foreach (['pickup', 'dropoff'] as $prefix) {
            $districtId = $input[$prefix.'_district_id'] ?? '';
            $districtId = is_string($districtId) ? $districtId : '';

            $rules[$prefix.'_address'] = ['required', 'string', 'max:500'];
            $rules[$prefix.'_district_id'] = ['required', 'string', Rule::in($geography->districtIds())];
            $rules[$prefix.'_upazila_id'] = [
                'required',
                'string',
                Rule::in($geography->upazilaIdsForDistrict($districtId)),
            ];
        }

        return $rules;
    }

    private function geocodingQuery(string $upazila, string $district): string
    {
        return implode(', ', array_filter([$upazila, $district, 'Bangladesh']));
    }
}
