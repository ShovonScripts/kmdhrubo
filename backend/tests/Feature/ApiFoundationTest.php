<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_endpoint_returns_public_settings_and_etag(): void
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SuperAdminSeeder::class,
            SettingsSeeder::class,
        ]);

        $response = $this->get('/api/v1/site');

        $response->assertOk()
            ->assertHeader('ETag')
            ->assertHeader('X-Request-Id')
            ->assertJsonPath('data.name', 'KM Dhrubo')
            ->assertJsonPath('data.features.newsletter', true)
            ->assertJsonPath('data.features.comments', false);

        $etag = $response->headers->get('ETag');
        $this->withHeaders(['If-None-Match' => (string) $etag])
            ->get('/api/v1/site')
            ->assertStatus(304);
    }

    public function test_profile_endpoint_returns_profile_data(): void
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SuperAdminSeeder::class,
        ]);

        $this->get('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.display_name', 'KM Dhrubo')
            ->assertJsonStructure([
                'data' => [
                    'display_name',
                    'headline',
                    'designations',
                    'short_bio',
                    'bio',
                    'social_links',
                    'education',
                    'experience',
                    'timeline',
                ],
            ]);
    }

    public function test_unknown_api_route_returns_standard_error_envelope(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertStatus(404)
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'error' => ['code', 'message', 'status', 'request_id'],
            ])
            ->assertJsonPath('error.code', 'not_found')
            ->assertJsonPath('error.status', 404);
    }
}
