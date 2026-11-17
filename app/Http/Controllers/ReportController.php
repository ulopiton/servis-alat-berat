<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORTS = ['stock-movements', 'service-requests', 'work-orders'];

    public function index(): View
    {
        return view('reports.index');
    }

    public function show(Request $request, string $report): View
    {
        abort_unless(in_array($report, self::REPORTS, true), 404);

        $prefix = $this->filterPrefix($report);
        $filters = $this->filterValues($this->validatedFilters($request), $prefix);

        [$title, $description, $searchPlaceholder, $columns, $query] = match ($report) {
            'stock-movements' => [
                'Laporan Pergerakan Stok',
                'Riwayat stok masuk, keluar, dan pengembalian.',
                'Kode, nama item, serial, atau work order',
                ['Tanggal', 'Jenis', 'Kode item', 'Nama item', 'Nomor serial', 'Jumlah', 'Work order'],
                $this->stockMovementQuery($filters)
                    ->orderByDesc('movement.created_at')
                    ->orderByDesc('movement.id_sm')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        'Tanggal' => $this->formatDate($row->created_at),
                        'Jenis' => $this->movementType($row->tipe),
                        'Kode item' => $row->code_item,
                        'Nama item' => $row->nama_item,
                        'Nomor serial' => $row->serial_number ?: '—',
                        'Jumlah' => number_format($row->qty),
                        'Work order' => $row->wo_number ?: '—',
                    ]),
            ],
            'service-requests' => [
                'Laporan Pengajuan Servis',
                'Pengajuan kendaraan, status persetujuan, dan status servis.',
                'Nomor pengajuan, kendaraan, departemen, atau keluhan',
                ['Tanggal', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Departemen', 'Keluhan', 'Status persetujuan', 'Status servis', 'Dibuat oleh'],
                $this->serviceRequestQuery($filters)
                    ->orderByDesc('sr.created_at')
                    ->orderByDesc('sr.request_number')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        'Tanggal' => $this->formatDate($row->created_at),
                        'Nomor pengajuan' => $row->request_number,
                        'Kendaraan' => $row->merek_kendaraan,
                        'Nomor polisi' => $row->plat_kendaraan,
                        'Departemen' => $row->department ?: '—',
                        'Keluhan' => $row->complaint ?: '—',
                        'Status persetujuan' => $this->requestStatus($row->servis_request_status),
                        'Status servis' => $row->servis_status === 'selesai' ? 'Selesai' : 'Proses',
                        'Dibuat oleh' => $row->creator_name ?: '—',
                    ]),
            ],
            'work-orders' => [
                'Laporan Work Order',
                'Work order, kendaraan, mekanik, dan penyelesaian servis.',
                'Nomor WO, nomor pengajuan, kendaraan, atau mekanik',
                ['Tanggal mulai', 'Nomor work order', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Keluhan', 'Mekanik', 'Status', 'Tanggal selesai', 'Diselesaikan oleh'],
                $this->workOrderQuery($filters)
                    ->orderByRaw('COALESCE(wo.started_at, sr.created_at) DESC')
                    ->orderByDesc('wo.wo_number')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn ($row): array => [
                        'Tanggal mulai' => $this->formatDate($row->started_at ?? $row->request_created_at),
                        'Nomor work order' => $row->wo_number,
                        'Nomor pengajuan' => $row->request_number,
                        'Kendaraan' => $row->merek_kendaraan,
                        'Nomor polisi' => $row->plat_kendaraan,
                        'Keluhan' => $row->complaint ?: '—',
                        'Mekanik' => $row->mechanic_name,
                        'Status' => $row->status === 'completed' ? 'Selesai' : 'Dalam proses',
                        'Tanggal selesai' => $this->formatDate($row->completed_at),
                        'Diselesaikan oleh' => $row->completer_name ?: '—',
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

    public function export(Request $request, string $report, string $format): StreamedResponse|\Illuminate\Http\Response
    {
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
        return DB::table('stock_movements as movement')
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
                'movement.tipe',
                'movement.qty',
                'movement.code_item',
                'movement.serial_number',
                'movement.wo_number',
                'item.nama_item',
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
            ->join('mechanics as mechanic', 'mechanic.id_mechanic', '=', 'wo.mechanic_name')
            ->leftJoin('users as completer', 'completer.id_user', '=', 'wo.completed_by')
            ->whereRaw('COALESCE(wo.started_at, sr.created_at) BETWEEN ? AND ?', [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('wo.wo_number', 'like', $search)
                        ->orWhere('wo.request_number', 'like', $search)
                        ->orWhere('vehicle.plat_kendaraan', 'like', $search)
                        ->orWhere('sr.complaint', 'like', $search)
                        ->orWhere('mechanic.mechanic_name', 'like', $search);
                });
            })
            ->select(
                'wo.wo_number',
                'wo.request_number',
                'wo.started_at',
                'wo.completed_at',
                'wo.status',
                'sr.created_at as request_created_at',
                'sr.complaint',
                'vehicle.plat_kendaraan',
                'vehicle.merek_kendaraan',
                'mechanic.mechanic_name',
                'completer.username as completer_name',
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
                    $this->movementType($row->tipe),
                    $row->code_item,
                    $row->nama_item,
                    $row->serial_number,
                    $row->qty,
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
                    $row->servis_status === 'selesai' ? 'Selesai' : 'Proses',
                    $row->creator_name,
                ])->all(),
            ];
        }

        $records = $this->workOrderQuery($filters)->orderByRaw('COALESCE(wo.started_at, sr.created_at)')->get();

        return [
            'Laporan Work Order',
            ['Tanggal mulai', 'Nomor work order', 'Nomor pengajuan', 'Kendaraan', 'Nomor polisi', 'Keluhan', 'Mekanik', 'Status', 'Tanggal selesai', 'Diselesaikan oleh'],
            $records->map(fn ($row): array => [
                $this->formatDate($row->started_at ?? $row->request_created_at),
                $row->wo_number,
                $row->request_number,
                $row->merek_kendaraan,
                $row->plat_kendaraan,
                $row->complaint,
                $row->mechanic_name,
                $row->status === 'completed' ? 'Selesai' : 'Dalam proses',
                $this->formatDate($row->completed_at),
                $row->completer_name,
            ])->all(),
        ];
    }

    private function movementType(string $type): string
    {
        return match ($type) {
            'in' => 'Masuk',
            'out' => 'Keluar',
            'returned' => 'Dikembalikan',
            default => $type,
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
