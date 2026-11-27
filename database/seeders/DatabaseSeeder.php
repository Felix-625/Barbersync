<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SettingSeeder::class,
            BarberSeeder::class,
            ServiceSeeder::class,
            ProductSeeder::class,
            CustomerSeeder::class,
            AppointmentSeeder::class,
            HistorySeeder::class,
        ]);
    }
}
