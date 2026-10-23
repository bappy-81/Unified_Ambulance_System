<?php

namespace App\Http\Controllers;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\Hospital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AmbulanceController extends Controller
{
    public function index(): View
    {
        return view('ambulances.index', [
            'ambulances' => Ambulance::with('hospital')->orderBy('vehicle_number')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('ambulances.create', [
            'ambulance' => new Ambulance,
            'hospitals' => Hospital::where('is_active', true)->orderBy('name')->get(),
            'ambulanceTypes' => AmbulanceType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_number' => ['required', 'string', 'max:50', 'unique:ambulances,vehicle_number'],
            'type' => ['required', Rule::in(AmbulanceType::values())],
            'status' => ['required', Rule::in(['available', 'maintenance', 'unavailable'])],
            'hospital_id' => ['nullable', 'integer', 'exists:hospitals,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        Ambulance::create($validated);

        return redirect()->route('admin.ambulances.index')->with('status', 'Ambulance created.');
    }

    public function show(Ambulance $ambulance): View
    {
        $ambulance->load('hospital');

        return view('ambulances.show', compact('ambulance'));
    }

    public function edit(Ambulance $ambulance): View
    {
        return view('ambulances.edit', [
            'ambulance' => $ambulance,
            'hospitals' => Hospital::where('is_active', true)
                ->orWhere('id', $ambulance->hospital_id)
                ->orderBy('name')
                ->get(),
            'ambulanceTypes' => AmbulanceType::cases(),
        ]);
    }

    public function update(Request $request, Ambulance $ambulance): RedirectResponse
    {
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
        ]);

        $validated['is_active'] = $request->boolean('is_active');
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
