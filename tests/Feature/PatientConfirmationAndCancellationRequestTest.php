<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use App\Models\TripCancellationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientConfirmationAndCancellationRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createDriverWithAmbulance(string $phone = '01811223344', string $status = 'available'): array
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'name' => 'Rahim Driver',
            'phone' => $phone,
            'initial_verification_completed' => true,
        ]);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHK-TR-' . uniqid(),
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => $status,
            'is_active' => true,
            'latitude' => '23.8103',
            'longitude' => '90.4125',
            'location_updated_at' => now(),
        ]);

        return [$driver, $ambulance];
    }

    public function test_patient_sees_confirm_complete_button_and_completing_releases_driver_booking(): void
    {
        [$driver, $ambulance] = $this->createDriverWithAmbulance();
        $patient = User::factory()->create([
            'role' => 'patient',
            'name' => 'Karim Patient',
            'phone' => '01799887766',
        ]);
        $otherPatient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Banani, Dhaka',
            'pickup_district' => 'Dhaka',
            'pickup_upazila' => 'Banani',
            'dropoff_address' => 'DMCH, Dhaka',
            'dropoff_district' => 'Dhaka',
            'dropoff_upazila' => 'Shahbagh',
            'contact_phone' => '01799887766',
            'status' => 'pending',
        ]);

        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted'])
            ->assertRedirect(route('driver.bookings.show', $booking));

        $this->assertSame('busy', $ambulance->fresh()->status);

        // Patient sees the confirmation button on booking details and dashboard
        $this->actingAs($patient)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Confirm Trip Completed')
            ->assertSee(route('bookings.complete', $booking));

        $this->actingAs($patient)
            ->get(route('citizen.dashboard'))
            ->assertOk()
            ->assertSee('Confirm Trip Completed');

        // Another patient cannot complete someone else's booking
        $this->actingAs($otherPatient)
            ->post(route('bookings.complete', $booking))
            ->assertNotFound();

        // Driver cannot self-complete
        $this->actingAs($driver)
            ->post(route('driver.bookings.complete', $booking))
            ->assertForbidden();

        // Patient completes the trip
        $this->actingAs($patient)
            ->post(route('bookings.complete', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('available', $ambulance->fresh()->status);
        $this->assertFalse($driver->fresh()->hasActiveTrip());
        $this->assertGreaterThan(0, $driver->notifications()->count());
    }

    public function test_driver_can_send_cancellation_request_for_booking_and_admin_can_view_details_and_accept(): void
    {
        [$driver, $ambulance] = $this->createDriverWithAmbulance('01855551111', 'busy');
        $patient = User::factory()->create([
            'role' => 'patient',
            'name' => 'Salma Begum',
            'phone' => '01711112222',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Dhanmondi 27, Dhaka',
            'pickup_district' => 'Dhaka',
            'pickup_upazila' => 'Dhanmondi',
            'dropoff_address' => 'Square Hospital, Dhaka',
            'dropoff_district' => 'Dhaka',
            'dropoff_upazila' => 'Dhanmondi',
            'contact_phone' => '01711112222',
            'emergency_type' => 'Trauma',
            'status' => 'accepted',
            'responded_at' => now(),
        ]);

        // Driver submits cancellation request with reason
        $this->actingAs($driver)
            ->from(route('driver.bookings.show', $booking))
            ->post(route('driver.bookings.cancellation-request', $booking), [
                'reason' => 'Patient refused to confirm completion after arrival at hospital.',
            ])
            ->assertRedirect(route('driver.bookings.show', $booking))
            ->assertSessionHas('success');

        $cancellation = TripCancellationRequest::firstOrFail();
        $this->assertSame('pending', $cancellation->status);
        $this->assertSame($booking->id, $cancellation->ambulance_booking_id);
        $this->assertSame($driver->id, $cancellation->driver_user_id);
        $this->assertSame($patient->id, $cancellation->patient_user_id);
        $this->assertGreaterThan(0, $admin->notifications()->count());

        // Duplicate pending cancellation request is rejected
        $this->actingAs($driver)
            ->from(route('driver.bookings.show', $booking))
            ->post(route('driver.bookings.cancellation-request', $booking), [
                'reason' => 'Trying to send duplicate request.',
            ])
            ->assertSessionHasErrors('reason');

        // Admin sees it on dashboard and index, and clicks into details
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Driver trip cancellation requests')
            ->assertSee('01855551111')
            ->assertSee('01711112222');

        $this->actingAs($admin)
            ->get(route('admin.cancellation-requests.index'))
            ->assertOk()
            ->assertSee('Booking #' . $booking->id);

        $this->actingAs($admin)
            ->get(route('admin.cancellation-requests.show', $cancellation))
            ->assertOk()
            ->assertSee('01711112222') // Patient phone number
            ->assertSee('01855551111') // Driver phone number
            ->assertSee('Dhanmondi 27, Dhaka') // Trip info
            ->assertSee('Square Hospital, Dhaka')
            ->assertSee('Patient refused to confirm completion after arrival at hospital.')
            ->assertSee('Accept Cancellation')
            ->assertSee('Reject Cancellation');

        // Admin accepts cancellation request -> trip cancelled and ambulance becomes available
        $this->actingAs($admin)
            ->post(route('admin.cancellation-requests.accept', $cancellation), [
                'admin_notes' => 'Verified with patient over phone.',
            ])
            ->assertRedirect(route('admin.cancellation-requests.show', $cancellation))
            ->assertSessionHas('success');

        $cancellation->refresh();
        $this->assertSame('accepted', $cancellation->status);
        $this->assertSame($admin->id, $cancellation->reviewed_by);
        $this->assertSame('Verified with patient over phone.', $cancellation->admin_notes);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('available', $ambulance->fresh()->status);
        $this->assertFalse($driver->fresh()->hasActiveTrip());
    }

    public function test_admin_can_reject_cancellation_request_keeping_trip_active(): void
    {
        [$driver, $ambulance] = $this->createDriverWithAmbulance('01866661111', 'busy');
        $patient = User::factory()->create(['role' => 'patient', 'phone' => '01733334444']);
        $admin = User::factory()->create(['role' => 'admin']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Mirpur 1, Dhaka',
            'contact_phone' => '01733334444',
            'status' => 'accepted',
        ]);

        $this->actingAs($driver)
            ->post(route('driver.bookings.cancellation-request', $booking), [
                'reason' => 'Patient phone not reachable at pickup.',
            ]);

        $cancellation = TripCancellationRequest::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.cancellation-requests.reject', $cancellation), [
                'admin_notes' => 'Patient confirmed driver is still en route.',
            ])
            ->assertRedirect(route('admin.cancellation-requests.show', $cancellation))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $cancellation->fresh()->status);
        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertSame('busy', $ambulance->fresh()->status);
        $this->assertTrue($driver->fresh()->hasActiveTrip());
        $this->assertGreaterThan(0, $driver->notifications()->count());
    }

    public function test_emergency_sos_patient_confirmation_and_driver_cancellation_request_flow(): void
    {
        [$driver, $ambulance] = $this->createDriverWithAmbulance('01877771111', 'booked');
        $citizen = User::factory()->create(['role' => 'citizen', 'phone' => '01755556666']);
        $admin = User::factory()->create(['role' => 'admin']);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Citizen Hasan',
            'phone' => '01755556666',
            'emergency_type' => 'Cardiac',
            'pickup_address' => 'Uttara Sector 7, Dhaka',
            'status' => 'assigned',
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'matched',
            'current_candidate_driver_id' => $driver->id,
        ]);

        $assignment = AmbulanceAssignment::create([
            'emergency_request_id' => $emergencyRequest->id,
            'ambulance_id' => $ambulance->id,
            'operator_id' => $driver->id,
            'assigned_by' => $driver->id,
            'assigned_at' => now(),
        ]);

        // Citizen sees Confirm Trip Completed button
        $this->actingAs($citizen)
            ->get(route('emergency-requests.show', $emergencyRequest))
            ->assertOk()
            ->assertSee('Confirm Trip Completed')
            ->assertSee(route('emergency-requests.complete', $emergencyRequest));

        // Driver submits cancellation request for emergency trip
        $this->actingAs($driver)
            ->post(route('driver.emergency-requests.cancellation-request', $emergencyRequest), [
                'reason' => 'Wrong location provided, unable to locate patient.',
            ])
            ->assertRedirect();

        $cancellation = TripCancellationRequest::firstOrFail();
        $this->assertSame($emergencyRequest->id, $cancellation->emergency_request_id);

        // Citizen instead confirms trip completion -> closes pending cancellation and frees ambulance
        $this->actingAs($citizen)
            ->post(route('emergency-requests.complete', $emergencyRequest))
            ->assertRedirect(route('emergency-requests.show', $emergencyRequest));

        $this->assertSame('completed', $emergencyRequest->fresh()->status);
        $this->assertNotNull($assignment->fresh()->released_at);
        $this->assertSame('available', $ambulance->fresh()->status);
        $this->assertSame('rejected', $cancellation->fresh()->status);

        // Non-admin cannot access admin cancellation routes
        $this->actingAs($driver)
            ->get(route('admin.cancellation-requests.index'))
            ->assertForbidden();
        $this->actingAs($citizen)
            ->get(route('admin.cancellation-requests.show', $cancellation))
            ->assertForbidden();
    }
}
