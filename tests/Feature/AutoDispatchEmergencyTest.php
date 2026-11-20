<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\EmergencyRequest;
use App\Models\User;
use App\Services\AutoDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AutoDispatchEmergencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearest_available_ambulances_are_ranked_by_haversine_distance(): void
    {
        // Patient location in Dhaka Center (23.8103, 90.4125)
        $patientLat = 23.8103;
        $patientLng = 90.4125;

        // Driver 1: Very close (~0.5 km)
        $driver1 = User::factory()->create(['role' => 'driver', 'name' => 'Driver Near']);
        $ambNear = Ambulance::create([
            'driver_user_id' => $driver1->id,
            'vehicle_number' => 'AMB-NEAR-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8150,
            'longitude' => 90.4150,
        ]);

        // Driver 2: Farther (~10 km)
        $driver2 = User::factory()->create(['role' => 'driver', 'name' => 'Driver Mid']);
        $ambMid = Ambulance::create([
            'driver_user_id' => $driver2->id,
            'vehicle_number' => 'AMB-MID-02',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.9000,
            'longitude' => 90.4100,
        ]);

        // Driver 3: Furthest (~200 km)
        $driver3 = User::factory()->create(['role' => 'driver', 'name' => 'Driver Far']);
        $ambFar = Ambulance::create([
            'driver_user_id' => $driver3->id,
            'vehicle_number' => 'AMB-FAR-03',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 22.3500,
            'longitude' => 91.8000,
        ]);

        // Driver 4: Unavailable (Should be ignored)
        $driverOffline = User::factory()->create(['role' => 'driver', 'name' => 'Driver Offline']);
        Ambulance::create([
            'driver_user_id' => $driverOffline->id,
            'vehicle_number' => 'AMB-OFFLINE',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'busy',
            'is_active' => true,
            'latitude' => 23.8104,
            'longitude' => 90.4126,
        ]);

        $service = app(AutoDispatchService::class);
        $ranked = $service->findNearestAvailableAmbulances($patientLat, $patientLng, null, 5);

        $this->assertCount(3, $ranked);
        $this->assertSame($ambNear->id, $ranked[0]->id);
        $this->assertSame($ambMid->id, $ranked[1]->id);
        $this->assertSame($ambFar->id, $ranked[2]->id);
        $this->assertTrue($ranked[0]->distance_km < $ranked[1]->distance_km);
        $this->assertTrue($ranked[1]->distance_km < $ranked[2]->distance_km);
    }

    public function test_auto_dispatch_cascades_through_candidates_with_25s_window(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        // Driver 1 (Nearest)
        $driver1 = User::factory()->create(['role' => 'driver', 'name' => 'Candidate 1']);
        Ambulance::create([
            'driver_user_id' => $driver1->id,
            'vehicle_number' => 'CANDIDATE-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8120,
            'longitude' => 90.4130,
        ]);

        // Driver 2 (Second Nearest)
        $driver2 = User::factory()->create(['role' => 'driver', 'name' => 'Candidate 2']);
        Ambulance::create([
            'driver_user_id' => $driver2->id,
            'vehicle_number' => 'CANDIDATE-02',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8300,
            'longitude' => 90.4200,
        ]);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Citizen Karim',
            'phone' => '01711223344',
            'emergency_type' => 'Cardiac / Heart Attack',
            'pickup_address' => 'Gulshan 2, Dhaka',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'status' => 'pending',
        ]);

        $service = app(AutoDispatchService::class);

        // 1. Dispatch first candidate
        $assigned1 = $service->dispatchNextCandidate($emergencyRequest);
        $this->assertNotNull($assigned1);
        $this->assertSame($driver1->id, $assigned1->id);

        $emergencyRequest->refresh();
        $this->assertSame('auto_sos', $emergencyRequest->dispatch_mode);
        $this->assertSame('searching', $emergencyRequest->auto_dispatch_status);
        $this->assertSame($driver1->id, $emergencyRequest->current_candidate_driver_id);
        $this->assertNotNull($emergencyRequest->candidate_expires_at);
        $this->assertCount(1, $emergencyRequest->dispatched_candidates);
        $this->assertSame('pending', $emergencyRequest->dispatched_candidates[0]['status']);

        // 2. Candidate 1 times out (simulate 25-second timeout)
        $service->handleCandidateTimeout($emergencyRequest);
        $emergencyRequest->refresh();

        // Should now cascade to Driver 2!
        $this->assertSame($driver2->id, $emergencyRequest->current_candidate_driver_id);
        $this->assertCount(2, $emergencyRequest->dispatched_candidates);
        $this->assertSame('timed_out', $emergencyRequest->dispatched_candidates[0]['status']);
        $this->assertSame('pending', $emergencyRequest->dispatched_candidates[1]['status']);

        // 3. Candidate 2 times out
        $service->handleCandidateTimeout($emergencyRequest);
        $emergencyRequest->refresh();

        // No more candidates: status should be timed_out
        $this->assertSame('timed_out', $emergencyRequest->auto_dispatch_status);
        $this->assertNull($emergencyRequest->current_candidate_driver_id);
    }

    public function test_post_auto_dispatch_creates_emergency_request_and_initiates_cascade(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $driver = User::factory()->create(['role' => 'driver', 'name' => 'First Responding Driver']);
        Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHAKA-SOS-99',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8110,
            'longitude' => 90.4130,
        ]);

        $response = $this->actingAs($citizen)->postJson(route('emergency-requests.auto-dispatch'), [
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'emergency_type' => 'Cardiac / Heart Attack',
            'patient_count' => 1,
            'contact_phone' => '01811223344',
            'pickup_address' => 'Banani Road 11, Dhaka',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('auto_dispatch_status', 'searching');
        $response->assertJsonPath('candidate_driver.id', $driver->id);
        $response->assertJsonPath('candidate_driver.name', 'First Responding Driver');

        $emergencyRequest = EmergencyRequest::firstOrFail();
        $this->assertSame('auto_sos', $emergencyRequest->dispatch_mode);
        $this->assertSame('searching', $emergencyRequest->auto_dispatch_status);
        $this->assertSame($driver->id, $emergencyRequest->current_candidate_driver_id);
    }

    public function test_polling_auto_status_endpoint_returns_progress_and_handles_timeout(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'AMB-POLL-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8110,
            'longitude' => 90.4130,
        ]);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Polling Citizen',
            'phone' => '01799887766',
            'emergency_type' => 'Accident / Trauma',
            'pickup_address' => 'Mirpur 10, Dhaka',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'status' => 'pending',
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'searching',
            'current_candidate_driver_id' => $driver->id,
            'candidate_expires_at' => Carbon::now()->addSeconds(20),
            'dispatched_candidates' => [
                [
                    'driver_id' => $driver->id,
                    'driver_name' => $driver->name,
                    'ambulance_id' => $ambulance->id,
                    'vehicle_number' => $ambulance->vehicle_number,
                    'status' => 'pending',
                ],
            ],
        ]);

        $response = $this->actingAs($citizen)
            ->getJson(route('emergency-requests.auto-status', $emergencyRequest));

        $response->assertOk();
        $response->assertJsonPath('auto_dispatch_status', 'searching');
        $response->assertJsonPath('current_candidate_driver_id', $driver->id);
        $response->assertJsonPath('is_matched', false);
        $this->assertGreaterThan(0, $response->json('remaining_seconds'));

        // Fast-forward past the 25-second window
        Carbon::setTestNow(Carbon::now()->addSeconds(30));

        $expiredResponse = $this->actingAs($citizen)
            ->getJson(route('emergency-requests.auto-status', $emergencyRequest));

        $expiredResponse->assertOk();
        // Candidate should have timed out
        $this->assertSame('timed_out', $expiredResponse->json('auto_dispatch_status'));
        $this->assertTrue($expiredResponse->json('is_timed_out'));

        Carbon::setTestNow(); // reset time
    }

    public function test_driver_accepting_auto_dispatch_matches_request(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'AMB-MATCH-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 23.8110,
            'longitude' => 90.4130,
        ]);

        $emergencyRequest = EmergencyRequest::create([
            'user_id' => $citizen->id,
            'caller_name' => 'Match Test Citizen',
            'phone' => '01799887766',
            'emergency_type' => 'Accident / Trauma',
            'pickup_address' => 'Uttara, Dhaka',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'status' => 'pending',
            'dispatch_mode' => 'auto_sos',
            'auto_dispatch_status' => 'searching',
            'current_candidate_driver_id' => $driver->id,
            'candidate_expires_at' => Carbon::now()->addSeconds(25),
            'dispatched_candidates' => [
                [
                    'driver_id' => $driver->id,
                    'driver_name' => $driver->name,
                    'ambulance_id' => $ambulance->id,
                    'vehicle_number' => $ambulance->vehicle_number,
                    'status' => 'pending',
                ],
            ],
        ]);

        $response = $this->actingAs($driver)->postJson(
            route('driver.emergency-requests.respond', $emergencyRequest),
            ['decision' => 'accepted']
        );

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('status', 'matched');

        $emergencyRequest->refresh();
        $ambulance->refresh();

        $this->assertSame('matched', $emergencyRequest->auto_dispatch_status);
        $this->assertSame('assigned', $emergencyRequest->status);
        $this->assertSame('booked', $ambulance->status);
        $this->assertDatabaseHas('ambulance_assignments', [
            'emergency_request_id' => $emergencyRequest->id,
            'ambulance_id' => $ambulance->id,
            'operator_id' => $driver->id,
        ]);
    }

    public function test_ui_contains_1_tap_emergency_sos_button_and_radar_modal(): void
    {
        // 1. Home page for guests
        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('1-TAP EMERGENCY SOS');
        $homeResponse->assertSee('sosModalBackdrop');
        $homeResponse->assertSee('Searching for Nearest Ambulance');

        // 2. Citizen dashboard
        $citizen = User::factory()->create(['role' => 'citizen']);
        $dashboardResponse = $this->actingAs($citizen)->get(route('citizen.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('1-TAP EMERGENCY SOS');
        $dashboardResponse->assertSee('sosModalBackdrop');
    }
}
