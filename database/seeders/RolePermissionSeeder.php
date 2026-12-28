<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const MATRIX = [
        'dashboard' => ['view'],
        'service-requests' => ['view', 'create', 'update', 'cancel'],
        'approvals' => ['view', 'approve'],
        'work-orders' => ['view', 'create', 'update', 'cancel'],
        'items' => ['view', 'create', 'update', 'delete', 'import'],
        'stock-movements' => ['view', 'create'],
        'vehicles' => ['view', 'create', 'update', 'delete', 'import'],
        'mechanics' => ['view', 'create', 'update', 'delete', 'import'],
        'drivers' => ['view', 'create', 'update', 'delete', 'import'],
        'reports' => ['view', 'export'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['manage'],
    ];

    /**
     * Admin never approves, manages roles, or hard-deletes master data (deactivate instead).
     * Master data import starts with Super Admin only, who may grant it through the permission matrix.
     */
    public const ADMIN_EXCLUDED = [
        'roles.manage',
        'approvals.view',
        'approvals.approve',
        'items.delete',
        'vehicles.delete',
        'mechanics.delete',
        'drivers.delete',
        'users.delete',
        'items.import',
        'vehicles.import',
        'mechanics.import',
        'drivers.import',
    ];

    /**
     * Permissions that no longer exist: manual stock movement edits and hard deletes
     * of service requests / work orders are replaced by cancellation.
     */
    public const OBSOLETE = [
        'service-requests.submit',
        'service-requests.delete',
        'work-orders.delete',
        'stock-movements.update',
        'stock-movements.delete',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::query()->whereIn('name', self::OBSOLETE)->get()->each->delete();
        $permissions = collect(self::MATRIX)->flatMap(fn (array $actions, string $resource) => collect($actions)
            ->map(fn (string $action) => Permission::findOrCreate("{$resource}.{$action}", 'web')));
        $admin = Role::findOrCreate('admin', 'web');
        $accounting = Role::findOrCreate('accounting', 'web');
        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $admin->syncPermissions($permissions->reject(fn (Permission $permission) => in_array($permission->name, self::ADMIN_EXCLUDED, true)));
        $accounting->syncPermissions($permissions->filter(fn (Permission $permission) => in_array($permission->name, [
            'dashboard.view', 'service-requests.view', 'approvals.view', 'approvals.approve', 'work-orders.view', 'items.view', 'stock-movements.view', 'drivers.view', 'reports.view', 'reports.export', 'users.view',
        ], true)));
        $superAdmin->syncPermissions($permissions);

        foreach (User::query()->get() as $user) {
            if (! $user->hasAnyRole(['admin', 'accounting', 'super_admin'])) {
                $user->syncRoles([
                    match ($user->role) {
                        'accounting' => 'accounting',
                        'admin' => 'admin',
                        default => 'super_admin',
                    },
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
