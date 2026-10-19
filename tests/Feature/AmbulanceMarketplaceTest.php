<?php

namespace Tests\Feature;

use App\Models\Ambulance;
use App\Models\User;
use App\Services\BangladeshGeography;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AmbulanceMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_patient_can_open_marketplace_before_entering_search_location(): void
    {
        $patient = User::factory()->create(['role' => 'patient', 'phone' => '01711112222']);

        $this->actingAs($patient)
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Find an available ambulance')
            ->assertSee('District (Zilla)')
            ->assertSee('Upazila')
            ->assertSee('Destination')
            ->assertSee('id="contact_phone"', false)
            ->assertSee('value="01711112222"', false)
            ->assertSee('method="POST" action="'.route('marketplace.search').'"', false);
    }

    public function test_district_and_upazila_suggestions_are_alphabetically_sorted_and_searchable(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $response = $this->actingAs($patient)->get(route('marketplace.index'));
        $response->assertOk()
            ->assertSee('list="pickup_district_options"', false)
            ->assertSee('list="dropoff_district_options"', false)
            ->assertSee('list="pickup_upazila_options"', false)
            ->assertSee('list="dropoff_upazila_options"', false)
            ->assertSee('toLocaleLowerCase()', false);

        preg_match('/<datalist id="pickup_district_options">(.*?)<\/datalist>/s', $response->getContent(), $matches);
        preg_match_all('/<option value="([^"]+)"/', $matches[1] ?? '', $districtOptions);

        $districtNames = array_column(app(BangladeshGeography::class)->districts(), 'name');
        $this->assertSame($districtNames, $districtOptions[1]);

        $upazilas = app(BangladeshGeography::class)->upazilasForDistrict('56');
        $upazilaNames = array_column($upazilas, 'name');
        $sortedUpazilaNames = $upazilaNames;
        usort($sortedUpazilaNames, 'strcasecmp');
        $this->assertSame($sortedUpazilaNames, $upazilaNames);
    }

    public function test_patient_searches_all_available_verified_ambulances_nearest_first(): void
    {
        $this->fakeGeocoder();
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
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSeeInOrder(['Nearby Driver', 'Far Driver'])
            ->assertDontSee('Unavailable Driver')
            ->assertSee('ambulance-search-map');
    }

    public function test_search_requires_an_upazila_belonging_to_the_selected_district(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        Http::fake();

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput([
                'pickup_district_id' => '47',
                'pickup_upazila_id' => '422',
            ]))
            ->assertOk()
            ->assertSee('pickup_upazila_id')
            ->assertDontSee('ambulance-search-map');

        Http::assertNothingSent();
    }

    public function test_search_shows_a_clear_error_when_a_location_cannot_be_mapped(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        Http::fake(fn () => Http::response([], 200));

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput([
                'pickup_address' => 'No map target test location',
            ]))
            ->assertOk()
            ->assertSee('We could not find this location on the map')
            ->assertDontSee('ambulance-search-map');
    }

    public function test_driver_can_toggle_availability_and_only_available_ambulances_appear_in_patient_search(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['name' => 'Toggle Driver', 'role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'TOGGLE-1001',
            'type' => 'Basic',
            'status' => 'unavailable',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertDontSee('Toggle Driver');

        $this->actingAs($driver)
            ->post(route('driver.availability.update'), [
                'status' => 'available',
                'latitude' => '25.77',
                'longitude' => '88.89',
            ])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'available',
        ]);
        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSee('Toggle Driver');

        $this->actingAs($driver)
            ->post(route('driver.availability.update'), [
                'status' => 'unavailable',
                'latitude' => '25.77',
                'longitude' => '88.89',
            ])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'unavailable',
        ]);
        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertDontSee('Toggle Driver');
    }

    public function test_patient_can_search_and_book_by_location_name_without_sharing_coordinates(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient', 'phone' => '01712345678']);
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
            ->post(route('marketplace.search'), $this->validLocationInput([
                'pickup_address' => 'BAUST main gate',
                'dropoff_address' => 'Saidpur General Hospital',
                'contact_phone' => '01712345678',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['First Driver', 'Second Driver'])
            ->assertSee('km from pickup')
            ->assertSee('name="contact_phone"', false)
            ->assertSee('value="01712345678"', false);

        $this->actingAs($patient)
            ->post(route('marketplace.book', $firstAmbulance), [
                ...$this->validBookingInput([
                    'pickup_address' => 'BAUST main gate',
                    'dropoff_address' => 'Saidpur General Hospital',
                    'contact_phone' => '01712345678',
                ]),
            ])
            ->assertRedirect(route('bookings.show', 1));

        $this->assertDatabaseHas('ambulance_bookings', [
            'patient_user_id' => $patient->id,
            'ambulance_id' => $firstAmbulance->id,
            'pickup_address' => 'BAUST main gate',
            'pickup_district' => 'Nilphamari',
            'pickup_upazila' => 'Syedpur',
            'pickup_latitude' => '25.7700000',
            'pickup_longitude' => '88.8900000',
            'dropoff_address' => 'Saidpur General Hospital',
            'dropoff_district' => 'Nilphamari',
            'dropoff_upazila' => 'Syedpur',
            'contact_phone' => '01712345678',
            'status' => 'pending',
        ]);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'BAUST')
            && ! str_contains($request->url(), '01712345678'));
    }

    public function test_patient_booking_starts_pending_and_driver_acceptance_reserves_the_ambulance(): void
    {
        $this->fakeGeocoder();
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
                ...$this->validBookingInput([
                    'pickup_address' => 'Saidpur station',
                    'contact_phone' => '01711112222',
                ]),
                'emergency_type' => 'Medical',
                'status' => 'accepted',
                'patient_user_id' => $driver->id,
            ])
            ->assertRedirect(route('bookings.show', 1));

        $booking = $patient->ambulanceBookings()->firstOrFail();

        $this->assertSame('pending', $booking->status);
        $this->assertSame($patient->id, $booking->patient_user_id);
        $this->assertSame('01711112222', $booking->contact_phone);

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

    public function test_patient_must_provide_a_contact_number_to_request_an_ambulance(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-PHONE-01',
            'type' => 'Basic',
            'status' => 'available',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.book', $ambulance), array_diff_key(
                $this->validLocationInput(),
                ['contact_phone' => true]
            ))
            ->assertSessionHasErrors('contact_phone');

        $this->actingAs($patient)
            ->post(route('marketplace.book', $ambulance), $this->validLocationInput([
                'contact_phone' => 'not-a-phone',
            ]))
            ->assertSessionHasErrors('contact_phone');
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

    private function validLocationInput(array $overrides = []): array
    {
        return array_merge([
            'pickup_address' => 'BAUST main gate',
            'contact_phone' => '01711112222',
            'pickup_district_id' => '56',
            'pickup_upazila_id' => '422',
            'dropoff_address' => 'Saidpur General Hospital',
            'dropoff_district_id' => '56',
            'dropoff_upazila_id' => '422',
        ], $overrides);
    }

    private function validBookingInput(array $overrides = []): array
    {
        return array_merge($this->validLocationInput(), [
            'contact_phone' => '01711112222',
        ], $overrides);
    }

    private function fakeGeocoder(array $results = [['lat' => '25.77', 'lon' => '88.89']]): void
    {
        Http::fake(fn () => Http::response($results, 200));
    }
}
