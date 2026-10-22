<?php

namespace Tests\Feature;

use App\Models\EmergencyRequest;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmergencyRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_can_submit_an_emergency_request_and_track_its_pending_status(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $hospital = Hospital::create([
            'name' => 'BAUST Medical Center',
            'address' => 'Saidpur',
            'is_active' => true,
        ]);

        $response = $this->actingAs($citizen)->post(route('emergency-requests.store'), [
            'caller_name' => 'Test Citizen',
            'phone' => '+880 1712-345678',
            'emergency_type' => 'Medical',
            'patient_count' => '2',
            'pickup_address' => 'Saidpur, Rangpur',
            'latitude' => '25.77',
            'longitude' => '88.89',
            'destination_hospital_id' => $hospital->id,
            'notes' => 'Please call on arrival.',
            'status' => 'completed',
            'user_id' => User::factory()->create(['role' => 'admin'])->id,
        ]);

        $emergencyRequest = EmergencyRequest::firstOrFail();

        $response->assertRedirect(route('emergency-requests.show', $emergencyRequest))
            ->assertSessionHas('success');

        $this->assertSame($citizen->id, $emergencyRequest->user_id);
        $this->assertSame('pending', $emergencyRequest->status);
        $this->assertSame($hospital->id, $emergencyRequest->destination_hospital_id);

        $this->get(route('emergency-requests.show', $emergencyRequest))
            ->assertOk()
            ->assertSee('Saidpur, Rangpur')
            ->assertSee('BAUST Medical Center')
            ->assertSee('+880 1712-345678');
    }

    public function test_emergency_request_form_requires_login(): void
    {
        $this->get(route('emergency-requests.create'))
            ->assertRedirect(route('login'));

        $this->post(route('emergency-requests.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_citizen_can_submit_emergency_request_using_location_name_without_coordinates(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)
            ->post(route('emergency-requests.store'), [
                'caller_name' => 'Test Citizen',
                'phone' => '01712345678',
                'emergency_type' => 'Medical',
                'pickup_address' => 'BAUST Gate, Saidpur',
            ])
            ->assertRedirect(route('emergency-requests.show', 1));

        $this->assertDatabaseHas('emergency_requests', [
            'user_id' => $citizen->id,
            'pickup_address' => 'BAUST Gate, Saidpur',
            'latitude' => null,
            'longitude' => null,
            'status' => 'pending',
        ]);
    }

    public function test_invalid_phone_address_and_coordinates_are_rejected(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)
            ->from(route('emergency-requests.create'))
            ->post(route('emergency-requests.store'), [
                'caller_name' => 'Test Citizen',
                'phone' => 'not-a-phone',
                'emergency_type' => 'Medical',
                'pickup_address' => '',
                'latitude' => '91',
                'longitude' => '-181',
            ])
            ->assertRedirect(route('emergency-requests.create'))
            ->assertSessionHasErrors(['phone', 'pickup_address', 'latitude', 'longitude']);

        $this->get(route('emergency-requests.create'))
            ->assertOk()
            ->assertSee('app-flash-error', false)
            ->assertSee('Enter a valid phone number.');

        $this->assertDatabaseCount('emergency_requests', 0);
    }

    public function test_citizen_cannot_view_another_citizens_request_by_changing_the_id(): void
    {
        $owner = User::factory()->create(['role' => 'citizen']);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);
        $emergencyRequest = $owner->emergencyRequests()->create([
            'caller_name' => $owner->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Saidpur',
            'status' => 'pending',
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('emergency-requests.show', $emergencyRequest))
            ->assertNotFound();
    }

    public function test_citizen_request_list_contains_only_their_own_requests(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);

        $citizen->emergencyRequests()->create([
            'caller_name' => $citizen->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Citizen own address',
            'status' => 'pending',
        ]);
        $otherCitizen->emergencyRequests()->create([
            'caller_name' => $otherCitizen->name,
            'phone' => '01812345678',
            'emergency_type' => 'Accident',
            'pickup_address' => 'Another citizen private address',
            'status' => 'pending',
        ]);

        $this->actingAs($citizen)
            ->get(route('emergency-requests.index'))
            ->assertOk()
            ->assertSee('Citizen own address')
            ->assertDontSee('Another citizen private address');
    }

    public function test_dispatcher_can_review_requests_and_citizens_cannot_open_the_review_queue(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $emergencyRequest = $citizen->emergencyRequests()->create([
            'caller_name' => $citizen->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Saidpur',
            'status' => 'pending',
        ]);

        $this->actingAs($dispatcher)
            ->get(route('dispatch.emergency-requests.index'))
            ->assertOk()
            ->assertSee('Saidpur');

        $this->get(route('dispatch.emergency-requests.show', $emergencyRequest))
            ->assertOk()
            ->assertSee('01712345678');

        $this->actingAs($citizen)
            ->get(route('dispatch.emergency-requests.index'))
            ->assertForbidden();
    }
}
