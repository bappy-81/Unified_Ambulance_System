<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverApplication;
use App\Models\DriverProfileChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDirectAmbulanceAndDriverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    public function test_admin_can_directly_add_ambulance_with_driver_and_photo_and_primary_area(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $photo = UploadedFile::fake()->create('ambulance.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($admin)->post(route('admin.ambulances.store'), [
            'vehicle_number' => 'DHA-DIR-101',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'ambulance_photo' => $photo,
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
            'driver_name' => 'Mohammad Rahim',
            'driver_email' => 'rahim.driver@example.com',
            'initial_password' => 'secret12345',
            'driver_phone' => '01711223344',
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.ambulances.index'));

        $ambulance = Ambulance::where('vehicle_number', 'DHA-DIR-101')->firstOrFail();
        $this->assertNotNull($ambulance->driver_user_id);
        $this->assertSame('56', $ambulance->primary_district_id);
        $this->assertSame('422', $ambulance->primary_upazila_id);
        $this->assertNotNull($ambulance->ambulance_photo_path);

        $driver = User::where('email', 'rahim.driver@example.com')->firstOrFail();
        $this->assertSame('Mohammad Rahim', $driver->name);
        $this->assertSame('driver', $driver->role);
        $this->assertTrue($driver->must_change_password);
        $this->assertFalse($driver->initial_verification_completed);
        $this->assertTrue(Hash::check('secret12345', $driver->password));

        // Check DriverApplication record created
        $application = DriverApplication::where('user_id', $driver->id)->firstOrFail();
        $this->assertSame('approved', $application->status);
        $this->assertSame($ambulance->ambulance_photo_path, $application->ambulance_photo_path);

        // Check notification sent
        $this->assertSame(1, $driver->notifications()->count());
        $this->assertStringContainsString('change your initial password', $driver->notifications()->first()->data['message']);

        // Check admin can view ambulance photo
        $this->actingAs($admin)
            ->get(route('admin.ambulances.photo', $ambulance))
            ->assertOk();
    }

    public function test_admin_created_driver_receives_password_change_prompt_and_can_change_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.ambulances.store'), [
            'vehicle_number' => 'DHA-DIR-102',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
            'driver_name' => 'Karim Driver',
            'driver_email' => 'karim.driver@example.com',
            'initial_password' => 'initial-pass-123',
            'driver_phone' => '01799887766',
        ])->assertSessionHasNoErrors();

        $driver = User::where('email', 'karim.driver@example.com')->firstOrFail();

        // Log out admin before logging in as driver
        $this->post(route('logout'));

        // Login as driver
        $this->post(route('login'), [
            'account_type' => 'driver',
            'email' => 'karim.driver@example.com',
            'password' => 'initial-pass-123',
        ])->assertRedirect(route('driver.dashboard'));

        // View dashboard and see banner
        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Please change your initial password');

        // Update password via profile
        $this->actingAs($driver)
            ->put(route('profile.update'), [
                'name' => 'Karim Driver Updated',
                'email' => 'karim.driver@example.com',
                'phone' => '01799887766',
                'password' => 'new-secure-password-123',
                'password_confirmation' => 'new-secure-password-123',
            ])
            ->assertRedirect(route('profile.show'));

        $driver->refresh();
        $this->assertFalse($driver->must_change_password);
        $this->assertTrue(Hash::check('new-secure-password-123', $driver->password));

        // Banner should now be gone from dashboard
        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertDontSee('Please change your initial password');
    }

    public function test_admin_created_driver_first_time_verification_does_not_block_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.ambulances.store'), [
            'vehicle_number' => 'DHA-DIR-103',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
            'driver_name' => 'First Time Driver',
            'driver_email' => 'first.driver@example.com',
            'initial_password' => 'initial-pass-123',
            'driver_phone' => '01733445566',
        ])->assertSessionHasNoErrors();

        $driver = User::where('email', 'first.driver@example.com')->firstOrFail();
        $ambulance = Ambulance::where('driver_user_id', $driver->id)->firstOrFail();

        // Initially, initial_verification_completed is false
        $this->assertFalse($driver->initial_verification_completed);

        // Driver submits verification documents for the first time WITHOUT confirm_temporary_block
        $licensePhoto = UploadedFile::fake()->create('license.jpg', 100, 'image/jpeg');
        $nidPhoto = UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($driver)->post(route('driver.profile.verification-update'), [
            'driving_license' => $licensePhoto,
            'nid' => $nidPhoto,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('success');

        // Check change request was created with is_first_time = true
        $changeRequest = DriverProfileChangeRequest::where('user_id', $driver->id)->firstOrFail();
        $this->assertTrue($changeRequest->is_first_time);
        $this->assertSame('pending', $changeRequest->status);

        // Crucial test: Ambulance status MUST REMAIN AVAILABLE (NOT blocked!)
        $ambulance->refresh();
        $this->assertSame('available', $ambulance->status);

        // Driver can still update availability and location sharing
        $this->actingAs($driver)
            ->post(route('driver.availability.update'), [
                'status' => 'available',
                'latitude' => 23.7500,
                'longitude' => 90.3800,
            ])
            ->assertRedirect(route('driver.dashboard'))
            ->assertSessionHasNoErrors();
    }

    public function test_admin_approval_completes_initial_verification_and_next_update_requires_block(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.ambulances.store'), [
            'vehicle_number' => 'DHA-DIR-104',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'primary_district_id' => '56',
            'primary_upazila_id' => '422',
            'driver_name' => 'Next Time Driver',
            'driver_email' => 'next.driver@example.com',
            'initial_password' => 'initial-pass-123',
            'driver_phone' => '01755667788',
        ])->assertSessionHasNoErrors();

        $driver = User::where('email', 'next.driver@example.com')->firstOrFail();
        $ambulance = Ambulance::where('driver_user_id', $driver->id)->firstOrFail();

        // 1. Driver submits first-time verification
        $this->actingAs($driver)->post(route('driver.profile.verification-update'), [
            'driving_license' => UploadedFile::fake()->create('license.jpg', 100, 'image/jpeg'),
            'nid' => UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $firstRequest = DriverProfileChangeRequest::where('user_id', $driver->id)->firstOrFail();

        // 2. Admin approves the first-time update
        $this->actingAs($admin)
            ->post(route('admin.driver-profile-updates.approve', $firstRequest))
            ->assertRedirect(route('admin.driver-profile-updates.show', $firstRequest));

        $driver->refresh();
        // Now initial_verification_completed is true!
        $this->assertTrue($driver->initial_verification_completed);

        // 3. NEXT TIME: Driver tries to submit an update without confirm_temporary_block
        $this->actingAs($driver)->post(route('driver.profile.verification-update'), [
            'vehicle_number' => 'DHA-NEW-999',
            'vehicle_type' => AmbulanceType::AdvancedLifeSupport->value,
        ])->assertSessionHasErrors('confirm_temporary_block');

        // With confirm_temporary_block, it succeeds AND sets ambulance to unavailable (standard behavior)
        $this->actingAs($driver)->post(route('driver.profile.verification-update'), [
            'vehicle_number' => 'DHA-NEW-999',
            'vehicle_type' => AmbulanceType::AdvancedLifeSupport->value,
            'confirm_temporary_block' => '1',
        ])->assertSessionHasNoErrors();

        $secondRequest = DriverProfileChangeRequest::where('user_id', $driver->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->assertFalse($secondRequest->is_first_time);

        // Ambulance is now temporarily unavailable
        $ambulance->refresh();
        $this->assertSame('unavailable', $ambulance->status);
    }
}
