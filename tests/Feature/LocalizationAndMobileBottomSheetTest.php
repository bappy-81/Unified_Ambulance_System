<?php

namespace Tests\Feature;

use App\Models\Ambulance;
use App\Models\AmbulanceBooking;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationAndMobileBottomSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_route_sets_locale_in_session_and_cookie(): void
    {
        $response = $this->get(route('language.switch', ['locale' => 'bn']));

        $response->assertRedirect('/');
        $response->assertSessionHas('locale', 'bn');
        $response->assertCookie('locale', 'bn');

        $responseEn = $this->get(route('language.switch', ['locale' => 'en']));
        $responseEn->assertRedirect('/');
        $responseEn->assertSessionHas('locale', 'en');
        $responseEn->assertCookie('locale', 'en');
    }

    public function test_language_switch_route_rejects_unsupported_locale(): void
    {
        $response = $this->get('/language/invalid_lang');
        $response->assertStatus(400);
    }

    public function test_home_page_renders_in_bangla_when_locale_is_bn(): void
    {
        $response = $this->withSession(['locale' => 'bn'])->get('/');

        $response->assertOk();
        $response->assertSee('প্রতিটি সেকেন্ড');
        $response->assertSee('মূল্যবান!');
        $response->assertSee('১-ট্যাপ জরুরি এসওএস');
        $response->assertSee('লাইভ এম্বুলেন্স ম্যাপ');
        $response->assertSee('হোম');
        $response->assertSee('সেবাসমূহ');
        $response->assertSee('কীভাবে কাজ করে');
    }

    public function test_navigation_header_contains_clean_language_switcher(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('app-lang-switcher', false);
        $response->assertSee(route('language.switch', 'en'));
        $response->assertSee(route('language.switch', 'bn'));
        $response->assertSee('বাংলা');
        $response->assertSee('EN');

        $user = User::factory()->create(['role' => 'patient']);
        $authResponse = $this->actingAs($user)->get(route('live-map'));
        $authResponse->assertOk();
        $authResponse->assertSee('app-lang-switcher', false);
        $authResponse->assertSee(route('language.switch', 'en'));
        $authResponse->assertSee(route('language.switch', 'bn'));
    }

    public function test_live_map_page_renders_mobile_bottom_sheet_components(): void
    {
        $response = $this->get(route('live-map'));
        $response->assertOk();

        // Bottom sheet elements
        $response->assertSee('id="liveMapSidebar"', false);
        $response->assertSee('livemap-handle-bar', false);
        $response->assertSee('id="liveMapToggleHint"', false);
        $response->assertSee('id="location-banner"', false);
        $response->assertSee('id="drivers-list"', false);
        $response->assertSee('id="live-available-map"', false);
    }

    public function test_booking_page_renders_mobile_sliding_bottom_sheet_with_pin_eta_driver_and_call(): void
    {
        $driverUser = User::factory()->create([
            'role' => 'driver',
            'name' => 'Mohammad Rafiq',
            'phone' => '01712345678',
        ]);

        $hospital = Hospital::create([
            'name' => 'Dhaka Medical College Hospital',
            'district' => 'Dhaka',
            'upazila' => 'Ramna',
            'address' => 'Secretariat Road, Dhaka',
            'latitude' => 23.7260,
            'longitude' => 90.3976,
            'is_active' => true,
        ]);

        $ambulance = Ambulance::create([
            'driver_user_id' => $driverUser->id,
            'hospital_id' => $hospital->id,
            'vehicle_number' => 'DHAKA-METRO-CHA-7788',
            'type' => 'ICU Ambulance',
            'status' => 'busy',
            'is_active' => true,
            'latitude' => 23.7500,
            'longitude' => 90.3900,
            'live_location_updated_at' => now(),
        ]);

        $patient = User::factory()->create([
            'role' => 'patient',
            'name' => 'Karim Ahmed',
            'phone' => '01811223344',
        ]);

        $booking = AmbulanceBooking::create([
            'patient_user_id' => $patient->id,
            'ambulance_id' => $ambulance->id,
            'status' => 'accepted',
            'contact_phone' => '01811223344',
            'pickup_address' => 'Dhanmondi 32, Dhaka',
            'pickup_district' => 'Dhaka',
            'pickup_upazila' => 'Dhanmondi',
            'pickup_latitude' => 23.7510,
            'pickup_longitude' => 90.3780,
            'dropoff_address' => 'Dhaka Medical College Hospital',
            'dropoff_district' => 'Dhaka',
            'dropoff_upazila' => 'Ramna',
            'dropoff_latitude' => 23.7260,
            'dropoff_longitude' => 90.3976,
            'emergency_type' => 'Critical / Cardiac Arrest',
        ]);

        $response = $this->actingAs($patient)->get(route('bookings.show', $booking));
        $response->assertOk();

        // Check mobile bottom sheet drawer
        $response->assertSee('id="mobileBookingDrawer"', false);
        $response->assertSee('id="mobileBookingDrawerHandle"', false);
        $response->assertSee('bottom-sheet-handle-bar', false);

        // Driver Profile
        $response->assertSee('Mohammad Rafiq');
        $response->assertSee('drawer-driver-card', false);

        // Vehicle Details
        $response->assertSee('DHAKA-METRO-CHA-7788');
        $response->assertSee('ICU Ambulance');

        // Live ETA container
        $response->assertSee('id="mobileDrawerEta"', false);
        $response->assertSee('id="mobilePillEta"', false);

        // Emergency PIN
        $expectedPin = sprintf('%04d', ($booking->id * 3571 + 1024) % 9000 + 1000);
        $response->assertSee($expectedPin);
        $response->assertSee('drawer-pin-card', false);

        // Call Button
        $response->assertSee('href="tel:01712345678"', false);
        $response->assertSee('drawer-call-btn', false);

        // Leaflet map container
        $response->assertSee('id="booking-map"', false);
    }
}
