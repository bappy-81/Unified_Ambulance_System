<?php

namespace Tests\Feature;

use App\Models\Ambulance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmbulanceMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_open_marketplace_before_entering_search_location(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Available ambulances near you');
    }

    public function test_patient_searches_all_available_verified_ambulances_nearest_first(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $nearDriver = User::factory()->create(['name' => 'Nearby Driver', 'role' => 'driver']);
        $farDriver = User::factory()->create(['name' => 'Far Driver', 'role' => 'driver']);
        $unavailableDriver = User::factory()->create(['name' => 'Unavailable Driver', 'role' => 'driver']);

        Ambulance::create([
            'driver_user_id' => $farDriver->id,
            'vehicle_number' => 'FAR-1001',
            'type' => 'Basic',
            'status' => 'available',
            'latitude' => '23',
            'longitude' => '90',
        ]);
        Ambulance::create([
            'driver_user_id' => $nearDriver->id,
            'vehicle_number' => 'NEAR-1001',
            'type' => 'Advanced',
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        Ambulance::create([
            'driver_user_id' => $unavailableDriver->id,
            'vehicle_number' => 'OFF-1001',
            'type' => 'Basic',
            'status' => 'unavailable',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);

        $this->actingAs($patient)
            ->get(route('marketplace.index', [
                'pickup_address' => 'Saidpur',
                'latitude' => '25.77',
                'longitude' => '88.89',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Nearby Driver', 'Far Driver'])
            ->assertDontSee('Unavailable Driver');
    }

    public function test_patient_can_search_and_book_by_location_name_without_sharing_coordinates(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $firstDriver = User::factory()->create(['name' => 'First Driver', 'role' => 'driver']);
        $secondDriver = User::factory()->create(['name' => 'Second Driver', 'role' => 'driver']);
        $firstAmbulance = Ambulance::create([
            'driver_user_id' => $firstDriver->id,
            'vehicle_number' => 'AAA-1001',
            'type' => 'Basic',
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        Ambulance::create([
            'driver_user_id' => $secondDriver->id,
            'vehicle_number' => 'BBB-1001',
            'type' => 'Advanced',
            'status' => 'available',
            'latitude' => '25.78',
            'longitude' => '88.90',
        ]);

        $this->actingAs($patient)
            ->get(route('marketplace.index', ['pickup_address' => 'BAUST, Saidpur']))
            ->assertOk()
            ->assertSeeInOrder(['First Driver', 'Second Driver'])
            ->assertDontSee('km away');

        $this->actingAs($patient)
            ->post(route('marketplace.book', $firstAmbulance), [
                'pickup_address' => 'BAUST, Saidpur',
            ])
            ->assertRedirect(route('bookings.show', 1));

        $this->assertDatabaseHas('ambulance_bookings', [
            'patient_user_id' => $patient->id,
            'ambulance_id' => $firstAmbulance->id,
            'pickup_address' => 'BAUST, Saidpur',
            'pickup_latitude' => null,
            'pickup_longitude' => null,
            'status' => 'pending',
        ]);
    }

    public function test_patient_booking_starts_pending_and_driver_acceptance_reserves_the_ambulance(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-2001',
            'type' => 'Basic',
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.book', $ambulance), [
                'pickup_address' => 'Saidpur station',
                'pickup_latitude' => '25.77',
                'pickup_longitude' => '88.89',
                'emergency_type' => 'Medical',
                'status' => 'accepted',
                'patient_user_id' => $driver->id,
            ])
            ->assertRedirect(route('bookings.show', 1));

        $booking = $patient->ambulanceBookings()->firstOrFail();

        $this->assertSame('pending', $booking->status);
        $this->assertSame($patient->id, $booking->patient_user_id);

        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted'])
            ->assertRedirect(route('driver.bookings.show', $booking));

        $this->assertDatabaseHas('ambulance_bookings', [
            'id' => $booking->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'booked',
        ]);
    }

    public function test_driver_rejection_keeps_ambulance_available_for_other_patients(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-2002',
            'type' => 'Basic',
            'status' => 'available',
        ]);
        $booking = $patient->ambulanceBookings()->create([
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Saidpur',
            'pickup_latitude' => '25.77',
            'pickup_longitude' => '88.89',
            'status' => 'pending',
        ]);

        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'rejected'])
            ->assertRedirect(route('driver.bookings.show', $booking));

        $this->assertDatabaseHas('ambulance_bookings', ['id' => $booking->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('ambulances', ['id' => $ambulance->id, 'status' => 'available']);
    }

    public function test_patient_cannot_view_another_patients_booking(): void
    {
        $owner = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-2003',
            'type' => 'Basic',
            'status' => 'available',
        ]);
        $booking = $owner->ambulanceBookings()->create([
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Private patient address',
            'pickup_latitude' => '25.77',
            'pickup_longitude' => '88.89',
            'status' => 'pending',
        ]);

        $this->actingAs($otherPatient)
            ->get(route('bookings.show', $booking))
            ->assertNotFound();
    }

    public function test_driver_cannot_accept_a_booking_for_another_drivers_ambulance(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $ownerDriver = User::factory()->create(['role' => 'driver']);
        $otherDriver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $ownerDriver->id,
            'vehicle_number' => 'DRV-2004',
            'type' => 'Basic',
            'status' => 'available',
        ]);
        $booking = $patient->ambulanceBookings()->create([
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Saidpur',
            'pickup_latitude' => '25.77',
            'pickup_longitude' => '88.89',
            'status' => 'pending',
        ]);

        $this->actingAs($otherDriver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted'])
            ->assertNotFound();

        $this->assertDatabaseHas('ambulance_bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_patient_can_cancel_an_accepted_booking_and_ambulance_becomes_available(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-2005',
            'type' => 'Basic',
            'status' => 'booked',
        ]);
        $booking = $patient->ambulanceBookings()->create([
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Saidpur',
            'pickup_latitude' => '25.77',
            'pickup_longitude' => '88.89',
            'status' => 'accepted',
        ]);

        $this->actingAs($patient)
            ->post(route('bookings.cancel', $booking))
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('ambulance_bookings', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('ambulances', ['id' => $ambulance->id, 'status' => 'available']);
    }
}
