<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\DriverApplication;
use App\Models\DriverProfileChangeRequest;
use App\Models\EmergencyRequest;
use App\Models\Hospital;
use App\Models\TripCancellationRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        $activeTripStatuses = ['assigned', 'accepted', 'en_route', 'arrived', 'transporting'];
        $activeTripStatusCounts = EmergencyRequest::query()
            ->whereIn('status', $activeTripStatuses)
            ->select('status')
            ->selectRaw('COUNT(*) as request_count')
            ->groupBy('status')
            ->pluck('request_count', 'status');
        $fleetStatusCounts = Ambulance::query()
            ->where('is_active', true)
            ->select('status')
            ->selectRaw('COUNT(*) as ambulance_count')
            ->groupBy('status')
            ->pluck('ambulance_count', 'status');

        return view('dashboards.admin', [
            'totalRequests' => EmergencyRequest::count(),
            'pendingRequests' => EmergencyRequest::where('status', 'pending')->count(),
            'activeTrips' => $activeTripStatusCounts->sum(),
            'completedRequests' => EmergencyRequest::where('status', 'completed')->count(),
            'activeTripStatusCounts' => collect($activeTripStatuses)
                ->mapWithKeys(fn (string $status): array => [$status => (int) $activeTripStatusCounts->get($status, 0)]),
            'fleetStatusCounts' => collect(['available', 'booked', 'unavailable', 'maintenance'])
                ->mapWithKeys(fn (string $status): array => [$status => (int) $fleetStatusCounts->get($status, 0)]),
            'totalActiveAmbulances' => $fleetStatusCounts->sum(),
            'staleAvailableDriverAmbulances' => Ambulance::query()
                ->where('is_active', true)
                ->where('status', 'available')
                ->whereNotNull('driver_user_id')
                ->where(fn (Builder $query) => $query
                    ->whereNull('location_updated_at')
                    ->orWhere('location_updated_at', '<', now()->subSeconds(60)))
                ->count(),
            'registeredHospitals' => Hospital::where('is_active', true)->count(),
            'pendingDriverApplications' => DriverApplication::query()
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
            'pendingDriverApplicationCount' => DriverApplication::where('status', 'pending')->count(),
            'pendingProfileUpdates' => DriverProfileChangeRequest::query()
                ->with('user')
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
            'pendingProfileUpdateCount' => DriverProfileChangeRequest::where('status', 'pending')->count(),
            'pendingCancellationRequests' => TripCancellationRequest::query()
                ->with(['driver', 'patient', 'ambulance', 'booking', 'emergencyRequest'])
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
            'pendingCancellationRequestCount' => TripCancellationRequest::where('status', 'pending')->count(),
            'dailyRequests' => $this->dailyRequestCounts(
                CarbonImmutable::today()->subDays(6)->startOfDay(),
                CarbonImmutable::today()->endOfDay(),
            ),
            'unassignedRequests' => EmergencyRequest::query()
                ->where('status', 'pending')
                ->oldest()
                ->paginate(5, ['*'], 'pending_page'),
            'activeTripRequests' => EmergencyRequest::query()
                ->whereIn('status', $activeTripStatuses)
                ->whereHas('assignments', fn (Builder $query) => $query->whereNull('released_at'))
                ->with(['assignments' => fn ($query) => $query
                    ->whereNull('released_at')
                    ->with(['ambulance', 'operator'])])
                ->latest()
                ->paginate(5, ['*'], 'active_page'),
        ]);
    }

    public function dispatcher(Request $request): View
    {
        $validated = $request->validate([
            'emergency_type' => ['nullable', 'string', 'max:80'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $from = isset($validated['date_from'])
            ? CarbonImmutable::parse($validated['date_from'])->startOfDay()
            : null;
        $to = isset($validated['date_to'])
            ? CarbonImmutable::parse($validated['date_to'])->endOfDay()
            : null;

        $requests = EmergencyRequest::query()
            ->with(['assignments' => fn ($query) => $query
                ->whereNull('released_at')
                ->with(['ambulance', 'operator'])])
            ->whereIn('status', ['pending', 'assigned'])
            ->when($validated['emergency_type'] ?? null, fn (Builder $query, string $type) => $query
                ->where('emergency_type', $type))
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dashboards.dispatcher', [
            'emergencyRequests' => $requests,
            'emergencyTypes' => EmergencyRequest::query()
                ->whereIn('status', ['pending', 'assigned'])
                ->distinct()
                ->orderBy('emergency_type')
                ->pluck('emergency_type'),
            'availableAmbulances' => Ambulance::query()
                ->where('is_active', true)
                ->where('status', 'available')
                ->whereDoesntHave('assignments', fn ($query) => $query->whereNull('released_at'))
                ->with('hospital')
                ->orderBy('vehicle_number')
                ->get(),
            'activeAssignments' => AmbulanceAssignment::query()
                ->with(['emergencyRequest', 'ambulance', 'operator'])
                ->whereNull('released_at')
                ->whereHas('emergencyRequest', fn (Builder $query) => $query->whereIn('status', [
                    'assigned', 'accepted', 'en_route', 'arrived', 'transporting',
                ]))
                ->latest('assigned_at')
                ->paginate(10, ['*'], 'assignments_page')
                ->withQueryString(),
            'filters' => $validated,
        ]);
    }

    public function operator(Request $request): View
    {
        return view('dashboards.operator', [
            'assignments' => AmbulanceAssignment::query()
                ->with(['emergencyRequest', 'ambulance'])
                ->where('operator_id', $request->user()->id)
                ->whereNull('released_at')
                ->whereHas('emergencyRequest', fn (Builder $query) => $query->whereIn('status', [
                    'assigned', 'accepted', 'en_route', 'arrived', 'transporting',
                ]))
                ->latest('assigned_at')
                ->paginate(15),
        ]);
    }

    public function citizen(Request $request): View
    {
        return view('dashboards.citizen', [
            'activeBookings' => $request->user()->ambulanceBookings()
                ->whereIn('status', ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'])
                ->with(['ambulance.driver'])
                ->latest()
                ->get(),
            'emergencyRequests' => $request->user()->emergencyRequests()
                ->with(['assignments' => fn ($query) => $query
                    ->whereNull('released_at')
                    ->with('ambulance')])
                ->latest()
                ->paginate(10),
            'recentNotifications' => $request->user()->unreadNotifications()->latest()->limit(5)->get(),
        ]);
    }

    public function reports(Request $request): View
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $from = isset($validated['date_from'])
            ? CarbonImmutable::parse($validated['date_from'])->startOfDay()
            : CarbonImmutable::today()->subDays(29)->startOfDay();
        $to = isset($validated['date_to'])
            ? CarbonImmutable::parse($validated['date_to'])->endOfDay()
            : CarbonImmutable::today()->endOfDay();

        if ($from->diffInDays($to) > 365) {
            throw ValidationException::withMessages([
                'date_to' => 'Choose a date range no longer than 366 days.',
            ]);
        }

        $requestQuery = fn (): Builder => EmergencyRequest::query()
            ->whereBetween('created_at', [$from, $to]);

        $dateRows = $this->dailyRequestCounts($from, $to);

        $hospitalCounts = DB::table('emergency_requests')
            ->join('ambulance_assignments', 'ambulance_assignments.emergency_request_id', '=', 'emergency_requests.id')
            ->join('ambulances', 'ambulances.id', '=', 'ambulance_assignments.ambulance_id')
            ->join('hospitals', 'hospitals.id', '=', 'ambulances.hospital_id')
            ->select('hospitals.id', 'hospitals.name')
            ->selectRaw('COUNT(DISTINCT emergency_requests.id) as request_count')
            ->whereBetween('emergency_requests.created_at', [$from, $to])
            ->groupBy('hospitals.id', 'hospitals.name')
            ->orderBy('hospitals.name')
            ->get();

        $ambulanceUtilization = DB::table('ambulance_assignments')
            ->join('ambulances', 'ambulances.id', '=', 'ambulance_assignments.ambulance_id')
            ->select('ambulances.id', 'ambulances.vehicle_number')
            ->selectRaw('COUNT(*) as assignment_count')
            ->whereBetween('ambulance_assignments.assigned_at', [$from, $to])
            ->groupBy('ambulances.id', 'ambulances.vehicle_number')
            ->orderByDesc('assignment_count')
            ->orderBy('ambulances.vehicle_number')
            ->limit(50)
            ->get();

        return view('dashboards.reports', [
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'totalRequests' => $requestQuery()->count(),
            'statusCounts' => $requestQuery()
                ->select('status')
                ->selectRaw('COUNT(*) as request_count')
                ->groupBy('status')
                ->orderBy('status')
                ->get(),
            'completedRequests' => $requestQuery()->where('status', 'completed')->count(),
            'cancelledRequests' => $requestQuery()->where('status', 'cancelled')->count(),
            'dateRows' => $dateRows,
            'hospitalCounts' => $hospitalCounts,
            'ambulanceUtilization' => $ambulanceUtilization,
        ]);
    }

    private function dailyRequestCounts(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $dailyCounts = DB::table('emergency_requests')
            ->selectRaw('DATE(created_at) as report_date, COUNT(*) as request_count')
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get()
            ->keyBy('report_date');

        $dateRows = collect();
        for ($date = $from->startOfDay(); $date <= $to->startOfDay(); $date = $date->addDay()) {
            $key = $date->toDateString();
            $dateRows->push([
                'date' => $key,
                'count' => (int) ($dailyCounts->get($key)->request_count ?? 0),
            ]);
        }

        return $dateRows;
    }
}
