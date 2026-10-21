<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\DriverApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    public function test_driver_application_requires_one_of_the_supported_ambulance_types(): void
    {
        $this->from(route('driver-application.create'))
            ->post(route('driver-application.store'), $this->applicationData([
                'vehicle_type' => 'Unlisted ambulance',
            ]))
            ->assertRedirect(route('driver-application.create'))
            ->assertSessionHasErrors('vehicle_type');

        $this->assertDatabaseCount('driver_applications', 0);
    }

    public function test_driver_application_requires_an_upazila_in_the_selected_district(): void
    {
        $this->from(route('driver-application.create'))
            ->post(route('driver-application.store'), $this->applicationData([
                'district_id' => '47',
                'upazila_id' => '422',
            ]))
            ->assertRedirect(route('driver-application.create'))
            ->assertSessionHasErrors('upazila_id');

        $this->assertDatabaseCount('driver_applications', 0);
    }

    public function test_driver_application_form_lists_all_supported_ambulance_types(): void
    {
        $response = $this->get(route('driver-application.create'))->assertOk();
        $response->assertSee('Primary district (Zilla)')
            ->assertSee('Primary upazila')
            ->assertSee('id="district_id"', false)
            ->assertSee('id="upazila_id"', false);

        foreach (AmbulanceType::cases() as $type) {
            $response->assertSee($type->value)->assertSee($type->description());
        }
    }

    public function test_driver_application_keeps_documents_private_and_does_not_create_an_account_before_approval(): void
    {
        $response = $this->post(route('driver-application.store'), $this->applicationData());

        $application = DriverApplication::firstOrFail();

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => $application->email]);
        $this->assertTrue(Hash::check('driver-password-123', $application->password));
        Storage::disk('private')->assertExists($application->nid_photo_path);
    }

    public function test_admin_approval_creates_driver_user_and_unavailable_ambulance(): void
    {
        $this->post(route('driver-application.store'), $this->applicationData());
        $application = DriverApplication::firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.driver-applications.approve', $application))
            ->assertRedirect(route('admin.driver-applications.show', $application))
            ->assertSessionHas('status');

        $application->refresh();
        $driver = User::where('email', 'driver@example.com')->firstOrFail();
        $ambulance = Ambulance::where('driver_user_id', $driver->id)->firstOrFail();

        $this->assertSame('approved', $application->status);
        $this->assertSame($driver->id, $application->user_id);
        $this->assertSame('driver', $driver->role);
        $this->assertTrue(Hash::check('driver-password-123', $driver->password));
        $this->assertSame('DRV-1001', $ambulance->vehicle_number);
        $this->assertSame(AmbulanceType::BasicLifeSupport->value, $ambulance->type);
        $this->assertSame('56', $ambulance->primary_district_id);
        $this->assertSame('422', $ambulance->primary_upazila_id);
        $this->assertSame('unavailable', $ambulance->status);

        $this->get(route('admin.driver-applications.document', [$application, 'nid']))
            ->assertOk();

        $this->post(route('logout'));
        $this->post(route('login'), [
            'account_type' => 'driver',
            'email' => $driver->email,
            'password' => 'driver-password-123',
        ])->assertRedirect(route('driver.dashboard'));

        $this->assertAuthenticatedAs($driver);
    }

    public function test_only_admin_can_review_driver_applications_and_view_private_documents(): void
    {
        $this->post(route('driver-application.store'), $this->applicationData());
        $application = DriverApplication::firstOrFail();
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);

        $this->actingAs($dispatcher)
            ->get(route('admin.driver-applications.index'))
            ->assertForbidden();

        $this->get(route('admin.driver-applications.document', [$application, 'nid']))
            ->assertForbidden();
    }

    public function test_admin_can_reject_an_application_without_creating_a_user(): void
    {
        $this->post(route('driver-application.store'), $this->applicationData());
        $application = DriverApplication::firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.driver-applications.reject', $application), [
                'admin_notes' => 'Please submit a clearer document.',
            ])
            ->assertRedirect(route('admin.driver-applications.show', $application));

        $application->refresh();

        $this->assertSame('rejected', $application->status);
        $this->assertSame('Please submit a clearer document.', $application->admin_notes);
        $this->assertDatabaseMissing('users', ['email' => $application->email]);
    }

    private function applicationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Driver',
            'email' => 'driver@example.com',
            'password' => 'driver-password-123',
            'password_confirmation' => 'driver-password-123',
            'phone' => '01712345678',
            'address' => 'Saidpur, Bangladesh',
            'vehicle_number' => 'DRV-1001',
            'vehicle_type' => AmbulanceType::BasicLifeSupport->value,
            'district_id' => '56',
            'upazila_id' => '422',
            'profile_photo' => UploadedFile::fake()->create('profile.jpg', 100, 'image/jpeg'),
            'driving_license' => UploadedFile::fake()->create('driving-license.jpg', 100, 'image/jpeg'),
            'nid' => UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg'),
            'ambulance_photo' => UploadedFile::fake()->create('ambulance.jpg', 100, 'image/jpeg'),
            'ambulance_license' => UploadedFile::fake()->create('ambulance-license.jpg', 100, 'image/jpeg'),
        ], $overrides);
    }
}
