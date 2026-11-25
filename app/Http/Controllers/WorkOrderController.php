<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use App\Services\CompleteWorkOrderService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('work-orders.view'), 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $itemCounts = DB::table('work_order_items')
            ->select('wo_number')
            ->selectRaw('SUM(quantity) as item_count')
            ->groupBy('wo_number');

        $workOrders = DB::table('work_orders as wo')
            ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoinSub($itemCounts, 'work_order_item_counts', 'work_order_item_counts.wo_number', '=', 'wo.wo_number')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('wo.wo_number', 'like', "%{$search}%")
                        ->orWhere('wo.request_number', 'like', "%{$search}%")
                        ->orWhere('sr.complaint', 'like', "%{$search}%")
                        ->orWhere('v.plat_kendaraan', 'like', "%{$search}%");
                });
            })
            ->select(
                'wo.wo_number',
                'wo.request_number',
                'wo.created_at',
                'wo.wo_status_approval',
                'wo.mechanic_name',
                'wo.completed_by',
                'wo.started_at',
                'wo.completed_at',
                'wo.cancel_reason',
                DB::raw("CASE wo.wo_status WHEN 'proccessed' THEN 'in_progress' WHEN 'finished' THEN 'completed' ELSE wo.wo_status END as status"),
                'sr.complaint',
                'v.plat_kendaraan',
                DB::raw('NULL as assigned_mechanic'),
                DB::raw('NULL as completing_admin'),
                DB::raw('COALESCE(work_order_item_counts.item_count, 0) as item_count'),
            )
            ->orderByDesc('wo.wo_number')
            ->paginate(15)
            ->withQueryString();

        $validRequests = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('work_orders as wo', fn ($join) => $join
                ->on('wo.request_number', '=', 'sr.request_number')
                ->where('wo.wo_status', '!=', 'cancelled'))
            ->where('sr.servis_status', 'proses')
            ->whereNull('wo.wo_number')
            ->orderByDesc('sr.created_at')
            ->get([
                'sr.request_number',
                'sr.complaint',
                'v.plat_kendaraan',
                'v.merek_kendaraan',
            ]);

        $itemCatalog = DB::table('items')
            ->where('is_active', true)
            ->orderBy('nama_item')
            ->get(['code_item', 'nama_item', 'satuan_item', 'is_serialized']);

        $editWorkOrder = old('editing_wo_number')
            ? DB::table('work_orders')
                ->where('wo_number', old('editing_wo_number'))
                ->select('*', DB::raw("CASE wo_status WHEN 'proccessed' THEN 'in_progress' WHEN 'finished' THEN 'completed' ELSE wo_status END as status"))
                ->first()
            : null;

        $rejectedWorkOrderItems = $workOrders->getCollection()
            ->where('wo_status_approval', 'rejected')
            ->isNotEmpty()
            ? DB::table('work_order_items')
                ->whereIn('wo_number', $workOrders->getCollection()
                    ->where('wo_status_approval', 'rejected')->pluck('wo_number'))
                ->orderBy('id_wo_item')
                ->get(['wo_number', 'code_item', 'serial_number', 'quantity'])
                ->groupBy('wo_number')
            : collect();

        $rejectionReasons = DB::table('approval')
            ->whereIn('wo_number', $workOrders->getCollection()->where('wo_status_approval', 'rejected')->pluck('wo_number'))
            ->where('approval_decision', 'rejected')
            ->orderBy('decided_at')
            ->get(['wo_number', 'alasan'])
            ->groupBy('wo_number')
            ->map(fn ($rows) => $rows->last()->alasan);

        return view('work-orders.index', compact(
            'rejectionReasons',
            'workOrders',
            'validRequests',
            'itemCatalog',
            'editWorkOrder',
            'rejectedWorkOrderItems',
            'search',
        ));
    }

    public function itemSerials(string $item)
    {
        abort_unless(auth()->user()->can('work-orders.view') || auth()->user()->can('work-orders.create'), 403);

        $exists = DB::table('items')->where('code_item', $item)->where('is_serialized', true)->exists();
        abort_if(! $exists, 404);

        $serials = DB::table('item_units')
            ->where('code_item', $item)
            ->where('status', 'available')
            ->orderBy('serial_number')
            ->limit(500)
            ->pluck('serial_number');

        return response()->json(['serials' => $serials]);
    }

    public function serviceRequestDetails(string $serviceRequest)
    {
        $details = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->where('sr.request_number', $serviceRequest)
            ->first([
                'sr.request_number', 'sr.driver_name', 'sr.last_km', 'sr.complaint',
                'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan', 'd.nama_driver as current_driver_name',
            ]);

        abort_if($details === null, 404);

        return response()->json($details);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-orders.create'), 403);
        $validated = $request->validate([
            'request_number' => [
                'required', 'string', 'max:20',
                Rule::exists('service_requests', 'request_number')->where(fn ($query) => $query->where('servis_status', 'proses')),
            ],
            'tanggal_pengajuan' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.code_item' => ['required', 'string', Rule::exists('items', 'code_item')->where('is_active', true)],
            'items.*.serial_number' => ['nullable', 'string', Rule::exists('item_units', 'serial_number')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx'],
        ]);
        $workOrderNumber = $this->newWorkOrderNumber();
        $staged = $this->stageAttachments($request);

        try {
            DB::transaction(function () use ($validated, $workOrderNumber): void {
                $serviceRequest = DB::table('service_requests')
                    ->where('request_number', $validated['request_number'])
                    ->lockForUpdate()
                    ->first();

                if ($serviceRequest === null
                    || $serviceRequest->servis_status !== 'proses') {
                    $this->fail('request_number', 'Catatan servis harus masih dalam proses.');
                }
                if (DB::table('work_orders')->where('request_number', $validated['request_number'])->where('wo_status', '!=', 'cancelled')->exists()) {
                    $this->fail('request_number', 'Pengajuan servis ini masih memiliki work order yang aktif.');
                }

                $codes = collect($validated['items'])->pluck('code_item')->unique()->values();
                $items = DB::table('items')->whereIn('code_item', $codes)->lockForUpdate()->get()->keyBy('code_item');
                $serials = [];
                $nonSerializedCodes = [];
                $workOrderItems = [];
                $date = Carbon::createFromFormat('Y-m-d', $validated['tanggal_pengajuan'])->startOfDay();

                foreach ($validated['items'] as $lineNumber => $line) {
                    $item = $items->get($line['code_item']);
                    if ($item === null) {
                        $this->fail("items.{$lineNumber}.code_item", 'Suku cadang tidak ditemukan.');
                    }

                    $serialized = (bool) $item->is_serialized;
                    $serial = $line['serial_number'] ?? null;
                    $quantity = (int) $line['quantity'];
                    if ($serialized) {
                        if (! $serial || $quantity !== 1 || in_array($serial, $serials, true)) {
                            $this->fail("items.{$lineNumber}.serial_number", 'Pilih nomor seri unik dan gunakan quantity 1 untuk item berseri.');
                        }
                        $unit = DB::table('item_units')->where('serial_number', $serial)
                            ->where('code_item', $item->code_item)->where('status', 'available')
                            ->lockForUpdate()->first();
                        if ($unit === null) {
                            $this->fail("items.{$lineNumber}.serial_number", 'Nomor seri tidak tersedia untuk item yang dipilih.');
                        }
                        $serials[] = $serial;
                    } else {
                        if ($serial !== null && $serial !== '') {
                            $this->fail("items.{$lineNumber}.serial_number", 'Item tanpa nomor seri tidak menerima pilihan nomor seri.');
                        }
                        if (in_array($item->code_item, $nonSerializedCodes, true)) {
                            $this->fail("items.{$lineNumber}.code_item", 'Gabungkan quantity item tanpa nomor seri dalam satu baris.');
                        }
                        $nonSerializedCodes[] = $item->code_item;
                    }

                    $workOrderItems[] = [
                        'wo_number' => $workOrderNumber,
                        'code_item' => $item->code_item,
                        'serial_number' => $serialized ? $serial : null,
                        'quantity' => $quantity,
                    ];
                }

                try {
                    DB::table('work_orders')->insert([
                        'wo_number' => $workOrderNumber,
                        'request_number' => $validated['request_number'],
                        'wo_status_approval' => 'submitted',
                        'wo_status' => 'proccessed',
                        'created_at' => $date,
                        'updated_at' => now(),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $this->fail('request_number', 'Pengajuan servis ini masih memiliki work order yang aktif.');
                }

                DB::table('work_order_items')->insert($workOrderItems);
                if ($serials !== []) {
                    DB::table('item_units')->whereIn('serial_number', $serials)->where('status', 'available')
                        ->update(['status' => 'reserved']);
                }
            });

            $this->persistStagedAttachments($staged, $workOrderNumber);
        } catch (\Throwable $exception) {
            $this->discardStagedAttachments($staged);

            throw $exception;
        }

        AuditLog::record('work_order.created', 'work_order', $workOrderNumber, 'success', [
            'request_number' => $validated['request_number'],
            'to_status' => 'submitted',
            'line_count' => count($validated['items']),
        ]);

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrderNumber} berhasil dibuat dan dikirim ke menu approval.");
    }

    public function update(Request $request, string $workOrder, CompleteWorkOrderService $completionService): RedirectResponse
    {
        abort_unless($request->user()->can('work-orders.update'), 403);
        if ($request->boolean('resubmit')) {
            return $this->resubmitRejected($request, $workOrder);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'completed'])],
            'mechanic_name' => ['nullable', 'integer', Rule::exists('mechanics', 'id_mechanic')->where('is_active', true)],
            'started_at' => ['nullable', 'date'],
        ]);

        if ($validated['status'] === 'completed') {
            $completionService->complete($workOrder, $validated, (int) $request->user()->getAuthIdentifier());
        } else {
            DB::transaction(function () use ($workOrder): void {
                $locked = DB::table('work_orders')->where('wo_number', $workOrder)->lockForUpdate()->first();
                abort_if($locked === null, 404);
                if ($locked->wo_status_approval !== 'approved') {
                    $this->fail('status', 'Work order hanya dapat diperbarui setelah disetujui.');
                }
                abort_if($locked->wo_status === 'finished', 403, 'Work order yang sudah selesai tidak dapat dibuka kembali.');
                abort_if($locked->wo_status === 'cancelled', 409, 'Work order yang dibatalkan tidak dapat diubah.');
            });
        }

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrder} berhasil diperbarui.");
    }

    private function resubmitRejected(Request $request, string $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'request_number' => [
                'required', 'string', 'max:20',
                Rule::exists('service_requests', 'request_number')->where(fn ($query) => $query->where('servis_status', 'proses')),
            ],
            'tanggal_pengajuan' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.code_item' => ['required', 'string', Rule::exists('items', 'code_item')->where('is_active', true)],
            'items.*.serial_number' => ['nullable', 'string', Rule::exists('item_units', 'serial_number')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx'],
        ]);

        DB::transaction(function () use ($validated, $workOrder): void {
            $locked = DB::table('work_orders')->where('wo_number', $workOrder)->lockForUpdate()->first();
            abort_if($locked === null, 404);
            abort_unless($locked->wo_status === 'proccessed', 409, 'Work order yang sudah dibatalkan atau selesai tidak dapat diajukan ulang.');
            abort_unless($locked->wo_status_approval === 'rejected', 409, 'Hanya work order yang ditolak yang dapat diajukan ulang.');
            if ($validated['request_number'] !== $locked->request_number) {
                $this->fail('request_number', 'Nomor pengajuan pada work order tidak dapat diganti.');
            }

            $serviceRequest = DB::table('service_requests')
                ->where('request_number', $validated['request_number'])
                ->where('servis_status', 'proses')
                ->lockForUpdate()->first();
            if ($serviceRequest === null) {
                $this->fail('request_number', 'Pengajuan servis harus masih dalam proses.');
            }

            $codes = collect($validated['items'])->pluck('code_item')->unique()->values();
            $items = DB::table('items')->whereIn('code_item', $codes)->lockForUpdate()->get()->keyBy('code_item');
            $serials = [];
            $nonSerializedCodes = [];
            $workOrderItems = [];

            foreach ($validated['items'] as $lineNumber => $line) {
                $item = $items->get($line['code_item']);
                if ($item === null) {
                    $this->fail("items.{$lineNumber}.code_item", 'Suku cadang tidak ditemukan.');
                }

                $serialized = (bool) $item->is_serialized;
                $serial = $line['serial_number'] ?? null;
                $quantity = (int) $line['quantity'];
                if ($serialized) {
                    if (! $serial || $quantity !== 1 || in_array($serial, $serials, true)) {
                        $this->fail("items.{$lineNumber}.serial_number", 'Pilih nomor seri unik dan gunakan quantity 1 untuk item berseri.');
                    }
                    $unit = DB::table('item_units')->where('serial_number', $serial)
                        ->where('code_item', $item->code_item)->where('status', 'available')
                        ->lockForUpdate()->first();
                    if ($unit === null) {
                        $this->fail("items.{$lineNumber}.serial_number", 'Nomor seri tidak tersedia untuk item yang dipilih.');
                    }
                    $serials[] = $serial;
                } else {
                    if ($serial !== null && $serial !== '') {
                        $this->fail("items.{$lineNumber}.serial_number", 'Item tanpa nomor seri tidak menerima pilihan nomor seri.');
                    }
                    if (in_array($item->code_item, $nonSerializedCodes, true)) {
                        $this->fail("items.{$lineNumber}.code_item", 'Gabungkan quantity item tanpa nomor seri dalam satu baris.');
                    }
                    $nonSerializedCodes[] = $item->code_item;
                }

                $workOrderItems[] = [
                    'wo_number' => $workOrder,
                    'code_item' => $item->code_item,
                    'serial_number' => $serialized ? $serial : null,
                    'quantity' => $quantity,
                ];
            }

            DB::table('work_order_items')->where('wo_number', $workOrder)->delete();
            DB::table('work_order_items')->insert($workOrderItems);
            if ($serials !== []) {
                DB::table('item_units')->whereIn('serial_number', $serials)->where('status', 'available')
                    ->update(['status' => 'reserved']);
            }
            DB::table('work_orders')->where('wo_number', $workOrder)->update([
                'request_number' => $validated['request_number'],
                'created_at' => Carbon::createFromFormat('Y-m-d', $validated['tanggal_pengajuan'])->startOfDay(),
                'wo_status_approval' => 'submitted',
                'updated_at' => now(),
            ]);
        });

        $staged = $this->stageAttachments($request);

        try {
            $this->persistStagedAttachments($staged, $workOrder);
        } catch (\Throwable $exception) {
            $this->discardStagedAttachments($staged);

            throw $exception;
        }

        AuditLog::record('work_order.resubmitted', 'work_order', $workOrder, 'success', [
            'from_status' => 'rejected',
            'to_status' => 'submitted',
        ]);

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrder} berhasil diperbarui dan diajukan ulang untuk approval.");
    }

    /**
     * Cancel instead of delete: the record, its items and the reason stay visible in reports.
     * The service request is a container for work orders and is not affected.
     */
    public function cancel(Request $request, string $workOrder): RedirectResponse
    {
        abort_unless($request->user()->can('work-orders.cancel'), 403);
        $validated = $request->validateWithBag('cancel', [
            'cancel_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $cancelled = DB::transaction(function () use ($request, $workOrder, $validated): bool {
            $current = DB::table('work_orders')->where('wo_number', $workOrder)->lockForUpdate()->first();
            abort_if($current === null, 404);

            if ($current->wo_status === 'cancelled') {
                return false;
            }
            if ($current->wo_status === 'finished') {
                throw ValidationException::withMessages(['cancel_reason' => 'Work order yang sudah selesai tidak dapat dibatalkan.'])->errorBag('cancel');
            }

            $reservedSerials = DB::table('work_order_items')->where('wo_number', $workOrder)
                ->whereNotNull('serial_number')->pluck('serial_number');
            DB::table('item_units')->whereIn('serial_number', $reservedSerials)->where('status', 'reserved')
                ->update(['status' => 'available']);

            $now = now();
            $cancellation = [
                'cancel_reason' => $validated['cancel_reason'],
                'cancelled_by' => $request->user()->getAuthIdentifier(),
                'cancelled_at' => $now,
                'updated_at' => $now,
            ];
            DB::table('work_orders')->where('wo_number', $workOrder)->update($cancellation + ['wo_status' => 'cancelled']);

            return true;
        });

        if ($cancelled) {
            AuditLog::record('work_order.cancelled', 'work_order', $workOrder, 'success', ['to_status' => 'cancelled']);
        }

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrder} dibatalkan.");
    }

    private function newWorkOrderNumber(): string
    {
        $prefix = 'WO'.now()->format('ymd');
        $sequence = DB::table('work_orders')->where('wo_number', 'like', "{$prefix}%")->count() + 1;

        abort_if($sequence > 999, 422, 'Batas 999 work order per hari sudah tercapai.');

        do {
            $number = $prefix
                .Str::upper(Str::random(5))
                .str_pad((string) $sequence, 3, '0', STR_PAD_LEFT)
                .Str::upper(Str::random(4));
        } while (DB::table('work_orders')->where('wo_number', $number)->exists());

        return $number;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * Move uploaded attachments into a temporary staging location so the
     * database transaction and file persistence can be reconciled.
     *
     * @return list<array{file: UploadedFile, staged_path: string}>
     */
    private function stageAttachments(Request $request): array
    {
        $attachments = $request->file('attachments', []);
        if ($attachments === []) {
            return [];
        }

        $totalBytes = 0;
        $staged = [];

        try {
            foreach ($attachments as $attachment) {
                $totalBytes += $attachment->getSize();
                if ($totalBytes > 30 * 1024 * 1024) {
                    throw ValidationException::withMessages([
                        'attachments' => 'Total ukuran lampiran maksimal 30 MB.',
                    ]);
                }

                $staged[] = [
                    'file' => $attachment,
                    'staged_path' => $attachment->store('staging/work-orders'),
                ];
            }
        } catch (\Throwable $exception) {
            $this->discardStagedAttachments($staged);

            throw $exception;
        }

        return $staged;
    }

    /**
     * @param  list<array{file: UploadedFile, staged_path: string}>  $staged
     */
    private function persistStagedAttachments(array $staged, string $workOrderNumber): void
    {
        if ($staged === []) {
            return;
        }

        $rows = [];
        $finalPaths = [];

        try {
            foreach ($staged as $entry) {
                $finalPath = 'work-orders/'.$workOrderNumber.'/'.basename($entry['staged_path']);
                Storage::move($entry['staged_path'], $finalPath);
                $finalPaths[] = $finalPath;
                $rows[] = [
                    'wo_number' => $workOrderNumber,
                    'file_path' => $finalPath,
                ];
            }

            DB::table('attachments')->insert($rows);
        } catch (\Throwable $exception) {
            foreach ($finalPaths as $finalPath) {
                Storage::delete($finalPath);
            }
            $this->discardStagedAttachments($staged);

            throw $exception;
        }
    }

    /**
     * @param  list<array{file: UploadedFile, staged_path: string}>  $staged
     */
    private function discardStagedAttachments(array $staged): void
    {
        foreach ($staged as $entry) {
            Storage::delete($entry['staged_path']);
        }
    }
}
