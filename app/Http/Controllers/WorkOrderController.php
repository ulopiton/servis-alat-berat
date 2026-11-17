<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkOrderRequest;
use App\Http\Requests\UpdateWorkOrderRequest;
use App\Services\CompleteWorkOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $itemCounts = DB::table('service_request_items')
            ->select('request_number')
            ->selectRaw('COUNT(*) as item_count')
            ->groupBy('request_number');

        $workOrders = DB::table('work_orders as wo')
            ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->join('mechanics as assigned', 'assigned.id_mechanic', '=', 'wo.mechanic_name')
            ->leftJoin('users as completer', 'completer.id_user', '=', 'wo.completed_by')
            ->leftJoinSub($itemCounts, 'requested_items', 'requested_items.request_number', '=', 'wo.request_number')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('wo.wo_number', 'like', "%{$search}%")
                        ->orWhere('wo.request_number', 'like', "%{$search}%")
                        ->orWhere('sr.complaint', 'like', "%{$search}%")
                        ->orWhere('v.plat_kendaraan', 'like', "%{$search}%")
                        ->orWhere('assigned.mechanic_name', 'like', "%{$search}%");
                });
            })
            ->select(
                'wo.wo_number',
                'wo.request_number',
                'wo.mechanic_name',
                'wo.completed_by',
                'wo.started_at',
                'wo.completed_at',
                'wo.status',
                'wo.stock_deducted_at',
                'sr.complaint',
                'v.plat_kendaraan',
                'assigned.mechanic_name as assigned_mechanic',
                'completer.username as completing_admin',
                DB::raw('COALESCE(requested_items.item_count, 0) as item_count'),
            )
            ->orderByDesc('wo.wo_number')
            ->paginate(15)
            ->withQueryString();

        $mechanics = DB::table('mechanics')
            ->orderBy('mechanic_name')
            ->get(['id_mechanic', 'mechanic_name']);

        $validRequests = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->where('sr.servis_request_status', 'diterima')
            ->where('sr.servis_status', 'proses')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('work_orders')
                    ->whereColumn('work_orders.request_number', 'sr.request_number');
            })
            ->orderByDesc('sr.created_at')
            ->get([
                'sr.request_number',
                'sr.complaint',
                'v.plat_kendaraan',
                'v.merek_kendaraan',
            ]);

        $editWorkOrder = old('editing_wo_number')
            ? DB::table('work_orders')->where('wo_number', old('editing_wo_number'))->first()
            : null;

        return view('work-orders.index', compact(
            'workOrders',
            'mechanics',
            'validRequests',
            'editWorkOrder',
            'search',
        ));
    }

    public function store(StoreWorkOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $workOrderNumber = $this->newWorkOrderNumber();
        $userId = (int) $request->user()->id_user;

        DB::transaction(function () use ($validated, $workOrderNumber, $userId): void {
            $serviceRequest = DB::table('service_requests')
                ->where('request_number', $validated['request_number'])
                ->lockForUpdate()
                ->first();

            if ($serviceRequest === null
                || $serviceRequest->servis_request_status !== 'diterima'
                || $serviceRequest->servis_status !== 'proses') {
                $this->fail('request_number', 'Pengajuan harus disetujui dan masih dalam proses.');
            }

            if (DB::table('work_orders')->where('request_number', $validated['request_number'])->exists()) {
                $this->fail('request_number', 'Pengajuan ini sudah memiliki work order.');
            }

            DB::table('work_orders')->insert([
                'wo_number' => $workOrderNumber,
                'mechanic_name' => $validated['mechanic_name'],
                'request_number' => $validated['request_number'],
                'completed_by' => null,
                'started_at' => $this->normalizeStartedAt($validated['started_at'] ?? null),
                'completed_at' => null,
                'status' => 'in_progress',
                'stock_deducted_at' => null,
            ]);

            DB::table('service_requests')->where('request_number', $validated['request_number'])->update([
                'updated_by' => $userId,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrderNumber} berhasil dibuat.");
    }

    public function update(
        UpdateWorkOrderRequest $request,
        string $workOrder,
        CompleteWorkOrderService $completion,
    ): RedirectResponse {
        $validated = $request->validated();
        $startedAt = $this->normalizeStartedAt($validated['started_at'] ?? null);
        $current = DB::table('work_orders')->where('wo_number', $workOrder)->first();
        abort_if($current === null, 404);

        if ($current->status === 'completed') {
            if ($validated['status'] === 'completed' && $current->stock_deducted_at !== null) {
                return redirect()->route('work_orders.index')
                    ->with('success', "Work order {$workOrder} sudah selesai; stok tidak dipotong ulang.");
            }

            return back()->withInput()->withErrors([
                'status' => 'Work order yang sudah selesai tidak dapat diubah ke status lain.',
            ]);
        }

        if ($current->status !== 'in_progress') {
            return back()->withInput()->withErrors(['status' => 'Status work order tidak dapat diubah.']);
        }

        $attributes = [
            'mechanic_name' => (int) $validated['mechanic_name'],
            'started_at' => $startedAt,
        ];

        if ($validated['status'] === 'completed') {
            $completion->complete($workOrder, $attributes, (int) $request->user()->id_user);

            return redirect()->route('work_orders.index')
                ->with('success', "Work order {$workOrder} selesai dan stok suku cadang berhasil dipotong.");
        }

        DB::transaction(function () use ($workOrder, $attributes): void {
            $locked = DB::table('work_orders')
                ->where('wo_number', $workOrder)
                ->lockForUpdate()
                ->first();
            abort_if($locked === null, 404);
            if ($locked->status !== 'in_progress' || $locked->stock_deducted_at !== null) {
                $this->fail('status', 'Work order yang sudah selesai tidak dapat diedit.');
            }

            DB::table('work_orders')->where('wo_number', $workOrder)->update($attributes);
        });

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrder} berhasil diperbarui.");
    }

    public function destroy(string $workOrder): RedirectResponse
    {
        DB::transaction(function () use ($workOrder): void {
            $current = DB::table('work_orders')
                ->where('wo_number', $workOrder)
                ->lockForUpdate()
                ->first();
            abort_if($current === null, 404);

            if ($current->status === 'completed' || $current->stock_deducted_at !== null) {
                $this->fail('work_order', 'Work order selesai tidak dapat dihapus.');
            }

            if (DB::table('stock_movements')->where('wo_number', $workOrder)->exists()) {
                $this->fail('work_order', 'Work order dengan riwayat pergerakan stok tidak dapat dihapus.');
            }

            DB::table('work_orders')->where('wo_number', $workOrder)->delete();
        });

        return redirect()->route('work_orders.index')->with('success', "Work order {$workOrder} berhasil dihapus.");
    }

    private function newWorkOrderNumber(): string
    {
        do {
            $number = 'WO-'.now()->format('ymd').'-'.Str::upper(Str::random(9));
        } while (DB::table('work_orders')->where('wo_number', $number)->exists());

        return $number;
    }

    private function normalizeStartedAt(?string $startedAt): ?string
    {
        return $startedAt !== null ? Carbon::parse($startedAt)->toDateTimeString() : null;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
