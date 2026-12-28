<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Insert a user the way it is done by hand: without any row in model_has_roles.
     */
    protected function insertUser(string $role, string $username = 'pengguna', string $password = 'password'): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'password' => Hash::make($password),
            'role' => $role,
        ], 'id_user');

        return User::query()->findOrFail($id);
    }

    /**
     * A user with the default permissions of the role, plus any extra permissions granted to that role.
     *
     * @param  list<string>  $extraPermissions
     */
    protected function userWithRole(string $role, array $extraPermissions = []): User
    {
        $this->seed(RolePermissionSeeder::class);
        Role::findByName($role, 'web')->givePermissionTo($extraPermissions);

        $user = $this->insertUser($role, $role);
        $user->assignRole($role);

        return $user;
    }
}
