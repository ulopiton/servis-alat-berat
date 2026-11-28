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
            'approval' => ['nullable', Rule::in(['all', 'draft', 'submitted', 'approved', 'rejected'])],
        ]);

        $period = $filters['period'] ?? 'month';
        $approval = $filters['approval'] ?? 'all';
        $selectedDate = Carbon::createFromFormat('Y-m-d', $filters['date'] ?? now()->toDateString());

        [$start, $end, $labels] = $this->periodRange($period, $selectedDate);
        $bucketCount = count($labels);
        $stockOut = array_fill(0, $bucketCount, 0);
        $returns = array_fill(0, $bucketCount, 0);
        $requestTrend = array_fill(0, $bucketCount, 0);

        $stockRows = DB::table('stock_movements')
            ->whereIn('quantity_status', ['out', 'returned'])
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'quantity_status', 'quantity']);

        foreach ($stockRows as $row) {
            $bucket = $this->bucketIndex(Carbon::parse($row->created_at), $period, $start);
            if ($bucket !== null) {
                if ($row->quantity_status === 'returned') {
                    $returns[$bucket] += (int) $row->quantity;
                } else {
                    $stockOut[$bucket] += (int) $row->quantity;
                }
            }
        }

        $serviceRequests = DB::table('service_requests as sr')
            ->whereBetween('sr.created_at', [$start, $end])
            ->when($approval !== 'all', fn ($query) => $query->whereExists(function ($query) use ($approval): void {
                $query->selectRaw('1')->from('work_orders as wo')
                    ->whereColumn('wo.request_number', 'sr.request_number')
                    ->where('wo.wo_status_approval', $approval);
            }))
            ->get(['sr.servis_status', 'sr.created_at']);

        $processingServices = 0;
        $completedServices = 0;

        foreach ($serviceRequests as $serviceRequest) {
            $bucket = $this->bucketIndex(Carbon::parse($serviceRequest->created_at), $period, $start);
            if ($bucket !== null) {
                $requestTrend[$bucket]++;
            }

            if ($serviceRequest->servis_status === 'proses') {
                $processingServices++;
            } elseif ($serviceRequest->servis_status === 'selesai') {
                $completedServices++;
            }
        }

        $inventory = (object) [
            'total_items' => DB::table('items')->count(),
            'serialized_units' => DB::table('item_units')->count(),
            'available_units' => DB::table('item_units')->where('status', 'available')->count(),
        ];

        $workOrderCounts = DB::table('work_orders')
            ->whereBetween('created_at', [$start, $end])
            ->where('wo_status', '!=', 'cancelled')
            ->selectRaw("SUM(CASE WHEN wo_status_approval = 'submitted' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN wo_status_approval = 'approved' THEN 1 ELSE 0 END) as approved")
            ->first();

        $periodLabel = match ($period) {
            'day' => $selectedDate->format('d M Y'),
            'week' => $start->format('d M').' – '.$end->format('d M Y'),
            default => $selectedDate->format('F Y'),
        };

        $chartPoints = [
            'stockOut' => $this->linePoints($stockOut),
            'returns' => $this->linePoints($returns),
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
            'processingServices' => $processingServices,
            'completedServices' => $completedServices,
            'pendingApprovals' => (int) ($workOrderCounts->pending ?? 0),
            'approvedWorkOrders' => (int) ($workOrderCounts->approved ?? 0),
            'serializedUnits' => $inventory->serialized_units,
            'availableUnits' => $inventory->available_units,
            'returnTotal' => array_sum($returns),
            'stockOutTotal' => array_sum($stockOut),
            'stockOut' => $stockOut,
            'returns' => $returns,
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
