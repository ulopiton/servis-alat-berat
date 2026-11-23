<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Permissions that no longer exist: manual stock movement edits and hard deletes
     * of service requests / work orders are replaced by cancellation.
     */
    private const OBSOLETE = [
        'service-requests.submit',
        'service-requests.delete',
        'work-orders.delete',
        'stock-movements.update',
        'stock-movements.delete',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $cancel = collect(['service-requests.cancel', 'work-orders.cancel'])
            ->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        // Admin never approves or hard-deletes master data; Super Admin receives every new permission.
        $roles = Role::query()->where('guard_name', 'web')->whereIn('name', ['admin', 'super_admin'])->get()->keyBy('name');
        $roles->each->givePermissionTo($cancel);

        $roles->get('admin')?->revokePermissionTo(
            Permission::query()->whereIn('name', RolePermissionSeeder::ADMIN_EXCLUDED)->get(),
        );

        Permission::query()->whereIn('name', self::OBSOLETE)->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission changes are intentionally not reverted; re-run RolePermissionSeeder to reset.
    }
    
};
