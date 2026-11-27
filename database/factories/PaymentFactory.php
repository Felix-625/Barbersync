<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomElement([80, 100, 150, 230, 500]);

        return [
            'appointment_id' => Appointment::factory()->state([
                'status' => AppointmentStatus::InProgress,
            ]),
            'receipt_no' => 'BS-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'amount' => $amount,
            'discount' => 0,
            'method' => PaymentMethod::Cash,
            'reference_no' => null,
            'commission_amount' => round($amount * 0.4, 2),
            'recorded_by' => User::factory()->staff(),
            'paid_at' => now(),
        ];
    }

    public function gcash(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => PaymentMethod::Gcash,
            'reference_no' => fake()->bothify('GC-########'),
        ]);
    }
}
