<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['day', 'week', 'month'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'approval' => ['nullable', Rule::in(['all', 'draft', 'diajukan', 'diterima', 'ditolak'])],
        ]);

        $period = $filters['period'] ?? 'month';
        $approval = $filters['approval'] ?? 'all';
        $selectedDate = Carbon::createFromFormat('Y-m-d', $filters['date'] ?? now()->toDateString());

        [$start, $end, $labels] = $this->periodRange($period, $selectedDate);
        $bucketCount = count($labels);
        $stockIn = array_fill(0, $bucketCount, 0);
        $stockOut = array_fill(0, $bucketCount, 0);
        $requestTrend = array_fill(0, $bucketCount, 0);

        $stockRows = DB::table('stock_movements')
            ->whereIn('tipe', ['in', 'out'])
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'tipe', 'qty']);

        foreach ($stockRows as $row) {
            $bucket = $this->bucketIndex(Carbon::parse($row->created_at), $period, $start);
            if ($bucket !== null) {
                if ($row->tipe === 'in') {
                    $stockIn[$bucket] += (int) $row->qty;
                } else {
                    $stockOut[$bucket] += (int) $row->qty;
                }
            }
        }

        $serviceRequests = DB::table('service_requests')
            ->whereBetween('created_at', [$start, $end])
            ->when($approval !== 'all', fn ($query) => $query->where('servis_request_status', $approval))
            ->get(['servis_request_status', 'servis_status', 'created_at']);

        $acceptedRequests = 0;
        $processingServices = 0;
        $completedServices = 0;

        foreach ($serviceRequests as $serviceRequest) {
            $bucket = $this->bucketIndex(Carbon::parse($serviceRequest->created_at), $period, $start);
            if ($bucket !== null) {
                $requestTrend[$bucket]++;
            }

            if ($serviceRequest->servis_request_status === 'diterima') {
                $acceptedRequests++;

                if ($serviceRequest->servis_status === 'proses') {
                    $processingServices++;
                } elseif ($serviceRequest->servis_status === 'selesai') {
                    $completedServices++;
                }
            }
        }

        $inventory = DB::table('items')
            ->selectRaw('COUNT(*) as total_items')
            ->selectRaw('COALESCE(SUM(stock), 0) as total_stock')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= reserved_stock THEN 1 ELSE 0 END), 0) as low_stock')
            ->first();

        $periodLabel = match ($period) {
            'day' => $selectedDate->format('d M Y'),
            'week' => $start->format('d M').' – '.$end->format('d M Y'),
            default => $selectedDate->format('F Y'),
        };

        $chartPoints = [
            'stockIn' => $this->linePoints($stockIn),
            'stockOut' => $this->linePoints($stockOut),
            'requests' => $this->linePoints($requestTrend),
        ];

        return view('dashboard', [
            'period' => $period,
            'approval' => $approval,
            'selectedDate' => $selectedDate->toDateString(),
            'periodLabel' => $periodLabel,
            'labels' => $labels,
            'inventory' => $inventory,
            'requestCount' => $serviceRequests->count(),
            'acceptedRequests' => $acceptedRequests,
            'processingServices' => $processingServices,
            'completedServices' => $completedServices,
            'stockInTotal' => array_sum($stockIn),
            'stockOutTotal' => array_sum($stockOut),
            'stockIn' => $stockIn,
            'stockOut' => $stockOut,
            'requestTrend' => $requestTrend,
            'chartPoints' => $chartPoints,
        ]);
    }

    private function periodRange(string $period, Carbon $selectedDate): array
    {
        if ($period === 'day') {
            return [
                $selectedDate->copy()->startOfDay(),
                $selectedDate->copy()->endOfDay(),
                array_map(static fn (int $hour): string => sprintf('%02d', $hour), range(0, 23)),
            ];
        }

        if ($period === 'week') {
            $start = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addDays(6)->endOfDay();

            return [$start, $end, ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']];
        }

        $start = $selectedDate->copy()->startOfMonth();
        $end = $selectedDate->copy()->endOfMonth();

        return [$start, $end, array_map(static fn (int $day): string => (string) $day, range(1, $end->day))];
    }

    private function bucketIndex(Carbon $date, string $period, Carbon $start): ?int
    {
        if ($period === 'day') {
            return $date->hour;
        }

        if ($period === 'week') {
            return $start->copy()->startOfDay()->diffInDays($date->copy()->startOfDay());
        }

        return $date->day - 1;
    }

    private function linePoints(array $values): string
    {
        $max = max($values ?: [0]);
        $lastIndex = max(1, count($values) - 1);

        return collect($values)->map(function (int $value, int $index) use ($max, $lastIndex): string {
            $x = 20 + ($index / $lastIndex * 960);
            $y = 180 - ($max > 0 ? ($value / $max * 150) : 0);

            return round($x, 2).','.round($y, 2);
        })->implode(' ');
    }
}
