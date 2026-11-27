<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\BarberSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarberSchedule>
 */
class BarberScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'barber_id' => Barber::factory(),
            'day_of_week' => fake()->numberBetween(1, 6),
            'start_time' => '09:00:00',
            'end_time' => '19:00:00',
        ];
    }
}
