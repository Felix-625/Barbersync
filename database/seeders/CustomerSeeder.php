<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Seed the eight demo customer accounts.
     */
    public function run(): void
    {
        $customers = [
            ['name' => 'Juan Santos', 'email' => 'juan.santos@barbersync.test', 'phone' => '09170000101'],
            ['name' => 'R. Cruz', 'email' => 'r.cruz@barbersync.test', 'phone' => '09170000102'],
            ['name' => 'A. Reyes', 'email' => 'a.reyes@barbersync.test', 'phone' => '09170000103'],
            ['name' => 'M. Garcia', 'email' => 'm.garcia@barbersync.test', 'phone' => '09170000104'],
            ['name' => 'D. Tan', 'email' => 'd.tan@barbersync.test', 'phone' => '09170000105'],
            ['name' => 'P. Lim', 'email' => 'p.lim@barbersync.test', 'phone' => '09170000106'],
            ['name' => 'K. Ramos', 'email' => 'k.ramos@barbersync.test', 'phone' => '09170000107'],
            ['name' => 'R. Dela Cruz', 'email' => 'r.delacruz@barbersync.test', 'phone' => '09170000108'],
        ];

        foreach ($customers as $customer) {
            User::updateOrCreate(
                ['email' => $customer['email']],
                [
                    'name' => $customer['name'],
                    'phone' => $customer['phone'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Customer,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
