<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteWorkOrderService
{
    public function complete(string $workOrderNumber, array $attributes, int $adminId): void
    {
        $completed = DB::transaction(function () use ($workOrderNumber, $attributes, $adminId): bool {
            $workOrder = DB::table('work_orders')
                ->where('wo_number', $workOrderNumber)
                ->lockForUpdate()
                ->first();
            abort_if($workOrder === null, 404);

            // Completion is idempotent. Serialized units become "used" and leave stock;
            // non-serialized items only get a reporting row (their master stock stays 0).
            if ($workOrder->wo_status === 'finished') {
                return false;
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
            $issuedSerials = [];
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
                        $issuedSerials[$codeItem][] = $line->serial_number;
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

            foreach ($issuedSerials as $codeItem => $serials) {
                $marked = DB::table('item_units')
                    ->where('code_item', $codeItem)
                    ->whereIn('serial_number', $serials)
                    ->where('status', 'reserved')
                    ->update(['status' => 'used']);
                if ($marked !== count($serials)) {
                    $this->fail('status', "Unit serial {$codeItem} pada work order tidak lagi berstatus dipesan.");
                }

                DB::table('items')->where('code_item', $codeItem)->update([
                    'stock' => max(0, (int) $items->get($codeItem)->stock - count($serials)),
                    'updated_at' => $now,
                ]);
            }

            DB::table('work_orders')->where('wo_number', $workOrderNumber)->update([
                'mechanic_name' => $attributes['mechanic_name'] ?? null,
                'completed_by' => $adminId,
                'started_at' => $attributes['started_at'] ?? null,
                'wo_status' => 'finished',
                'completed_at' => $now,
                'updated_at' => $now,
            ]);
            self::closeRequestWhenAllWorkOrdersFinished($workOrder->request_number);

            return true;
        }, 3);

        if ($completed) {
            AuditLog::record('work_order.completed', 'work_order', $workOrderNumber, 'success', [
                'from_status' => 'proccessed',
                'to_status' => 'finished',
            ]);
        }
    }

    /**
     * A service request may have several active work orders; it is finished only when at least
     * one work order is finished and none is still in progress (cancelled ones are ignored).
     */
    public static function closeRequestWhenAllWorkOrdersFinished(string $requestNumber): void
    {
        $workOrders = DB::table('work_orders')->where('request_number', $requestNumber);

        if ((clone $workOrders)->where('wo_status', 'proccessed')->exists()
            || ! (clone $workOrders)->where('wo_status', 'finished')->exists()) {
            return;
        }

        DB::table('service_requests')->where('request_number', $requestNumber)->where('servis_status', 'proses')->update([
            'servis_status' => 'selesai',
            'updated_at' => now(),
        ]);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
