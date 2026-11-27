<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\BarberBreak;
use App\Models\BarberSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BarberSeeder extends Seeder
{
    /**
     * Seed the three demo barbers, their Monday-Saturday schedules and Ryan's break.
     */
    public function run(): void
    {
        $barbers = [
            [
                'name' => 'Mark',
                'email' => 'mark@barbersync.test',
                'phone' => '09170000002',
                'specialty' => 'Fades & classic cuts',
            ],
            [
                'name' => 'Leo',
                'email' => 'leo@barbersync.test',
                'phone' => '09170000003',
                'specialty' => 'Beard & shave',
            ],
            [
                'name' => 'Ryan',
                'email' => 'ryan@barbersync.test',
                'phone' => '09170000004',
                'specialty' => 'Color & styling',
            ],
        ];

        foreach ($barbers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Barber,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $barber = Barber::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialty' => $data['specialty'],
                    'commission_rate' => 40,
                    'is_active' => true,
                ],
            );

            foreach (range(1, 6) as $dayOfWeek) {
                BarberSchedule::updateOrCreate(
                    [
                        'barber_id' => $barber->id,
                        'day_of_week' => $dayOfWeek,
                    ],
                    [
                        'start_time' => '09:00:00',
                        'end_time' => '19:00:00',
                    ],
                );
            }

            if ($user->name === 'Ryan') {
                foreach (range(1, 6) as $dayOfWeek) {
                    BarberBreak::updateOrCreate(
                        [
                            'barber_id' => $barber->id,
                            'day_of_week' => $dayOfWeek,
                            'start_time' => '10:00:00',
                        ],
                        [
                            'end_time' => '11:00:00',
                        ],
                    );
                }
            } else {
                $barber->breaks()->delete();
            }
        }
    }
}
