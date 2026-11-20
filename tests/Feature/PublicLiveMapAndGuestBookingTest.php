<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicLiveMapAndGuestBookingTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGeocoder(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '25.77', 'lon' => '88.89'],
            ], 200),
        ]);
    }

    public function test_guest_can_access_live_map_and_view_available_ambulances_api(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'name' => 'Driver Jamal']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-MAP-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'latitude' => 25.78,
            'longitude' => 88.90,
            'location_updated_at' => now(),
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
        ]);

        // Unavailable ambulance should NOT be returned
        $offlineDriver = User::factory()->create(['role' => 'driver']);
        Ambulance::create([
            'driver_user_id' => $offlineDriver->id,
            'vehicle_number' => 'DHA-OFFLINE-01',
            'type' => AmbulanceType::Icu->value,
            'status' => 'unavailable',
            'is_active' => true,
        ]);

        // 1. Guest visits /live-map
        $response = $this->get(route('live-map'));
        $response->assertOk();
        $response->assertSee('Live Available Ambulances');
        $response->assertSee('Device Location Required');

        // 2. Guest requests available ambulances API with user device coordinates
        $apiResponse = $this->getJson(route('public.available-ambulances', [
            'lat' => 25.77,
            'lng' => 88.89,
        ]));

        $apiResponse->assertOk();
        $apiResponse->assertJsonPath('success', true);
        $apiResponse->assertJsonPath('count', 1);
        $apiResponse->assertJsonPath('ambulances.0.vehicle_number', 'DHA-MAP-01');
        $apiResponse->assertJsonPath('ambulances.0.driver_name', 'Driver Jamal');
        $this->assertNotNull($apiResponse->json('ambulances.0.distance_km'));
    }

    public function test_home_page_contains_live_map_links(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee(route('live-map'));
        $response->assertSee('Live Ambulance Map');
    }

    public function test_guest_requesting_driver_is_redirected_to_login_and_then_direct_request(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'name' => 'Driver Rafiq']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-MAP-02',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
        ]);

        // 1. Guest visits direct request for this ambulance
        $response = $this->get(route('marketplace.direct-request', [
            'ambulance' => $ambulance->id,
            'lat' => 25.77,
            'lng' => 88.89,
        ]));

        // Redirects to login with request_ambulance param
        $response->assertRedirect(route('login', [
            'type' => 'patient',
            'request_ambulance' => $ambulance->id,
            'lat' => 25.77,
            'lng' => 88.89,
        ]));

        // 2. Existing patient logs in
        $patient = User::factory()->create([
            'role' => 'patient',
            'email' => 'existing.patient@example.com',
            'password' => 'secret123',
            'phone' => '01711223344',
        ]);

        $loginResponse = $this->post(route('login'), [
            'account_type' => 'patient',
            'email' => 'existing.patient@example.com',
            'password' => 'secret123',
            'request_ambulance' => $ambulance->id,
        ]);

        // DIRECT REDIRECTION to direct request page for this driver!
        $loginResponse->assertRedirect(route('marketplace.direct-request', ['ambulance' => $ambulance->id]));

        // 3. Patient opens direct request page
        $directRequestPage = $this->actingAs($patient)->get(route('marketplace.direct-request', ['ambulance' => $ambulance->id]));
        $directRequestPage->assertOk();
        $directRequestPage->assertSee("Request Driver Rafiq's Ambulance", false);
        $directRequestPage->assertSee('DHA-MAP-02');
    }

    public function test_guest_registering_as_patient_is_redirected_directly_to_ambulance_request(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'name' => 'Driver Hasan']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-MAP-03',
            'type' => AmbulanceType::AdvancedLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
        ]);

        // Guest registers with request_ambulance parameter
        $registerResponse = $this->post(route('register.patient'), [
            'name' => 'New Patient User',
            'email' => 'new.patient@example.com',
            'phone' => '01811223344',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'request_ambulance' => $ambulance->id,
        ]);

        // DIRECT REDIRECTION to direct request page for this driver!
        $registerResponse->assertRedirect(route('marketplace.direct-request', ['ambulance' => $ambulance->id]));

        $newPatient = User::where('email', 'new.patient@example.com')->firstOrFail();
        $this->assertSame('patient', $newPatient->role);

        $directPage = $this->actingAs($newPatient)->get(route('marketplace.direct-request', ['ambulance' => $ambulance->id]));
        $directPage->assertOk();
        $directPage->assertSee("Request Driver Hasan's Ambulance", false);
    }

    public function test_patient_can_submit_direct_request_and_create_booking(): void
    {
        $this->fakeGeocoder();

        $patient = User::factory()->create(['role' => 'patient', 'phone' => '01711223344']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DHA-DIRECT-99',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        $response = $this->actingAs($patient)->post(route('marketplace.book', $ambulance), [
            'ambulance_type' => AmbulanceType::BasicLifeSupport->value,
            'contact_phone' => '01711223344',
            'pickup_district_id' => '56',
            'pickup_upazila_id' => '422',
            'pickup_address' => 'Saidpur Railway Station',
            'dropoff_district_id' => '56',
            'dropoff_upazila_id' => '422',
            'dropoff_address' => 'Saidpur 100 Bed Hospital',
            'emergency_type' => 'High fever and convulsion',
            'notes' => 'Patient is an elderly person',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ambulance_bookings', [
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01711223344',
            'pickup_address' => 'Saidpur Railway Station',
            'dropoff_address' => 'Saidpur 100 Bed Hospital',
            'status' => 'pending',
        ]);

        // Driver received notification
        $this->assertSame(1, $driver->notifications()->count());
    }
}
