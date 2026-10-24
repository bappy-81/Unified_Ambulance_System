<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\User;
use App\Notifications\AmbulanceBookingNotification;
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

    public function test_patient_can_request_an_available_ambulance_from_the_other_types_list(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'BLS-BOOK-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.book', $ambulance), $this->validBookingInput([
                'ambulance_type' => AmbulanceType::AdvancedLifeSupport->value,
            ]))
            ->assertRedirect(route('bookings.show', 1));

        $this->assertDatabaseHas('ambulance_bookings', [
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'status' => 'pending',
        ]);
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
            ->assertSee('Ambulance type')
            ->assertSee('id="contact_phone"', false)
            ->assertSee('value="01711112222"', false)
            ->assertSee('method="POST" action="'.route('marketplace.search').'"', false);
        $this->assertStringNotContainsString(
            'Choose pickup and destination districts and upazilas.',
            $this->get(route('marketplace.index'))->getContent()
        );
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

        foreach (AmbulanceType::cases() as $type) {
            $response->assertSee($type->value)->assertSee($type->description());
        }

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
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '23',
            'longitude' => '90',
        ]);
        Ambulance::create([
            'driver_user_id' => $nearDriver->id,
            'vehicle_number' => 'NEAR-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        Ambulance::create([
            'driver_user_id' => $unavailableDriver->id,
            'vehicle_number' => 'OFF-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'unavailable',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSeeInOrder(['Nearby Driver', 'Far Driver'])
            ->assertSeeInOrder(['Available Basic Life Support (BLS) ambulances', 'Nearby Driver', 'Modify search'])
            ->assertDontSee('Unavailable Driver')
            ->assertSee('id="show-search-map"', false)
            ->assertSee('id="modify-search-trigger"', false)
            ->assertSee('id="modify-search"', false)
            ->assertSee('modifySearch.scrollIntoView', false)
            ->assertDontSee('Ambulance matching uses these areas only')
            ->assertDontSee('Results prioritize ambulances registered in the pickup upazila')
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="ambulance-search-map"', false)
            ->assertSee('id="ambulance-search-map" class="location-map ambulance-search-map" role="region" aria-label="Map of pickup, destination, and available ambulances" hidden', false)
            ->assertSee('Show live location')
            ->assertSee('id="show-driver-location-', false)
            ->assertSee('class="location-map driver-live-location-map"', false)
            ->assertSee('data-selected-id="56"', false)
            ->assertSee('BAUST main gate')
            ->assertSee('Saidpur General Hospital');
    }

    public function test_patient_search_only_shows_ambulances_of_the_selected_type(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $matchingDriver = User::factory()->create(['name' => 'BLS Driver', 'role' => 'driver']);
        $otherTypeDriver = User::factory()->create(['name' => 'ALS Driver', 'role' => 'driver']);

        Ambulance::create([
            'driver_user_id' => $matchingDriver->id,
            'vehicle_number' => 'BLS-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        Ambulance::create([
            'driver_user_id' => $otherTypeDriver->id,
            'vehicle_number' => 'ALS-1001',
            'type' => AmbulanceType::AdvancedLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSee('BLS Driver')
            ->assertDontSee('ALS Driver');
    }

    public function test_search_prioritizes_primary_upazila_then_district_then_nearest_other_district(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $drivers = collect([
            'Same Upazila' => ['district' => '56', 'upazila' => '422', 'latitude' => '25.80', 'longitude' => '88.92'],
            'Same District' => ['district' => '56', 'upazila' => '421', 'latitude' => '25.77', 'longitude' => '88.89'],
            'Nearby District' => ['district' => '47', 'upazila' => '422', 'latitude' => '25.77', 'longitude' => '88.89'],
            'Far District' => ['district' => '1', 'upazila' => '1', 'latitude' => '23', 'longitude' => '90'],
        ])->map(function (array $location, string $name): User {
            $driver = User::factory()->create(['name' => $name, 'role' => 'driver']);
            Ambulance::create([
                'driver_user_id' => $driver->id,
                'vehicle_number' => str_replace(' ', '-', strtoupper($name)).'-01',
                'type' => AmbulanceType::BasicLifeSupport->value,
                'primary_district_id' => $location['district'],
                'primary_upazila_id' => $location['upazila'],
                'status' => 'available',
                'latitude' => $location['latitude'],
                'longitude' => $location['longitude'],
            ]);

            return $driver;
        });

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSeeInOrder([
                $drivers['Same Upazila']->name,
                $drivers['Same District']->name,
                $drivers['Nearby District']->name,
                $drivers['Far District']->name,
            ]);
    }

    public function test_search_sorts_fresh_live_locations_by_pickup_distance_then_falls_back_to_service_area(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $drivers = collect([
            'Live nearest other district' => [
                'district' => '47',
                'upazila' => '423',
                'latitude' => '25.771',
                'longitude' => '88.891',
                'updated_at' => now(),
            ],
            'Live farther pickup upazila' => [
                'district' => '56',
                'upazila' => '422',
                'latitude' => '26.5',
                'longitude' => '90',
                'updated_at' => now(),
            ],
            'Untracked pickup upazila' => [
                'district' => '56',
                'upazila' => '422',
                'latitude' => '25.771',
                'longitude' => '88.891',
                'updated_at' => null,
            ],
            'Untracked same district' => [
                'district' => '56',
                'upazila' => '421',
                'latitude' => '25.771',
                'longitude' => '88.891',
                'updated_at' => null,
            ],
            'Untracked other district' => [
                'district' => '47',
                'upazila' => '423',
                'latitude' => '25.771',
                'longitude' => '88.891',
                'updated_at' => now()->subSeconds(61),
            ],
        ])->map(function (array $location, string $name): User {
            $driver = User::factory()->create(['name' => $name, 'role' => 'driver']);
            Ambulance::create([
                'driver_user_id' => $driver->id,
                'vehicle_number' => str_replace(' ', '-', strtoupper($name)),
                'type' => AmbulanceType::BasicLifeSupport->value,
                'primary_district_id' => $location['district'],
                'primary_upazila_id' => $location['upazila'],
                'status' => 'available',
                'latitude' => $location['latitude'],
                'longitude' => $location['longitude'],
                'location_updated_at' => $location['updated_at'],
            ]);

            return $driver;
        });

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertSeeInOrder([
                $drivers['Live nearest other district']->name,
                $drivers['Live farther pickup upazila']->name,
                $drivers['Untracked pickup upazila']->name,
                $drivers['Untracked same district']->name,
                $drivers['Untracked other district']->name,
            ]);
    }

    public function test_search_shows_other_available_types_in_location_priority_order_when_selected_type_is_unavailable(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $drivers = collect([
            'Same Upazila' => [
                'type' => AmbulanceType::AdvancedLifeSupport->value,
                'district' => '56',
                'upazila' => '422',
                'latitude' => '25.80',
                'longitude' => '88.92',
                'updated_at' => now(),
            ],
            'Same District' => [
                'type' => AmbulanceType::Icu->value,
                'district' => '56',
                'upazila' => '421',
                'latitude' => '25.77',
                'longitude' => '88.89',
                'updated_at' => null,
            ],
            'Nearby District' => [
                'type' => AmbulanceType::Ac->value,
                'district' => '47',
                'upazila' => '423',
                'latitude' => '25.77',
                'longitude' => '88.89',
                'updated_at' => null,
            ],
            'Far District' => [
                'type' => AmbulanceType::Boat->value,
                'district' => '1',
                'upazila' => '1',
                'latitude' => '23',
                'longitude' => '90',
                'updated_at' => null,
            ],
            'No GPS' => [
                'type' => AmbulanceType::Neonatal->value,
                'district' => '56',
                'upazila' => '422',
                'latitude' => null,
                'longitude' => null,
                'updated_at' => null,
            ],
        ])->map(function (array $location, string $name): User {
            $driver = User::factory()->create(['name' => $name, 'role' => 'driver']);
            $ambulance = [
                'driver_user_id' => $driver->id,
                'vehicle_number' => str_replace(' ', '-', strtoupper($name)).'-02',
                'type' => $location['type'],
                'primary_district_id' => $location['district'],
                'primary_upazila_id' => $location['upazila'],
                'status' => 'available',
                'location_updated_at' => $location['updated_at'],
            ];
            if ($location['latitude'] !== null && $location['longitude'] !== null) {
                $ambulance['latitude'] = $location['latitude'];
                $ambulance['longitude'] = $location['longitude'];
            }
            Ambulance::create($ambulance);

            return $driver;
        });

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput([
                'ambulance_type' => AmbulanceType::BasicLifeSupport->value,
            ]))
            ->assertOk()
            ->assertSee('Basic Life Support (BLS) is not currently available')
            ->assertSee('Others Available Ambulances (5)')
            ->assertSeeInOrder([
                $drivers['Same Upazila']->name,
                $drivers['No GPS']->name,
                $drivers['Same District']->name,
                $drivers['Nearby District']->name,
                $drivers['Far District']->name,
            ])
            ->assertSeeInOrder(['Others Available Ambulances (5)', 'Same Upazila', 'Modify search'])
            ->assertSee('id="ambulance-search-map"', false)
            ->assertSee('id="ambulance-search-map" class="location-map ambulance-search-map" role="region" aria-label="Map of pickup, destination, and available ambulances" hidden', false);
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

    public function test_search_shows_a_clear_error_when_the_selected_upazila_cannot_be_mapped(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        Http::fake(fn () => Http::response([], 200));

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput([
                'pickup_address' => 'No map target test location',
            ]))
            ->assertOk()
            ->assertSee('We could not locate the selected upazila on the map')
            ->assertSee('class="validation-errors" role="alert"', false)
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        Ambulance::create([
            'driver_user_id' => $secondDriver->id,
            'vehicle_number' => 'BBB-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            ->assertSee('Service area:')
            ->assertDontSee('km from pickup')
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
        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => ($request['q'] ?? null) === 'Syedpur, Nilphamari, Bangladesh'
            && ! str_contains($request->url(), 'BAUST main gate')
            && ! str_contains($request->url(), 'Saidpur General Hospital')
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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

    public function test_booking_contacts_are_private_until_acceptance_and_notifications_go_to_both_parties(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient', 'phone' => '01711112222']);
        $driver = User::factory()->create(['role' => 'driver', 'phone' => '01822223333']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'PRIVACY-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
            'location_updated_at' => now(),
        ]);

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk()
            ->assertDontSee($driver->phone);

        $this->post(route('marketplace.book', $ambulance), $this->validBookingInput())
            ->assertRedirect(route('bookings.show', 1));
        $booking = $patient->ambulanceBookings()->firstOrFail();

        $driverNotification = $driver->notifications()->firstOrFail();
        $this->assertSame(AmbulanceBookingNotification::class, $driverNotification->type);
        $this->assertSame('pending', $driverNotification->data['status']);
        $this->assertSame(route('driver.bookings.show', $booking), $driverNotification->data['url']);

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Shared after the driver accepts')
            ->assertDontSee($driver->phone);

        $this->actingAs($driver)
            ->get(route('driver.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Shared after you accept the booking')
            ->assertDontSee($booking->contact_phone);

        $this->post(route('driver.bookings.respond', $booking), ['decision' => 'accepted'])
            ->assertRedirect(route('driver.bookings.show', $booking));

        $patientNotification = $patient->notifications()->firstOrFail();
        $this->assertSame(AmbulanceBookingNotification::class, $patientNotification->type);
        $this->assertSame('accepted', $patientNotification->data['status']);
        $this->assertSame(route('bookings.show', $booking), $patientNotification->data['url']);

        $this->actingAs($patient)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee($driver->phone)
            ->assertSee($booking->contact_phone);

        $this->actingAs($driver)
            ->get(route('driver.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->contact_phone);
    }

    public function test_live_location_requires_search_and_available_fresh_sharing_and_stops_when_unavailable(): void
    {
        $this->fakeGeocoder();
        $patient = User::factory()->create(['role' => 'patient']);
        $anotherPatient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'LIVE-1001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
            'location_updated_at' => now(),
        ]);

        $this->actingAs($anotherPatient)
            ->get(route('marketplace.ambulances.location', $ambulance))
            ->assertNotFound();

        $this->actingAs($patient)
            ->post(route('marketplace.search'), $this->validLocationInput())
            ->assertOk();

        $this->getJson(route('marketplace.ambulances.location', $ambulance))
            ->assertOk()
            ->assertJsonPath('latitude', 25.77);

        $this->actingAs($driver)
            ->postJson(route('driver.location.update'), [
                'latitude' => '25.80',
                'longitude' => '88.92',
            ])
            ->assertOk();
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'latitude' => '25.8000000',
            'longitude' => '88.9200000',
        ]);

        $this->actingAs($patient)
            ->getJson(route('marketplace.ambulances.location', $ambulance))
            ->assertOk()
            ->assertJsonPath('latitude', 25.8);

        $this->actingAs($driver)
            ->post(route('driver.availability.update'), ['status' => 'unavailable'])
            ->assertRedirect(route('driver.dashboard'));
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'unavailable',
            'latitude' => null,
            'longitude' => null,
            'location_updated_at' => null,
        ]);

        $this->actingAs($patient)
            ->getJson(route('marketplace.ambulances.location', $ambulance))
            ->assertStatus(409)
            ->assertJsonPath('available', false);
    }

    public function test_patient_must_provide_a_contact_number_to_request_an_ambulance(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'DRV-PHONE-01',
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'type' => AmbulanceType::BasicLifeSupport->value,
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
            'ambulance_type' => AmbulanceType::BasicLifeSupport->value,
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
