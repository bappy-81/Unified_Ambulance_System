<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverApplication;
use App\Models\Hospital;
use App\Models\User;
use App\Notifications\InitialPasswordChangeNotification;
use App\Services\BangladeshGeography;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AmbulanceController extends Controller
{
    public function index(): View
    {
        return view('ambulances.index', [
            'ambulances' => Ambulance::with(['hospital', 'driver'])->orderBy('vehicle_number')->paginate(15),
        ]);
    }

    public function create(BangladeshGeography $geography): View
    {
        return view('ambulances.create', [
            'ambulance' => new Ambulance,
            'hospitals' => Hospital::where('is_active', true)->orderBy('name')->get(),
            'ambulanceTypes' => AmbulanceType::cases(),
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
        ]);
    }

    public function store(Request $request, BangladeshGeography $geography): RedirectResponse
    {
        $hasDriver = filled($request->input('driver_email'))
            || filled($request->input('driver_name'))
            || filled($request->input('initial_password'));

        $districtId = is_string($request->input('primary_district_id')) ? $request->input('primary_district_id') : '';

        $rules = [
            'vehicle_number' => ['required', 'string', 'max:50', 'unique:ambulances,vehicle_number'],
            'type' => ['required', Rule::in(AmbulanceType::values())],
            'status' => ['required', Rule::in(['available', 'maintenance', 'unavailable'])],
            'hospital_id' => ['nullable', 'integer', 'exists:hospitals,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'ambulance_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'primary_district_id' => ['nullable', 'string', Rule::in($geography->districtIds())],
            'primary_upazila_id' => [
                'nullable',
                'string',
                Rule::in($geography->upazilaIdsForDistrict($districtId)),
            ],
        ];

        if ($hasDriver) {
            $rules['driver_name'] = ['required', 'string', 'max:255'];
            $rules['driver_email'] = ['required', 'string', 'email', 'max:255', 'unique:users,email'];
            $rules['initial_password'] = ['required', 'string', 'min:8'];
            $rules['driver_phone'] = ['nullable', 'string', 'max:30'];
            $rules['primary_district_id'] = ['required', 'string', Rule::in($geography->districtIds())];
            $rules['primary_upazila_id'] = [
                'required',
                'string',
                Rule::in($geography->upazilaIdsForDistrict($districtId)),
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($request, $validated, $hasDriver): void {
            $ambulancePhotoPath = null;
            if ($request->hasFile('ambulance_photo')) {
                $ambulancePhotoPath = $request->file('ambulance_photo')->store('ambulances', 'private');
            }

            $ambulanceData = [
                'vehicle_number' => $validated['vehicle_number'],
                'type' => $validated['type'],
                'status' => $validated['status'],
                'hospital_id' => $validated['hospital_id'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'primary_district_id' => $validated['primary_district_id'] ?? null,
                'primary_upazila_id' => $validated['primary_upazila_id'] ?? null,
                'ambulance_photo_path' => $ambulancePhotoPath,
            ];

            if ($hasDriver) {
                $driverUser = User::create([
                    'name' => $validated['driver_name'],
                    'email' => $validated['driver_email'],
                    'password' => $validated['initial_password'],
                    'phone' => $validated['driver_phone'] ?? 'N/A',
                    'role' => 'driver',
                    'must_change_password' => true,
                    'initial_verification_completed' => false,
                ]);

                $ambulanceData['driver_user_id'] = $driverUser->id;

                DriverApplication::create([
                    'user_id' => $driverUser->id,
                    'name' => $driverUser->name,
                    'email' => $driverUser->email,
                    'password' => $driverUser->password,
                    'phone' => $driverUser->phone,
                    'address' => $driverUser->address ?? 'N/A',
                    'vehicle_number' => $ambulanceData['vehicle_number'],
                    'vehicle_type' => $ambulanceData['type'],
                    'district_id' => $ambulanceData['primary_district_id'],
                    'upazila_id' => $ambulanceData['primary_upazila_id'],
                    'ambulance_photo_path' => $ambulancePhotoPath,
                    'profile_photo_path' => null,
                    'driving_license_photo_path' => null,
                    'nid_photo_path' => null,
                    'ambulance_license_photo_path' => null,
                    'status' => 'approved',
                    'reviewed_at' => now(),
                ]);

                $driverUser->notify(new InitialPasswordChangeNotification);
            }

            Ambulance::create($ambulanceData);
        });

        return redirect()->route('admin.ambulances.index')->with('status', 'Ambulance created.');
    }

    public function show(Ambulance $ambulance): View
    {
        $ambulance->load(['hospital', 'driver']);

        return view('ambulances.show', compact('ambulance'));
    }

    public function photo(Ambulance $ambulance): StreamedResponse
    {
        abort_unless($ambulance->ambulance_photo_path, 404);
        abort_unless(Storage::disk('private')->exists($ambulance->ambulance_photo_path), 404);

        return Storage::disk('private')->response(
            $ambulance->ambulance_photo_path,
            basename($ambulance->ambulance_photo_path),
            [
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function edit(Ambulance $ambulance, BangladeshGeography $geography): View
    {
        return view('ambulances.edit', [
            'ambulance' => $ambulance,
            'hospitals' => Hospital::where('is_active', true)
                ->orWhere('id', $ambulance->hospital_id)
                ->orderBy('name')
                ->get(),
            'ambulanceTypes' => AmbulanceType::cases(),
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
        ]);
    }

    public function update(Request $request, Ambulance $ambulance, BangladeshGeography $geography): RedirectResponse
    {
        $districtId = is_string($request->input('primary_district_id')) ? $request->input('primary_district_id') : '';

        $validated = $request->validate([
            'vehicle_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ambulances', 'vehicle_number')->ignore($ambulance->id),
            ],
            'type' => ['required', Rule::in([
                ...AmbulanceType::values(),
                $ambulance->type,
            ])],
            'status' => ['required', Rule::in(['available', 'maintenance', 'unavailable'])],
            'hospital_id' => ['nullable', 'integer', 'exists:hospitals,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'ambulance_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'primary_district_id' => ['nullable', 'string', Rule::in($geography->districtIds())],
            'primary_upazila_id' => [
                'nullable',
                'string',
                Rule::in($geography->upazilaIdsForDistrict($districtId)),
            ],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('ambulance_photo')) {
            $validated['ambulance_photo_path'] = $request->file('ambulance_photo')->store('ambulances', 'private');
        }
        unset($validated['ambulance_photo']);

        DB::transaction(function () use ($ambulance, $validated): void {
            $lockedAmbulance = Ambulance::query()->lockForUpdate()->findOrFail($ambulance->id);
            $this->ensureNoActiveDispatchAssignment($lockedAmbulance);
            $lockedAmbulance->update($validated);
        });

        return redirect()->route('admin.ambulances.show', $ambulance)->with('status', 'Ambulance updated.');
    }

    public function destroy(Ambulance $ambulance): RedirectResponse
    {
        DB::transaction(function () use ($ambulance): void {
            $lockedAmbulance = Ambulance::query()->lockForUpdate()->findOrFail($ambulance->id);
            $this->ensureNoActiveDispatchAssignment($lockedAmbulance);
            $lockedAmbulance->update(['is_active' => false]);
        });

        return redirect()->route('admin.ambulances.index')->with('status', 'Ambulance deactivated.');
    }

    private function ensureNoActiveDispatchAssignment(Ambulance $ambulance): void
    {
        if ($ambulance->assignments()->whereNull('released_at')->exists()) {
            throw ValidationException::withMessages([
                'ambulance' => 'This ambulance cannot be changed while it has an active dispatch assignment.',
            ]);
        }
    }
}
