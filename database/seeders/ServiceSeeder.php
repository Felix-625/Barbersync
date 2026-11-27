<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Seed the five service-menu entries from the brief.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'Regular Haircut',
                'description' => 'Classic cut, clean finish, and a quick style check before you leave.',
                'price' => 150,
                'duration_minutes' => 30,
            ],
            [
                'name' => 'Beard Trim',
                'description' => 'Shape, line-up, and detail work to keep the beard looking deliberate.',
                'price' => 80,
                'duration_minutes' => 20,
            ],
            [
                'name' => 'Hair + Beard',
                'description' => 'The full reset: a fresh cut paired with a shaped beard.',
                'price' => 230,
                'duration_minutes' => 60,
            ],
            [
                'name' => 'Hair Color',
                'description' => 'Consultation, application, and finish for a clean new tone.',
                'price' => 500,
                'duration_minutes' => 90,
            ],
            [
                'name' => 'Shave',
                'description' => 'A close, traditional shave with a hot towel finish.',
                'price' => 100,
                'duration_minutes' => 20,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],
                $service + ['is_active' => true],
            );
        }
    }
}
