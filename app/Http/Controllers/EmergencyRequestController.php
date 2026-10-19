<?php

namespace App\Http\Controllers;

use App\Models\EmergencyRequest;
use App\Models\Hospital;
use App\Services\EmergencyStatusNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        abort_unless(
            in_array($request->user()->role, ['patient', 'citizen'], true)
                ? $emergencyRequest->user_id === $request->user()->id
                : in_array($request->user()->role, ['admin', 'dispatcher'], true),
            404
        );

        $emergencyRequest->load([
            'destinationHospital',
            'assignments' => fn ($query) => $query->whereNull('released_at')->latest('assigned_at'),
        ]);
        $activeAssignment = $emergencyRequest->assignments->first();

        return view('emergency-requests.show', compact('emergencyRequest', 'activeAssignment'));
    }

    public function reviewIndex(): View
    {
        return view('emergency-requests.index', [
            'emergencyRequests' => EmergencyRequest::with('destinationHospital')
                ->latest()
                ->paginate(15),
            'reviewQueue' => true,
        ]);
    }
}
