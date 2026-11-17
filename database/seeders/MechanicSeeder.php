<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MechanicSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            'Mekanik Contoh 01',
            'Mekanik Contoh 02',
            'Mekanik Contoh 03',
            'Mekanik Contoh 04',
            'Mekanik Contoh 05',
        ] as $mechanicName) {
            DB::table('mechanics')->updateOrInsert(
                ['mechanic_name' => $mechanicName],
                [
                    'mechanic_nik' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }
}
