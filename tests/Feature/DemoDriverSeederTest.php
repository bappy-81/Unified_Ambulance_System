<?php

namespace Tests\Feature;

use App\Models\Ambulance;
use App\Models\User;
use Database\Seeders\DemoDriverSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoDriverSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_driver_seeder_creates_ten_available_test_ambulances_and_is_idempotent(): void
    {
        $seeder = new DemoDriverSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('ambulances', 10);
        $this->assertSame(10, User::where('role', 'driver')->count());
        $this->assertSame(10, Ambulance::where('status', 'available')->count());
        $this->assertSame(10, Ambulance::where('is_active', true)->count());
        $this->assertSame(10, User::where('email', 'like', 'test-driver-%@example.test')->count());
    }

    public function test_demo_drivers_are_listed_for_patient_search_without_profile_photos(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $this->seed(DemoDriverSeeder::class);

        $this->actingAs($patient)
            ->get(route('marketplace.index', [
                'pickup_address' => 'BAUST, Saidpur',
                'latitude' => '25.7750',
                'longitude' => '88.8910',
            ]))
            ->assertOk()
            ->assertSee('TEST Driver 01')
            ->assertSee('TEST-AMB-01')
            ->assertSee('driver-photo-placeholder');
    }

    public function test_demo_driver_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            (new DemoDriverSeeder)->run();
            $this->fail('Demo drivers must not be seeded in production.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('local or testing', $exception->getMessage());
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }
}
