<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use App\Services\CompleteWorkOrderService;
use App\Services\WorkOrderAttachments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApprovalController extends Controller
{
    public function index(Request $request, WorkOrderAttachments $attachmentService): View
    {
        abort_unless($request->user()->can('approvals.view'), 403);

        $workOrders = DB::table('work_orders as wo')
            ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->where('wo.wo_status_approval', 'submitted')
            ->whereNull('wo.cancelled_at')
            ->orderBy('wo.created_at')
            ->get([
                'wo.wo_number', 'wo.request_number', 'wo.created_at',
                'sr.driver_name', 'sr.last_km', 'sr.complaint',
                'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan',
            ]);

        $items = DB::table('work_order_items as woi')
            ->join('items as i', 'i.code_item', '=', 'woi.code_item')
            ->whereIn('woi.wo_number', $workOrders->pluck('wo_number'))
            ->orderBy('i.nama_item')
            ->get(['woi.wo_number', 'woi.code_item', 'woi.serial_number', 'woi.quantity', 'i.nama_item', 'i.satuan_item'])
            ->groupBy('wo_number');

        $attachments = $attachmentService->forWorkOrders($workOrders->pluck('wo_number')->all(), 'approvals.attachment');

        return view('approvals.index', compact('workOrders', 'items', 'attachments'));
    }

    public function attachment(Request $request, string $workOrder, int $attachment, WorkOrderAttachments $attachments): StreamedResponse
    {
        abort_unless($request->user()->can('approvals.view'), 403);

        return $attachments->stream($request, $workOrder, $attachment);
    }

    /**
     * Work orders waiting for accounting approval, used by the navbar notification bell.
     */
    public function pendingSummary(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('approvals.view'), 403);

        $pending = fn () => DB::table('work_orders as wo')
            ->where('wo.wo_status_approval', 'submitted')
            ->whereNull('wo.cancelled_at');

        $latest = $pending()
            ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->orderByDesc('wo.created_at')
            ->limit(5)
            ->get(['wo.wo_number', 'wo.created_at', 'v.plat_kendaraan', 'v.nomor_body'])
            ->map(fn ($row) => [
                'wo_number' => $row->wo_number,
                'vehicle' => trim($row->plat_kendaraan.' '.($row->nomor_body ? '('.$row->nomor_body.')' : '')),
                'submitted_at' => Carbon::parse($row->created_at)->diffForHumans(),
            ]);

        return response()->json([
            'count' => $pending()->count(),
            'items' => $latest,
            'url' => route('approvals.index'),
        ]);
    }

    public function decide(Request $request, string $workOrder, CompleteWorkOrderService $completionService): RedirectResponse
    {
        abort_unless($request->user()->can('approvals.approve'), 403);
        $validated = $request->validate([
            'approval_decision' => ['required', Rule::in(['approved', 'rejected'])],
            'alasan' => ['nullable', 'string', 'max:5000', 'required_if:approval_decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $workOrder, $validated, $completionService): void {
            $record = DB::table('work_orders')->where('wo_number', $workOrder)->lockForUpdate()->first();
            abort_if($record === null, 404);
            abort_unless($record->cancelled_at === null, 409, 'Work order ini sudah dibatalkan.');
            abort_unless($record->wo_status_approval === 'submitted', 409, 'Work order ini sudah diproses.');

            DB::table('work_orders')->where('wo_number', $workOrder)->update([
                'wo_status_approval' => $validated['approval_decision'],
                'updated_at' => now(),
            ]);
            DB::table('approval')->insert([
                'accounting_id' => $request->user()->id_user,
                'wo_number' => $workOrder,
                'approval_decision' => $validated['approval_decision'],
                'alasan' => $validated['alasan'] ?? null,
                'decided_at' => now(),
            ]);

            if ($validated['approval_decision'] === 'rejected') {
                // Keep the rejected version so reports stay transparent after the admin revises the items.
                DB::table('work_order_revisions')->insert([
                    'wo_number' => $workOrder,
                    'revision_no' => (int) DB::table('work_order_revisions')->where('wo_number', $workOrder)->max('revision_no') + 1,
                    'items' => DB::table('work_order_items')->where('wo_number', $workOrder)
                        ->orderBy('id_wo_item')->get(['code_item', 'serial_number', 'quantity'])->toJson(),
                    'decision' => 'rejected',
                    'alasan' => $validated['alasan'] ?? null,
                    'decided_by' => $request->user()->id_user,
                    'decided_at' => now(),
                ]);

                $serials = DB::table('work_order_items')->where('wo_number', $workOrder)->whereNotNull('serial_number')->pluck('serial_number');
                DB::table('item_units')->whereIn('serial_number', $serials)->where('status', 'reserved')->update(['status' => 'available']);
            } else {
                // Same transaction: if the stock cannot be issued, the approval is rolled back too.
                $completionService->complete($workOrder, (int) $request->user()->id_user);
            }
        });

        AuditLog::record('work_order.approval_decided', 'work_order', $workOrder, 'success', [
            'from_status' => 'submitted',
            'to_status' => $validated['approval_decision'],
        ]);

        return redirect()->route('approvals.index')->with('success', "Work order {$workOrder} berhasil ".($validated['approval_decision'] === 'approved' ? 'disetujui.' : 'ditolak.'));
    }
}
