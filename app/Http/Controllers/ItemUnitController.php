<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ItemUnitController extends Controller
{
    public function receive(string $codeItem, string $serialNumber, int $year): void
    {
        if (DB::table('item_units')->where('serial_number', $serialNumber)->exists()) {
            throw ValidationException::withMessages([
                'serial_number' => 'Nomor serial sudah terdaftar.',
            ])->errorBag('movement');
        }

        DB::table('item_units')->insert([
            'serial_number' => $serialNumber,
            'code_item' => $codeItem,
            'tahun_produksi' => $year,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function transition(string $codeItem, string $serialNumber, string $from, string $to): void
    {
        $this->transitionMany($codeItem, [$serialNumber], $from, $to);
    }

    public function transitionMany(string $codeItem, array $serialNumbers, string $from, string $to): void
    {
        $serialNumbers = array_values(array_unique($serialNumbers));
        if ($serialNumbers === []) {
            return;
        }

        $units = DB::table('item_units')
            ->where('code_item', $codeItem)
            ->whereIn('serial_number', $serialNumbers)
            ->lockForUpdate()
            ->get(['serial_number', 'status']);

        if ($units->count() !== count($serialNumbers) || $units->contains(
            static fn (object $unit): bool => $unit->status !== $from,
        )) {
            throw ValidationException::withMessages([
                'serial_number' => 'Unit serial tidak tersedia untuk jenis pergerakan yang dipilih.',
            ])->errorBag('movement');
        }

        $updated = DB::table('item_units')
            ->where('code_item', $codeItem)
            ->whereIn('serial_number', $serialNumbers)
            ->where('status', $from)
            ->update([
                'status' => $to,
                'updated_at' => now(),
            ]);

        if ($updated !== count($serialNumbers)) {
            throw ValidationException::withMessages([
                'serial_number' => 'Unit serial tidak tersedia untuk jenis pergerakan yang dipilih.',
            ])->errorBag('movement');
        }
    }

    public function removeReceived(string $codeItem, string $serialNumber, int $movementId): void
    {
        $usedByRequest = Schema::hasTable('service_request_items')
            && DB::table('service_request_items')->where('serial_number', $serialNumber)->exists();
        $usedByOtherMovement = DB::table('stock_movements')
            ->where('serial_number', $serialNumber)
            ->where('id_sm', '!=', $movementId)
            ->exists();
        $unit = DB::table('item_units')
            ->where('serial_number', $serialNumber)
            ->where('code_item', $codeItem)
            ->where('status', 'available')
            ->first();

        if ($usedByRequest || $usedByOtherMovement || $unit === null) {
            throw ValidationException::withMessages([
                'movement' => 'Pergerakan tidak dapat diubah karena unit serial sudah terpakai.',
            ])->errorBag('movement');
        }

        DB::table('item_units')->where('serial_number', $serialNumber)->delete();
    }
}
