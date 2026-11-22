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
        // the first Super Admin is created through the /setup page instead.
        if (app()->environment('local', 'testing')) {
            $this->call([
                UserSeeder::class,
                DriverSeeder::class,
                VehicleSeeder::class,
                ItemSeeder::class,
                MechanicSeeder::class,
            ]);
        }
    }
}
