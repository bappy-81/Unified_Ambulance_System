<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_authenticated_users_can_open_live_map_page(): void
    {
        $this->get(route('live-map.index'))
            ->assertOk()
            ->assertSee('Live Ambulance Map')
            ->assertSee('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js')
            ->assertSee('id="live-fleet-map"', false);

        $patient = User::factory()->create(['role' => 'patient']);
        $this->actingAs($patient)
            ->get(route('live-map.index'))
            ->assertOk()
            ->assertSee('Live Ambulance Map');
    }

    public function test_live_map_data_endpoint_returns_active_ambulances(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'MAP-999',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
            'latitude' => '25.7788',
            'longitude' => '88.8999',
            'location_updated_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->getJson(route('live-map.data'))
            ->assertOk()
            ->assertJsonStructure([
                'ambulances' => [
                    '*' => [
                        'id',
                        'vehicle_number',
                        'type',
                        'status',
                        'latitude',
                        'longitude',
                        'is_fresh',
                    ],
                ],
                'active_requests',
                'timestamp',
            ]);

        $this->assertSame('MAP-999', $response->json('ambulances.0.vehicle_number'));
        $this->assertSame(25.7788, $response->json('ambulances.0.latitude'));
        $this->assertSame(88.8999, $response->json('ambulances.0.longitude'));
    }

    public function test_live_map_data_can_be_filtered(): void
    {
        $driver1 = User::factory()->create(['role' => 'driver']);
        $driver2 = User::factory()->create(['role' => 'driver']);

        Ambulance::create([
            'driver_user_id' => $driver1->id,
            'vehicle_number' => 'AMB-FILTER-1',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
            'is_active' => true,
        ]);

        Ambulance::create([
            'driver_user_id' => $driver2->id,
            'vehicle_number' => 'AMB-FILTER-2',
            'type' => AmbulanceType::AdvancedLifeSupport->value,
            'status' => 'booked',
            'latitude' => '25.78',
            'longitude' => '88.90',
            'is_active' => true,
        ]);

        $response = $this->getJson(route('live-map.data', ['type' => AmbulanceType::BasicLifeSupport->value]))
            ->assertOk();
        $this->assertCount(1, $response->json('ambulances'));
        $this->assertSame('AMB-FILTER-1', $response->json('ambulances.0.vehicle_number'));

        $statusResponse = $this->getJson(route('live-map.data', ['status' => 'booked']))
            ->assertOk();
        $this->assertCount(1, $statusResponse->json('ambulances'));
        $this->assertSame('AMB-FILTER-2', $statusResponse->json('ambulances.0.vehicle_number'));
    }

    public function test_patient_can_track_booking_live_location(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'BOOK-101',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'booked',
            'latitude' => '25.7710',
            'longitude' => '88.8920',
            'location_updated_at' => now(),
            'is_active' => true,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'contact_phone' => '01712345678',
            'pickup_address' => 'Station Road',
            'pickup_district' => 'Nilphamari',
            'pickup_upazila' => 'Saidpur',
            'pickup_latitude' => '25.7780',
            'pickup_longitude' => '88.8910',
            'dropoff_address' => 'General Hospital',
            'dropoff_district' => 'Nilphamari',
            'dropoff_upazila' => 'Saidpur',
            'dropoff_latitude' => '25.7900',
            'dropoff_longitude' => '88.9000',
            'status' => 'accepted',
        ]);

        $this->actingAs($patient)
            ->getJson(route('bookings.location', $booking))
            ->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('pickup.latitude', 25.778)
            ->assertJsonPath('dropoff.latitude', 25.79)
            ->assertJsonPath('ambulance.vehicle_number', 'BOOK-101')
            ->assertJsonPath('ambulance.latitude', 25.771);

        $this->actingAs($otherPatient)
            ->getJson(route('bookings.location', $booking))
            ->assertNotFound();
    }
}
