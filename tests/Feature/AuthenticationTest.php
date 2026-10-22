<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_keeps_only_one_login_entry_for_guest_authentication(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Log in', false)
            ->assertDontSee('Admin login', false)
            ->assertDontSee('Patient registration', false)
            ->assertDontSee('Driver application', false);
    }

    public function test_guest_homepage_shows_landing_sections_and_existing_account_routes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Every Second')
            ->assertSee('Find an ambulance')
            ->assertSee('Built around the people in care.')
            ->assertSee('A simple start to connected care.')
            ->assertSee('Care starts with a connection.')
            ->assertSee(route('marketplace.index'), false)
            ->assertSee('class="landing-button landing-button-primary landing-nav-action" href="'.route('register').'"', false)
            ->assertSee('class="landing-button landing-button-primary" href="'.route('register').'"', false)
            ->assertSee(route('register.patient'), false)
            ->assertSee('Ambulance ready to respond', false);
    }

    public function test_authenticated_users_are_redirected_from_homepage_to_their_dashboard(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->get('/')
            ->assertRedirect(route('citizen.dashboard'));

        $this->get(route('citizen.dashboard'))
            ->assertOk()
            ->assertDontSee('Back to home');
    }

    public function test_patient_dashboard_shows_role_navigation_and_one_profile_link(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $response = $this->actingAs($patient)->get(route('citizen.dashboard'));

        $response->assertOk()
            ->assertSee('>My requests</a>', false)
            ->assertSee('>Find an ambulance</a>', false)
            ->assertDontSee('>Reports</a>', false)
            ->assertSee('class="app-footer"', false);
        $this->assertSame(1, substr_count($response->getContent(), '>My profile</a>'));
    }

    public function test_shared_navigation_shows_only_links_for_the_authenticated_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-confirm="Are you sure you want to log out?"', false)
            ->assertSee('>Reports</a>', false)
            ->assertSee('>Hospitals</a>', false)
            ->assertSee('>Dispatch queue</a>', false)
            ->assertDontSee('>My bookings</a>', false);

        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $this->actingAs($dispatcher)
            ->get(route('dispatch.dashboard'))
            ->assertOk()
            ->assertSee('>Dispatch queue</a>', false)
            ->assertDontSee('>Hospitals</a>', false)
            ->assertDontSee('>Reports</a>', false);
    }

    public function test_patient_and_driver_navigation_show_logout_confirmation(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $this->actingAs($patient)
            ->get(route('citizen.dashboard'))
            ->assertOk()
            ->assertSee('data-confirm="Are you sure you want to log out?"', false);

        $driver = User::factory()->create(['role' => 'driver']);
        Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'CONFIRM-LOGOUT',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'latitude' => '25.77',
            'longitude' => '88.89',
        ]);
        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('data-confirm="Are you sure you want to log out?"', false);
    }

    public function test_shared_guest_navigation_and_flash_components_render_on_login_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="app-nav-toggle"', false)
            ->assertSee('id="app-navigation"', false)
            ->assertSee('href="'.route('register.patient').'"', false)
            ->assertSee('class="app-footer"', false);
    }

    public function test_login_and_registration_pages_are_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Patient', false)
            ->assertSee('Ambulance driver', false)
            ->assertSee('Admin', false);
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('register.patient'), false)
            ->assertSee(route('register.driver'), false)
            ->assertSee('Patient account', false)
            ->assertSee('Ambulance driver', false);
        $this->get(route('register.patient'))->assertOk();
        $this->get(route('login', ['type' => 'driver']))->assertSee('Log in as ambulance driver');
    }

    public function test_password_fields_have_independent_visibility_controls(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('class="password-toggle"', false)
            ->assertSee('aria-label="Show password"', false);

        $this->get(route('login', ['type' => 'patient']))
            ->assertOk()
            ->assertSee('class="password-toggle"', false);

        $this->get(route('register.patient'))
            ->assertOk()
            ->assertSee('class="password-toggle"', false)
            ->assertSee('id="password_confirmation"', false);

        $this->get(route('driver-application.create'))
            ->assertOk()
            ->assertSee('class="password-toggle"', false)
            ->assertSee('id="password_confirmation"', false);
    }

    public function test_admin_login_accepts_admin_credentials_and_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => 'admin-password-123',
        ]);

        $this->post(route('admin.login'), [
            'email' => $admin->email,
            'password' => 'admin-password-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_rejects_non_admin_accounts(): void
    {
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'password' => 'citizen-password-123',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login'), [
                'email' => $citizen->email,
                'password' => 'citizen-password-123',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_creates_a_hashed_patient_account_and_logs_in(): void
    {
        $response = $this->post(route('register.patient'), [
            'name' => 'New Citizen',
            'email' => 'citizen@example.com',
            'phone' => '01712345678',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'citizen@example.com')->firstOrFail();

        $this->assertSame('patient', $user->role);
        $this->assertTrue(Hash::check('safe-password-123', $user->password));
        $this->assertNotSame('safe-password-123', $user->password);
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('citizen.dashboard'));
    }

    public function test_patient_and_driver_login_choices_only_allow_the_matching_role(): void
    {
        $patient = User::factory()->create([
            'role' => 'patient',
            'password' => 'patient-password-123',
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'password' => 'driver-password-123',
        ]);

        $this->post(route('login'), [
            'account_type' => 'driver',
            'email' => $patient->email,
            'password' => 'patient-password-123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'account_type' => 'patient',
            'email' => $driver->email,
            'password' => 'driver-password-123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'account_type' => 'driver',
            'email' => $driver->email,
            'password' => 'driver-password-123',
        ])->assertRedirect(route('driver.dashboard'));
        $this->assertAuthenticatedAs($driver);
    }

    public function test_invalid_login_returns_a_validation_error(): void
    {
        User::factory()->create([
            'email' => 'citizen@example.com',
            'password' => 'correct-password',
        ]);

        $this->from(route('login'))
            ->post(route('login'), [
                'account_type' => 'patient',
                'email' => 'citizen@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_dashboard_requires_authentication_and_redirects_by_role(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)
            ->get(route('dashboard'))
            ->assertRedirect(route('citizen.dashboard'));
    }

    public function test_citizen_cannot_access_admin_workspace(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_and_dispatcher_can_access_dispatch_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('dispatch.dashboard'))->assertOk();
        $this->actingAs($dispatcher)->get(route('dispatch.dashboard'))->assertOk();

        $this->actingAs($dispatcher)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_logout_ends_the_session_and_protected_pages_require_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('citizen.dashboard'))->assertRedirect(route('login'));
    }
}
