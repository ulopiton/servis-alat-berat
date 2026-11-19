<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MechanicSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['mechanic_name' => 'Rizky Pratama', 'mechanic_nik' => '3273010401880004'],
            ['mechanic_name' => 'Dedi Kurniawan', 'mechanic_nik' => '3273010502920005'],
            ['mechanic_name' => 'Agus Setiawan', 'mechanic_nik' => '3273010607850006'],
        ] as $mechanic) {
            DB::table('mechanics')->updateOrInsert(
                ['mechanic_nik' => $mechanic['mechanic_nik']],
                ['mechanic_name' => $mechanic['mechanic_name']],
            );
        }
    }
}
