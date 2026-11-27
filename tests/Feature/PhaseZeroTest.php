<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseZeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_style_guide_is_available(): void
    {
        $response = $this->get('/styleguide');

        $response
            ->assertOk()
            ->assertSee('STYLE GUIDE')
            ->assertSee('THE FOUNDATION');
    }

    public function test_public_services_page_is_available(): void
    {
        Service::factory()->create([
            'name' => 'Regular Haircut',
            'price' => 150,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        $response = $this->get('/services');

        $response
            ->assertOk()
            ->assertSee('SERVICES')
            ->assertSee('Regular Haircut')
            ->assertSee('₱150');
    }

    public function test_root_shows_the_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('FRESH CUTS');
    }
}
