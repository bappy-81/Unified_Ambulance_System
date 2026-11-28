<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use App\Models\User;
use App\Services\AmbulanceBookingNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverSingleActiveTripLockTest extends TestCase
{
    use RefreshDatabase;

    private function createDriverAndAmbulance(string $status = 'available'): array
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'phone' => '018' . rand(10000000, 99999999),
            'initial_verification_completed' => true,
        ]);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHK-LOCK-' . uniqid(),
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => $status,
            'is_active' => true,
            'latitude' => '23.8103',
            'longitude' => '90.4125',
            'location_updated_at' => now(),
        ]);

        return [$driver, $ambulance];
    }

    public function test_has_active_trip_returns_true_when_driver_has_accepted_or_in_transit_booking(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $this->assertFalse($driver->hasActiveTrip());
        $this->assertFalse($ambulance->hasActiveTrip());

        // Booking with status 'accepted'
        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Banani, Dhaka',
            'contact_phone' => '01711000000',
            'status' => 'accepted',
        ]);

        $this->assertTrue($ambulance->fresh()->hasActiveTrip());
        $this->assertTrue($driver->fresh()->hasActiveTrip());

        // Update to in_transit
        $booking->update(['status' => 'in_transit']);
        $this->assertTrue($ambulance->fresh()->hasActiveTrip());
        $this->assertTrue($driver->fresh()->hasActiveTrip());

        // Completed booking is not active
        $booking->update(['status' => 'completed']);
        $this->assertFalse($ambulance->fresh()->hasActiveTrip());
        $this->assertFalse($driver->fresh()->hasActiveTrip());
    }

    public function test_has_active_trip_returns_true_when_driver_has_active_emergency_assignment(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $patient->id,
            'caller_name' => 'Emergency Caller',
            'phone' => '01711222333',
            'emergency_type' => 'Cardiovascular/Heart Attack',
            'pickup_address' => 'Mirpur-10, Dhaka',
            'latitude' => '23.8067',
            'longitude' => '90.3687',
            'status' => 'accepted',
        ]);

        $assignment = AmbulanceAssignment::create([
            'emergency_request_id' => $emergencyRequest->id,
            'ambulance_id' => $ambulance->id,
            'operator_id' => $driver->id,
            'assigned_by' => $driver->id,
            'assigned_at' => now(),
        ]);

        $this->assertTrue($ambulance->fresh()->hasActiveTrip());
        $this->assertTrue($driver->fresh()->hasActiveTrip());

        // Released assignment clears active trip
        $assignment->update(['released_at' => now()]);
        $this->assertFalse($ambulance->fresh()->hasActiveTrip());
        $this->assertFalse($driver->fresh()->hasActiveTrip());
    }

    public function test_driver_cannot_accept_second_booking_while_first_booking_is_active(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patientA = User::factory()->create(['role' => 'patient']);
        $patientB = User::factory()->create(['role' => 'patient']);

        $bookingA = AmbulanceBooking::create([
            'patient_user_id' => $patientA->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Gulshan 1, Dhaka',
            'contact_phone' => '01711111111',
            'status' => 'pending',
        ]);

        $bookingB = AmbulanceBooking::create([
            'patient_user_id' => $patientB->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Dhanmondi, Dhaka',
            'contact_phone' => '01722222222',
            'status' => 'pending',
        ]);

        // Accept first booking
        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $bookingA), ['decision' => 'accepted'])
            ->assertRedirect(route('driver.bookings.show', $bookingA));

        $this->assertSame('accepted', $bookingA->fresh()->status);
        $this->assertSame('busy', $ambulance->fresh()->status);
        $this->assertTrue($driver->fresh()->hasActiveTrip());

        // Try to accept second booking while first is active
        $response = $this->actingAs($driver)
            ->from(route('driver.bookings.show', $bookingB))
            ->post(route('driver.bookings.respond', $bookingB), ['decision' => 'accepted']);

        $response->assertSessionHasErrors(['decision' => 'You already have an active ongoing trip.']);
        $this->assertSame('pending', $bookingB->fresh()->status);
    }

    public function test_driver_cannot_accept_booking_when_ambulance_status_is_busy_or_unavailable(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance(status: 'unavailable');
        $patient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Mohakhali, Dhaka',
            'contact_phone' => '01733333333',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($driver)
            ->from(route('driver.bookings.show', $booking))
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted']);

        $response->assertSessionHasErrors(['decision' => 'You already have an active ongoing trip.']);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_driver_incoming_requests_polling_suppression_when_on_active_trip(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        // When no active trip, polling responds normally
        $resBefore = $this->actingAs($driver)
            ->getJson(route('driver.incoming-requests'));
        $resBefore->assertOk()
            ->assertJson(['has_incoming' => false]);
        $this->assertArrayNotHasKey('on_active_trip', $resBefore->json());

        // Create an active accepted booking
        AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Uttara, Dhaka',
            'contact_phone' => '01744444444',
            'status' => 'accepted',
        ]);

        // When on active trip, polling returns suppression payload immediately
        $resAfter = $this->actingAs($driver)
            ->getJson(route('driver.incoming-requests'));

        $resAfter->assertOk()
            ->assertJson([
                'has_incoming' => false,
                'on_active_trip' => true,
            ]);
    }

    public function test_patient_can_confirm_trip_completion_and_driver_cannot_self_complete(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Tejgaon, Dhaka',
            'contact_phone' => '01755555555',
            'status' => 'pending',
        ]);

        // Accept trip
        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted']);

        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertSame('busy', $ambulance->fresh()->status);
        $this->assertTrue($driver->fresh()->hasActiveTrip());

        // Driver CANNOT self-complete the trip
        $this->actingAs($driver)
            ->post(route('driver.bookings.complete', $booking))
            ->assertForbidden();

        $this->assertSame('accepted', $booking->fresh()->status);
        $this->assertSame('busy', $ambulance->fresh()->status);

        // Mock notifier to verify driver notification is delivered on patient confirmation
        $notifierMock = $this->createMock(AmbulanceBookingNotifier::class);
        $notifierMock->expects($this->atLeastOnce())
            ->method('send');
        $this->app->instance(AmbulanceBookingNotifier::class, $notifierMock);

        // Patient confirms trip completion
        $response = $this->actingAs($patient)
            ->post(route('bookings.complete', $booking));

        $response->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success', 'Trip confirmed as completed. The driver and ambulance are now available.');

        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('available', $ambulance->fresh()->status);
        $this->assertFalse($driver->fresh()->hasActiveTrip());

        // Driver can now accept another trip!
        $booking2 = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Motijheel, Dhaka',
            'contact_phone' => '01766666666',
            'status' => 'pending',
        ]);

        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking2), ['decision' => 'accepted'])
            ->assertRedirect(route('driver.bookings.show', $booking2));

        $this->assertSame('accepted', $booking2->fresh()->status);
        $this->assertSame('busy', $ambulance->fresh()->status);
    }

    public function test_driver_cannot_complete_booking_belonging_to_another_driver(): void
    {
        [$driver1, $ambulance1] = $this->createDriverAndAmbulance();
        [$driver2, $ambulance2] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance1->id,
            'pickup_address' => 'Bashundhara, Dhaka',
            'contact_phone' => '01777777777',
            'status' => 'accepted',
        ]);

        $this->actingAs($driver2)
            ->post(route('driver.bookings.complete', $booking))
            ->assertNotFound();

        $this->assertSame('accepted', $booking->fresh()->status);
    }

    public function test_patient_cannot_complete_already_completed_or_cancelled_booking(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Baridhara, Dhaka',
            'contact_phone' => '01788888888',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($patient)
            ->post(route('bookings.complete', $booking));

        $response->assertSessionHasErrors(['booking' => 'Only an active accepted trip can be confirmed as completed.']);
    }

    public function test_active_trip_hud_is_rendered_in_driver_views(): void
    {
        [$driver, $ambulance] = $this->createDriverAndAmbulance();
        $patient = User::factory()->create(['role' => 'patient']);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Shahbagh, Dhaka',
            'pickup_latitude' => '23.7381',
            'pickup_longitude' => '90.3957',
            'contact_phone' => '01799999999',
            'status' => 'accepted',
        ]);

        // Booking Show View
        $responseShow = $this->actingAs($driver)
            ->get(route('driver.bookings.show', $booking));

        $responseShow->assertOk();
        $responseShow->assertSee('Active Trip HUD');
        $responseShow->assertSee('Waiting for patient confirmation to complete trip');
        $responseShow->assertDontSee(route('driver.bookings.complete', $booking));
        $responseShow->assertSee('01799999999');
        $responseShow->assertSee('https://www.google.com/maps/dir/?api=1', false);
        $responseShow->assertSee(route('driver.bookings.cancellation-request', $booking));

        // Driver Dashboard View
        $responseDash = $this->actingAs($driver)
            ->get(route('driver.dashboard'));

        $responseDash->assertOk();
        $responseDash->assertSee('Active Trip HUD');
        $responseDash->assertSee('Waiting for Patient Confirmation');
        $responseDash->assertDontSee(route('driver.bookings.complete', $booking));
        $responseDash->assertSee('01799999999');
        $responseDash->assertSee(route('driver.bookings.cancellation-request', $booking));
    }
}
