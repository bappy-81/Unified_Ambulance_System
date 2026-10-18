<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HospitalController extends Controller
{
    public function index(): View
    {
        return view('hospitals.index', [
            'hospitals' => Hospital::withCount('ambulances')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('hospitals.create', ['hospital' => new Hospital]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        Hospital::create($validated);

        return redirect()->route('admin.hospitals.index')->with('status', 'Hospital created.');
    }

    public function show(Hospital $hospital): View
    {
        $hospital->load('ambulances');

        return view('hospitals.show', compact('hospital'));
    }

    public function edit(Hospital $hospital): View
    {
        return view('hospitals.edit', compact('hospital'));
    }

    public function update(Request $request, Hospital $hospital): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $hospital->update($validated);

        return redirect()->route('admin.hospitals.show', $hospital)->with('status', 'Hospital updated.');
    }

    public function destroy(Hospital $hospital): RedirectResponse
    {
        $hospital->update(['is_active' => false]);

        return redirect()->route('admin.hospitals.index')->with('status', 'Hospital deactivated.');
    }
}
