<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_theme_toggle_button_and_early_head_script(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('theme-toggle-btn', false);
        $response->assertSee('localStorage.getItem(\'ueas-theme\')', false);
        $response->assertSee('data-theme', false);
        $response->assertSee('🌙');
        $response->assertSee('☀️');
    }

    public function test_authenticated_app_layout_renders_theme_toggle_button_and_head_script(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $response = $this->actingAs($patient)->get(route('citizen.dashboard'));

        $response->assertOk();
        $response->assertSee('theme-toggle-btn', false);
        $response->assertSee('localStorage.getItem(\'ueas-theme\')', false);
        $response->assertSee('🌙');
        $response->assertSee('☀️');
    }

    public function test_guest_pages_render_theme_toggle_in_navigation(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('theme-toggle-btn', false);
        $response->assertSee('app-lang-switcher', false);
    }

    public function test_public_track_trip_page_renders_theme_toggle(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $patient = User::factory()->create(['role' => 'patient']);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driver->id,
            'vehicle_number' => 'THEME-TEST-001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'busy',
            'is_active' => true,
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'pickup_address' => 'Gulshan 2, Dhaka',
            'contact_phone' => '01711223344',
            'status' => 'accepted',
        ]);

        $response = $this->get(route('public.track', $booking->share_token));

        $response->assertOk();
        $response->assertSee('theme-toggle-btn', false);
        $response->assertSee('localStorage.getItem(\'ueas-theme\')', false);
    }

    public function test_theme_css_rules_are_present_in_stylesheet(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('.theme-toggle-btn', $css);
        $this->assertStringContainsString('[data-theme="dark"]', $css);
        $this->assertStringContainsString('color-scheme: dark', $css);
    }

    public function test_theme_javascript_handler_is_present_in_app_js(): void
    {
        $js = file_get_contents(public_path('js/app.js'));

        $this->assertStringContainsString('ueas-theme', $js);
        $this->assertStringContainsString('applyTheme', $js);
        $this->assertStringContainsString('theme-toggle-btn', $js);
    }
}
