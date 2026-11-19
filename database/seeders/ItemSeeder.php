<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code_item' => 'OLI-001', 'nama_item' => 'Oli Mesin 15W-40', 'kategori_item' => 'Pelumas', 'satuan_item' => 'Liter', 'is_serialized' => false],
            ['code_item' => 'FLT-001', 'nama_item' => 'Filter Oli', 'kategori_item' => 'Filter', 'satuan_item' => 'Pcs', 'is_serialized' => false],
            ['code_item' => 'BAT-001', 'nama_item' => 'Aki 12V 100Ah', 'kategori_item' => 'Kelistrikan', 'satuan_item' => 'Pcs', 'is_serialized' => true],
            ['code_item' => 'ALT-001', 'nama_item' => 'Alternator 24V', 'kategori_item' => 'Kelistrikan', 'satuan_item' => 'Pcs', 'is_serialized' => true],
        ] as $item) {
            DB::table('items')->updateOrInsert(
                ['code_item' => $item['code_item']],
                [
                    'nama_item' => $item['nama_item'],
                    'kategori_item' => $item['kategori_item'],
                    'satuan_item' => $item['satuan_item'],
                    'is_serialized' => $item['is_serialized'],
                ],
            );
        }

        foreach ([
            ['serial_number' => 'BAT-2025-0001', 'code_item' => 'BAT-001', 'tahun_produksi' => 2025, 'status' => 'available'],
            ['serial_number' => 'BAT-2025-0002', 'code_item' => 'BAT-001', 'tahun_produksi' => 2025, 'status' => 'available'],
            ['serial_number' => 'ALT-2024-0001', 'code_item' => 'ALT-001', 'tahun_produksi' => 2024, 'status' => 'available'],
        ] as $unit) {
            DB::table('item_units')->updateOrInsert(
                ['serial_number' => $unit['serial_number']],
                [
                    'code_item' => $unit['code_item'],
                    'tahun_produksi' => $unit['tahun_produksi'],
                    'status' => $unit['status'],
                ],
            );
        }
    }
}
