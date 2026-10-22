<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\EmergencyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_select_pickup_coordinates_on_map_and_still_submit_without_coordinates(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->get(route('emergency-requests.create'))
            ->assertOk()
            ->assertSee('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js')
            ->assertSee("pickupMap.on('click'", false)
            ->assertSee('Use my current location')
            ->assertSee('Location permission is optional', false)
            ->assertSee('Select a map point or enter an address.');

        $this->post(route('emergency-requests.store'), [
            'caller_name' => $patient->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Saidpur',
        ])->assertRedirect(route('emergency-requests.show', 1));

        $this->assertDatabaseHas('emergency_requests', [
            'id' => 1,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    public function test_server_rejects_out_of_range_pickup_and_operator_coordinates(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $operator = User::factory()->create(['role' => 'operator']);
        $request = $this->makeRequest($patient, 'accepted');
        $assignment = $this->makeAssignment($request, $operator);

        $this->actingAs($patient)
            ->from(route('emergency-requests.create'))
            ->post(route('emergency-requests.store'), [
                'caller_name' => $patient->name,
                'phone' => '01712345678',
                'emergency_type' => 'Medical',
                'pickup_address' => 'Saidpur',
                'latitude' => '91',
                'longitude' => '181',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($operator)
            ->postJson(route('operator.assignments.location', $assignment), [
                'latitude' => '-91',
                'longitude' => '181',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseHas('ambulance_assignments', [
            'id' => $assignment->id,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    public function test_assigned_operator_can_update_location_and_dispatcher_can_read_it(): void
    {
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $request = $this->makeRequest($patient, 'accepted');
        $assignment = $this->makeAssignment($request, $operator);

        $this->actingAs($operator)
            ->postJson(route('operator.assignments.location', $assignment), [
                'latitude' => '25.7731000',
                'longitude' => '88.8912000',
            ])
            ->assertOk()
            ->assertJsonPath('latitude', 25.7731)
            ->assertJsonPath('longitude', 88.8912)
            ->assertJsonStructure(['updated_at']);

        $this->assertDatabaseHas('ambulance_assignments', [
            'id' => $assignment->id,
            'latitude' => 25.7731,
            'longitude' => 88.8912,
        ]);

        $this->actingAs($dispatcher)
            ->get(route('dispatch.emergency-requests.show', $request))
            ->assertOk()
            ->assertSee('dispatch-map')
            ->assertSee('Waiting for the operator to share a location.');

        $this->getJson(route('dispatch.assignments.location', $assignment))
            ->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('location.latitude', 25.7731)
            ->assertJsonPath('location.longitude', 88.8912);
    }

    public function test_operator_active_trip_screen_offers_explicit_location_sharing(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $request = $this->makeRequest($patient, 'en_route');
        $assignment = $this->makeAssignment($request, $operator);

        $this->actingAs($operator)
            ->get(route('operator.assignments.show', $assignment))
            ->assertOk()
            ->assertSee('operator-map')
            ->assertSee('Start location sharing')
            ->assertSee('Stop sharing')
            ->assertSee('navigator.geolocation.watchPosition', false)
            ->assertSee('HTTPS or localhost');
    }

    public function test_only_the_request_owner_can_read_ambulance_location(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $request = $this->makeRequest($patient, 'en_route');
        $assignment = $this->makeAssignment($request, $operator, [
            'latitude' => 25.77,
            'longitude' => 88.89,
            'location_updated_at' => now(),
        ]);

        $this->actingAs($patient)
            ->get(route('emergency-requests.show', $request))
            ->assertOk()
            ->assertSee('request-map')
            ->assertSee('Pickup and ambulance location');

        $this->getJson(route('emergency-requests.location', $request))
            ->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('location.latitude', 25.77);

        $this->actingAs($otherPatient)
            ->getJson(route('emergency-requests.location', $request))
            ->assertNotFound();

        $this->actingAs($patient)
            ->getJson(route('dispatch.assignments.location', $assignment))
            ->assertForbidden();
    }

    public function test_location_updates_are_blocked_before_trip_starts_and_after_assignment_release(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $request = $this->makeRequest($patient, 'assigned');
        $assignment = $this->makeAssignment($request, $operator);

        $this->actingAs($operator)
            ->postJson(route('operator.assignments.location', $assignment), [
                'latitude' => 25.77,
                'longitude' => 88.89,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('location');

        $request->update(['status' => 'accepted']);
        $assignment->update(['released_at' => now()]);

        $this->postJson(route('operator.assignments.location', $assignment), [
            'latitude' => 25.77,
            'longitude' => 88.89,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('ambulance_assignments', [
            'id' => $assignment->id,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    private function makeRequest(User $patient, string $status): EmergencyRequest
    {
        return $patient->emergencyRequests()->create([
            'caller_name' => $patient->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Saidpur',
            'status' => $status,
        ]);
    }

    private function makeAssignment(
        EmergencyRequest $request,
        User $operator,
        array $attributes = []
    ): AmbulanceAssignment {
        $ambulance = Ambulance::create([
            'vehicle_number' => 'MAP-001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'booked',
            'is_active' => true,
        ]);

        return $request->assignments()->create([
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
            'assigned_by' => User::factory()->create(['role' => 'dispatcher'])->id,
            'assigned_at' => now(),
            ...$attributes,
        ]);
    }
}
