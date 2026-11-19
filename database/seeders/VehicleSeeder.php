<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $drivers = DB::table('drivers')->pluck('id_driver', 'nik_driver');

        foreach ([
            ['plat_kendaraan' => 'B 9123 SBG', 'nomor_body' => 'SBG-001', 'merek_kendaraan' => 'Mitsubishi Fuso', 'nik_driver' => '3273010101900001'],
            ['plat_kendaraan' => 'B 8456 SBG', 'nomor_body' => 'SBG-002', 'merek_kendaraan' => 'Hino Dutro', 'nik_driver' => '3273010202850002'],
            ['plat_kendaraan' => 'B 7234 SBG', 'nomor_body' => 'SBG-003', 'merek_kendaraan' => 'Toyota Dyna', 'nik_driver' => '3273010303900003'],
        ] as $vehicle) {
            $driverId = $drivers[$vehicle['nik_driver']] ?? null;
            if (! $driverId) {
                throw new RuntimeException("Driver {$vehicle['nik_driver']} tidak ditemukan. Jalankan DriverSeeder terlebih dahulu.");
            }

            DB::table('vehicles')->updateOrInsert(
                ['plat_kendaraan' => $vehicle['plat_kendaraan']],
                [
                    'nomor_body' => $vehicle['nomor_body'],
                    'merek_kendaraan' => $vehicle['merek_kendaraan'],
                    'id_driver' => $driverId,
                ],
            );
        }
    }
}
