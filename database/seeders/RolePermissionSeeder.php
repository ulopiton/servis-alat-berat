<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    private const MATRIX = [
        'service-requests' => ['view', 'create', 'update', 'submit', 'delete', 'approve'],
        'work-orders' => ['view', 'create', 'update', 'delete'],
        'items' => ['view', 'create', 'update', 'delete'],
        'stock-movements' => ['view', 'create', 'update', 'delete'],
        'vehicles' => ['view', 'create', 'update', 'delete'],
        'mechanics' => ['view', 'create', 'update', 'delete'],
        'drivers' => ['view', 'create', 'update', 'delete'],
        'reports' => ['view', 'export'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['manage'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect(self::MATRIX)->flatMap(fn (array $actions, string $resource) => collect($actions)
            ->map(fn (string $action) => Permission::findOrCreate("{$resource}.{$action}", 'web')));
        $admin = Role::findOrCreate('admin', 'web');
        $accounting = Role::findOrCreate('accounting', 'web');
        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $admin->syncPermissions($permissions->reject(fn (Permission $permission) => $permission->name === 'roles.manage'));
        $accounting->syncPermissions($permissions->filter(fn (Permission $permission) => in_array($permission->name, [
            'service-requests.view', 'service-requests.approve', 'work-orders.view', 'items.view', 'stock-movements.view', 'drivers.view', 'reports.view', 'reports.export', 'users.view',
        ], true)));
        $superAdmin->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
