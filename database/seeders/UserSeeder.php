<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'accounting', 'super_admin'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $accounts = [
            ['username' => 'super_admin', 'role' => 'super_admin'],
            ['username' => 'admin', 'role' => 'admin'],
            ['username' => 'accounting', 'role' => 'accounting'],
        ];

        $admin = null;

        foreach ($accounts as $account) {
            $user = User::query()->firstOrCreate(
                ['username' => $account['username']],
                [
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                ],
            );

            $user->forceFill([
                'role' => $account['role'],
                'created_by' => $admin?->id_user ?? $user->id_user,
                'updated_by' => $admin?->id_user ?? $user->id_user,
                'posted_by' => $admin?->id_user ?? $user->id_user,
            ])->save();

            // Each seeded account must have exactly its corresponding RBAC role.
            $user->syncRoles([$account['role']]);

            if ($account['role'] === 'admin') {
                $admin = $user;
            }
        }
    }
}
