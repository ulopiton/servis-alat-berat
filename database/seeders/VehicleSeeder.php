<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            ['plat_kendaraan' => 'B 1234 CD', 'nomor_body' => 'NB-001', 'merek_kendaraan' => 'Komatsu', 'owner_kendaraan' => 'Operasional'],
            ['plat_kendaraan' => 'B 2345 EF', 'nomor_body' => 'NB-002', 'merek_kendaraan' => 'Caterpillar', 'owner_kendaraan' => 'Tambang'],
            ['plat_kendaraan' => 'B 3456 GH', 'nomor_body' => 'NB-003', 'merek_kendaraan' => 'Hitachi', 'owner_kendaraan' => 'Proyek A'],
            ['plat_kendaraan' => 'B 4567 IJ', 'nomor_body' => 'NB-004', 'merek_kendaraan' => 'Volvo', 'owner_kendaraan' => 'Proyek B'],
            ['plat_kendaraan' => 'B 5678 KL', 'nomor_body' => 'NB-005', 'merek_kendaraan' => 'Komatsu', 'owner_kendaraan' => 'Logistik'],
        ] as $vehicle) {
            DB::table('vehicles')->updateOrInsert(
                ['plat_kendaraan' => $vehicle['plat_kendaraan']],
                [...$vehicle, 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
