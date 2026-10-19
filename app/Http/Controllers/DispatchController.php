<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\EmergencyRequest;
use App\Models\EmergencyRequestStatusHistory;
use App\Models\User;
use App\Services\EmergencyStatusNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DispatchController extends Controller
{
    private const TRANSITIONS = [
        'pending' => ['assigned', 'cancelled'],
        'assigned' => ['accepted', 'pending', 'cancelled'],
        'accepted' => ['en_route'],
        'en_route' => ['arrived'],
        'arrived' => ['transporting'],
        'transporting' => ['completed'],
    ];

    public function index(): View
    {
        return view('dispatch.requests', [
            'emergencyRequests' => EmergencyRequest::query()
                ->with(['user', 'destinationHospital', 'assignments' => fn ($query) => $query
                    ->whereNull('released_at')
                    ->with(['ambulance', 'operator'])])
                ->whereIn('status', ['pending', 'assigned'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function show(EmergencyRequest $emergencyRequest): View
    {
        $emergencyRequest->load([
            'user',
            'destinationHospital',
            'assignments' => fn ($query) => $query->with(['ambulance', 'operator', 'dispatcher'])
                ->latest('assigned_at'),
            'statusHistories.user',
        ]);

        return view('dispatch.request', [
            'emergencyRequest' => $emergencyRequest,
            'ambulances' => Ambulance::query()
                ->where('is_active', true)
                ->where('status', 'available')
                ->whereDoesntHave('assignments', fn ($query) => $query->whereNull('released_at'))
                ->with('hospital')
                ->orderBy('vehicle_number')
                ->get(),
            'operators' => User::query()->where('role', 'operator')->orderBy('name')->get(),
            'activeAssignment' => $emergencyRequest->assignments->firstWhere('released_at', null),
        ]);
    }

    public function assign(
        Request $request,
        EmergencyRequest $emergencyRequest,
        EmergencyStatusNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'ambulance_id' => ['required', 'integer', 'exists:ambulances,id'],
            'operator_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'operator'),
            ],
        ]);

        DB::transaction(function () use ($request, $emergencyRequest, $validated): void {
            $lockedRequest = EmergencyRequest::query()
                ->lockForUpdate()
                ->findOrFail($emergencyRequest->id);

            if (! in_array($lockedRequest->status, ['pending', 'assigned'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This emergency request can no longer be assigned.',
                ]);
            }

            $previousAssignment = $lockedRequest->assignments()
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($lockedRequest->status === 'assigned' && ! $previousAssignment) {
                throw ValidationException::withMessages([
                    'status' => 'The current assignment is inconsistent. Review it before assigning again.',
                ]);
            }

            $ambulanceIds = collect([
                $validated['ambulance_id'],
                $previousAssignment?->ambulance_id,
            ])->filter()->unique()->sort()->values();
            $lockedAmbulances = Ambulance::query()
                ->whereIn('id', $ambulanceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $ambulance = $lockedAmbulances->get($validated['ambulance_id']);

            if (! $ambulance || ! $ambulance->is_active || $ambulance->status !== 'available') {
                throw ValidationException::withMessages([
                    'ambulance_id' => 'This ambulance is not currently available.',
                ]);
            }

            if ($ambulance->assignments()->whereNull('released_at')->exists()) {
                throw ValidationException::withMessages([
                    'ambulance_id' => 'This ambulance already has an active assignment.',
                ]);
            }

            if ($ambulance->bookings()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'ambulance_id' => 'This ambulance already has an active booking.',
                ]);
            }

            if ($previousAssignment) {
                $previousAmbulance = $lockedAmbulances->get($previousAssignment->ambulance_id);
                if (! $previousAmbulance) {
                    throw ValidationException::withMessages([
                        'assignment' => 'The current assignment references a missing ambulance.',
                    ]);
                }

                $previousAssignment->update(['released_at' => now()]);
                $previousAmbulance->update(['status' => 'available']);
            }

            $assignment = $lockedRequest->assignments()->create([
                'ambulance_id' => $ambulance->id,
                'operator_id' => $validated['operator_id'],
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]);

            $ambulance->update(['status' => 'booked']);
            if ($lockedRequest->status !== 'assigned') {
                $this->recordStatusChange(
                    $lockedRequest,
                    $lockedRequest->status,
                    'assigned',
                    $request->user(),
                    $assignment,
                );
            }
        });

        $this->notifyPatient(
            $notifier,
            $emergencyRequest->fresh(),
            'An ambulance and operator have been assigned to your emergency request.',
        );

        return redirect()->route('dispatch.emergency-requests.show', $emergencyRequest)
            ->with('success', 'Ambulance and operator assigned.');
    }

    public function cancelAssignment(
        Request $request,
        AmbulanceAssignment $assignment,
        EmergencyStatusNotifier $notifier,
    ): RedirectResponse {
        $emergencyRequest = DB::transaction(function () use ($request, $assignment): EmergencyRequest {
            $requestId = $assignment->emergency_request_id;
            $lockedRequest = EmergencyRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);
            $lockedAssignment = AmbulanceAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            if (
                $lockedAssignment->emergency_request_id !== $lockedRequest->id
                || $lockedAssignment->released_at
                || $lockedRequest->status !== 'assigned'
            ) {
                throw ValidationException::withMessages([
                    'assignment' => 'This assignment can no longer be cancelled.',
                ]);
            }

            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedAssignment->ambulance_id);
            $lockedAssignment->update(['released_at' => now()]);
            $ambulance->update(['status' => 'available']);
            $this->recordStatusChange(
                $lockedRequest,
                'assigned',
                'pending',
                $request->user(),
                $lockedAssignment,
            );

            return $lockedRequest;
        });

        $this->notifyPatient(
            $notifier,
            $emergencyRequest->fresh(),
            'The ambulance assignment was cancelled. Your request is pending for reassignment.',
        );

        return redirect()->route('dispatch.emergency-requests.show', $emergencyRequest)
            ->with('success', 'Assignment cancelled. The request is pending again.');
    }

    public function cancelRequest(
        Request $request,
        EmergencyRequest $emergencyRequest,
        EmergencyStatusNotifier $notifier,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $emergencyRequest): void {
            $lockedRequest = EmergencyRequest::query()
                ->lockForUpdate()
                ->findOrFail($emergencyRequest->id);

            if (! in_array($lockedRequest->status, ['pending', 'assigned'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This emergency request can no longer be cancelled.',
                ]);
            }

            $assignment = $lockedRequest->assignments()
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($assignment) {
                $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($assignment->ambulance_id);
                $assignment->update(['released_at' => now()]);
                $ambulance->update(['status' => 'available']);
            }

            $this->recordStatusChange(
                $lockedRequest,
                $lockedRequest->status,
                'cancelled',
                $request->user(),
                $assignment,
            );
        });

        $this->notifyPatient(
            $notifier,
            $emergencyRequest->fresh(),
            'Your emergency request has been cancelled by dispatch.',
        );

        return redirect()->route('dispatch.emergency-requests.index')
            ->with('success', 'Emergency request cancelled.');
    }

    public function operatorIndex(Request $request): View
    {
        $assignments = AmbulanceAssignment::query()
            ->with(['emergencyRequest', 'ambulance'])
            ->when(
                $request->user()->role === 'operator',
                fn ($query) => $query->where('operator_id', $request->user()->id)
            )
            ->latest('assigned_at')
            ->paginate(15);

        return view('operator.assignments', compact('assignments'));
    }

    public function operatorShow(Request $request, AmbulanceAssignment $assignment): View
    {
        $this->authorizeOperatorAssignment($request, $assignment);
        $assignment->load(['emergencyRequest.user', 'emergencyRequest.destinationHospital', 'ambulance']);
        $assignment->emergencyRequest->load('statusHistories.user');

        return view('operator.assignment', [
            'assignment' => $assignment,
            'allowedTransitions' => self::TRANSITIONS[$assignment->emergencyRequest->status] ?? [],
        ]);
    }

    public function updateStatus(
        Request $request,
        AmbulanceAssignment $assignment,
        EmergencyStatusNotifier $notifier,
    ): RedirectResponse {
        $this->authorizeOperatorAssignment($request, $assignment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'en_route', 'arrived', 'transporting', 'completed'])],
        ]);

        DB::transaction(function () use ($request, $assignment, $validated): void {
            $lockedRequest = EmergencyRequest::query()
                ->lockForUpdate()
                ->findOrFail($assignment->emergency_request_id);
            $lockedAssignment = AmbulanceAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            if (
                $lockedAssignment->emergency_request_id !== $lockedRequest->id
                || $lockedAssignment->operator_id !== $request->user()->id
                || $lockedAssignment->released_at
            ) {
                abort(404);
            }

            $allowed = self::TRANSITIONS[$lockedRequest->status] ?? [];
            if (! in_array($validated['status'], $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid status transition.',
                ]);
            }

            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($lockedAssignment->ambulance_id);
            $this->recordStatusChange(
                $lockedRequest,
                $lockedRequest->status,
                $validated['status'],
                $request->user(),
                $lockedAssignment,
            );

            if ($validated['status'] === 'completed') {
                $lockedAssignment->update(['released_at' => now()]);
                $ambulance->update(['status' => 'available']);
            }
        });

        $updatedRequest = EmergencyRequest::query()->findOrFail($assignment->emergency_request_id);
        $this->notifyPatient(
            $notifier,
            $updatedRequest,
            $this->statusMessage($updatedRequest->status),
        );

        return redirect()->route('operator.assignments.show', $assignment)
            ->with('success', 'Trip status updated.');
    }

    public function updateLocation(Request $request, AmbulanceAssignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $updatedAt = DB::transaction(function () use ($request, $assignment, $validated): Carbon {
            $lockedRequest = EmergencyRequest::query()
                ->lockForUpdate()
                ->findOrFail($assignment->emergency_request_id);
            $lockedAssignment = AmbulanceAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            abort_unless(
                $lockedAssignment->emergency_request_id === $lockedRequest->id
                    && $lockedAssignment->operator_id === $request->user()->id,
                404
            );

            if (
                $lockedAssignment->released_at
                || ! in_array($lockedRequest->status, ['accepted', 'en_route', 'arrived', 'transporting'], true)
            ) {
                throw ValidationException::withMessages([
                    'location' => 'Location sharing is only available during an active trip.',
                ]);
            }

            $lockedAssignment->update([
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'location_updated_at' => now(),
            ]);

            return $lockedAssignment->location_updated_at;
        });

        return response()->json([
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'updated_at' => $updatedAt->toIso8601String(),
        ]);
    }

    public function assignmentLocation(Request $request, AmbulanceAssignment $assignment): JsonResponse
    {
        abort_unless(
            in_array($request->user()->role, ['admin', 'dispatcher'], true),
            404
        );

        return $this->locationResponse($assignment);
    }

    public function requestLocation(Request $request, EmergencyRequest $emergencyRequest): JsonResponse
    {
        abort_unless(
            in_array($request->user()->role, ['patient', 'citizen'], true)
                && $emergencyRequest->user_id === $request->user()->id,
            404
        );

        $assignment = $emergencyRequest->assignments()
            ->whereNull('released_at')
            ->latest('assigned_at')
            ->first();

        if (! $assignment) {
            return response()->json(['active' => false, 'location' => null]);
        }

        return $this->locationResponse($assignment);
    }

    private function locationResponse(AmbulanceAssignment $assignment): JsonResponse
    {
        $emergencyRequest = $assignment->emergencyRequest;
        $isActive = ! $assignment->released_at
            && in_array($emergencyRequest->status, ['assigned', 'accepted', 'en_route', 'arrived', 'transporting'], true);

        return response()->json([
            'active' => $isActive,
            'location' => $isActive && $assignment->latitude !== null && $assignment->longitude !== null
                ? [
                    'latitude' => (float) $assignment->latitude,
                    'longitude' => (float) $assignment->longitude,
                    'updated_at' => $assignment->location_updated_at?->toIso8601String(),
                ]
                : null,
        ]);
    }

    private function authorizeOperatorAssignment(Request $request, AmbulanceAssignment $assignment): void
    {
        abort_unless(
            $request->user()->role === 'operator'
                && $assignment->operator_id === $request->user()->id,
            404
        );
    }

    private function recordStatusChange(
        EmergencyRequest $emergencyRequest,
        string $fromStatus,
        string $toStatus,
        User $user,
        ?AmbulanceAssignment $assignment = null,
    ): void {
        $emergencyRequest->update(['status' => $toStatus]);
        EmergencyRequestStatusHistory::create([
            'emergency_request_id' => $emergencyRequest->id,
            'ambulance_assignment_id' => $assignment?->id,
            'user_id' => $user->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
        ]);
    }

    private function notifyPatient(
        EmergencyStatusNotifier $notifier,
        EmergencyRequest $emergencyRequest,
        string $message,
    ): void {
        $patient = $emergencyRequest->user;
        if ($patient) {
            $notifier->send($patient, $emergencyRequest, $message);
        }
    }

    private function statusMessage(string $status): string
    {
        return match ($status) {
            'accepted' => 'The assigned operator accepted your emergency request.',
            'en_route' => 'The ambulance is on its way to your pickup location.',
            'arrived' => 'The ambulance has arrived at your pickup location.',
            'transporting' => 'The ambulance is transporting the patient.',
            'completed' => 'Your emergency trip has been completed.',
            'cancelled' => 'Your emergency request has been cancelled.',
            default => 'Your emergency request status is now '.str_replace('_', ' ', $status).'.',
        };
    }
}
