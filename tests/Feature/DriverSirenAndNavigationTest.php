<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverSirenAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_dashboard_renders_siren_audio_controls_and_emergency_modal(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SIREN-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        $response = $this->actingAs($driver)->get(route('driver.dashboard'));

        $response->assertOk();
        $response->assertSee('Siren Alert: Active');
        $response->assertSee('driverEmergencyModalBackdrop');
        $response->assertSee('NEW EMERGENCY REQUEST');
        $response->assertSee('demCountdownNumber');
        $response->assertSee('Accept Booking');
        $response->assertSee('Decline (Auto-Cascade)');
    }

    public function test_driver_incoming_requests_api_detects_emergency_sos(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SIREN-02',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8100,
            'longitude' => 90.4120,
        ]);

        $citizen = User::factory()->create(['role' => 'citizen']);
        $sosRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Emergency Caller',
            'phone' => '01712345678',
            'emergency_type' => 'Cardiac / Heart Attack',
            'pickup_address' => 'Gulshan 1, Dhaka',
            'latitude' => 23.8150,
            'longitude' => 90.4150,
            'status' => 'pending',
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'searching',
            'current_candidate_driver_id' => $driver->id,
            'candidate_expires_at' => now()->addSeconds(20),
        ]);

        $response = $this->actingAs($driver)->getJson(route('driver.incoming-requests'));

        $response->assertOk();
        $response->assertJsonPath('has_incoming', true);
        $response->assertJsonPath('type', 'sos');
        $response->assertJsonPath('id', $sosRequest->id);
        $response->assertJsonPath('phone', '01712345678');
        $response->assertJsonPath('emergency_type', 'Cardiac / Heart Attack');
        $this->assertNotNull($response->json('distance_km'));
        $this->assertLessThanOrEqual(20, $response->json('remaining_seconds'));
    }

    public function test_driver_incoming_requests_api_detects_pending_booking(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SIREN-03',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8100,
            'longitude' => 90.4120,
        ]);

        $patient = User::factory()->create(['role' => 'patient', 'name' => 'Patient Farhan']);
        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01899887766',
            'pickup_address' => 'Banani, Dhaka',
            'pickup_latitude' => 23.8200,
            'pickup_longitude' => 90.4100,
            'emergency_type' => 'Accident Trauma',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($driver)->getJson(route('driver.incoming-requests'));

        $response->assertOk();
        $response->assertJsonPath('has_incoming', true);
        $response->assertJsonPath('type', 'booking');
        $response->assertJsonPath('id', $booking->id);
        $response->assertJsonPath('caller_name', 'Patient Farhan');
        $response->assertJsonPath('phone', '01899887766');
    }

    public function test_driver_can_respond_with_response_rejected_to_booking(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SIREN-04',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        $patient = User::factory()->create(['role' => 'patient']);
        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Uttara, Dhaka',
            'status' => 'pending',
        ]);

        // Responding via JSON with response: 'rejected'
        $response = $this->actingAs($driver)->postJson(route('driver.bookings.respond', $booking), [
            'response' => 'rejected',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('status', 'rejected');

        $booking->refresh();
        $this->assertSame('rejected', $booking->status);
    }

    public function test_accepted_trip_renders_google_maps_turn_by_turn_navigation_link(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SIREN-05',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'booked',
            'is_active' => true,
        ]);

        $patient = User::factory()->create(['role' => 'patient']);
        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01711223344',
            'pickup_address' => 'Dhanmondi, Dhaka',
            'pickup_latitude' => 23.7461,
            'pickup_longitude' => 90.3742,
            'dropoff_address' => 'Square Hospital',
            'dropoff_latitude' => 23.7530,
            'dropoff_longitude' => 90.3815,
            'status' => 'accepted',
        ]);

        // 1. In driver booking review page
        $showResponse = $this->actingAs($driver)->get(route('driver.bookings.show', $booking));
        $showResponse->assertOk();
        $showResponse->assertSee('Start Google Maps Turn-by-Turn Voice Navigation');
        $showResponse->assertSee('destination=23.7461,90.3742');

        // 2. Transporting phase updates destination to dropoff/hospital
        $booking->update(['status' => 'transporting']);
        $transportResponse = $this->actingAs($driver)->get(route('driver.bookings.show', $booking));
        $transportResponse->assertOk();
        $transportResponse->assertSee('destination=23.753,90.3815');

        // 3. Driver dashboard also shows active booking with voice navigation
        $dashboardResponse = $this->actingAs($driver)->get(route('driver.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('Start Google Maps Turn-by-Turn Voice Navigation');
    }
}
