<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceAssignment;
use App\Models\DriverApplication;
use App\Models\EmergencyRequest;
use App\Models\Hospital;
use App\Models\User;
use App\Notifications\EmergencyStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_counts_records_and_shows_recent_operations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create(['role' => 'patient']);
        $this->makeRequest($patient, 'pending');
        $this->makeRequest($patient, 'completed');
        $this->makeRequest($patient, 'en_route');
        $this->makeAmbulance('DASH-AVAILABLE', 'available');
        $this->makeAmbulance('DASH-MAINTENANCE', 'maintenance');
        Hospital::create(['name' => 'Dashboard Hospital', 'address' => 'Saidpur', 'is_active' => true]);
        for ($index = 0; $index < 11; $index++) {
            $this->makeRequest($patient, 'cancelled');
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total requests')
            ->assertSee('14')
            ->assertSee('Pending requests')
            ->assertSee('1')
            ->assertSee('Active trips')
            ->assertSee('Unassigned emergency requests')
            ->assertSee('Active trip stages')
            ->assertSee('Completed requests')
            ->assertSee('Maintenance ambulances')
            ->assertSee('Registered hospitals')
            ->assertSee('Emergency requests · last 7 days');
    }

    public function test_admin_dashboard_shows_action_queues_trip_assignments_and_fleet_health(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create(['role' => 'patient']);
        $driver = User::factory()->create(['role' => 'driver']);
        $operator = User::factory()->create(['role' => 'operator']);
        $pendingRequest = $this->makeRequest($patient, 'pending', ['pickup_address' => 'Urgent dashboard pickup']);
        $activeRequest = $this->makeRequest($patient, 'en_route', ['pickup_address' => 'Active dashboard pickup']);
        $activeAmbulance = $this->makeAmbulance('ADMIN-ACTIVE-TRIP', 'booked');
        $this->makeAssignment($activeRequest, $activeAmbulance, $admin, ['operator_id' => $operator->id]);

        DriverApplication::create([
            'name' => 'Pending Applicant',
            'email' => 'pending-driver@example.test',
            'password' => 'password',
            'phone' => '01712345678',
            'address' => 'Saidpur',
            'profile_photo_path' => 'private/profile.jpg',
            'driving_license_photo_path' => 'private/license.jpg',
            'nid_photo_path' => 'private/nid.jpg',
            'ambulance_photo_path' => 'private/ambulance.jpg',
            'ambulance_license_photo_path' => 'private/ambulance-license.jpg',
            'vehicle_number' => 'PENDING-AMB',
            'vehicle_type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'pending',
        ]);
        $driver->driverProfileChangeRequests()->create([
            'vehicle_number' => 'UPDATED-AMB',
            'previous_ambulance_status' => 'available',
            'status' => 'pending',
        ]);

        Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'ADMIN-STALE-AVAILABLE',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);
        $freshDriver = User::factory()->create(['role' => 'driver']);
        Ambulance::create([
            'driver_user_id' => $freshDriver->id,
            'vehicle_number' => 'ADMIN-FRESH-AVAILABLE',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'location_updated_at' => now(),
            'is_active' => true,
        ]);
        $this->makeAmbulance('ADMIN-UNAVAILABLE', 'unavailable');
        $this->makeAmbulance('ADMIN-MAINTENANCE', 'maintenance');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Unassigned emergency requests')
            ->assertSee('Urgent dashboard pickup')
            ->assertSee('Active dashboard pickup')
            ->assertSee('ADMIN-ACTIVE-TRIP')
            ->assertSee('Pending Applicant')
            ->assertSee('Driver verification queue')
            ->assertSee('Profile / document update')
            ->assertSee('1 available driver ambulance(s) have no location update')
            ->assertSee('Unavailable ambulances')
            ->assertSee('aria-label="1 pending"', false);
    }

    public function test_admin_report_filters_by_date_and_aggregates_status_hospital_and_ambulance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create(['role' => 'patient']);
        $hospital = Hospital::create(['name' => 'North Hospital', 'address' => 'Saidpur', 'is_active' => true]);
        $ambulance = $this->makeAmbulance('REPORT-001', 'booked', $hospital);
        $completed = $this->makeRequest($patient, 'completed', ['created_at' => '2026-10-10 10:00:00']);
        $this->makeAssignment($completed, $ambulance, $admin, ['assigned_at' => '2026-10-10 10:05:00']);
        $this->makeRequest($patient, 'cancelled', ['created_at' => '2026-10-11 10:00:00']);
        $this->makeRequest($patient, 'pending', ['created_at' => '2026-10-01 10:00:00']);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['date_from' => '2026-10-10', 'date_to' => '2026-10-11']))
            ->assertOk()
            ->assertSee('Total requests')
            ->assertSee('2')
            ->assertSee('Completed')
            ->assertSee('Cancelled')
            ->assertSee('North Hospital')
            ->assertSee('REPORT-001')
            ->assertSee('Daily request trend')
            ->assertSee('2026-10-10')
            ->assertSee('2026-10-11')
            ->assertDontSee('2026-10-01');
    }

    public function test_admin_report_rejects_invalid_or_excessive_date_ranges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['date_from' => '2026-10-12', 'date_to' => '2026-10-11']))
            ->assertSessionHasErrors('date_to');

        $this->get(route('admin.reports', ['date_from' => '2024-01-01', 'date_to' => '2026-10-19']))
            ->assertSessionHasErrors('date_to');
    }

    public function test_dispatcher_dashboard_filters_queue_and_shows_available_ambulances_and_active_assignments(): void
    {
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $pending = $this->makeRequest($patient, 'pending', [
            'emergency_type' => 'Medical',
            'created_at' => '2026-10-19 10:00:00',
        ]);
        $assigned = $this->makeRequest($patient, 'en_route', [
            'emergency_type' => 'Accident',
            'created_at' => '2026-10-18 10:00:00',
        ]);
        $assignedAmbulance = $this->makeAmbulance('DISPATCH-ASSIGNED', 'booked');
        $this->makeAssignment($assigned, $assignedAmbulance, $dispatcher, ['operator_id' => $operator->id]);
        $this->makeAmbulance('DISPATCH-AVAILABLE', 'available');
        $this->makeRequest($patient, 'pending', [
            'emergency_type' => 'Accident',
            'created_at' => '2026-10-19 10:00:00',
        ]);

        $this->actingAs($dispatcher)
            ->get(route('dispatch.dashboard', [
                'emergency_type' => 'Medical',
                'date_from' => '2026-10-19',
                'date_to' => '2026-10-19',
            ]))
            ->assertOk()
            ->assertSee($pending->pickup_address)
            ->assertSee($assigned->pickup_address)
            ->assertDontSee('No available ambulances.')
            ->assertSee('Active assignments');
        $this->assertSame(1, substr_count($this->get(route('dispatch.dashboard', [
            'emergency_type' => 'Medical',
            'date_from' => '2026-10-19',
            'date_to' => '2026-10-19',
        ]))->getContent(), 'Assign now'));

        $this->get(route('dispatch.dashboard'))
            ->assertSee($assigned->pickup_address)
            ->assertSee('DISPATCH-AVAILABLE');
    }

    public function test_citizen_dashboard_only_shows_own_requests_assignments_and_notifications(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $ownRequest = $this->makeRequest($patient, 'assigned');
        $otherRequest = $this->makeRequest($otherPatient, 'pending');
        $ambulance = $this->makeAmbulance('CITIZEN-OWN', 'booked');
        $this->makeAssignment($ownRequest, $ambulance, User::factory()->create(['role' => 'dispatcher']));
        $otherPatient->notify(new EmergencyStatusNotification($otherRequest, 'Someone else request.'));
        $patient->notify(new EmergencyStatusNotification($ownRequest, 'Your request has an ambulance.'));

        $this->actingAs($patient)
            ->get(route('citizen.dashboard'))
            ->assertOk()
            ->assertSee($ownRequest->pickup_address)
            ->assertSee('CITIZEN-OWN')
            ->assertSee('Your request has an ambulance.')
            ->assertDontSee($otherRequest->pickup_address)
            ->assertDontSee('Someone else request.');
    }

    public function test_operator_dashboard_lists_only_the_operators_active_assignments(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $anotherOperator = User::factory()->create(['role' => 'operator']);
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $patient = User::factory()->create(['role' => 'patient']);
        $ownRequest = $this->makeRequest($patient, 'en_route');
        $otherRequest = $this->makeRequest($patient, 'accepted');
        $releasedRequest = $this->makeRequest($patient, 'completed');
        $this->makeAssignment($ownRequest, $this->makeAmbulance('OP-OWN', 'booked'), $dispatcher, [
            'operator_id' => $operator->id,
        ]);
        $this->makeAssignment($otherRequest, $this->makeAmbulance('OP-OTHER', 'booked'), $dispatcher, [
            'operator_id' => $anotherOperator->id,
        ]);
        $this->makeAssignment($releasedRequest, $this->makeAmbulance('OP-DONE', 'available'), $dispatcher, [
            'operator_id' => $operator->id,
            'released_at' => now(),
        ]);

        $this->actingAs($operator)
            ->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee($ownRequest->pickup_address)
            ->assertSee('OP-OWN')
            ->assertDontSee($otherRequest->pickup_address)
            ->assertDontSee($releasedRequest->pickup_address);
    }

    private function makeRequest(User $patient, string $status, array $attributes = []): EmergencyRequest
    {
        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $request = $patient->emergencyRequests()->create([
            'caller_name' => $patient->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Address for '.$status.' '.fake()->uuid(),
            'status' => $status,
            ...$attributes,
        ]);

        if ($createdAt) {
            $request->forceFill(['created_at' => $createdAt])->save();
        }

        return $request;
    }

    private function makeAmbulance(
        string $vehicleNumber,
        string $status,
        ?Hospital $hospital = null
    ): Ambulance {
        return Ambulance::create([
            'vehicle_number' => $vehicleNumber,
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => $status,
            'hospital_id' => $hospital?->id,
            'is_active' => true,
        ]);
    }

    private function makeAssignment(
        EmergencyRequest $request,
        Ambulance $ambulance,
        User $dispatcher,
        array $attributes = []
    ): AmbulanceAssignment {
        $operatorId = $attributes['operator_id'] ?? User::factory()->create(['role' => 'operator'])->id;

        return $request->assignments()->create([
            'ambulance_id' => $ambulance->id,
            'operator_id' => $operatorId,
            'assigned_by' => $dispatcher->id,
            'assigned_at' => now(),
            ...$attributes,
        ]);
    }
}
