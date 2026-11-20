<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\AmbulanceBooking;
use App\Models\EmergencyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicShareableTripTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_model_automatically_generates_unique_share_token_on_creation(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-TEST-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01700000001',
            'pickup_address' => 'House 12, Road 5, Dhanmondi',
            'pickup_latitude' => 23.7461,
            'pickup_longitude' => 90.3742,
            'dropoff_address' => 'Dhaka Medical College Hospital',
            'dropoff_latitude' => 23.7258,
            'dropoff_longitude' => 90.3976,
            'emergency_type' => 'Cardiac Emergency',
            'status' => 'pending',
        ]);

        $this->assertNotEmpty($booking->share_token);
        $this->assertIsString($booking->share_token);
        $this->assertGreaterThanOrEqual(32, strlen($booking->share_token));
    }

    public function test_emergency_request_model_automatically_generates_unique_share_token_on_creation(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $request = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Citizen Caller',
            'phone' => '01800000002',
            'emergency_type' => 'Respiratory Distress',
            'pickup_address' => 'Mirpur 10, Dhaka',
            'latitude' => 23.8071,
            'longitude' => 90.3686,
            'status' => 'pending',
        ]);

        $this->assertNotEmpty($request->share_token);
        $this->assertIsString($request->share_token);
        $this->assertGreaterThanOrEqual(32, strlen($request->share_token));
    }

    public function test_valid_booking_share_token_loads_public_tracking_page_without_auth(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create([
            'name' => 'Driver Rafiqul Islam',
            'phone' => '01711223344',
            'role' => 'driver',
        ]);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHAKA-METRO-CHA-7788',
            'type' => AmbulanceType::Icu->value,
            'status' => 'busy',
            'is_active' => true,
            'latitude' => 23.7500,
            'longitude' => 90.3800,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01799887766',
            'pickup_address' => 'Road 27, Banani',
            'pickup_latitude' => 23.7937,
            'pickup_longitude' => 90.4066,
            'dropoff_address' => 'Square Hospital, Panthapath',
            'dropoff_latitude' => 23.7533,
            'dropoff_longitude' => 90.3855,
            'emergency_type' => 'Severe Chest Pain',
            'status' => 'accepted',
        ]);

        // Unauthenticated access
        $response = $this->get(route('public.track', $booking->share_token));

        $response->assertOk();
        $response->assertSee('DHAKA-METRO-CHA-7788');
        $response->assertSee('Driver Rafiqul Islam');
        $response->assertSee('Call Driver');
        $response->assertSee('Call 999');
        $response->assertSee('Severe Chest Pain');
        $response->assertSee('Road 27, Banani');
        $response->assertSee('Square Hospital, Panthapath');
        $response->assertSee('liveEtaChip');
    }

    public function test_valid_booking_share_token_returns_live_tracking_json_data(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-ETA-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'busy',
            'is_active' => true,
            'latitude' => 23.7600,
            'longitude' => 90.3900,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01700000003',
            'pickup_address' => 'Farmgate, Dhaka',
            'pickup_latitude' => 23.7570,
            'pickup_longitude' => 90.3890,
            'dropoff_address' => 'Kurmitola General Hospital',
            'dropoff_latitude' => 23.8222,
            'dropoff_longitude' => 90.4125,
            'emergency_type' => 'Accident Injury',
            'status' => 'accepted',
        ]);

        $response = $this->getJson(route('public.track.data', $booking->share_token));

        $response->assertOk();
        $response->assertJsonStructure([
            'share_token',
            'trip_type',
            'status',
            'active',
            'eta' => ['distance_km', 'minutes', 'text'],
            'ambulance' => ['vehicle_number', 'type', 'latitude', 'longitude'],
            'driver' => ['name', 'phone'],
            'pickup' => ['address', 'latitude', 'longitude'],
            'destination' => ['address', 'latitude', 'longitude'],
        ]);

        $data = $response->json();
        $this->assertTrue($data['active']);
        $this->assertEquals('accepted', $data['status']);
        $this->assertStringContainsString('Ambulance', $data['eta']['text']);
    }

    public function test_valid_emergency_request_share_token_loads_public_tracking_page(): void
    {
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $operator = User::factory()->create(['role' => 'operator', 'name' => 'Operator Kamal']);
        $citizen = User::factory()->create(['role' => 'citizen']);

        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-EMERGENCY-SOS-99',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'busy',
            'is_active' => true,
        ]);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Citizen Requester',
            'phone' => '01700000004',
            'emergency_type' => 'Cardiac Arrest',
            'pickup_address' => 'Mohakhali DOHS, Dhaka',
            'latitude' => 23.7780,
            'longitude' => 90.3960,
            'status' => 'assigned',
        ]);

        AmbulanceAssignment::create([
            'emergency_request_id' => $emergencyRequest->id,
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
            'assigned_by' => $dispatcher->id,
            'assigned_at' => now(),
            'latitude' => 23.7750,
            'longitude' => 90.3940,
        ]);

        $response = $this->get(route('public.track', $emergencyRequest->share_token));

        $response->assertOk();
        $response->assertSee('DHA-EMERGENCY-SOS-99');
        $response->assertSee('Cardiac Arrest');
        $response->assertSee('Mohakhali DOHS, Dhaka');
        $response->assertSee('Call 999');
    }

    public function test_invalid_or_non_existent_share_token_returns_404(): void
    {
        $nonExistentToken = 'completely-invalid-non-existent-share-token-xyz';

        $pageResponse = $this->get(route('public.track', $nonExistentToken));
        $pageResponse->assertNotFound();

        $dataResponse = $this->getJson(route('public.track.data', $nonExistentToken));
        $dataResponse->assertNotFound();
    }

    public function test_patient_booking_page_renders_family_share_section_with_whatsapp_button(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-SHARE-SECTION-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01700000005',
            'pickup_address' => 'Gulshan 2, Dhaka',
            'pickup_district' => 'Dhaka',
            'pickup_upazila' => 'Gulshan',
            'pickup_latitude' => 23.7925,
            'pickup_longitude' => 90.4078,
            'dropoff_address' => 'United Hospital, Gulshan',
            'dropoff_district' => 'Dhaka',
            'dropoff_upazila' => 'Gulshan',
            'dropoff_latitude' => 23.8052,
            'dropoff_longitude' => 90.4150,
            'emergency_type' => 'High Fever & Convulsions',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($patient)->get(route('bookings.show', $booking));

        $response->assertOk();
        $response->assertSee('Share Live Trip with Family');
        $response->assertSee('Share via WhatsApp');
        $response->assertSee('Copy Tracking Link');
        $response->assertSee(route('public.track', $booking->share_token));
        $response->assertSee('https://wa.me/?text=');
    }
}
