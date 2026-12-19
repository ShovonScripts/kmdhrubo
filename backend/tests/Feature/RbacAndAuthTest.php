<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $this->assertFalse($admin->can('delete', $superAdmin));
        $this->assertFalse($superAdmin->can('delete', $superAdmin));

        $secondSuperAdmin = User::factory()->create(['is_active' => true]);
        $secondSuperAdmin->assignRole('Super Admin');

        $this->assertTrue($secondSuperAdmin->can('delete', $superAdmin));
    }

    public function test_analyst_can_view_analytics_but_cannot_manage_users_or_posts(): void
    {
        $analyst = User::factory()->create(['is_active' => true]);
        $analyst->assignRole('Analyst');

        $this->assertTrue($analyst->can('analytics.view'));
        $this->assertTrue($analyst->can('post.view_any'));
        $this->assertFalse($analyst->can('post.create'));
        $this->assertFalse($analyst->can('users.manage'));
        $this->assertFalse($analyst->can('settings.manage'));
    }

    public function test_admin_without_2fa_is_redirected_to_two_factor_setup(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect('/admin/two-factor-settings');
    }

    public function test_editor_without_2fa_can_access_admin_panel(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $this->actingAs($editor)
            ->get('/admin')
            ->assertOk();
    }
}
