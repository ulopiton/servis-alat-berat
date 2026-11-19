<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DriverSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nama_driver' => 'Budi Santoso', 'nik_driver' => '3273010101900001', 'is_active' => true],
            ['nama_driver' => 'Andi Wijaya', 'nik_driver' => '3273010202850002', 'is_active' => true],
            ['nama_driver' => 'Siti Rahmawati', 'nik_driver' => '3273010303900003', 'is_active' => true],
        ] as $driver) {
            DB::table('drivers')->updateOrInsert(
                ['nik_driver' => $driver['nik_driver']],
                ['nama_driver' => $driver['nama_driver'], 'is_active' => $driver['is_active']],
            );
        }
    }
}
