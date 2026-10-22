<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo accounts may only be seeded in local or testing environments.');
        }

        $password = config('app.demo_accounts_password');
        if (! is_string($password) || mb_strlen($password) < 16) {
            throw new RuntimeException(
                'Set a demo-only DEMO_ACCOUNTS_PASSWORD of at least 16 characters before seeding demo accounts.'
            );
        }

        foreach ([
            ['Demo Administrator', 'demo-admin@example.test', 'admin'],
            ['Demo Dispatcher', 'demo-dispatcher@example.test', 'dispatcher'],
            ['Demo Operator', 'demo-operator@example.test', 'operator'],
            ['Demo Hospital Staff', 'demo-hospital@example.test', 'hospital_staff'],
            ['Demo Citizen A', 'demo-citizen-a@example.test', 'patient'],
            ['Demo Citizen B', 'demo-citizen-b@example.test', 'patient'],
        ] as [$name, $email, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'phone' => 'DEMO-'.strtoupper(str_replace(['demo-', '@example.test'], '', $email)),
                    'address' => 'Synthetic local testing account',
                    'password' => Hash::make($password),
                ],
            );
            $user->forceFill(['role' => $role])->save();
        }
    }
}
