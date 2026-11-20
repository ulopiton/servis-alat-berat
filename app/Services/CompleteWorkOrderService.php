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

            // Completion is idempotent. It records usage for reporting only;
            // it never changes stock balances or item-unit availability.
            if ($workOrder->wo_status === 'finished') {
                return;
            }
            if ($workOrder->wo_status !== 'proccessed') {
                $this->fail('status', 'Work order ini tidak dapat diselesaikan dalam status saat ini.');
            }
            if ($workOrder->wo_status_approval !== 'approved') {
                $this->fail('status', 'Work order hanya dapat diselesaikan setelah disetujui.');
            }

            $serviceRequest = DB::table('service_requests')
                ->where('request_number', $workOrder->request_number)
                ->lockForUpdate()
                ->first();
            abort_if($serviceRequest === null, 404);
            if ($serviceRequest->servis_request_status !== 'diterima' || $serviceRequest->servis_status !== 'proses') {
                $this->fail('status', 'Pengajuan servis tidak lagi berstatus disetujui dan diproses.');
            }

            // work_order_items is the canonical approved parts list. There is
            // intentionally no service_request_items table in this schema.
            $lines = DB::table('work_order_items')
                ->where('wo_number', $workOrderNumber)
                ->orderBy('code_item')
                ->orderBy('id_wo_item')
                ->lockForUpdate()
                ->get(['id_wo_item', 'code_item', 'serial_number', 'quantity']);
            if ($lines->isEmpty()) {
                $this->fail('status', 'Work order belum memiliki daftar suku cadang.');
            }

            $codes = $lines->pluck('code_item')->unique()->sort()->values();
            $items = DB::table('items')->whereIn('code_item', $codes)->orderBy('code_item')->lockForUpdate()->get()->keyBy('code_item');
            $priorOut = DB::table('stock_movements')
                ->where('wo_number', $workOrderNumber)
                ->where('quantity_status', 'out')
                ->orderBy('id_sm')
                ->lockForUpdate()
                ->get(['code_item', 'serial_number', 'quantity'])
                ->groupBy('code_item');

            $newMovements = [];
            $now = now();
            foreach ($codes as $codeItem) {
                $item = $items->get($codeItem);
                if ($item === null) {
                    $this->fail('status', "Suku cadang {$codeItem} pada work order tidak ditemukan.");
                }

                $itemLines = $lines->where('code_item', $codeItem);
                $movements = $priorOut->get($codeItem, collect());
                $requested = (int) $itemLines->sum('quantity');
                $alreadyReported = (int) $movements->sum('quantity');
                if ($alreadyReported > $requested) {
                    $this->fail('status', "Jumlah {$item->nama_item} yang sudah tercatat melebihi work order.");
                }

                if ((bool) $item->is_serialized) {
                    $requestedSerials = $itemLines->pluck('serial_number')->filter()->values();
                    if ($requestedSerials->count() !== $requested || $requestedSerials->unique()->count() !== $requested) {
                        $this->fail('status', "Daftar nomor seri {$item->nama_item} pada work order tidak lengkap atau duplikat.");
                    }
                    $reportedSerials = $movements->pluck('serial_number');
                    if ($movements->contains(fn (object $movement): bool => $movement->serial_number === null || (int) $movement->quantity !== 1)
                        || $reportedSerials->unique()->count() !== $reportedSerials->count()
                        || $reportedSerials->diff($requestedSerials)->isNotEmpty()) {
                        $this->fail('status', "Riwayat serial {$item->nama_item} tidak sesuai dengan daftar work order.");
                    }

                    foreach ($itemLines as $line) {
                        if ($reportedSerials->contains($line->serial_number)) {
                            continue;
                        }
                        $newMovements[] = [
                            'wo_number' => $workOrderNumber,
                            'code_item' => $codeItem,
                            'serial_number' => $line->serial_number,
                            'quantity_status' => 'out',
                            'quantity' => 1,
                            'created_at' => $now,
                        ];
                    }
                } else {
                    if ($itemLines->contains(fn (object $line): bool => $line->serial_number !== null)) {
                        $this->fail('status', "Suku cadang {$item->nama_item} tidak menggunakan nomor seri.");
                    }
                    $remaining = $requested - $alreadyReported;
                    if ($remaining > 0) {
                        $newMovements[] = [
                            'wo_number' => $workOrderNumber,
                            'code_item' => $codeItem,
                            'serial_number' => null,
                            'quantity_status' => 'out',
                            'quantity' => $remaining,
                            'created_at' => $now,
                        ];
                    }
                }
            }

            if ($newMovements !== []) {
                DB::table('stock_movements')->insert($newMovements);
            }

            DB::table('service_requests')->where('request_number', $workOrder->request_number)->update([
                'servis_status' => 'selesai',
                'updated_at' => $now,
            ]);
            DB::table('work_orders')->where('wo_number', $workOrderNumber)->update([
                'mechanic_name' => $attributes['mechanic_name'] ?? null,
                'completed_by' => $adminId,
                'started_at' => $attributes['started_at'] ?? null,
                'wo_status' => 'finished',
                'completed_at' => $now,
                'updated_at' => $now,
            ]);
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
