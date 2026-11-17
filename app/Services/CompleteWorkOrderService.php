<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteWorkOrderService
{
    public function complete(string $workOrderNumber, array $attributes, int $adminId): void
    {
        DB::transaction(function () use ($workOrderNumber, $attributes, $adminId): void {
            $workOrder = DB::table('work_orders')
                ->where('wo_number', $workOrderNumber)
                ->lockForUpdate()
                ->first();
            abort_if($workOrder === null, 404);

            if ($workOrder->status === 'completed' && $workOrder->stock_deducted_at !== null) {
                return;
            }

            if ($workOrder->status !== 'in_progress' || $workOrder->stock_deducted_at !== null) {
                $this->fail('status', 'Work order ini tidak dapat diselesaikan dalam status saat ini.');
            }

            $serviceRequest = DB::table('service_requests')
                ->where('request_number', $workOrder->request_number)
                ->lockForUpdate()
                ->first();
            abort_if($serviceRequest === null, 404);

            if ($serviceRequest->servis_request_status !== 'diterima'
                || $serviceRequest->servis_status !== 'proses') {
                $this->fail('status', 'Pengajuan servis tidak lagi berstatus disetujui dan diproses.');
            }

            $requestItems = DB::table('service_request_items')
                ->where('request_number', $workOrder->request_number)
                ->orderBy('item_code')
                ->orderBy('id_sri')
                ->lockForUpdate()
                ->get(['id_sri', 'item_code', 'jumlah_request']);
            $itemGroups = $requestItems->groupBy('item_code')->sortKeys();
            $itemCodes = $itemGroups->keys()->all();
            $now = now();

            $items = collect();
            $previousMovements = collect();
            $availableUnits = collect();

            if ($itemCodes !== []) {
                $items = DB::table('items')
                    ->whereIn('code_item', $itemCodes)
                    ->orderBy('code_item')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('code_item');

                foreach ($itemCodes as $codeItem) {
                    if (! $items->has($codeItem)) {
                        $this->fail('status', "Suku cadang {$codeItem} pada pengajuan tidak ditemukan.");
                    }
                }

                $previousMovements = DB::table('stock_movements')
                    ->where('wo_number', $workOrderNumber)
                    ->whereIn('code_item', $itemCodes)
                    ->where('tipe', 'out')
                    ->orderBy('id_sm')
                    ->lockForUpdate()
                    ->get(['code_item', 'serial_number', 'qty'])
                    ->groupBy('code_item');

                $serializedCodes = $items
                    ->filter(static fn (object $item): bool => (bool) $item->is_serialized)
                    ->keys()
                    ->all();

                if ($serializedCodes !== []) {
                    $availableUnits = DB::table('item_units')
                        ->whereIn('code_item', $serializedCodes)
                        ->where('status', 'available')
                        ->orderBy('code_item')
                        ->orderBy('serial_number')
                        ->lockForUpdate()
                        ->get(['code_item', 'serial_number'])
                        ->groupBy('code_item');
                }
            }

            $deductions = [];
            $serialsToUse = [];
            $movementRows = [];

            foreach ($itemGroups as $codeItem => $lines) {
                $item = $items->get($codeItem);
                if ($item === null) {
                    $this->fail('status', "Suku cadang {$codeItem} pada pengajuan tidak ditemukan.");
                }

                $requested = (int) $lines->sum('jumlah_request');
                $itemMovements = $previousMovements->get($codeItem, collect());
                $alreadyIssued = (int) $itemMovements->sum('qty');

                if ($alreadyIssued > $requested) {
                    $this->fail(
                        'status',
                        "{$item->nama_item} sudah dikeluarkan {$alreadyIssued}, melebihi jumlah pengajuan {$requested}.",
                    );
                }

                if ((bool) $item->is_serialized
                    && $itemMovements->contains(fn ($movement) => $movement->serial_number === null || (int) $movement->qty !== 1)) {
                    $this->fail('status', "Riwayat serial {$item->nama_item} tidak lengkap; work order tidak dapat diselesaikan.");
                }

                $remaining = $requested - $alreadyIssued;
                $availableStock = max(0, (int) $item->stock - (int) $item->reserved_stock);
                if ($availableStock < $remaining) {
                    $this->fail(
                        'status',
                        "Stok {$item->nama_item} tidak cukup. Tersedia {$availableStock}, dibutuhkan {$remaining} lagi.",
                    );
                }

                if ($remaining > 0) {
                    $deductions[$codeItem] = $remaining;
                }

                if ($remaining > 0 && (bool) $item->is_serialized) {
                    $serialUnits = $availableUnits->get($codeItem, collect())->take($remaining);
                    if ($serialUnits->count() < $remaining) {
                        $this->fail(
                            'status',
                            "Unit serial {$item->nama_item} tidak cukup. Tersedia {$serialUnits->count()}, dibutuhkan {$remaining}.",
                        );
                    }

                    foreach ($serialUnits as $unit) {
                        $serialsToUse[] = $unit->serial_number;
                        $movementRows[] = [
                            'wo_number' => $workOrderNumber,
                            'code_item' => $codeItem,
                            'serial_number' => $unit->serial_number,
                            'tipe' => 'out',
                            'qty' => 1,
                            'created_at' => $now,
                        ];
                    }
                } elseif ($remaining > 0) {
                    $movementRows[] = [
                        'wo_number' => $workOrderNumber,
                        'code_item' => $codeItem,
                        'serial_number' => null,
                        'tipe' => 'out',
                        'qty' => $remaining,
                        'created_at' => $now,
                    ];
                }
            }

            if ($serialsToUse !== []) {
                $updatedUnits = DB::table('item_units')
                    ->whereIn('serial_number', $serialsToUse)
                    ->where('status', 'available')
                    ->update(['status' => 'used', 'updated_at' => $now]);

                if ($updatedUnits !== count($serialsToUse)) {
                    $this->fail('status', 'Satu atau lebih unit serial tidak lagi tersedia.');
                }
            }

            if ($deductions !== []) {
                $stockCase = 'CASE code_item';
                foreach ($deductions as $codeItem => $quantity) {
                    $stockCase .= ' WHEN '.DB::getPdo()->quote((string) $codeItem).' THEN '.(int) $quantity;
                }
                $stockCase .= ' ELSE 0 END';

                DB::table('items')
                    ->whereIn('code_item', array_keys($deductions))
                    ->update([
                        'stock' => DB::raw('stock - '.$stockCase),
                        'updated_at' => $now,
                    ]);
            }

            if ($movementRows !== []) {
                DB::table('stock_movements')->insert($movementRows);
            }

            if ($requestItems->isNotEmpty()) {
                DB::table('service_request_items')
                    ->whereIn('id_sri', $requestItems->pluck('id_sri'))
                    ->update(['jumlah_pakai' => DB::raw('jumlah_request')]);
            }

            DB::table('service_requests')->where('request_number', $workOrder->request_number)->update([
                'servis_status' => 'selesai',
            ]);
            DB::table('work_orders')->where('wo_number', $workOrderNumber)->update([
                'mechanic_name' => $attributes['mechanic_name'],
                'completed_by' => $adminId,
                'started_at' => $attributes['started_at'],
                'status' => 'completed',
                'completed_at' => $now,
                'stock_deducted_at' => $now,
            ]);
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
