<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverApplication;
use App\Models\User;
use App\Services\BangladeshGeography;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    public function test_patient_can_view_and_update_their_profile(): void
    {
        $patient = User::factory()->create([
            'role' => 'patient',
            'phone' => '01711111111',
            'address' => 'Old address',
        ]);

        $this->actingAs($patient)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($patient->email)
            ->assertSee('Old address');

        $this->put(route('profile.update'), [
            'name' => 'Updated Patient',
            'email' => 'updated-patient@example.com',
            'phone' => '01722222222',
            'address' => 'New address',
        ])->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $patient->id,
            'name' => 'Updated Patient',
            'email' => 'updated-patient@example.com',
            'phone' => '01722222222',
            'address' => 'New address',
            'role' => 'patient',
        ]);
    }

    public function test_driver_can_update_contact_details_but_verification_changes_wait_for_admin(): void
    {
        [$driver, $application, $ambulance] = $this->createVerifiedDriver();

        $this->actingAs($driver)
            ->put(route('profile.update'), [
                'name' => 'Updated Driver',
                'email' => $driver->email,
                'phone' => '01799999999',
                'address' => 'New driver address',
                'role' => 'admin',
            ])
            ->assertRedirect(route('profile.show'));

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Keep your browser or mobile open to share live updates.')
            ->assertDontSee('Keep this page open to share live updates')
            ->assertSee('availability-indicator--available');

        $this->actingAs($driver)
            ->post(route('driver.profile.verification-update'), [
                'confirm_temporary_block' => '1',
                'vehicle_number' => 'NEW-AMB-9001',
                'vehicle_type' => AmbulanceType::AdvancedLifeSupport->value,
                'nid' => UploadedFile::fake()->create('replacement-nid.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'name' => 'Updated Driver',
            'phone' => '01799999999',
            'role' => 'driver',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'vehicle_number' => 'OLD-AMB-9001',
            'type' => AmbulanceType::BasicLifeSupport->value,
        ]);
        $this->assertDatabaseHas('driver_applications', [
            'id' => $application->id,
            'nid_photo_path' => 'driver-applications/original-nid.jpg',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'unavailable',
        ]);

        $changeRequest = $driver->driverProfileChangeRequests()->firstOrFail();
        $this->assertSame('pending', $changeRequest->status);
        $this->assertSame('available', $changeRequest->previous_ambulance_status);
        Storage::disk('private')->assertExists($changeRequest->nid_photo_path);

        $this->actingAs($driver)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('awaiting admin approval');

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('booking controls are temporarily blocked')
            ->assertSee('availability-indicator--unavailable')
            ->assertDontSee('Save availability and location');

        $this->actingAs($driver)
            ->post(route('driver.availability.update'), [
                'status' => 'available',
                'latitude' => '25.77',
                'longitude' => '88.89',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_driver_can_update_contact_details_and_primary_service_area_without_admin_approval(): void
    {
        [$driver, $application, $ambulance] = $this->createVerifiedDriver();
        $geography = app(BangladeshGeography::class);
        $district = $geography->districts()[0];
        $upazila = $geography->upazilasForDistrict($district['id'])[0];

        $this->actingAs($driver)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Primary district (Zilla)')
            ->assertSee('Primary upazila');

        $this->put(route('profile.update'), [
            'name' => 'Driver Updated Immediately',
            'email' => 'driver-updated@example.com',
            'phone' => '01755555555',
            'address' => 'Updated address',
            'district_id' => $district['id'],
            'upazila_id' => $upazila['id'],
        ])->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'name' => 'Driver Updated Immediately',
            'email' => 'driver-updated@example.com',
            'phone' => '01755555555',
        ]);
        $this->assertDatabaseHas('driver_applications', [
            'id' => $application->id,
            'name' => 'Driver Updated Immediately',
            'email' => 'driver-updated@example.com',
            'phone' => '01755555555',
            'district_id' => $district['id'],
            'upazila_id' => $upazila['id'],
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'primary_district_id' => $district['id'],
            'primary_upazila_id' => $upazila['id'],
            'status' => 'available',
        ]);
        $this->assertDatabaseCount('driver_profile_change_requests', 0);
    }

    public function test_admin_approval_applies_driver_documents_and_ambulance_changes(): void
    {
        [$driver, $application, $ambulance] = $this->createVerifiedDriver();
        $newNidPath = UploadedFile::fake()->create('new-nid.jpg', 100, 'image/jpeg')
            ->store('driver-profile-updates', 'private');
        $changeRequest = $driver->driverProfileChangeRequests()->create([
            'nid_photo_path' => $newNidPath,
            'vehicle_number' => 'NEW-AMB-9001',
            'vehicle_type' => AmbulanceType::AdvancedLifeSupport->value,
            'previous_ambulance_status' => 'available',
        ]);
        $ambulance->update(['status' => 'unavailable']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.driver-profile-updates.approve', $changeRequest))
            ->assertRedirect(route('admin.driver-profile-updates.show', $changeRequest));

        $this->assertDatabaseHas('driver_applications', [
            'id' => $application->id,
            'nid_photo_path' => $newNidPath,
        ]);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'vehicle_number' => 'NEW-AMB-9001',
            'type' => AmbulanceType::AdvancedLifeSupport->value,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('driver_profile_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'approved',
        ]);
        $notification = $driver->notifications()->firstOrFail();
        $this->assertSame('approved', $notification->data['status']);
        $this->assertStringContainsString('approved', $notification->data['message']);
    }

    public function test_rejected_driver_document_update_keeps_existing_verified_documents(): void
    {
        [$driver, $application] = $this->createVerifiedDriver();
        $changeRequest = $driver->driverProfileChangeRequests()->create([
            'nid_photo_path' => 'driver-profile-updates/replacement-nid.jpg',
            'previous_ambulance_status' => 'available',
        ]);
        $driver->ambulance()->update(['status' => 'unavailable']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.driver-profile-updates.reject', $changeRequest))
            ->assertSessionHasErrors('admin_notes');

        $this->actingAs($admin)
            ->post(route('admin.driver-profile-updates.reject', $changeRequest), [
                'admin_notes' => 'Image is unclear.',
            ])
            ->assertRedirect(route('admin.driver-profile-updates.show', $changeRequest));

        $this->assertDatabaseHas('driver_applications', [
            'id' => $application->id,
            'nid_photo_path' => 'driver-applications/original-nid.jpg',
        ]);
        $this->assertDatabaseHas('driver_profile_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'rejected',
            'admin_notes' => 'Image is unclear.',
        ]);
        $this->assertDatabaseHas('ambulances', [
            'driver_user_id' => $driver->id,
            'status' => 'available',
        ]);
        $notification = $driver->notifications()->firstOrFail();
        $this->assertSame('rejected', $notification->data['status']);
        $this->assertStringContainsString('Image is unclear.', $notification->data['message']);
    }

    public function test_driver_must_accept_temporary_block_before_sending_update(): void
    {
        [$driver, , $ambulance] = $this->createVerifiedDriver();

        $this->actingAs($driver)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('temporarily unavailable')
            ->assertSee('confirm_temporary_block');

        $this->actingAs($driver)
            ->post(route('driver.profile.verification-update'), [
                'nid' => UploadedFile::fake()->create('replacement-nid.jpg', 100, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('confirm_temporary_block');

        $this->assertDatabaseCount('driver_profile_change_requests', 0);
        $this->assertDatabaseHas('ambulances', [
            'id' => $ambulance->id,
            'status' => 'available',
        ]);
    }

    public function test_driver_cannot_respond_to_bookings_while_verification_update_is_pending(): void
    {
        [$driver, , $ambulance] = $this->createVerifiedDriver();
        $ambulance->update(['status' => 'unavailable']);
        $changeRequest = $driver->driverProfileChangeRequests()->create([
            'vehicle_number' => 'NEW-AMB-9001',
            'previous_ambulance_status' => 'available',
        ]);
        $patient = User::factory()->create(['role' => 'patient']);
        $booking = $patient->ambulanceBookings()->create([
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Saidpur',
            'pickup_latitude' => '25.77',
            'pickup_longitude' => '88.89',
            'status' => 'pending',
        ]);

        $this->actingAs($driver)
            ->post(route('driver.bookings.respond', $booking), ['decision' => 'rejected'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('ambulance_bookings', [
            'id' => $booking->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('driver_profile_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'pending',
        ]);
    }

    public function test_only_admin_can_review_driver_profile_updates_and_patient_cannot_edit_driver_documents(): void
    {
        [$driver] = $this->createVerifiedDriver();
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->get(route('admin.driver-profile-updates.index'))
            ->assertForbidden();

        $this->actingAs($patient)
            ->post(route('driver.profile.verification-update'), [])
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('admin.driver-profile-updates.index'))
            ->assertForbidden();
    }

    private function createVerifiedDriver(): array
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'phone' => '01712345678',
            'address' => 'Saidpur',
            'profile_photo_path' => 'driver-applications/original-profile.jpg',
        ]);
        $application = DriverApplication::create([
            'name' => $driver->name,
            'email' => $driver->email,
            'password' => 'driver-password-123',
            'phone' => $driver->phone,
            'address' => $driver->address,
            'profile_photo_path' => 'driver-applications/original-profile.jpg',
            'driving_license_photo_path' => 'driver-applications/original-license.jpg',
            'nid_photo_path' => 'driver-applications/original-nid.jpg',
            'ambulance_photo_path' => 'driver-applications/original-ambulance.jpg',
            'ambulance_license_photo_path' => 'driver-applications/original-ambulance-license.jpg',
            'vehicle_number' => 'OLD-AMB-9001',
            'vehicle_type' => AmbulanceType::BasicLifeSupport->value,
        ]);
        $application->user_id = $driver->id;
        $application->status = 'approved';
        $application->save();
        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'OLD-AMB-9001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
        ]);

        return [$driver, $application, $ambulance];
    }
}
