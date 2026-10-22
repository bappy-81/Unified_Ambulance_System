<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_database_seeder_does_not_create_a_predictable_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_demo_account_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            (new DemoAccountsSeeder)->run();
            $this->fail('Demo accounts must not be seeded in production.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('local or testing', $exception->getMessage());
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_demo_account_seeder_requires_a_local_secret_and_creates_fake_roles(): void
    {
        config(['app.demo_accounts_password' => null]);

        try {
            $this->seed(DemoAccountsSeeder::class);
            $this->fail('Seeding demo accounts without a configured password must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('DEMO_ACCOUNTS_PASSWORD', $exception->getMessage());
        }

        config(['app.demo_accounts_password' => 'local-demo-password-2026']);
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class);

        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-admin@example.test',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-dispatcher@example.test',
            'role' => 'dispatcher',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-operator@example.test',
            'role' => 'operator',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-hospital@example.test',
            'role' => 'hospital_staff',
        ]);
        $this->assertSame(2, User::where('role', 'patient')->count());
        $this->assertTrue(Hash::check(
            'local-demo-password-2026',
            User::where('email', 'demo-admin@example.test')->firstOrFail()->password,
        ));
    }
}
