<?php

namespace App\Services;

use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\EmergencyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AutoDispatchService
{
    public function __construct(
        protected EmergencyStatusNotifier $notifier
    ) {}

    /**
     * Find nearest available verified ambulances using Haversine straight-line distance.
     *
     * @return \Illuminate\Support\Collection<int, Ambulance>
     */
    public function findNearestAvailableAmbulances(
        float $lat,
        float $lng,
        ?string $ambulanceType = null,
        int $limit = 5
    ): \Illuminate\Support\Collection {
        $query = Ambulance::query()
            ->where('is_active', true)
            ->where('status', 'available')
            ->whereNotNull('driver_user_id')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['driver', 'hospital']);

        if (! empty($ambulanceType)) {
            $query->where('type', $ambulanceType);
        }

        $ambulances = $query->get();

        return $ambulances->map(function (Ambulance $ambulance) use ($lat, $lng): Ambulance {
            $distance = $this->haversineDistance(
                $lat,
                $lng,
                (float) $ambulance->latitude,
                (float) $ambulance->longitude
            );
            $ambulance->distance_km = round($distance, 2);

            return $ambulance;
        })
        ->sortBy('distance_km')
        ->values()
        ->take($limit);
    }

    /**
     * Assigns the closest pending driver candidate and sets a 25-second acceptance window.
     */
    public function dispatchNextCandidate(EmergencyRequest $request): ?User
    {
        if ($request->latitude === null || $request->longitude === null) {
            $request->update([
                'auto_dispatch_status' => 'timed_out',
                'current_candidate_driver_id' => null,
                'candidate_expires_at' => null,
            ]);

            return null;
        }

        $candidates = is_array($request->dispatched_candidates) ? $request->dispatched_candidates : [];
        $alreadyContactedDriverIds = collect($candidates)
            ->pluck('driver_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        // Search for nearest available ambulances (check top 20 pool)
        $nearestAmbulances = $this->findNearestAvailableAmbulances(
            (float) $request->latitude,
            (float) $request->longitude,
            null,
            20
        );

        $nextAmbulance = $nearestAmbulances->first(function (Ambulance $ambulance) use ($alreadyContactedDriverIds): bool {
            return $ambulance->driver_user_id !== null
                && ! in_array((int) $ambulance->driver_user_id, $alreadyContactedDriverIds, true)
                && $ambulance->driver !== null;
        });

        if (! $nextAmbulance || ! $nextAmbulance->driver) {
            $request->update([
                'auto_dispatch_status' => 'timed_out',
                'current_candidate_driver_id' => null,
                'candidate_expires_at' => null,
            ]);

            return null;
        }

        $candidateDriver = $nextAmbulance->driver;
        $expiresAt = Carbon::now()->addSeconds(25);

        $candidates[] = [
            'driver_id' => $candidateDriver->id,
            'driver_name' => $candidateDriver->name,
            'driver_phone' => $candidateDriver->phone,
            'ambulance_id' => $nextAmbulance->id,
            'vehicle_number' => $nextAmbulance->vehicle_number,
            'distance_km' => $nextAmbulance->distance_km ?? null,
            'dispatched_at' => Carbon::now()->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
            'status' => 'pending',
        ];

        $request->update([
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'searching',
            'current_candidate_driver_id' => $candidateDriver->id,
            'candidate_expires_at' => $expiresAt,
            'dispatched_candidates' => $candidates,
        ]);

        $this->notifier->send(
            $candidateDriver,
            $request,
            'Emergency SOS auto-dispatch: you are the closest candidate. 25-second response window active.'
        );

        return $candidateDriver;
    }

    /**
     * Automatically cascade to the next nearest candidate if current driver ignores or declines.
     */
    public function handleCandidateTimeout(EmergencyRequest $request): void
    {
        if ($request->auto_dispatch_status === 'matched' || $request->status !== 'pending') {
            return;
        }

        $candidates = is_array($request->dispatched_candidates) ? $request->dispatched_candidates : [];
        $currentDriverId = (int) $request->current_candidate_driver_id;

        if ($currentDriverId > 0) {
            foreach ($candidates as &$candidate) {
                if (isset($candidate['driver_id']) && (int) $candidate['driver_id'] === $currentDriverId && ($candidate['status'] ?? '') === 'pending') {
                    $candidate['status'] = 'timed_out';
                    $candidate['timed_out_at'] = Carbon::now()->toIso8601String();
                }
            }
            unset($candidate);

            $request->dispatched_candidates = $candidates;
            $request->save();
        }

        $this->dispatchNextCandidate($request);
    }

    /**
     * Handle driver decline and cascade to next nearest candidate.
     */
    public function handleCandidateDeclined(EmergencyRequest $request, ?int $driverId = null): ?User
    {
        if ($request->auto_dispatch_status === 'matched' || $request->status !== 'pending') {
            return null;
        }

        $targetDriverId = $driverId ? (int) $driverId : (int) $request->current_candidate_driver_id;
        $candidates = is_array($request->dispatched_candidates) ? $request->dispatched_candidates : [];

        foreach ($candidates as &$candidate) {
            if (isset($candidate['driver_id']) && (int) $candidate['driver_id'] === $targetDriverId && ($candidate['status'] ?? '') === 'pending') {
                $candidate['status'] = 'declined';
                $candidate['declined_at'] = Carbon::now()->toIso8601String();
            }
        }
        unset($candidate);

        $request->dispatched_candidates = $candidates;
        $request->save();

        return $this->dispatchNextCandidate($request);
    }

    /**
     * Handle candidate acceptance.
     */
    public function handleCandidateAccepted(EmergencyRequest $request, User $driver): bool
    {
        return DB::transaction(function () use ($request, $driver): bool {
            $lockedRequest = EmergencyRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $ambulance = Ambulance::query()
                ->lockForUpdate()
                ->where('driver_user_id', $driver->id)
                ->first();

            if (! $ambulance || ! $ambulance->is_active || $ambulance->status !== 'available') {
                return false;
            }

            $candidates = is_array($lockedRequest->dispatched_candidates) ? $lockedRequest->dispatched_candidates : [];
            foreach ($candidates as &$candidate) {
                if (isset($candidate['driver_id']) && (int) $candidate['driver_id'] === (int) $driver->id) {
                    $candidate['status'] = 'accepted';
                    $candidate['accepted_at'] = Carbon::now()->toIso8601String();
                }
            }
            unset($candidate);

            $lockedRequest->update([
                'status' => 'assigned',
                'auto_dispatch_status' => 'matched',
                'current_candidate_driver_id' => $driver->id,
                'candidate_expires_at' => null,
                'dispatched_candidates' => $candidates,
            ]);

            $ambulance->update(['status' => 'booked']);

            AmbulanceAssignment::create([
                'emergency_request_id' => $lockedRequest->id,
                'ambulance_id' => $ambulance->id,
                'operator_id' => $driver->id,
                'assigned_by' => $driver->id,
                'assigned_at' => Carbon::now(),
            ]);

            $this->notifier->send(
                $lockedRequest->user,
                $lockedRequest,
                "Ambulance {$ambulance->vehicle_number} has accepted your 1-Tap SOS request and is on the way."
            );

            return true;
        });
    }

    /**
     * Haversine formula for straight-line distance in kilometers.
     */
    public function haversineDistance(float $latitude, float $longitude, float $targetLatitude, float $targetLongitude): float
    {
        $earthRadius = 6371; // km
        $latDelta = deg2rad($targetLatitude - $latitude);
        $lonDelta = deg2rad($targetLongitude - $longitude);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($targetLatitude))
            * sin($lonDelta / 2) ** 2;

        $a = min(1.0, max(0.0, $a));

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
