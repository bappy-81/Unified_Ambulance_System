<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Exceptions\LocationLookupException;
use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Services\BangladeshGeography;
use App\Services\LocationGeocoder;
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
                        ->whereNotNull('latitude')
                        ->whereNotNull('longitude')
                        ->orderBy('vehicle_number')
                        ->with('driver')
                        ->get()
                        ->map(function (Ambulance $ambulance) use ($locations): Ambulance {
                            $ambulance->distance_km = $this->distanceInKilometers(
                                $locations['pickup']['latitude'],
                                $locations['pickup']['longitude'],
                                (float) $ambulance->latitude,
                                (float) $ambulance->longitude,
                            );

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
                }
            }
        }

        $view = view('marketplace.index', [
            'ambulances' => $ambulances,
            'otherAmbulances' => $otherAmbulances,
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
        LocationGeocoder $geocoder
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
        $firstPriority = $this->locationPriority($first, $districtId, $upazilaId);
        $secondPriority = $this->locationPriority($second, $districtId, $upazilaId);

        return ($firstPriority <=> $secondPriority)
            ?: ($first->distance_km <=> $second->distance_km);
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
