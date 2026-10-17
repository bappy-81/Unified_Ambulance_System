<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_pages_are_available_to_guests(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('register'))->assertOk();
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

    public function test_registration_creates_a_hashed_citizen_account_and_logs_in(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'New Citizen',
            'email' => 'citizen@example.com',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'citizen@example.com')->firstOrFail();

        $this->assertSame('citizen', $user->role);
        $this->assertTrue(Hash::check('safe-password-123', $user->password));
        $this->assertNotSame('safe-password-123', $user->password);
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_invalid_login_returns_a_validation_error(): void
    {
        User::factory()->create([
            'email' => 'citizen@example.com',
            'password' => 'correct-password',
        ]);

        $this->from(route('login'))
            ->post(route('login'), [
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
