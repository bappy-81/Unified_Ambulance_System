<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverProfileChangeRequest;
use App\Models\User;
use App\Notifications\DriverProfileUpdateNotification;
use App\Services\BangladeshGeography;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, BangladeshGeography $geography): View
    {
        $user = $request->user();

        if ($user->role === 'driver') {
            $user->load(['driverApplication', 'ambulance']);
        }

        return view('profile.show', [
            'user' => $user,
            'pendingChangeRequest' => $user->role === 'driver'
                ? $user->driverProfileChangeRequests()->where('status', 'pending')->latest()->first()
                : null,
            'primaryDistrict' => $user->role === 'driver' && $user->ambulance?->primary_district_id
                ? $geography->district((string) $user->ambulance->primary_district_id)
                : null,
            'primaryUpazila' => $user->role === 'driver' && $user->ambulance?->primary_upazila_id
                ? $geography->upazila((string) $user->ambulance->primary_upazila_id)
                : null,
        ]);
    }

    public function edit(Request $request, BangladeshGeography $geography): View
    {
        $user = $request->user();

        if ($user->role === 'driver') {
            $user->load(['driverApplication', 'ambulance']);
        }

        return view('profile.edit', [
            'user' => $user,
            'ambulanceTypes' => AmbulanceType::cases(),
            'pendingChangeRequest' => $user->role === 'driver'
                ? $user->driverProfileChangeRequests()->where('status', 'pending')->latest()->first()
                : null,
            'districts' => $user->role === 'driver' ? $geography->districts() : [],
            'upazilasByDistrict' => $user->role === 'driver' ? $geography->upazilasGroupedByDistrict() : [],
        ]);
    }

    public function update(Request $request, BangladeshGeography $geography): RedirectResponse
    {
        $user = $request->user();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ];

        if ($user->role === 'driver') {
            $districtId = is_string($request->input('district_id'))
                ? $request->input('district_id')
                : '';
            $rules['district_id'] = [
                'nullable',
                'required_with:upazila_id',
                'string',
                Rule::in($geography->districtIds()),
            ];
            $rules['upazila_id'] = [
                'nullable',
                'required_with:district_id',
                'string',
                Rule::in($geography->upazilaIdsForDistrict($districtId)),
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($user, $validated): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $profileDetails = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $profileDetails['password'] = $validated['password'];
                $profileDetails['must_change_password'] = false;
            }

            $lockedUser->update($profileDetails);

            if ($lockedUser->role !== 'driver') {
                return;
            }

            $application = $lockedUser->driverApplication()->lockForUpdate()->first();
            if ($application) {
                $application->update([
                    'name' => $profileDetails['name'],
                    'email' => $profileDetails['email'],
                    'phone' => $profileDetails['phone'],
                    'address' => $profileDetails['address'],
                ]);
            }

            if (isset($validated['district_id'], $validated['upazila_id'])) {
                $ambulance = Ambulance::query()
                    ->lockForUpdate()
                    ->where('driver_user_id', $lockedUser->id)
                    ->first();

                if ($ambulance) {
                    $serviceArea = [
                        'primary_district_id' => $validated['district_id'],
                        'primary_upazila_id' => $validated['upazila_id'],
                    ];
                    $ambulance->update($serviceArea);
                    $application?->update([
                        'district_id' => $validated['district_id'],
                        'upazila_id' => $validated['upazila_id'],
                    ]);
                }
            }
        });

        return redirect()->route('profile.show')->with('success', 'Your profile information was updated.');
    }

    public function requestDriverVerificationUpdate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver', 403);

        if ($user->driverProfileChangeRequests()->where('status', 'pending')->exists()) {
            return redirect()->route('profile.show')->withErrors([
                'verification' => 'You already have a pending verification update. Please wait for admin review.',
            ]);
        }

        $application = $user->driverApplication()->firstOrFail();
        $ambulance = Ambulance::where('driver_user_id', $user->id)->firstOrFail();
        $isFirstTime = ! (bool) $user->initial_verification_completed;

        $rules = [
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'driving_license' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nid' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ambulance_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ambulance_license' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'vehicle_number' => [
                'nullable',
                'required_with:vehicle_type',
                'string',
                'max:50',
                Rule::unique('ambulances', 'vehicle_number')->ignore($ambulance->id),
                Rule::unique('driver_profile_change_requests', 'vehicle_number')
                    ->where(fn ($query) => $query->where('status', 'pending')),
            ],
            'vehicle_type' => ['nullable', 'required_with:vehicle_number', Rule::in(AmbulanceType::values())],
        ];

        if (! $isFirstTime) {
            $rules['confirm_temporary_block'] = ['required', 'accepted'];
        } else {
            $rules['confirm_temporary_block'] = ['nullable'];
        }

        $validated = $request->validate($rules);

        $documentFields = [
            'profile_photo' => 'profile_photo_path',
            'driving_license' => 'driving_license_photo_path',
            'nid' => 'nid_photo_path',
            'ambulance_photo' => 'ambulance_photo_path',
            'ambulance_license' => 'ambulance_license_photo_path',
        ];
        $hasDocument = collect(array_keys($documentFields))
            ->contains(fn ($field) => $request->hasFile($field));

        if (! $hasDocument && ! ($validated['vehicle_number'] ?? null) && ! ($validated['vehicle_type'] ?? null)) {
            return redirect()->route('profile.edit')->withErrors([
                'verification' => 'Choose at least one document or vehicle detail to update.',
            ]);
        }

        DB::transaction(function () use ($user, $ambulance, $request, $validated, $documentFields, $isFirstTime): void {
            $lockedAmbulance = Ambulance::query()->lockForUpdate()->findOrFail($ambulance->id);

            if ($user->driverProfileChangeRequests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'verification' => 'You already have a pending verification update. Please wait for admin review.',
                ]);
            }

            if ($lockedAmbulance->bookings()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'verification' => 'Finish your active booking before submitting verification updates.',
                ]);
            }

            if ($lockedAmbulance->assignments()->whereNull('released_at')->exists()) {
                throw ValidationException::withMessages([
                    'verification' => 'Finish the active emergency dispatch before submitting verification updates.',
                ]);
            }

            $changes = array_filter([
                ...collect($documentFields)
                    ->filter(fn ($column, $field) => $request->hasFile($field))
                    ->mapWithKeys(fn ($column, $field) => [
                        $column => $request->file($field)->store('driver-profile-updates', 'private'),
                    ])
                    ->all(),
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'vehicle_type' => $validated['vehicle_type'] ?? null,
            ], fn ($value) => $value !== null);

            $user->driverProfileChangeRequests()->create([
                ...$changes,
                'previous_ambulance_status' => $lockedAmbulance->status,
                'is_first_time' => $isFirstTime,
            ]);

            if (! $isFirstTime && $lockedAmbulance->status === 'available') {
                $lockedAmbulance->update(['status' => 'unavailable']);
            }
        });

        $message = $isFirstTime
            ? 'Your verification documents were submitted for admin review. Your ambulance remains active.'
            : 'Your update was submitted. Your ambulance is temporarily unavailable until an admin reviews your documents.';

        return redirect()->route('profile.show')->with('success', $message);
    }

    public function adminUpdateIndex(): View
    {
        return view('admin.driver-profile-updates.index', [
            'changeRequests' => DriverProfileChangeRequest::with('user')->latest()->paginate(15),
        ]);
    }

    public function adminUpdateShow(DriverProfileChangeRequest $changeRequest): View
    {
        $changeRequest->load(['user.driverApplication', 'user.ambulance']);

        return view('admin.driver-profile-updates.show', compact('changeRequest'));
    }

    public function adminUpdateDocument(DriverProfileChangeRequest $changeRequest, string $document)
    {
        $columns = [
            'profile_photo' => 'profile_photo_path',
            'driving_license' => 'driving_license_photo_path',
            'nid' => 'nid_photo_path',
            'ambulance_photo' => 'ambulance_photo_path',
            'ambulance_license' => 'ambulance_license_photo_path',
        ];
        abort_unless(isset($columns[$document]), 404);

        $path = $changeRequest->{$columns[$document]};
        abort_unless($path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, basename($path), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approveDriverUpdate(DriverProfileChangeRequest $changeRequest): RedirectResponse
    {
        DB::transaction(function () use ($changeRequest): void {
            $lockedRequest = DriverProfileChangeRequest::query()->lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless($lockedRequest->status === 'pending', 409, 'This update has already been reviewed.');

            $user = User::query()->lockForUpdate()->findOrFail($lockedRequest->user_id);
            $ambulance = Ambulance::query()->lockForUpdate()->where('driver_user_id', $user->id)->firstOrFail();
            $application = $user->driverApplication()->firstOrFail();

            if ($lockedRequest->vehicle_number) {
                $ambulance->vehicle_number = $lockedRequest->vehicle_number;
            }
            if ($lockedRequest->vehicle_type) {
                $ambulance->type = $lockedRequest->vehicle_type;
            }
            if ($lockedRequest->profile_photo_path) {
                $user->profile_photo_path = $lockedRequest->profile_photo_path;
                $application->profile_photo_path = $lockedRequest->profile_photo_path;
            }
            foreach ([
                'driving_license_photo_path',
                'nid_photo_path',
                'ambulance_photo_path',
                'ambulance_license_photo_path',
            ] as $column) {
                if ($lockedRequest->{$column}) {
                    $application->{$column} = $lockedRequest->{$column};
                }
            }

            $user->initial_verification_completed = true;
            $user->save();
            $ambulance->save();
            $application->save();
            $lockedRequest->status = 'approved';
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $this->restoreAmbulanceAvailability($lockedRequest, $ambulance);
            $user->notify(new DriverProfileUpdateNotification(
                'approved',
                'Your driver verification update was approved. The changes are now active, and availability controls are restored.'
            ));
        });

        return redirect()->route('admin.driver-profile-updates.show', $changeRequest)
            ->with('success', 'Driver profile update approved.');
    }

    public function rejectDriverUpdate(Request $request, DriverProfileChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($changeRequest, $validated): void {
            $lockedRequest = DriverProfileChangeRequest::query()->lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless($lockedRequest->status === 'pending', 409, 'This update has already been reviewed.');
            $user = User::query()->lockForUpdate()->findOrFail($lockedRequest->user_id);

            $ambulance = Ambulance::query()
                ->lockForUpdate()
                ->where('driver_user_id', $lockedRequest->user_id)
                ->firstOrFail();

            $lockedRequest->status = 'rejected';
            $lockedRequest->admin_notes = $validated['admin_notes'] ?? null;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $this->restoreAmbulanceAvailability($lockedRequest, $ambulance);
            $user->notify(new DriverProfileUpdateNotification(
                'rejected',
                'Your driver verification update was rejected. Reason: '.$lockedRequest->admin_notes
            ));
        });

        return redirect()->route('admin.driver-profile-updates.show', $changeRequest)
            ->with('success', 'Driver profile update rejected.');
    }

    public function driverDocument(Request $request, string $document)
    {
        $columns = [
            'profile_photo' => 'profile_photo_path',
            'driving_license' => 'driving_license_photo_path',
            'nid' => 'nid_photo_path',
            'ambulance_photo' => 'ambulance_photo_path',
            'ambulance_license' => 'ambulance_license_photo_path',
        ];
        abort_unless(isset($columns[$document]), 404);

        $application = $request->user()->driverApplication()->firstOrFail();
        $path = $application->{$columns[$document]};
        abort_unless(Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, basename($path), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function restoreAmbulanceAvailability(
        DriverProfileChangeRequest $changeRequest,
        Ambulance $ambulance
    ): void {
        if (
            $changeRequest->previous_ambulance_status === 'available'
            && $ambulance->status === 'unavailable'
        ) {
            $ambulance->update(['status' => 'available']);
        }
    }
}
