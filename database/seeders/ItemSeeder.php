<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            ['code_item' => 'SP-001', 'nama_item' => 'Oli Mesin Diesel 15W-40', 'kategori_item' => 'Pelumas', 'satuan_item' => 'Liter', 'stock' => 120],
            ['code_item' => 'SP-002', 'nama_item' => 'Filter Oli Mesin', 'kategori_item' => 'Filter', 'satuan_item' => 'Pcs', 'stock' => 30],
            ['code_item' => 'SP-003', 'nama_item' => 'Filter Udara', 'kategori_item' => 'Filter', 'satuan_item' => 'Pcs', 'stock' => 24],
            ['code_item' => 'SP-004', 'nama_item' => 'Grease Serbaguna', 'kategori_item' => 'Pelumas', 'satuan_item' => 'Kg', 'stock' => 40],
            ['code_item' => 'SP-005', 'nama_item' => 'Kampas Rem', 'kategori_item' => 'Rem', 'satuan_item' => 'Set', 'stock' => 12],
        ] as $item) {
            DB::table('items')->updateOrInsert(
                ['code_item' => $item['code_item']],
                [
                    ...$item,
                    'is_serialized' => false,
                    'reserved_stock' => 0,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }
}
