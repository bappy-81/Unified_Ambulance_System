<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalAmbulanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_view_update_and_deactivate_a_hospital(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.hospitals.store'), [
                'name' => 'BAUST Medical Center',
                'address' => 'Saidpur',
                'phone' => '01700000000',
                'latitude' => '25.7700000',
                'longitude' => '88.8900000',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.hospitals.index'));

        $hospital = Hospital::where('name', 'BAUST Medical Center')->firstOrFail();

        $this->assertTrue($hospital->is_active);
        $this->get(route('admin.hospitals.show', $hospital))
            ->assertOk()
            ->assertSee('Saidpur');

        $this->put(route('admin.hospitals.update', $hospital), [
            'name' => 'BAUST Medical Center Updated',
            'address' => 'Saidpur',
            'phone' => '01700000000',
            'is_active' => '1',
        ])->assertRedirect(route('admin.hospitals.show', $hospital));

        $this->delete(route('admin.hospitals.destroy', $hospital))
            ->assertRedirect(route('admin.hospitals.index'));

        $this->assertDatabaseHas('hospitals', [
            'id' => $hospital->id,
            'name' => 'BAUST Medical Center Updated',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_create_and_view_an_ambulance_with_its_hospital(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hospital = Hospital::create([
            'name' => 'BAUST Medical Center',
            'address' => 'Saidpur',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.ambulances.store'), [
                'vehicle_number' => 'DHA-XX-1234',
                'type' => AmbulanceType::BasicLifeSupport->value,
                'status' => 'available',
                'hospital_id' => $hospital->id,
                'latitude' => '25.77',
                'longitude' => '88.89',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.ambulances.index'));

        $ambulance = Ambulance::where('vehicle_number', 'DHA-XX-1234')->firstOrFail();

        $this->assertTrue($ambulance->hospital->is($hospital));
        $this->get(route('admin.ambulances.show', $ambulance))
            ->assertOk()
            ->assertSee('BAUST Medical Center');
    }

    public function test_admin_can_edit_an_ambulance_with_an_existing_legacy_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ambulance = Ambulance::create([
            'vehicle_number' => 'LEGACY-AMB-01',
            'type' => 'Non AC',
            'status' => 'available',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ambulances.edit', $ambulance))
            ->assertOk()
            ->assertSee('Non AC (current type)');

        $this->actingAs($admin)
            ->put(route('admin.ambulances.update', $ambulance), [
                'vehicle_number' => 'LEGACY-AMB-02',
                'type' => 'Non AC',
                'status' => 'unavailable',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.ambulances.show', $ambulance));

        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'vehicle_number' => 'LEGACY-AMB-02',
            'type' => 'Non AC',
            'status' => 'unavailable',
        ]);
    }

    public function test_duplicate_ambulance_number_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Ambulance::create([
            'vehicle_number' => 'DHA-XX-1234',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.ambulances.create'))
            ->post(route('admin.ambulances.store'), [
                'vehicle_number' => 'DHA-XX-1234',
                'type' => AmbulanceType::AdvancedLifeSupport->value,
                'status' => 'available',
            ])
            ->assertRedirect(route('admin.ambulances.create'))
            ->assertSessionHasErrors('vehicle_number');

        $this->assertDatabaseCount('ambulances', 1);
    }

    public function test_invalid_coordinates_and_ambulance_status_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.ambulances.create'))
            ->post(route('admin.ambulances.store'), [
                'vehicle_number' => 'DHA-XX-9999',
                'type' => AmbulanceType::BasicLifeSupport->value,
                'status' => 'on-fire',
                'latitude' => '91',
                'longitude' => '-181',
            ])
            ->assertRedirect(route('admin.ambulances.create'))
            ->assertSessionHasErrors(['status', 'latitude', 'longitude']);

        $this->assertDatabaseCount('ambulances', 0);
    }

    public function test_citizen_cannot_access_hospital_or_ambulance_management(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)
            ->get(route('admin.hospitals.index'))
            ->assertForbidden();

        $this->get(route('admin.ambulances.index'))->assertForbidden();

        $this->post(route('admin.hospitals.store'), [
            'name' => 'Unauthorized Hospital',
            'address' => 'Saidpur',
        ])->assertForbidden();
    }

    public function test_deleting_an_ambulance_deactivates_it_without_removing_the_record(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hospital = Hospital::create([
            'name' => 'BAUST Medical Center',
            'address' => 'Saidpur',
        ]);
        $ambulance = Ambulance::create([
            'vehicle_number' => 'DHA-XX-1234',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'unavailable',
            'hospital_id' => $hospital->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ambulances.index'))
            ->assertOk()
            ->assertSee('data-confirm="Deactivate this ambulance? It will no longer appear in patient search."', false)
            ->assertSee(route('admin.ambulances.destroy', $ambulance), false);

        $this->actingAs($admin)
            ->delete(route('admin.ambulances.destroy', $ambulance))
            ->assertRedirect(route('admin.ambulances.index'));

        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'hospital_id' => $hospital->id,
            'is_active' => false,
        ]);
    }
}
