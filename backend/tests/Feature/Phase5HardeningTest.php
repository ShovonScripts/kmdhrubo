<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_api_responses_include_security_headers(): void
    {
        $this->get('/api/v1/health')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_system_health_and_activity_logs_respect_rbac(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $this->actingAs($editor)->get('/admin/system-health')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/activity-logs')->assertStatus(403);

        $superAdmin = User::factory()->create([
            'is_active' => true,
            'two_factor_secret' => 'TESTSECRET123456',
            'two_factor_confirmed_at' => now(),
        ]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin)
            ->withSession(['two_factor_verified' => true])
            ->get('/admin/system-health')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->withSession(['two_factor_verified' => true])
            ->get('/admin/activity-logs')
            ->assertOk();
    }
}
