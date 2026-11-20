<?php

namespace App\Http\Controllers;

use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicTrackingController extends Controller
{
    public function show(string $share_token): View
    {
        $payload = $this->resolveTripPayload($share_token);

        return view('public.track-trip', $payload);
    }

    public function liveData(string $share_token): JsonResponse
    {
        $payload = $this->resolveTripPayload($share_token);

        return response()->json($payload);
    }

    public function driverPhoto(string $share_token): StreamedResponse|Response
    {
        $payload = $this->resolveTripPayload($share_token);
        $driverPhotoPath = $payload['driver']['photo_path'] ?? null;

        if ($driverPhotoPath && Storage::disk('private')->exists($driverPhotoPath)) {
            return Storage::disk('private')->response($driverPhotoPath, basename($driverPhotoPath), [
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Return a clean fallback SVG avatar
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">
            <rect width="100" height="100" rx="50" fill="#0284c7"/>
            <circle cx="50" cy="38" r="20" fill="#ffffff"/>
            <path d="M22 84 C22 66, 35 58, 50 58 C65 58, 78 66, 78 84 Z" fill="#ffffff"/>
        </svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function resolveTripPayload(string $shareToken): array
    {
        // 1. Check AmbulanceBooking
        $booking = AmbulanceBooking::with(['ambulance.driver', 'ambulance.hospital', 'patient'])
            ->where('share_token', $shareToken)
            ->first();

        if ($booking) {
            return $this->formatBookingPayload($booking);
        }

        // 2. Check EmergencyRequest
        $emergencyRequest = EmergencyRequest::with([
            'assignments.ambulance.driver',
            'assignments.operator',
            'currentCandidateDriver.ambulance',
            'destinationHospital',
            'user',
        ])
            ->where('share_token', $shareToken)
            ->first();

        if ($emergencyRequest) {
            return $this->formatEmergencyRequestPayload($emergencyRequest);
        }

        abort(404, 'Tracking trip not found or expired.');
    }

    private function formatBookingPayload(AmbulanceBooking $booking): array
    {
        $ambulance = $booking->ambulance;
        $driver = $ambulance?->driver;

        $pickupLat = $booking->pickup_latitude !== null ? (float) $booking->pickup_latitude : null;
        $pickupLng = $booking->pickup_longitude !== null ? (float) $booking->pickup_longitude : null;
        $dropoffLat = $booking->dropoff_latitude !== null ? (float) $booking->dropoff_latitude : null;
        $dropoffLng = $booking->dropoff_longitude !== null ? (float) $booking->dropoff_longitude : null;

        $ambLat = $ambulance?->latitude !== null ? (float) $ambulance->latitude : null;
        $ambLng = $ambulance?->longitude !== null ? (float) $ambulance->longitude : null;

        $isActive = in_array($booking->status, ['pending', 'accepted', 'transporting', 'en_route', 'arrived'], true);

        $eta = null;
        if ($ambLat !== null && $ambLng !== null) {
            $targetLat = ($booking->status === 'transporting' && $dropoffLat !== null) ? $dropoffLat : $pickupLat;
            $targetLng = ($booking->status === 'transporting' && $dropoffLng !== null) ? $dropoffLng : $pickupLng;

            if ($targetLat !== null && $targetLng !== null) {
                $distanceKm = $this->calculateDistanceKm($ambLat, $ambLng, $targetLat, $targetLng);
                $eta = $this->calculateEta($distanceKm);
            }
        }

        if (! $eta) {
            $eta = [
                'distance_km' => null,
                'minutes' => null,
                'text' => $isActive ? 'Waiting for driver GPS location signal...' : 'Trip completed or inactive',
            ];
        }

        $pickupAddress = trim($booking->pickup_address.', '.($booking->pickup_upazila ? $booking->pickup_upazila.', ' : '').($booking->pickup_district ?? ''), ', ');
        $dropoffAddress = trim($booking->dropoff_address.', '.($booking->dropoff_upazila ? $booking->dropoff_upazila.', ' : '').($booking->dropoff_district ?? ''), ', ');

        return [
            'share_token' => $booking->share_token,
            'trip_type' => 'booking',
            'trip_id' => $booking->id,
            'status' => $booking->status,
            'status_label' => $this->getStatusLabel($booking->status),
            'active' => $isActive,
            'emergency_type' => $booking->emergency_type ?: 'Medical Emergency',
            'notes' => $booking->notes,
            'created_at' => $booking->created_at?->toIso8601String(),
            'created_at_human' => $booking->created_at?->format('F j, Y, g:i a'),
            'eta' => $eta,
            'pickup' => [
                'address' => $pickupAddress ?: 'Pickup location',
                'latitude' => $pickupLat,
                'longitude' => $pickupLng,
            ],
            'destination' => [
                'address' => $dropoffAddress ?: 'Dropoff location',
                'latitude' => $dropoffLat,
                'longitude' => $dropoffLng,
            ],
            'ambulance' => [
                'vehicle_number' => $ambulance?->vehicle_number ?? 'Ambulance Assigned',
                'type' => $ambulance?->type ?? 'Standard Ambulance',
                'latitude' => $ambLat,
                'longitude' => $ambLng,
                'updated_at' => $ambulance?->location_updated_at?->toIso8601String(),
            ],
            'driver' => [
                'name' => $driver?->name ?? 'Assigned Driver',
                'phone' => $driver?->phone,
                'has_photo' => (bool) $driver?->profile_photo_path,
                'photo_url' => route('public.track.photo', $booking->share_token),
                'photo_path' => $driver?->profile_photo_path,
            ],
        ];
    }

    private function formatEmergencyRequestPayload(EmergencyRequest $request): array
    {
        $assignment = $request->assignments()
            ->whereNull('released_at')
            ->latest('assigned_at')
            ->first();

        $ambulance = $assignment?->ambulance ?? $request->currentCandidateDriver?->ambulance;
        $driver = $assignment?->operator ?? $assignment?->ambulance?->driver ?? $request->currentCandidateDriver;

        $pickupLat = $request->latitude !== null ? (float) $request->latitude : null;
        $pickupLng = $request->longitude !== null ? (float) $request->longitude : null;

        $destHospital = $request->destinationHospital;
        $dropoffLat = $destHospital?->latitude !== null ? (float) $destHospital->latitude : null;
        $dropoffLng = $destHospital?->longitude !== null ? (float) $destHospital->longitude : null;

        $ambLat = $assignment?->latitude !== null
            ? (float) $assignment->latitude
            : ($ambulance?->latitude !== null ? (float) $ambulance->latitude : null);
        $ambLng = $assignment?->longitude !== null
            ? (float) $assignment->longitude
            : ($ambulance?->longitude !== null ? (float) $ambulance->longitude : null);

        $isActive = in_array($request->status, ['pending', 'searching', 'matched', 'assigned', 'accepted', 'en_route', 'arrived', 'transporting'], true);

        $eta = null;
        if ($ambLat !== null && $ambLng !== null) {
            $targetLat = ($request->status === 'transporting' && $dropoffLat !== null) ? $dropoffLat : $pickupLat;
            $targetLng = ($request->status === 'transporting' && $dropoffLng !== null) ? $dropoffLng : $pickupLng;

            if ($targetLat !== null && $targetLng !== null) {
                $distanceKm = $this->calculateDistanceKm($ambLat, $ambLng, $targetLat, $targetLng);
                $eta = $this->calculateEta($distanceKm);
            }
        }

        if (! $eta) {
            $eta = [
                'distance_km' => null,
                'minutes' => null,
                'text' => $isActive ? 'Searching for nearest available ambulance...' : 'Emergency request completed',
            ];
        }

        $dropoffAddress = $destHospital ? ($destHospital->name.' - '.$destHospital->address) : 'Hospital Destination';

        return [
            'share_token' => $request->share_token,
            'trip_type' => 'emergency_request',
            'trip_id' => $request->id,
            'status' => $request->status,
            'status_label' => $this->getStatusLabel($request->status),
            'active' => $isActive,
            'emergency_type' => $request->emergency_type ?: 'General Emergency',
            'notes' => $request->notes,
            'created_at' => $request->created_at?->toIso8601String(),
            'created_at_human' => $request->created_at?->format('F j, Y, g:i a'),
            'eta' => $eta,
            'pickup' => [
                'address' => $request->pickup_address ?: 'Pickup location',
                'latitude' => $pickupLat,
                'longitude' => $pickupLng,
            ],
            'destination' => [
                'address' => $dropoffAddress,
                'latitude' => $dropoffLat,
                'longitude' => $dropoffLng,
            ],
            'ambulance' => [
                'vehicle_number' => $ambulance?->vehicle_number ?? ($isActive ? 'Ambulance Unit Dispatching' : 'None'),
                'type' => $ambulance?->type ?? 'Emergency Response Vehicle',
                'latitude' => $ambLat,
                'longitude' => $ambLng,
                'updated_at' => $assignment?->location_updated_at?->toIso8601String() ?? $ambulance?->location_updated_at?->toIso8601String(),
            ],
            'driver' => [
                'name' => $driver?->name ?? ($isActive ? 'Emergency Responder' : 'Unassigned'),
                'phone' => $driver?->phone,
                'has_photo' => (bool) $driver?->profile_photo_path,
                'photo_url' => route('public.track.photo', $request->share_token),
                'photo_path' => $driver?->profile_photo_path,
            ],
        ];
    }

    private function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 1);
    }

    private function calculateEta(float $distanceKm): array
    {
        if ($distanceKm <= 0.15) {
            return [
                'distance_km' => $distanceKm,
                'minutes' => 0,
                'text' => 'Ambulance arrived at location',
            ];
        }

        // Average emergency ambulance response speed ~ 25 km/h in urban congestion
        $minutes = max(1, (int) ceil(($distanceKm / 25) * 60));

        return [
            'distance_km' => $distanceKm,
            'minutes' => $minutes,
            'text' => "Ambulance {$distanceKm} km away • Arriving in ~{$minutes} mins",
        ];
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending Driver Acceptance',
            'searching' => 'Searching Nearest Ambulance',
            'matched' => 'Driver Matched • Awaiting Acceptance',
            'assigned', 'accepted' => 'Ambulance Confirmed & En Route',
            'en_route' => 'Ambulance En Route to Patient',
            'arrived' => 'Ambulance Arrived at Pickup',
            'transporting' => 'Transporting to Hospital',
            'completed' => 'Trip Successfully Completed',
            'cancelled' => 'Trip Cancelled',
            'timed_out' => 'Request Timed Out',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
