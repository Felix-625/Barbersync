<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the shop settings used by booking, payment and reports.
     */
    public function run(): void
    {
        $settings = [
            'shop_name' => 'BarberSync',
            'open_time' => '09:00',
            'close_time' => '19:00',
            'slot_minutes' => '30',
            'cancel_cutoff_hours' => '2',
            'auto_confirm' => '0',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
