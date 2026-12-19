<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class Phase0RoutingTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_api_v1_health_endpoint_returns_envelope(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'data' => [
                    'status' => 'ok',
                    'service' => 'kmdhrubo-api',
                    'version' => 'v1',
                ],
            ]);
    }

    public function test_admin_login_page_is_accessible(): void
    {
        $this->get('/admin/login')->assertOk();
    }
}
