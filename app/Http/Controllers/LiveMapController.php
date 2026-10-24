<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\EmergencyRequest;
use App\Services\BangladeshGeography;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LiveMapController extends Controller
{
    public function index(BangladeshGeography $geography): View
    {
        $fleetCounts = [
            'total' => Ambulance::where('is_active', true)->count(),
            'available' => Ambulance::where('is_active', true)->where('status', 'available')->count(),
            'booked' => Ambulance::where('is_active', true)->where('status', 'booked')->count(),
            'other' => Ambulance::where('is_active', true)->whereNotIn('status', ['available', 'booked'])->count(),
            'active_trips' => EmergencyRequest::whereIn('status', [
                'assigned', 'accepted', 'en_route', 'arrived', 'transporting'
            ])->count(),
        ];

        return view('live-map.index', [
            'fleetCounts' => $fleetCounts,
            'ambulanceTypes' => AmbulanceType::values(),
            'districts' => $geography->districts(),
        ]);
    }

    public function data(Request $request, BangladeshGeography $geography): JsonResponse
    {
        $query = Ambulance::query()
            ->where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['hospital', 'driver']);

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('district_id')) {
            $query->where('primary_district_id', $request->query('district_id'));
        }

        $ambulances = $query->get()->map(function (Ambulance $ambulance) use ($geography) {
            $districtName = $ambulance->primary_district_id
                ? ($geography->district($ambulance->primary_district_id)['name'] ?? null)
                : null;
            $upazilaName = $ambulance->primary_upazila_id
                ? ($geography->upazila($ambulance->primary_upazila_id)['name'] ?? null)
                : null;

            $isFresh = $ambulance->location_updated_at && $ambulance->location_updated_at->gte(now()->subMinutes(5));

            return [
                'id' => $ambulance->id,
                'vehicle_number' => $ambulance->vehicle_number,
                'type' => $ambulance->type,
                'status' => $ambulance->status,
                'latitude' => (float) $ambulance->latitude,
                'longitude' => (float) $ambulance->longitude,
                'hospital' => $ambulance->hospital?->name,
                'driver' => $ambulance->driver?->name,
                'location_area' => array_filter([$upazilaName, $districtName]) ? implode(', ', array_filter([$upazilaName, $districtName])) : 'Bangladesh',
                'location_updated_at' => $ambulance->location_updated_at?->diffForHumans() ?? 'Recently',
                'is_fresh' => (bool) $isFresh,
            ];
        });

        $activeRequests = EmergencyRequest::query()
            ->whereIn('status', ['assigned', 'accepted', 'en_route', 'arrived', 'transporting'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(function (EmergencyRequest $req) {
                return [
                    'id' => $req->id,
                    'caller_name' => $req->caller_name,
                    'emergency_type' => $req->emergency_type,
                    'pickup_address' => $req->pickup_address,
                    'latitude' => (float) $req->latitude,
                    'longitude' => (float) $req->longitude,
                    'status' => $req->status,
                    'created_at' => $req->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'ambulances' => $ambulances,
            'active_requests' => $activeRequests,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
