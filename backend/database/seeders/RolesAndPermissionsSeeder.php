<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const RESOURCES = [
        'post',
        'page',
        'category',
        'tag',
        'talk_show',
        'publication',
        'research',
        'album',
        'photo',
        'achievement',
        'profile',
        'education',
        'experience',
        'homepage_section',
        'menu',
        'redirect',
        'contact',
        'subscriber',
        'media',
    ];

    public const ACTIONS = [
        'view_any',
        'view',
        'create',
        'update',
        'delete',
        'restore',
        'force_delete',
        'publish',
        'export',
    ];

    public const SPECIAL_PERMISSIONS = [
        'analytics.view',
        'analytics.export',
        'system.health',
        'backup.manage',
        'settings.manage',
        'roles.manage',
        'users.manage',
        'telegram.manage',
        'activity_log.view',
        'media.manage',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = [];

        foreach (self::RESOURCES as $resource) {
            foreach (self::ACTIONS as $action) {
                $name = "{$resource}.{$action}";
                Permission::findOrCreate($name, 'web');
                $allPermissions[] = $name;
            }
        }

        foreach (self::SPECIAL_PERMISSIONS as $special) {
            Permission::findOrCreate($special, 'web');
            $allPermissions[] = $special;
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $superAdmin->syncPermissions($allPermissions);

        $admin = Role::findOrCreate('Admin', 'web');
        $adminExcluded = ['roles.manage', 'backup.manage'];
        $admin->syncPermissions(array_values(array_diff($allPermissions, $adminExcluded)));

        $editor = Role::findOrCreate('Editor', 'web');
        $editorPermissions = [];
        foreach (['post', 'talk_show', 'publication', 'research', 'album', 'photo', 'achievement', 'category', 'tag', 'media'] as $res) {
            foreach (['view_any', 'view', 'create', 'update', 'delete', 'restore', 'publish'] as $act) {
                $editorPermissions[] = "{$res}.{$act}";
            }
        }
        foreach (['page', 'profile', 'education', 'experience', 'contact'] as $res) {
            foreach (['view_any', 'view', 'update'] as $act) {
                $editorPermissions[] = "{$res}.{$act}";
            }
        }
        $editorPermissions[] = 'media.manage';
        $editorPermissions[] = 'analytics.view';
        $editor->syncPermissions($editorPermissions);

        $author = Role::findOrCreate('Author', 'web');
        $authorPermissions = [];
        foreach (['post', 'talk_show', 'publication', 'research', 'album', 'photo', 'achievement'] as $res) {
            foreach (['view_any', 'view', 'create', 'update'] as $act) {
                $authorPermissions[] = "{$res}.{$act}";
            }
        }
        $authorPermissions = array_merge($authorPermissions, [
            'tag.view_any',
            'tag.view',
            'tag.create',
            'category.view_any',
            'category.view',
            'media.view_any',
            'media.view',
            'media.create',
            'media.delete',
        ]);
        $author->syncPermissions($authorPermissions);

        $analyst = Role::findOrCreate('Analyst', 'web');
        $analystPermissions = ['analytics.view', 'analytics.export'];
        foreach (['post', 'talk_show', 'publication', 'research', 'album', 'photo', 'achievement', 'page'] as $res) {
            $analystPermissions[] = "{$res}.view_any";
            $analystPermissions[] = "{$res}.view";
        }
        $analyst->syncPermissions($analystPermissions);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
