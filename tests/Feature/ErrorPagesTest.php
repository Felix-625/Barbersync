<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_404_page_renders_with_brand_styling(): void
    {
        $response = $this->get('/non-existent-route-for-testing-404');

        $response->assertNotFound()
            ->assertSee('404 Error')
            ->assertSee('PAGE NOT FOUND')
            ->assertSee('Return Home')
            ->assertSee('BARBERSYNC');
    }
}
