<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stock movements are a read-only ledger. "out" rows are written only when a work
 * order is completed (CompleteWorkOrderService); returns are the only manual entry.
 */
class StockMovementController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->can('stock-movements.view'), 403);
        $movements = DB::table('stock_movements as movement')
            ->join('items', 'items.code_item', '=', 'movement.code_item')
            ->select(
                'movement.id_sm',
                'movement.wo_number',
                'movement.code_item',
                'movement.serial_number',
                'movement.quantity_status as tipe',
                'movement.quantity as qty',
                'movement.created_at',
                'items.nama_item',
                'items.satuan_item',
            )
            ->orderByDesc('movement.created_at')
            ->orderByDesc('movement.id_sm')
            ->paginate(20);

        $movementCounts = DB::table('stock_movements')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN quantity_status = 'in' THEN quantity ELSE 0 END), 0) as stock_in,
                COALESCE(SUM(CASE WHEN quantity_status = 'out' THEN quantity ELSE 0 END), 0) as stock_out,
                COALESCE(SUM(CASE WHEN quantity_status = 'returned' THEN quantity ELSE 0 END), 0) as stock_returned
            ")
            ->first();

        return view('stock.movements.index', compact('movements', 'movementCounts'));
    }

    public function returns(): View
    {
        abort_unless(auth()->user()->can('stock-movements.view'), 403);

        $workOrders = DB::table('work_orders')
            ->where('wo_status_approval', 'approved')
            ->whereNull('cancelled_at')
            ->orderByDesc('wo_number')
            ->limit(200)
            ->get(['wo_number', 'request_number']);
        $returns = DB::table('stock_movements as movement')
            ->join('items', 'items.code_item', '=', 'movement.code_item')
            ->leftJoin('work_orders', 'work_orders.wo_number', '=', 'movement.wo_number')
            ->where('movement.quantity_status', 'returned')
            ->select(
                'movement.id_sm', 'movement.wo_number', 'movement.code_item', 'movement.serial_number',
                'movement.quantity', 'movement.created_at', 'items.nama_item', 'items.satuan_item',
                'movement.return_reason',
                'work_orders.request_number',
            )
            ->orderByDesc('movement.created_at')
            ->paginate(20);

        return view('stock.movements.returns', compact('workOrders', 'returns'));
    }

    /** Parts of a completed work order that can still be returned, with the remaining quantity. */
    public function returnableItems(string $workOrder)
    {
        abort_unless(auth()->user()->can('stock-movements.view'), 403);

        $record = DB::table('work_orders')->where('wo_number', $workOrder)->first(['wo_status_approval', 'cancelled_at']);
        abort_if($record === null, 404);
        if ($record->wo_status_approval !== 'approved' || $record->cancelled_at !== null) {
            return response()->json([]);
        }

        $issued = DB::table('stock_movements as issued')
            ->join('items', 'items.code_item', '=', 'issued.code_item')
            ->where('issued.wo_number', $workOrder)
            ->where('issued.quantity_status', 'out')
            ->orderBy('items.nama_item')
            ->get([
                'issued.code_item', 'issued.serial_number', 'issued.quantity',
                'items.nama_item', 'items.satuan_item', 'items.is_serialized',
            ]);
        $returned = DB::table('stock_movements')
            ->where('wo_number', $workOrder)
            ->where('quantity_status', 'returned')
            ->get(['code_item', 'serial_number', 'quantity']);

        $items = $issued->map(function (object $line) use ($returned): object {
            $alreadyReturned = $line->serial_number !== null
                ? $returned->where('code_item', $line->code_item)->where('serial_number', $line->serial_number)->sum('quantity')
                : $returned->where('code_item', $line->code_item)->whereNull('serial_number')->sum('quantity');
            $line->quantity = (int) $line->quantity - (int) $alreadyReturned;

            return $line;
        })->filter(fn (object $line): bool => $line->quantity > 0)->values();

        return response()->json($items);
    }

    /**
     * Record a return for a completed work order. A returned serialized unit becomes
     * available again; non-serialized items only get a reporting row.
     */
    public function storeReturn(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('stock-movements.create'), 403);

        $validated = $request->validateWithBag('return', [
            'wo_number' => ['required', 'string', 'max:20', Rule::exists('work_orders', 'wo_number')],
            'code_item' => ['required', 'string', Rule::exists('items', 'code_item')],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'serial_number' => ['nullable', 'string', 'max:30'],
            'return_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated): void {
            $workOrder = DB::table('work_orders')->where('wo_number', $validated['wo_number'])->lockForUpdate()->first(['wo_status_approval', 'cancelled_at']);
            if ($workOrder === null || $workOrder->wo_status_approval !== 'approved' || $workOrder->cancelled_at !== null) {
                $this->fail('wo_number', 'Retur hanya dapat dicatat untuk work order yang sudah selesai.');
            }

            $item = DB::table('items')->where('code_item', $validated['code_item'])->lockForUpdate()->first(['code_item', 'is_serialized', 'stock']);
            $serial = $validated['serial_number'] ?? null;
            $quantity = (int) $validated['quantity'];

            if ($item->is_serialized) {
                $this->returnSerializedUnit($validated, $item, $serial, $quantity);
            } else {
                if ($serial !== null && $serial !== '') {
                    $this->fail('serial_number', 'Suku cadang tanpa nomor seri tidak perlu mengisi nomor serial.');
                }
                $this->assertQuantityWithinIssued($validated, $quantity);
                $serial = null;
            }

            DB::table('stock_movements')->insert([
                'wo_number' => $validated['wo_number'],
                'code_item' => $validated['code_item'],
                'serial_number' => $serial,
                'quantity_status' => 'returned',
                'quantity' => $quantity,
                'return_reason' => $validated['return_reason'],
                'created_at' => now(),
            ]);
        });

        AuditLog::record('stock_movement.returned', 'work_order', $validated['wo_number'], 'success', [
            'code_item' => $validated['code_item'],
            'quantity' => (int) $validated['quantity'],
        ]);

        return redirect()->route('stock-returns.index')->with('success', 'Retur suku cadang berhasil dicatat.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function returnSerializedUnit(array $validated, object $item, ?string $serial, int $quantity): void
    {
        if ($serial === null || $serial === '' || $quantity !== 1) {
            $this->fail('serial_number', 'Suku cadang berserial wajib mencantumkan nomor serial dan jumlahnya harus 1.');
        }

        $wasIssued = DB::table('stock_movements')
            ->where('wo_number', $validated['wo_number'])
            ->where('code_item', $validated['code_item'])
            ->where('serial_number', $serial)
            ->where('quantity_status', 'out')
            ->exists();
        if (! $wasIssued) {
            $this->fail('serial_number', 'Nomor serial ini tidak tercatat dipakai pada work order tersebut.');
        }

        $alreadyReturned = DB::table('stock_movements')
            ->where('wo_number', $validated['wo_number'])
            ->where('serial_number', $serial)
            ->where('quantity_status', 'returned')
            ->exists();
        if ($alreadyReturned) {
            $this->fail('serial_number', 'Nomor serial ini sudah pernah diretur.');
        }

        $restored = DB::table('item_units')
            ->where('serial_number', $serial)
            ->where('code_item', $validated['code_item'])
            ->where('status', 'used')
            ->update(['status' => 'available']);
        if ($restored !== 1) {
            $this->fail('serial_number', 'Unit serial tidak berstatus terpakai sehingga tidak dapat diretur.');
        }

        DB::table('items')->where('code_item', $validated['code_item'])->update([
            'stock' => (int) $item->stock + 1,
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertQuantityWithinIssued(array $validated, int $quantity): void
    {
        $totals = DB::table('stock_movements')
            ->where('wo_number', $validated['wo_number'])
            ->where('code_item', $validated['code_item'])
            ->whereNull('serial_number')
            ->selectRaw("COALESCE(SUM(CASE WHEN quantity_status = 'out' THEN quantity ELSE 0 END), 0) as issued")
            ->selectRaw("COALESCE(SUM(CASE WHEN quantity_status = 'returned' THEN quantity ELSE 0 END), 0) as returned")
            ->first();

        $remaining = (int) $totals->issued - (int) $totals->returned;
        if ($remaining <= 0) {
            $this->fail('quantity', 'Suku cadang ini tidak tercatat dipakai pada work order tersebut atau sudah diretur seluruhnya.');
        }
        if ($quantity > $remaining) {
            $this->fail('quantity', "Jumlah retur melebihi sisa yang dapat diretur ({$remaining}).");
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message])->errorBag('return');
    }
}
