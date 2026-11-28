<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use App\Models\EmergencyRequestStatusHistory;
use App\Models\TripCancellationRequest;
use App\Services\AmbulanceBookingNotifier;
use App\Services\EmergencyStatusNotifier;
use App\Services\TripCancellationNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TripCancellationRequestController extends Controller
{
    public function index(): View
    {
        $cancellationRequests = TripCancellationRequest::query()
            ->with([
                'booking.patient',
                'emergencyRequest.user',
                'driver',
                'patient',
                'ambulance',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15);

        return view('admin.cancellation-requests.index', [
            'cancellationRequests' => $cancellationRequests,
        ]);
    }

    public function show(TripCancellationRequest $cancellationRequest): View
    {
        $cancellationRequest->load([
            'booking.patient',
            'booking.ambulance.driver',
            'emergencyRequest.user',
            'emergencyRequest.destinationHospital',
            'driver',
            'patient',
            'ambulance',
            'reviewer',
        ]);

        return view('admin.cancellation-requests.show', [
            'cancellationRequest' => $cancellationRequest,
        ]);
    }

    public function accept(
        Request $request,
        TripCancellationRequest $cancellationRequest,
        AmbulanceBookingNotifier $bookingNotifier,
        EmergencyStatusNotifier $emergencyNotifier,
        TripCancellationNotifier $cancellationNotifier
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $adminNotes = isset($validated['admin_notes']) && trim($validated['admin_notes']) !== ''
            ? trim($validated['admin_notes'])
            : null;

        DB::transaction(function () use ($request, $cancellationRequest, $adminNotes): void {
            $lockedRequest = TripCancellationRequest::query()
                ->lockForUpdate()
                ->findOrFail($cancellationRequest->id);

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'cancellation_request' => 'This cancellation request has already been reviewed.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'accepted',
                'admin_notes' => $adminNotes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($lockedRequest->ambulance_booking_id !== null) {
                $booking = AmbulanceBooking::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedRequest->ambulance_booking_id);
                $ambulance = Ambulance::query()
                    ->lockForUpdate()
                    ->findOrFail($booking->ambulance_id);

                if (in_array($booking->status, ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'], true)) {
                    $booking->update([
                        'status' => 'cancelled',
                        'responded_at' => now(),
                    ]);
                    $ambulance->update(['status' => 'available']);
                }
            } elseif ($lockedRequest->emergency_request_id !== null) {
                $emergencyRequest = EmergencyRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedRequest->emergency_request_id);
                $activeAssignment = $emergencyRequest->assignments()
                    ->whereNull('released_at')
                    ->lockForUpdate()
                    ->first();

                if (in_array($emergencyRequest->status, ['assigned', 'accepted', 'en_route', 'arrived', 'transporting'], true)) {
                    EmergencyRequestStatusHistory::create([
                        'emergency_request_id' => $emergencyRequest->id,
                        'ambulance_assignment_id' => $activeAssignment?->id,
                        'user_id' => $request->user()->id,
                        'from_status' => $emergencyRequest->status,
                        'to_status' => 'cancelled',
                    ]);

                    $emergencyRequest->update(['status' => 'cancelled']);
                }

                if ($activeAssignment) {
                    $ambulance = Ambulance::query()
                        ->lockForUpdate()
                        ->findOrFail($activeAssignment->ambulance_id);
                    $activeAssignment->update(['released_at' => now()]);
                    $ambulance->update(['status' => 'available']);
                }
            }
        });

        $cancellationRequest->refresh()->load(['driver', 'patient', 'booking', 'emergencyRequest']);

        if ($cancellationRequest->driver) {
            $cancellationNotifier->send(
                $cancellationRequest->driver,
                $cancellationRequest,
                "Admin approved your cancellation request for {$cancellationRequest->tripReference()}. Your ambulance is now available."
            );
        }

        if ($cancellationRequest->booking && $cancellationRequest->patient) {
            $bookingNotifier->send(
                $cancellationRequest->patient,
                $cancellationRequest->booking,
                "An administrator approved the driver's cancellation request for Booking #{$cancellationRequest->booking->id}."
            );
        } elseif ($cancellationRequest->emergencyRequest && $cancellationRequest->patient) {
            $emergencyNotifier->send(
                $cancellationRequest->patient,
                $cancellationRequest->emergencyRequest,
                "An administrator approved the driver's cancellation request for Emergency Request #{$cancellationRequest->emergencyRequest->id}."
            );
        }

        return redirect()
            ->route('admin.cancellation-requests.show', $cancellationRequest)
            ->with('success', 'Cancellation request accepted. The trip was cancelled and the ambulance is now available.');
    }

    public function reject(
        Request $request,
        TripCancellationRequest $cancellationRequest,
        TripCancellationNotifier $cancellationNotifier
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $adminNotes = isset($validated['admin_notes']) && trim($validated['admin_notes']) !== ''
            ? trim($validated['admin_notes'])
            : null;

        DB::transaction(function () use ($request, $cancellationRequest, $adminNotes): void {
            $lockedRequest = TripCancellationRequest::query()
                ->lockForUpdate()
                ->findOrFail($cancellationRequest->id);

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'cancellation_request' => 'This cancellation request has already been reviewed.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'admin_notes' => $adminNotes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        $cancellationRequest->refresh()->load('driver');
        if ($cancellationRequest->driver) {
            $noteSuffix = $adminNotes ? " Admin note: {$adminNotes}" : '';
            $cancellationNotifier->send(
                $cancellationRequest->driver,
                $cancellationRequest,
                "Admin rejected your cancellation request for {$cancellationRequest->tripReference()}. The trip remains active.{$noteSuffix}"
            );
        }

        return redirect()
            ->route('admin.cancellation-requests.show', $cancellationRequest)
            ->with('success', 'Cancellation request rejected. The trip remains active.');
    }
}
