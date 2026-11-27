<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\BarberBreak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarberBreak>
 */
class BarberBreakFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'barber_id' => Barber::factory(),
            'day_of_week' => fake()->numberBetween(1, 6),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ];
    }
}
