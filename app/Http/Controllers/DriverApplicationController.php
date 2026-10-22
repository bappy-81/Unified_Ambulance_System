<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverApplication;
use App\Models\User;
use App\Services\BangladeshGeography;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverApplicationController extends Controller
{
    private const DOCUMENTS = [
        'profile_photo' => 'profile_photo_path',
        'driving_license' => 'driving_license_photo_path',
        'nid' => 'nid_photo_path',
        'ambulance_photo' => 'ambulance_photo_path',
        'ambulance_license' => 'ambulance_license_photo_path',
    ];

    public function create(BangladeshGeography $geography): View
    {
        return view('auth.driver-application', [
            'ambulanceTypes' => AmbulanceType::cases(),
            'districts' => $geography->districts(),
            'upazilasByDistrict' => $geography->upazilasGroupedByDistrict(),
        ]);
    }

    public function store(Request $request, BangladeshGeography $geography): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('driver_applications', 'email')->where(
                    fn ($query) => $query->where('status', 'pending')
                ),
            ],
            'password' => ['required', 'confirmed', 'min:8'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'vehicle_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ambulances', 'vehicle_number'),
                Rule::unique('driver_applications', 'vehicle_number')->where(
                    fn ($query) => $query->where('status', 'pending')
                ),
            ],
            'vehicle_type' => ['required', Rule::in(AmbulanceType::values())],
            'district_id' => ['required', 'string', Rule::in($geography->districtIds())],
            'upazila_id' => [
                'required',
                'string',
                Rule::in($geography->upazilaIdsForDistrict(
                    is_string($request->input('district_id')) ? $request->input('district_id') : ''
                )),
            ],
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'driving_license' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nid' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ambulance_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ambulance_license' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $paths = [];
        foreach (self::DOCUMENTS as $field => $column) {
            $paths[$column] = $request->file($field)->store('driver-applications', 'private');
        }

        DriverApplication::create([
            ...collect($validated)->except([
                'profile_photo',
                'driving_license',
                'nid',
                'ambulance_photo',
                'ambulance_license',
            ])->all(),
            ...$paths,
        ]);

        return redirect()->route('login')->with(
            'status',
            'Your driver application has been submitted. You can log in after an administrator approves it.'
        );
    }

    public function adminIndex(): View
    {
        return view('admin.driver-applications.index', [
            'applications' => DriverApplication::with('user')->latest()->paginate(15),
        ]);
    }

    public function adminShow(DriverApplication $driverApplication): View
    {
        return view('admin.driver-applications.show', [
            'application' => $driverApplication,
        ]);
    }

    public function document(DriverApplication $driverApplication, string $document): StreamedResponse
    {
        abort_unless(isset(self::DOCUMENTS[$document]), 404);

        $path = $driverApplication->{self::DOCUMENTS[$document]};
        abort_unless(Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, basename($path), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(DriverApplication $driverApplication): RedirectResponse
    {
        DB::transaction(function () use ($driverApplication): void {
            $application = DriverApplication::query()->lockForUpdate()->findOrFail($driverApplication->id);

            abort_unless($application->status === 'pending', 409, 'This application has already been reviewed.');

            $user = User::create([
                'name' => $application->name,
                'email' => $application->email,
                'password' => $application->password,
                'phone' => $application->phone,
                'address' => $application->address,
                'profile_photo_path' => $application->profile_photo_path,
            ]);
            $user->role = 'driver';
            $user->save();

            Ambulance::create([
                'driver_user_id' => $user->id,
                'vehicle_number' => $application->vehicle_number,
                'type' => $application->vehicle_type,
                'primary_district_id' => $application->district_id,
                'primary_upazila_id' => $application->upazila_id,
                'status' => 'unavailable',
                'is_active' => true,
            ]);

            $application->user_id = $user->id;
            $application->status = 'approved';
            $application->reviewed_at = now();
            $application->save();
        });

        return redirect()->route('admin.driver-applications.show', $driverApplication)
            ->with('status', 'Driver application approved. The driver account is now active.');
    }

    public function reject(Request $request, DriverApplication $driverApplication): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless($driverApplication->status === 'pending', 409, 'This application has already been reviewed.');

        $driverApplication->status = 'rejected';
        $driverApplication->admin_notes = $validated['admin_notes'] ?? null;
        $driverApplication->reviewed_at = now();
        $driverApplication->save();

        return redirect()->route('admin.driver-applications.show', $driverApplication)
            ->with('status', 'Driver application rejected.');
    }

    public function profilePhoto(User $driver): StreamedResponse
    {
        abort_unless($driver->role === 'driver' && $driver->profile_photo_path, 404);

        abort_unless(Storage::disk('private')->exists($driver->profile_photo_path), 404);

        return Storage::disk('private')->response($driver->profile_photo_path, basename($driver->profile_photo_path), [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
