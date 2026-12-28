<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Demo accounts (password "password") and sample data must never reach production;
        // the first Super Admin is inserted manually into the users table instead. Run
        // RolePermissionSeeder once on installation: logging in only provisions the super_admin role.
        if (app()->environment('local', 'testing')) {
            $this->call([
                UserSeeder::class,
            ]);
        }
    }
}
