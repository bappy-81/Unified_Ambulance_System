<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\EmergencyRequest;
use App\Models\EmergencyRequestStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_can_assign_available_ambulance_and_operator_to_pending_request(): void
    {
        [$dispatcher, $operator, $request, $ambulance] = $this->dispatchFixtures();

        $this->actingAs($dispatcher)
            ->get(route('dispatch.emergency-requests.index'))
            ->assertOk()
            ->assertSee($request->pickup_address);

        $this->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
        ])->assertRedirect(route('dispatch.emergency-requests.show', $request));

        $this->assertDatabaseHas('emergency_requests', [
            'id' => $request->id,
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'booked',
        ]);
        $this->assertDatabaseHas('ambulance_assignments', [
            'emergency_request_id' => $request->id,
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
            'assigned_by' => $dispatcher->id,
            'released_at' => null,
        ]);
        $this->assertDatabaseHas('emergency_request_status_histories', [
            'emergency_request_id' => $request->id,
            'from_status' => 'pending',
            'to_status' => 'assigned',
            'user_id' => $dispatcher->id,
        ]);
        $this->get(route('dispatch.emergency-requests.show', $request))
            ->assertOk()
            ->assertSee('Assignment history')
            ->assertSee($operator->name)
            ->assertSee('Cancel assignment and return request to pending');
    }

    public function test_dispatcher_cannot_assign_maintenance_or_inactive_ambulances(): void
    {
        [$dispatcher, $operator, $request, $ambulance] = $this->dispatchFixtures();
        $ambulance->update(['status' => 'maintenance']);

        $this->actingAs($dispatcher)
            ->from(route('dispatch.emergency-requests.show', $request))
            ->post(route('dispatch.emergency-requests.assign', $request), [
                'ambulance_id' => $ambulance->id,
                'operator_id' => $operator->id,
            ])
            ->assertRedirect(route('dispatch.emergency-requests.show', $request))
            ->assertSessionHasErrors('ambulance_id');

        $ambulance->update(['status' => 'available', 'is_active' => false]);

        $this->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
        ])->assertSessionHasErrors('ambulance_id');

        $this->assertDatabaseHas('emergency_requests', [
            'id' => $request->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('ambulance_assignments', 0);
    }

    public function test_ambulance_cannot_be_assigned_to_two_active_requests_and_can_be_reassigned(): void
    {
        [$dispatcher, $operator, $request, $ambulance] = $this->dispatchFixtures();
        $otherOperator = User::factory()->create(['role' => 'operator']);
        $otherRequest = $this->makeRequest();
        $replacement = $this->makeAmbulance('AMB-002');

        $this->actingAs($dispatcher)->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
        ])->assertSessionHasNoErrors();

        $this->post(route('dispatch.emergency-requests.assign', $otherRequest), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $otherOperator->id,
        ])->assertSessionHasErrors('ambulance_id');

        $this->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $replacement->id,
            'operator_id' => $otherOperator->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('ambulance_assignments', 2);
        $this->assertDatabaseHas('ambulance_assignments', [
            'emergency_request_id' => $request->id,
            'ambulance_id' => $ambulance->id,
        ]);
        $this->assertNotNull(AmbulanceAssignment::where('ambulance_id', $ambulance->id)->firstOrFail()->released_at);
        $this->assertDatabaseHas('ambulances', ['id' => $ambulance->id, 'status' => 'available']);
        $this->assertDatabaseHas('ambulances', ['id' => $replacement->id, 'status' => 'booked']);
    }

    public function test_operator_can_only_view_and_update_own_assignment_and_invalid_transition_is_rejected(): void
    {
        [$dispatcher, $operator, $request, $ambulance, $assignment] = $this->assignedFixtures();
        $otherOperator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($otherOperator)
            ->get(route('operator.assignments.show', $assignment))
            ->assertNotFound();

        $this->actingAs($operator)
            ->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee($request->pickup_address);
        $this->get(route('operator.assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Update trip status');

        $this->post(route('operator.assignments.status', $assignment), [
            'status' => 'completed',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('emergency_requests', [
            'id' => $request->id,
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'booked',
        ]);
    }

    public function test_operator_advances_trip_in_order_and_completion_releases_ambulance(): void
    {
        [$dispatcher, $operator, $request, $ambulance, $assignment] = $this->assignedFixtures();
        $this->actingAs($operator);

        foreach (['accepted', 'en_route', 'arrived', 'transporting', 'completed'] as $status) {
            $this->post(route('operator.assignments.status', $assignment), [
                'status' => $status,
            ])->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('emergency_requests', [
            'id' => $request->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'available',
        ]);
        $this->assertNotNull($assignment->fresh()->released_at);
        $this->assertSame(6, EmergencyRequestStatusHistory::where('emergency_request_id', $request->id)->count());
    }

    public function test_dispatcher_can_cancel_assignment_or_request_and_release_the_ambulance(): void
    {
        [$dispatcher, $operator, $request, $ambulance, $assignment] = $this->assignedFixtures();

        $this->actingAs($dispatcher)
            ->post(route('dispatch.assignments.cancel', $assignment))
            ->assertRedirect(route('dispatch.emergency-requests.show', $request));

        $this->assertDatabaseHas('emergency_requests', ['id' => $request->id, 'status' => 'pending']);
        $this->assertDatabaseHas('ambulances', ['id' => $ambulance->id, 'status' => 'available']);
        $this->assertNotNull($assignment->fresh()->released_at);

        $this->post(route('dispatch.emergency-requests.cancel', $request))
            ->assertRedirect(route('dispatch.emergency-requests.index'));

        $this->assertDatabaseHas('emergency_requests', ['id' => $request->id, 'status' => 'cancelled']);
    }

    public function test_admin_and_driver_cannot_change_an_ambulance_reserved_for_dispatch(): void
    {
        [$dispatcher, $operator, $request, $ambulance] = $this->dispatchFixtures();
        $admin = User::factory()->create(['role' => 'admin']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ambulance->update(['driver_user_id' => $driver->id]);
        $this->actingAs($dispatcher)->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put(route('admin.ambulances.update', $ambulance), [
                'vehicle_number' => $ambulance->vehicle_number,
                'type' => $ambulance->type,
                'status' => 'available',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('ambulance');

        $this->delete(route('admin.ambulances.destroy', $ambulance))
            ->assertSessionHasErrors('ambulance');

        $this->actingAs($driver)
            ->post(route('driver.availability.update'), [
                'status' => 'unavailable',
                'latitude' => '25.77',
                'longitude' => '88.89',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'booked',
            'is_active' => true,
        ]);
    }

    public function test_only_dispatchers_can_assign_ambulances(): void
    {
        [, $operator, $request, $ambulance] = $this->dispatchFixtures();

        $this->actingAs($operator)
            ->post(route('dispatch.emergency-requests.assign', $request), [
                'ambulance_id' => $ambulance->id,
                'operator_id' => $operator->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ambulance_assignments', 0);
    }

    private function dispatchFixtures(): array
    {
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $operator = User::factory()->create(['role' => 'operator']);

        return [$dispatcher, $operator, $this->makeRequest(), $this->makeAmbulance()];
    }

    private function assignedFixtures(): array
    {
        [$dispatcher, $operator, $request, $ambulance] = $this->dispatchFixtures();
        $this->actingAs($dispatcher)->post(route('dispatch.emergency-requests.assign', $request), [
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operator->id,
        ])->assertSessionHasNoErrors();

        return [
            $dispatcher,
            $operator,
            $request->fresh(),
            $ambulance->fresh(),
            AmbulanceAssignment::where('emergency_request_id', $request->id)->firstOrFail(),
        ];
    }

    private function makeRequest(): EmergencyRequest
    {
        $patient = User::factory()->create(['role' => 'patient']);

        return $patient->emergencyRequests()->create([
            'caller_name' => $patient->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'BAUST Gate, Saidpur',
            'status' => 'pending',
        ]);
    }

    private function makeAmbulance(string $vehicleNumber = 'AMB-001'): Ambulance
    {
        return Ambulance::create([
            'vehicle_number' => $vehicleNumber,
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);
    }
}
