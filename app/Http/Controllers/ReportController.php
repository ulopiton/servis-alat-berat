<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;

class ReportController extends Controller
{
    private const REPORTS = ['stock-movements', 'service-requests', 'work-orders'];

    public function index(): View
    {
        abort_unless(auth()->user()->can('reports.view'), 403);

        return view('reports.index');
    }

    public function show(Request $request, string $report): View
    {
        abort_unless($request->user()->can('reports.view'), 403);
        abort_unless(in_array($report, self::REPORTS, true), 404);

        $prefix = $this->filterPrefix($report);
        $filters = $this->filterValues($this->validatedFilters($request), $prefix);

        [$title, $description, $searchPlaceholder, $columns, $query] = match ($report) {
            'stock-movements' => [
                'Laporan Pergerakan Suku cadang',
                'Riwayat penggunaan suku cadang pada WO yang selesai dan pengembaliannya.',
                'Kode, nama item, serial, atau work order',
                ['Tanggal', 'Jenis', 'Kode item', 'Nama item', 'Nomor serial', 'Jumlah', 'Work order'],
                $this->stockMovementQuery($filters)
                    ->orderByDesc('movement.created_at')
                    ->orderByDesc('movement.id_sm')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        '_detail_url' => route('reports.detail', [
                            'report' => 'stock-movements',
                            'record' => $row->movement_source === 'work-order' ? 'woi-'.$row->id_sm : $row->id_sm,
                        ]),
                        'Tanggal' => $this->formatDate($row->created_at),
                        'Jenis' => $row->movement_source === 'work-order' ? 'Penggunaan WO' : $this->movementType($row->quantity_status),
                        'Kode item' => $row->code_item,
                        'Nama item' => $row->nama_item,
                        'Nomor serial' => $row->serial_number ?: '—',
                        'Jumlah' => number_format($row->quantity).' '.($row->satuan_item ?: 'unit'),
                        'Work order' => $row->wo_number ?: '—',
                    ]),
            ],
            'service-requests' => [
                'Laporan Pengajuan Servis',
                'Pengajuan kendaraan dan status servis.',
                'Nomor pengajuan, kendaraan, departemen, atau keluhan',
                ['Tanggal', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Departemen', 'Keluhan', 'Status persetujuan', 'Status servis', 'Dibuat oleh'],
                $this->serviceRequestQuery($filters)
                    ->orderByDesc('sr.created_at')
                    ->orderByDesc('sr.request_number')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        '_detail_url' => route('reports.detail', ['report' => 'service-requests', 'record' => $row->request_number]),
                        'Tanggal' => $this->formatDate($row->created_at),
                        'Nomor pengajuan' => $row->request_number,
                        'Kendaraan' => $row->merek_kendaraan,
                        'Nomor polisi' => $row->plat_kendaraan,
                        'Departemen' => $row->department ?: '—',
                        'Keluhan' => $row->complaint ?: '—',
                        'Status persetujuan' => $this->requestStatus($row->servis_request_status),
                        'Status servis' => $this->serviceStatus($row->servis_status),
                        'Dibuat oleh' => $row->creator_name ?: '—',
                    ]),
            ],
            'work-orders' => [
                'Laporan Work Order',
                'Work order, kendaraan, dan status prosesnya.',
                'Nomor WO, nomor pengajuan, kendaraan, atau keluhan',
                ['Tanggal dibuat', 'Nomor work order', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Keluhan', 'Status approval', 'Status work order'],
                $this->workOrderQuery($filters)
                    ->orderByDesc('wo.created_at')
                    ->orderByDesc('wo.wo_number')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        '_detail_url' => route('reports.detail', ['report' => 'work-orders', 'record' => $row->wo_number]),
                        'Tanggal dibuat' => $this->formatDate($row->created_at),
                        'Nomor work order' => $row->wo_number,
                        'Nomor pengajuan' => $row->request_number,
                        'Kendaraan' => $row->merek_kendaraan,
                        'Nomor polisi' => $row->plat_kendaraan,
                        'Keluhan' => $row->complaint ?: '—',
                        'Status approval' => $this->workOrderApprovalStatus($row->wo_status_approval),
                        'Status work order' => $this->workOrderStatus($row->wo_status),
                    ]),
            ],
        };

        return view('reports.show', compact(
            'report',
            'prefix',
            'filters',
            'title',
            'description',
            'searchPlaceholder',
            'columns',
            'query',
        ))->with('rows', $query);
    }

    public function export(Request $request, string $report, string $format): StreamedResponse|Response
    {
        abort_unless($request->user()->can('reports.export'), 403);
        abort_unless(in_array($report, self::REPORTS, true), 404);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $filters = $this->filterValues($this->validatedFilters($request), $this->filterPrefix($report));
        [$title, $headers, $rows] = $this->exportRows($report, $filters);
        $filename = $report.'-'.$filters['from'].'-sampai-'.$filters['to'];

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers, $rows): void {
                $output = fopen('php://output', 'wb');
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $headers);
                foreach ($rows as $row) {
                    fputcsv($output, array_map(fn ($value) => $this->safeCsvValue((string) ($value ?? '')), $row));
                }
                fclose($output);
            }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $lines = [$title, 'Periode: '.$filters['from'].' s.d. '.$filters['to'], '', implode(' | ', $headers), str_repeat('-', 100)];
        foreach ($rows as $row) {
            $line = implode(' | ', array_map(static fn ($value): string => (string) ($value ?? '-'), $row));
            foreach (explode("\n", wordwrap($line, 110, "\n", true)) as $wrappedLine) {
                $lines[] = $wrappedLine;
            }
        }

        return response($this->makePdf($title, $lines), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
        ]);
    }

    public function detail(Request $request, string $report, string $record): View
    {
        abort_unless($request->user()->can('reports.view'), 403);
        abort_unless(in_array($report, self::REPORTS, true), 404);

        $sections = [];

        if ($report === 'stock-movements') {
            if (str_starts_with($record, 'woi-')) {
                $itemId = substr($record, 4);
                abort_unless(ctype_digit($itemId), 404);
                $usage = DB::table('work_order_items as woi')
                    ->join('work_orders as wo', 'wo.wo_number', '=', 'woi.wo_number')
                    ->join('items as item', 'item.code_item', '=', 'woi.code_item')
                    ->where('woi.id_wo_item', (int) $itemId)
                    ->where('wo.wo_status', 'finished')
                    ->first([
                        'woi.id_wo_item', 'woi.wo_number', 'woi.code_item', 'woi.serial_number', 'woi.quantity',
                        'wo.created_at', 'wo.request_number', 'item.nama_item', 'item.kategori_item', 'item.satuan_item',
                    ]);
                abort_if($usage === null, 404);

                $title = 'Detail Penggunaan Suku Cadang';
                $details = [
                    'ID penggunaan' => 'WOI-'.$usage->id_wo_item,
                    'Tanggal' => $this->formatDate($usage->created_at),
                    'Jenis pergerakan' => 'Penggunaan WO',
                    'Work order' => $usage->wo_number,
                    'Nomor pengajuan' => $usage->request_number,
                    'Kode item' => $usage->code_item,
                    'Nama item' => $usage->nama_item,
                    'Kategori' => $usage->kategori_item,
                    'Nomor serial' => $usage->serial_number ?: 'Tanpa nomor serial',
                    'Jumlah' => number_format($usage->quantity).' '.$usage->satuan_item,
                ];

                return view('reports.detail', compact('report', 'title', 'details', 'sections'));
            }

            abort_unless(ctype_digit($record), 404);
            $movement = DB::table('stock_movements as movement')
                ->join('items as item', 'item.code_item', '=', 'movement.code_item')
                ->leftJoin('work_orders as wo', 'wo.wo_number', '=', 'movement.wo_number')
                ->where('movement.id_sm', (int) $record)
                ->first([
                    'movement.id_sm', 'movement.created_at', 'movement.quantity_status', 'movement.quantity',
                    'movement.serial_number', 'movement.wo_number', 'movement.code_item', 'movement.return_reason',
                    'item.nama_item', 'item.kategori_item', 'item.satuan_item', 'wo.request_number',
                ]);
            abort_if($movement === null, 404);

            $title = 'Detail Pergerakan Stok';
            $details = [
                'ID pergerakan' => $movement->id_sm,
                'Tanggal' => $this->formatDate($movement->created_at),
                'Jenis pergerakan' => $this->movementType($movement->quantity_status),
                'Work order' => $movement->wo_number,
                'Nomor pengajuan' => $movement->request_number ?: '—',
                'Kode item' => $movement->code_item,
                'Nama item' => $movement->nama_item,
                'Kategori' => $movement->kategori_item,
                'Nomor serial' => $movement->serial_number ?: 'Tanpa nomor serial',
                'Jumlah' => number_format($movement->quantity).' '.($movement->satuan_item ?: 'unit'),
            ];
            if ($movement->quantity_status === 'returned') {
                $details['Alasan pengembalian'] = $movement->return_reason ?: '—';
            }
        } elseif ($report === 'service-requests') {
            $serviceRequest = DB::table('service_requests as sr')
                ->join('vehicles as vehicle', 'vehicle.id_vehicle', '=', 'sr.id_vehicle')
                ->leftJoin('drivers as driver', 'driver.id_driver', '=', 'vehicle.id_driver')
                ->leftJoin('users as creator', 'creator.id_user', '=', 'sr.created_by')
                ->leftJoin('users as poster', 'poster.id_user', '=', 'sr.posted_by')
                ->where('sr.request_number', $record)
                ->first([
                    'sr.request_number', 'sr.created_at', 'sr.department', 'sr.driver_name', 'sr.last_km',
                    'sr.complaint', 'sr.servis_request_status', 'sr.servis_status', 'sr.note', 'sr.posted_at',
                    'sr.cancel_reason', 'sr.cancelled_at',
                    'vehicle.plat_kendaraan', 'vehicle.nomor_body', 'vehicle.merek_kendaraan',
                    'driver.nama_driver as current_driver_name', 'creator.username as creator_name',
                    'poster.username as poster_name',
                ]);
            abort_if($serviceRequest === null, 404);

            $title = 'Detail Pengajuan Servis';
            $details = [
                'Nomor pengajuan' => $serviceRequest->request_number,
                'Tanggal dibuat' => $this->formatDate($serviceRequest->created_at),
                'Dibuat oleh' => $serviceRequest->creator_name ?: '—',
                'Kendaraan' => $serviceRequest->merek_kendaraan,
                'Nomor polisi' => $serviceRequest->plat_kendaraan,
                'Nomor body' => $serviceRequest->nomor_body,
                'Driver pada pengajuan' => $serviceRequest->driver_name ?: '—',
                'Driver kendaraan saat ini' => $serviceRequest->current_driver_name ?: '—',
                'KM terakhir' => $serviceRequest->last_km === null ? '—' : number_format($serviceRequest->last_km).' km',
                'Departemen' => $serviceRequest->department ?: '—',
                'Keluhan' => $serviceRequest->complaint,
                'Status persetujuan' => $this->requestStatus($serviceRequest->servis_request_status),
                'Status servis' => $this->serviceStatus($serviceRequest->servis_status),
                ...($serviceRequest->servis_status === 'dibatalkan' ? [
                    'Alasan pembatalan' => $serviceRequest->cancel_reason ?: '—',
                    'Tanggal pembatalan' => $this->formatDate($serviceRequest->cancelled_at),
                ] : []),
                'Catatan' => $serviceRequest->note ?: '—',
                'Tanggal diposting' => $this->formatDate($serviceRequest->posted_at),
                'Diposting oleh' => $serviceRequest->poster_name ?: '—',
            ];

            $sections = ['Work order terkait' => DB::table('work_orders')
                ->where('request_number', $record)
                ->orderBy('created_at')
                ->get(['wo_number', 'created_at', 'wo_status_approval', 'wo_status'])
                ->map(fn ($wo): array => [
                    'Nomor WO' => $wo->wo_number,
                    'Tanggal dibuat' => $this->formatDate($wo->created_at),
                    'Approval' => $this->workOrderApprovalStatus($wo->wo_status_approval),
                    'Status kerja' => $this->workOrderStatus($wo->wo_status),
                ])->all()];
        } else {
            $workOrder = DB::table('work_orders as wo')
                ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
                ->join('vehicles as vehicle', 'vehicle.id_vehicle', '=', 'sr.id_vehicle')
                ->leftJoin('drivers as driver', 'driver.id_driver', '=', 'vehicle.id_driver')
                ->where('wo.wo_number', $record)
                ->first([
                    'wo.wo_number', 'wo.request_number', 'wo.created_at', 'wo.wo_status_approval', 'wo.wo_status',
                    'wo.cancel_reason', 'wo.cancelled_at',
                    'sr.driver_name', 'sr.last_km', 'sr.complaint', 'sr.department',
                    'vehicle.plat_kendaraan', 'vehicle.nomor_body', 'vehicle.merek_kendaraan',
                    'driver.nama_driver as current_driver_name',
                ]);
            abort_if($workOrder === null, 404);

            $title = 'Detail Work Order';
            $details = [
                'Nomor work order' => $workOrder->wo_number,
                'Tanggal dibuat' => $this->formatDate($workOrder->created_at),
                'Status approval' => $this->workOrderApprovalStatus($workOrder->wo_status_approval),
                'Status work order' => $this->workOrderStatus($workOrder->wo_status),
                ...($workOrder->wo_status === 'cancelled' ? [
                    'Alasan pembatalan' => $workOrder->cancel_reason ?: '—',
                    'Tanggal pembatalan' => $this->formatDate($workOrder->cancelled_at),
                ] : []),
                'Nomor pengajuan' => $workOrder->request_number,
                'Kendaraan' => $workOrder->merek_kendaraan,
                'Nomor polisi' => $workOrder->plat_kendaraan,
                'Nomor body' => $workOrder->nomor_body,
                'Driver pada pengajuan' => $workOrder->driver_name ?: '—',
                'Driver kendaraan saat ini' => $workOrder->current_driver_name ?: '—',
                'KM terakhir' => $workOrder->last_km === null ? '—' : number_format($workOrder->last_km).' km',
                'Departemen' => $workOrder->department ?: '—',
                'Keluhan' => $workOrder->complaint,
            ];

            $items = DB::table('work_order_items as woi')
                ->join('items as item', 'item.code_item', '=', 'woi.code_item')
                ->where('woi.wo_number', $record)
                ->orderBy('item.nama_item')
                ->get(['woi.code_item', 'item.nama_item', 'item.satuan_item', 'woi.serial_number', 'woi.quantity'])
                ->map(fn ($item): array => [
                    'Kode item' => $item->code_item,
                    'Nama item' => $item->nama_item,
                    'Nomor serial' => $item->serial_number ?: '—',
                    'Jumlah' => number_format($item->quantity).' '.$item->satuan_item,
                ])->all();

            $approvals = DB::table('approval as approval')
                ->leftJoin('users as accounting', 'accounting.id_user', '=', 'approval.accounting_id')
                ->where('approval.wo_number', $record)
                ->orderByDesc('approval.decided_at')
                ->get(['approval.approval_decision', 'approval.alasan', 'approval.decided_at', 'accounting.username'])
                ->map(fn ($approval): array => [
                    'Keputusan' => $this->workOrderApprovalStatus($approval->approval_decision),
                    'Tanggal keputusan' => $this->formatDate($approval->decided_at),
                    'Diputuskan oleh' => $approval->username ?: '—',
                    'Alasan' => $approval->alasan ?: '—',
                ])->all();

            $revisions = DB::table('work_order_revisions as revision')
                ->leftJoin('users as decider', 'decider.id_user', '=', 'revision.decided_by')
                ->where('revision.wo_number', $record)
                ->orderBy('revision.revision_no')
                ->get(['revision.revision_no', 'revision.items', 'revision.alasan', 'revision.decided_at', 'decider.username'])
                ->map(fn ($revision): array => [
                    'Revisi' => '#'.$revision->revision_no.' (ditolak)',
                    'Tanggal ditolak' => $this->formatDate($revision->decided_at),
                    'Ditolak oleh' => $revision->username ?: '—',
                    'Alasan' => $revision->alasan ?: '—',
                    'Suku cadang saat itu' => collect(json_decode($revision->items, true) ?: [])
                        ->map(fn (array $line): string => $line['code_item'].' × '.$line['quantity'].($line['serial_number'] ? ' (SN '.$line['serial_number'].')' : ''))
                        ->implode(', ') ?: '—',
                ])->all();

            $attachments = DB::table('attachments')->where('wo_number', $record)
                ->whereNotNull('file_path')->orderBy('id')->get(['id', 'file_path'])
                ->map(function ($attachment) use ($record): array {
                    $filename = basename($attachment->file_path);
                    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    $isImage = in_array($extension, ['jpg', 'jpeg', 'png'], true);

                    return [
                        'id' => $attachment->id,
                        'name' => $filename,
                        'is_image' => $isImage,
                        'exists' => Storage::disk(config('filesystems.default'))->exists($attachment->file_path),
                        'url' => route('reports.work-order-attachment', [
                            'workOrder' => $record,
                            'attachment' => $attachment->id,
                        ]),
                        'download_url' => route('reports.work-order-attachment', [
                            'workOrder' => $record,
                            'attachment' => $attachment->id,
                            'download' => 1,
                        ]),
                    ];
                })->all();

            $sections = [
                'Suku cadang' => $items,
                'Riwayat approval' => $approvals,
                'Riwayat revisi (versi yang ditolak)' => $revisions,
                'Lampiran' => $attachments,
            ];
        }

        return view('reports.detail', compact('report', 'title', 'details', 'sections'));
    }

    public function workOrderAttachment(Request $request, string $workOrder, int $attachment)
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $record = DB::table('attachments')
            ->where('id', $attachment)
            ->where('wo_number', $workOrder)
            ->first(['file_path']);
        abort_if($record === null || ! $record->file_path, 404);

        $disk = Storage::disk(config('filesystems.default'));
        abort_unless($disk->exists($record->file_path), 404);

        $filename = basename($record->file_path);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeType = MimeTypes::getDefault()->getMimeTypes($extension)[0] ?? 'application/octet-stream';
        if ($request->boolean('download')) {
            return response()->streamDownload(function () use ($disk, $record): void {
                $stream = $disk->readStream($record->file_path);
                abort_if($stream === false, 404);
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }, $filename, ['Content-Type' => $mimeType]);
        }

        abort_unless(str_starts_with($mimeType, 'image/'), 404);

        return response()->stream(function () use ($disk, $record): void {
            $stream = $disk->readStream($record->file_path);
            abort_if($stream === false, 404);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'stock_from' => ['nullable', 'date_format:Y-m-d'],
            'stock_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:stock_from'],
            'stock_search' => ['nullable', 'string', 'max:100'],
            'service_from' => ['nullable', 'date_format:Y-m-d'],
            'service_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:service_from'],
            'service_search' => ['nullable', 'string', 'max:100'],
            'work_order_from' => ['nullable', 'date_format:Y-m-d'],
            'work_order_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:work_order_from'],
            'work_order_search' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function filterValues(array $filters, string $prefix): array
    {
        $from = $filters[$prefix.'_from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters[$prefix.'_to'] ?? now()->toDateString();

        if ($from > $to) {
            throw ValidationException::withMessages([$prefix.'_from' => 'Tanggal awal tidak boleh melewati tanggal akhir.']);
        }

        return [
            'from' => $from,
            'to' => $to,
            'search' => trim($filters[$prefix.'_search'] ?? ''),
        ];
    }

    private function filterPrefix(string $report): string
    {
        return match ($report) {
            'stock-movements' => 'stock',
            'service-requests' => 'service',
            'work-orders' => 'work_order',
        };
    }

    private function stockMovementQuery(array $filters)
    {
        $recorded = DB::table('stock_movements as sm')->select(
            'sm.id_sm', 'sm.created_at', 'sm.quantity_status', 'sm.quantity',
            'sm.code_item', 'sm.serial_number', 'sm.wo_number', 'sm.return_reason',
            DB::raw("'manual' as movement_source"),
        );

        $workOrderUsage = DB::table('work_order_items as woi')
            ->join('work_orders as wo', 'wo.wo_number', '=', 'woi.wo_number')
            ->where('wo.wo_status', 'finished')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('stock_movements as existing')
                    ->whereColumn('existing.wo_number', 'woi.wo_number')
                    ->whereColumn('existing.code_item', 'woi.code_item')
                    ->where('existing.quantity_status', 'out')
                    ->whereColumn('existing.quantity', 'woi.quantity')
                    ->where(function ($query): void {
                        $query->whereColumn('existing.serial_number', 'woi.serial_number')
                            ->orWhere(function ($query): void {
                                $query->whereNull('existing.serial_number')
                                    ->whereNull('woi.serial_number');
                            });
                    });
            })
            ->select(
                'woi.id_wo_item as id_sm',
                'wo.created_at',
                DB::raw("'out' as quantity_status"),
                'woi.quantity',
                'woi.code_item',
                'woi.serial_number',
                'woi.wo_number',
                DB::raw('NULL as return_reason'),
                DB::raw("'work-order' as movement_source"),
            );

        $allMovements = $recorded->unionAll($workOrderUsage);

        return DB::query()->fromSub($allMovements, 'movement')
            ->join('items as item', 'item.code_item', '=', 'movement.code_item')
            ->leftJoin('work_orders as wo', 'wo.wo_number', '=', 'movement.wo_number')
            ->whereBetween('movement.created_at', [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('item.code_item', 'like', $search)
                        ->orWhere('item.nama_item', 'like', $search)
                        ->orWhere('movement.serial_number', 'like', $search)
                        ->orWhere('movement.wo_number', 'like', $search);
                });
            })
            ->select(
                'movement.id_sm',
                'movement.created_at',
                'movement.quantity_status',
                'movement.quantity',
                'movement.code_item',
                'movement.serial_number',
                'movement.wo_number',
                'movement.return_reason',
                'movement.movement_source',
                'item.nama_item',
                'item.satuan_item',
            );
    }

    private function serviceRequestQuery(array $filters)
    {
        return DB::table('service_requests as sr')
            ->join('vehicles as vehicle', 'vehicle.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('users as creator', 'creator.id_user', '=', 'sr.created_by')
            ->whereBetween('sr.created_at', [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('sr.request_number', 'like', $search)
                        ->orWhere('vehicle.plat_kendaraan', 'like', $search)
                        ->orWhere('vehicle.merek_kendaraan', 'like', $search)
                        ->orWhere('sr.department', 'like', $search)
                        ->orWhere('sr.complaint', 'like', $search)
                        ->orWhere('creator.username', 'like', $search);
                });
            })
            ->select(
                'sr.request_number',
                'sr.created_at',
                'sr.department',
                'sr.complaint',
                'sr.servis_request_status',
                'sr.servis_status',
                'vehicle.plat_kendaraan',
                'vehicle.merek_kendaraan',
                'creator.username as creator_name',
            );
    }

    private function workOrderQuery(array $filters)
    {
        return DB::table('work_orders as wo')
            ->join('service_requests as sr', 'sr.request_number', '=', 'wo.request_number')
            ->join('vehicles as vehicle', 'vehicle.id_vehicle', '=', 'sr.id_vehicle')
            ->whereBetween('wo.created_at', [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('wo.wo_number', 'like', $search)
                        ->orWhere('wo.request_number', 'like', $search)
                        ->orWhere('vehicle.plat_kendaraan', 'like', $search)
                        ->orWhere('sr.complaint', 'like', $search);
                });
            })
            ->select(
                'wo.wo_number',
                'wo.request_number',
                'wo.created_at',
                'wo.wo_status_approval',
                'wo.wo_status',
                'sr.complaint',
                'vehicle.plat_kendaraan',
                'vehicle.merek_kendaraan',
            );
    }

    private function exportRows(string $report, array $filters): array
    {
        if ($report === 'stock-movements') {
            $records = $this->stockMovementQuery($filters)->orderBy('movement.created_at')->get();

            return [
                'Laporan Pergerakan Stok',
                ['Tanggal', 'Jenis', 'Kode item', 'Nama item', 'Nomor serial', 'Jumlah', 'Work order'],
                $records->map(fn ($row): array => [
                    $this->formatDate($row->created_at),
                    $row->movement_source === 'work-order' ? 'Penggunaan WO' : $this->movementType($row->quantity_status),
                    $row->code_item,
                    $row->nama_item,
                    $row->serial_number,
                    number_format($row->quantity).' '.($row->satuan_item ?: 'unit'),
                    $row->wo_number,
                ])->all(),
            ];
        }

        if ($report === 'service-requests') {
            $records = $this->serviceRequestQuery($filters)->orderBy('sr.created_at')->get();

            return [
                'Laporan Pengajuan Servis',
                ['Tanggal', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Departemen', 'Keluhan', 'Status persetujuan', 'Status servis', 'Dibuat oleh'],
                $records->map(fn ($row): array => [
                    $this->formatDate($row->created_at),
                    $row->request_number,
                    $row->merek_kendaraan,
                    $row->plat_kendaraan,
                    $row->department,
                    $row->complaint,
                    $this->requestStatus($row->servis_request_status),
                    $this->serviceStatus($row->servis_status),
                    $row->creator_name,
                ])->all(),
            ];
        }

        $records = $this->workOrderQuery($filters)->orderBy('wo.created_at')->get();

        return [
            'Laporan Work Order',
            ['Tanggal dibuat', 'Nomor work order', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Keluhan', 'Status approval', 'Status work order'],
            $records->map(fn ($row): array => [
                $this->formatDate($row->created_at),
                $row->wo_number,
                $row->request_number,
                $row->merek_kendaraan,
                $row->plat_kendaraan,
                $row->complaint,
                $this->workOrderApprovalStatus($row->wo_status_approval),
                $this->workOrderStatus($row->wo_status),
            ])->all(),
        ];
    }

    private function movementType(string $type): string
    {
        return match ($type) {
            'out' => 'Keluar',
            'returned' => 'Dikembalikan',
            default => $type,
        };
    }

    private function workOrderApprovalStatus(string $status): string
    {
        return match ($status) {
            'draft' => 'Draft',
            'submitted' => 'Menunggu approval',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => $status,
        };
    }

    private function workOrderStatus(string $status): string
    {
        return match ($status) {
            'proccessed' => 'Dalam proses',
            'finished' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $status,
        };
    }

    private function serviceStatus(string $status): string
    {
        return match ($status) {
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => 'Proses',
        };
    }

    private function requestStatus(string $status): string
    {
        return match ($status) {
            'draft' => 'Draft',
            'diajukan' => 'Menunggu persetujuan',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            default => $status,
        };
    }

    private function formatDate(?string $date): string
    {
        return $date ? Carbon::parse($date)->format('d-m-Y H:i') : '-';
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'".$value : $value;
    }

    private function makePdf(string $title, array $lines): string
    {
        $pages = array_chunk(array_map(fn (string $line): string => $this->pdfText($line), $lines), 52);
        if ($pages === []) {
            $pages = [[]];
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pageReferences = [];

        foreach ($pages as $index => $pageLines) {
            $pageObject = 4 + ($index * 2);
            $contentObject = $pageObject + 1;
            $pageReferences[] = $pageObject.' 0 R';
            $content = "BT\n/F1 8 Tf\n40 800 Td\n12 TL\n";
            foreach ($pageLines as $line) {
                $content .= '('.$this->escapePdf($line).") Tj\nT*\n";
            }
            $content .= 'ET';
            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentObject.' 0 R >>';
            $objects[$contentObject] = '<< /Length '.strlen($content).">>\nstream\n".$content."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pages).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($number = 1; $number < $size; $number++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function pdfText(string $text): string
    {
        $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) : false;
        $text = $ascii !== false ? $ascii : preg_replace('/[^\x20-\x7E]/', '?', $text);

        return preg_replace('/[\x00-\x1F\x7F]/', ' ', $text);
    }

    private function escapePdf(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
