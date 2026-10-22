<?php

namespace Database\Seeders;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDriverSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo drivers may only be seeded in local or testing environments.');
        }

        $locations = [
            [25.7750, 88.8910],
            [25.7820, 88.8850],
            [25.7680, 88.8990],
            [25.7900, 88.9020],
            [25.7610, 88.8780],
            [25.7990, 88.8740],
            [25.7510, 88.9100],
            [25.8060, 88.9130],
            [25.7440, 88.8650],
            [25.8130, 88.8580],
        ];

        foreach ($locations as $index => [$latitude, $longitude]) {
            $number = $index + 1;
            $suffix = str_pad((string) $number, 2, '0', STR_PAD_LEFT);

            $driver = User::updateOrCreate(
                ['email' => "test-driver-{$suffix}@example.test"],
                [
                    'name' => "TEST Driver {$suffix}",
                    'phone' => 'TEST-DRIVER-'.$suffix,
                    'address' => 'Demo account near BAUST, Saidpur',
                    'password' => Str::random(48),
                ]
            );
            $driver->role = 'driver';
            $driver->save();

            Ambulance::updateOrCreate(
                ['vehicle_number' => "TEST-AMB-{$suffix}"],
                [
                    'driver_user_id' => $driver->id,
                    'type' => $number % 2 === 0
                        ? AmbulanceType::AdvancedLifeSupport->value
                        : AmbulanceType::BasicLifeSupport->value,
                    'primary_district_id' => '56',
                    'primary_upazila_id' => '422',
                    'status' => 'available',
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'is_active' => true,
                ]
            );
        }
    }
}
