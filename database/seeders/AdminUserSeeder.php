<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the shop owner account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@barbersync.test'],
            [
                'name' => 'Shop Owner',
                'phone' => '09170000001',
                'password' => Hash::make('ChangeMe123!'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
