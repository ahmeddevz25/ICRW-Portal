<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\AdminRbacSeeder;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\WorkshopContentSeeder;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed(AdminRbacSeeder::class);
        $this->seed(CmsContentSeeder::class);
        $this->seed(WorkshopContentSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
