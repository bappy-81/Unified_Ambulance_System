<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\EmergencyRequest;
use App\Models\EmergencyRequestStatusHistory;
use App\Models\Hospital;
use App\Models\TripCancellationRequest;
use App\Models\User;
use App\Services\AutoDispatchService;
use App\Services\EmergencyStatusNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmergencyRequestController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['patient', 'citizen', 'admin', 'dispatcher'], true), 403);

        $requests = in_array($request->user()->role, ['patient', 'citizen'], true)
            ? $request->user()->emergencyRequests()
            : EmergencyRequest::query();

        return view('emergency-requests.index', [
            'emergencyRequests' => $requests
                ->with('destinationHospital')
                ->latest()
                ->paginate(15),
            'reviewQueue' => $request->user()->role !== 'citizen',
        ]);
    }

    public function create(): View
    {
        return view('emergency-requests.create', [
            'hospitals' => Hospital::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, EmergencyStatusNotifier $notifier): RedirectResponse
    {
        $validated = $request->validate([
            'caller_name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        ! is_string($value)
                        || ! preg_match('/^\+?[0-9][0-9\s().-]{6,28}$/', $value)
                        || preg_match_all('/[0-9]/', $value) < 7
                    ) {
                        $fail('Enter a valid phone number.');
                    }
                },
            ],
            'emergency_type' => ['required', 'string', 'max:80'],
            'patient_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'pickup_address' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'destination_hospital_id' => [
                'nullable',
                'integer',
                Rule::exists('hospitals', 'id')->where('is_active', true),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $emergencyRequest = $request->user()->emergencyRequests()->create([
            ...$validated,
            'status' => 'pending',
        ]);
        $notifier->send(
            $request->user(),
            $emergencyRequest,
            'Your emergency request has been submitted and is waiting for dispatch review.',
        );

        return redirect()
            ->route('emergency-requests.show', $emergencyRequest)
            ->with('success', 'Emergency request submitted.');
    }

    public function show(Request $request, EmergencyRequest $emergencyRequest): View
    {
        $user = $request->user();
        $isOwner = in_array($user->role, ['patient', 'citizen'], true) && $emergencyRequest->user_id === $user->id;
        $isStaff = in_array($user->role, ['admin', 'dispatcher'], true);
        $isAssignedDriver = $user->role === 'driver' && (
            (int) $emergencyRequest->current_candidate_driver_id === (int) $user->id
            || $emergencyRequest->assignments()->where('operator_id', $user->id)->exists()
        );

        abort_unless($isOwner || $isStaff || $isAssignedDriver, 404);

        $emergencyRequest->load([
            'destinationHospital',
            'latestCancellationRequest',
            'assignments' => fn ($query) => $query
                ->whereNull('released_at')
                ->with(['ambulance.driver', 'operator'])
                ->latest('assigned_at'),
        ]);
        $activeAssignment = $emergencyRequest->assignments->first();

        return view('emergency-requests.show', compact('emergencyRequest', 'activeAssignment'));
    }

    public function completeTrip(
        Request $request,
        EmergencyRequest $emergencyRequest,
        EmergencyStatusNotifier $notifier
    ): RedirectResponse {
        $user = $request->user();
        abort_unless(
            in_array($user->role, ['patient', 'citizen'], true)
            && $emergencyRequest->user_id === $user->id,
            404
        );

        $notifiableDriver = DB::transaction(function () use ($user, $emergencyRequest): ?User {
            $lockedRequest = EmergencyRequest::query()->lockForUpdate()->findOrFail($emergencyRequest->id);
            $activeAssignment = $lockedRequest->assignments()
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if (
                ! $activeAssignment
                || ! in_array($lockedRequest->status, ['assigned', 'accepted', 'en_route', 'arrived', 'transporting'], true)
            ) {
                throw ValidationException::withMessages([
                    'emergency_request' => 'Only an active assigned trip can be confirmed as completed.',
                ]);
            }

            $ambulance = Ambulance::query()->lockForUpdate()->findOrFail($activeAssignment->ambulance_id);

            EmergencyRequestStatusHistory::create([
                'emergency_request_id' => $lockedRequest->id,
                'ambulance_assignment_id' => $activeAssignment->id,
                'user_id' => $user->id,
                'from_status' => $lockedRequest->status,
                'to_status' => 'completed',
            ]);

            $lockedRequest->update([
                'status' => 'completed',
            ]);

            $activeAssignment->update([
                'released_at' => now(),
            ]);

            $ambulance->update([
                'status' => 'available',
            ]);

            TripCancellationRequest::where('emergency_request_id', $lockedRequest->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'admin_notes' => 'Automatically closed because the patient confirmed trip completion.',
                    'reviewed_at' => now(),
                ]);

            return $activeAssignment->operator;
        });

        $emergencyRequest->refresh();
        if ($notifiableDriver) {
            $notifier->send(
                $notifiableDriver,
                $emergencyRequest,
                "The patient confirmed completion for Emergency Trip #{$emergencyRequest->id}. Your ambulance is now available."
            );
        }

        return redirect()->route('emergency-requests.show', $emergencyRequest)
            ->with('success', 'Emergency trip confirmed as completed. The ambulance is now available.');
    }

    public function autoDispatch(
        Request $request,
        AutoDispatchService $autoDispatchService,
        EmergencyStatusNotifier $notifier
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'emergency_type' => ['required', 'string', 'max:80'],
            'patient_count' => ['nullable', 'integer', 'min:1', 'max:50'],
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
                        $fail('Enter a valid contact phone number.');
                    }
                },
            ],
            'pickup_address' => ['required', 'string', 'max:500'],
            'caller_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        if (! $user) {
            $user = User::firstOrCreate(
                ['phone' => $validated['contact_phone']],
                [
                    'name' => $validated['caller_name'] ?? 'Emergency Citizen',
                    'email' => 'sos_' . time() . '_' . Str::lower(Str::random(6)) . '@ueas.local',
                    'password' => bcrypt(Str::random(16)),
                    'role' => 'citizen',
                    'address' => $validated['pickup_address'],
                ]
            );
            Auth::login($user);
        }

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $user->id,
            'caller_name' => $validated['caller_name'] ?? $user->name ?? 'Emergency Citizen',
            'phone' => $validated['contact_phone'],
            'emergency_type' => $validated['emergency_type'],
            'patient_count' => $validated['patient_count'] ?? 1,
            'pickup_address' => $validated['pickup_address'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'notes' => $validated['notes'] ?? 'Triggered via 1-Tap Emergency SOS Auto-Dispatch',
            'status' => 'pending',
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'searching',
            'dispatched_candidates' => [],
        ]);

        $candidateDriver = $autoDispatchService->dispatchNextCandidate($emergencyRequest);

        $notifier->send(
            $user,
            $emergencyRequest,
            '1-Tap Emergency SOS triggered. Searching for nearest available ambulance.'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Emergency SOS auto-dispatch initiated.',
                'emergency_request_id' => $emergencyRequest->id,
                'auto_dispatch_status' => $emergencyRequest->auto_dispatch_status,
                'candidate_driver' => $candidateDriver ? [
                    'id' => $candidateDriver->id,
                    'name' => $candidateDriver->name,
                ] : null,
                'status_url' => route('emergency-requests.auto-status', $emergencyRequest),
                'tracking_url' => route('emergency-requests.show', $emergencyRequest),
                'expires_in_seconds' => 25,
            ], 201);
        }

        return redirect()->route('emergency-requests.show', $emergencyRequest)
            ->with('success', '1-Tap Emergency SOS activated.');
    }

    public function autoStatus(
        Request $request,
        EmergencyRequest $emergencyRequest,
        AutoDispatchService $autoDispatchService
    ): JsonResponse {
        // Automatically cascade if candidate response window (25s) has passed
        if (
            $emergencyRequest->auto_dispatch_status === 'searching'
            && $emergencyRequest->candidate_expires_at !== null
            && Carbon::now()->greaterThanOrEqualTo($emergencyRequest->candidate_expires_at)
        ) {
            $autoDispatchService->handleCandidateTimeout($emergencyRequest);
            $emergencyRequest->refresh();
        }

        $emergencyRequest->load([
            'currentCandidateDriver',
            'assignments' => fn ($q) => $q->whereNull('released_at')->with(['ambulance', 'operator']),
        ]);

        $activeAssignment = $emergencyRequest->assignments->first();
        $candidates = is_array($emergencyRequest->dispatched_candidates) ? $emergencyRequest->dispatched_candidates : [];
        $remainingSeconds = $emergencyRequest->candidate_expires_at
            ? max(0, (int) Carbon::now()->diffInSeconds($emergencyRequest->candidate_expires_at, false))
            : 0;

        return response()->json([
            'id' => $emergencyRequest->id,
            'status' => $emergencyRequest->status,
            'dispatch_mode' => $emergencyRequest->dispatch_mode,
            'auto_dispatch_status' => $emergencyRequest->auto_dispatch_status,
            'current_candidate_driver_id' => $emergencyRequest->current_candidate_driver_id,
            'current_candidate_name' => $emergencyRequest->currentCandidateDriver?->name,
            'remaining_seconds' => $remainingSeconds,
            'candidates_count' => count($candidates),
            'dispatched_candidates' => $candidates,
            'is_matched' => $emergencyRequest->auto_dispatch_status === 'matched' || $activeAssignment !== null,
            'is_timed_out' => $emergencyRequest->auto_dispatch_status === 'timed_out',
            'assigned_ambulance' => $activeAssignment?->ambulance ? [
                'vehicle_number' => $activeAssignment->ambulance->vehicle_number,
                'type' => $activeAssignment->ambulance->type,
                'driver_name' => $activeAssignment->operator?->name,
                'latitude' => $activeAssignment->ambulance->latitude,
                'longitude' => $activeAssignment->ambulance->longitude,
            ] : null,
            'tracking_url' => route('emergency-requests.show', $emergencyRequest),
        ]);
    }

    public function respondAutoDispatch(
        Request $request,
        EmergencyRequest $emergencyRequest,
        AutoDispatchService $autoDispatchService
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,declined'],
        ]);

        if ($validated['decision'] === 'accepted') {
            $success = $autoDispatchService->handleCandidateAccepted($emergencyRequest, $request->user());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => $success,
                    'status' => $success ? 'matched' : 'failed',
                    'message' => $success ? 'Emergency request accepted.' : 'Could not accept request.',
                ]);
            }

            return redirect()->route('emergency-requests.show', $emergencyRequest)
                ->with('success', 'Emergency SOS request accepted. Please contact patient at ' . $emergencyRequest->phone);
        }

        $nextDriver = $autoDispatchService->handleCandidateDeclined($emergencyRequest, $request->user()->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => 'declined',
                'message' => 'Emergency request declined. Cascaded to next candidate.',
                'next_candidate' => $nextDriver ? ['id' => $nextDriver->id, 'name' => $nextDriver->name] : null,
            ]);
        }

        return redirect()->route('driver.dashboard')
            ->with('success', 'Emergency request declined. Cascaded to next candidate.');
    }
}
