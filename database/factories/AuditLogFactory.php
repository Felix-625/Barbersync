<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->staff(),
            'action' => 'appointment.status_changed',
            'details' => [
                'from' => 'pending',
                'to' => 'confirmed',
            ],
            'created_at' => now(),
        ];
    }
}
