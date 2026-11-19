<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(private readonly ItemUnitController $units) {}

    /** Record approved work order parts as outgoing stock when the work is completed. */
    public static function recordWorkOrderUsage(string $workOrder): void
    {
        $lines = DB::table('work_order_items')
            ->where('wo_number', $workOrder)
            ->get(['code_item', 'serial_number', 'quantity']);

        foreach ($lines as $line) {
            $alreadyRecorded = DB::table('stock_movements')
                ->where('wo_number', $workOrder)
                ->where('code_item', $line->code_item)
                ->where('quantity_status', 'out')
                ->where('quantity', $line->quantity)
                ->when($line->serial_number === null,
                    fn ($query) => $query->whereNull('serial_number'),
                    fn ($query) => $query->where('serial_number', $line->serial_number))
                ->exists();

            if (! $alreadyRecorded) {
                DB::table('stock_movements')->insert([
                    'wo_number' => $workOrder,
                    'code_item' => $line->code_item,
                    'serial_number' => $line->serial_number,
                    'quantity_status' => 'out',
                    'quantity' => $line->quantity,
                    'created_at' => now(),
                ]);
            }

            if ($line->serial_number !== null) {
                DB::table('item_units')->where('serial_number', $line->serial_number)
                    ->where('code_item', $line->code_item)->where('status', 'reserved')
                    ->update(['status' => 'used']);
            }
        }
    }

    public function index(): View
    {
        abort_unless(auth()->user()->can('stock-movements.view'), 403);
        $movements = $this->movementQuery()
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

        $itemColumns = ['code_item', 'nama_item', 'is_serialized', 'satuan_item'];
        $itemColumns[] = \Illuminate\Support\Facades\Schema::hasColumn('items', 'stock')
            ? 'stock'
            : DB::raw('0 as stock');
        $itemColumns[] = \Illuminate\Support\Facades\Schema::hasColumn('items', 'reserved_stock')
            ? 'reserved_stock'
            : DB::raw('0 as reserved_stock');
        $movementItems = DB::table('items')->orderBy('nama_item')->get($itemColumns);
        $workOrders = DB::table('work_orders')
            ->orderByDesc('wo_number')
            ->get(['wo_number', 'request_number']);

        return view('stock.movements.index', compact('movements', 'movementCounts', 'movementItems', 'workOrders'));
    }

    public function returns(): View
    {
        abort_unless(auth()->user()->can('stock-movements.view'), 403);

        $items = DB::table('items')->orderBy('nama_item')->get([
            'code_item', 'nama_item', 'is_serialized', 'satuan_item',
        ]);
        $workOrders = DB::table('work_orders')
            ->orderByDesc('wo_number')
            ->get(['wo_number', 'request_number']);
        $returns = DB::table('stock_movements as movement')
            ->join('items', 'items.code_item', '=', 'movement.code_item')
            ->leftJoin('work_orders', 'work_orders.wo_number', '=', 'movement.wo_number')
            ->where('movement.quantity_status', 'returned')
            ->select(
                'movement.id_sm', 'movement.wo_number', 'movement.code_item', 'movement.serial_number',
                'movement.quantity', 'movement.created_at', 'items.nama_item', 'items.satuan_item',
                'work_orders.request_number',
            )
            ->orderByDesc('movement.created_at')
            ->paginate(20);

        return view('stock.movements.returns', compact('items', 'workOrders', 'returns'));
    }

    /** Record a return for reporting only; this does not change stock or item-unit status. */
    public function storeReturn(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('stock-movements.create'), 403);

        $validated = $request->validateWithBag('return', [
            'wo_number' => ['required', 'string', 'max:20', Rule::exists('work_orders', 'wo_number')],
            'code_item' => ['required', 'string', Rule::exists('items', 'code_item')],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'serial_number' => ['nullable', 'string', 'max:30', Rule::exists('item_units', 'serial_number')],
        ]);

        $item = DB::table('items')->where('code_item', $validated['code_item'])->first([
            'code_item', 'is_serialized',
        ]);
        if ($item->is_serialized) {
            if (empty($validated['serial_number']) || (int) $validated['quantity'] !== 1) {
                throw ValidationException::withMessages([
                    'serial_number' => 'Suku cadang berserial wajib mencantumkan nomor serial dan jumlahnya harus 1.',
                ])->errorBag('return');
            }

            $serialMatchesItem = DB::table('item_units')
                ->where('code_item', $validated['code_item'])
                ->where('serial_number', $validated['serial_number'])
                ->exists();
            if (! $serialMatchesItem) {
                throw ValidationException::withMessages([
                    'serial_number' => 'Nomor serial tidak terdaftar untuk suku cadang yang dipilih.',
                ])->errorBag('return');
            }
        } elseif (! empty($validated['serial_number'])) {
            throw ValidationException::withMessages([
                'serial_number' => 'Suku cadang tanpa nomor seri tidak perlu mengisi nomor serial.',
            ])->errorBag('return');
        }

        DB::table('stock_movements')->insert([
            'wo_number' => $validated['wo_number'],
            'code_item' => $validated['code_item'],
            'serial_number' => $validated['serial_number'] ?? null,
            'quantity_status' => 'returned',
            'quantity' => $validated['quantity'],
            'created_at' => now(),
        ]);

        return redirect()->route('stock-returns.index')->with('success', 'Retur suku cadang berhasil dicatat ke laporan pergerakan. Stok tidak diubah.');
    }

    public function edit(int $movement): View
    {
        abort_unless(auth()->user()->can('stock-movements.update'), 403);
        $movement = $this->movementQuery()
            ->where('movement.id_sm', $movement)
            ->first();

        abort_if($movement === null, 404);

        $workOrders = DB::table('work_orders')
            ->orderByDesc('wo_number')
            ->get(['wo_number', 'request_number']);

        return view('stock.movements.edit', compact('movement', 'workOrders'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('stock-movements.create'), 403);
        $validated = $this->validateMovement($request);

        DB::transaction(function () use ($validated): void {
            if ($validated['wo_number'] !== null) {
                $this->assertWorkOrderExists($validated['wo_number']);
            }
            $item = $this->lockItem($validated['code_item']);
            $serialNumbers = $this->apply($item, $validated);

            if ($serialNumbers === null) {
                $serialNumbers = [null];
            }

            $now = now();
            $movementRows = array_map(static fn (?string $serialNumber): array => [
                'wo_number' => $validated['wo_number'],
                'code_item' => $item->code_item,
                'serial_number' => $serialNumber,
                'tipe' => $validated['tipe'],
                'qty' => $item->is_serialized ? 1 : $validated['qty'],
                'created_at' => $now,
            ], $serialNumbers);

            if ($movementRows !== []) {
                DB::table('stock_movements')->insert($movementRows);
            }
        });

        return redirect()->route('stock')->with('success', 'Pergerakan stok berhasil dicatat.');
    }

    public function update(Request $request, int $movement): RedirectResponse
    {
        abort_unless($request->user()->can('stock-movements.update'), 403);
        $validated = $this->validateMovement($request, true);

        DB::transaction(function () use ($validated, $movement): void {
            $current = DB::table('stock_movements')->where('id_sm', $movement)->lockForUpdate()->first();
            abort_if($current === null, 404);
            $this->assertWorkOrderMutable($current->wo_number);

            if ($validated['wo_number'] !== null) {
                $this->assertWorkOrderExists($validated['wo_number']);
            }
            $item = $this->lockItem($current->code_item);
            $serialized = (bool) $item->is_serialized;
            if ($serialized && $current->tipe !== $validated['tipe']) {
                $this->fail('tipe', 'Jenis pergerakan unit serial tidak dapat diubah saat mengedit. Hapus lalu catat pergerakan yang benar.');
            }
            if ($serialized && (int) $validated['qty'] !== 1) {
                $this->fail('qty', 'Setiap pergerakan serial mewakili tepat satu unit.');
            }
            if ($serialized && $current->tipe === 'in') {
                $validated['serial_number'] = $current->serial_number;
                $validated['tahun_produksi'] = DB::table('item_units')
                    ->where('serial_number', $current->serial_number)
                    ->value('tahun_produksi');
            }

            $this->reverse($current, $item);
            $serialNumbers = $this->apply(
                $item,
                $validated,
                $serialized && $current->tipe === 'out' ? $current->serial_number : null,
                $current->tipe === 'returned' ? (int) $current->id_sm : null,
            );

            DB::table('stock_movements')->where('id_sm', $movement)->update([
                'wo_number' => $validated['wo_number'],
                'code_item' => $item->code_item,
                'serial_number' => $serialNumbers[0] ?? null,
                'tipe' => $validated['tipe'],
                'qty' => $validated['qty'],
            ]);
        });

        return redirect()->route('stock-movements.index')->with('success', 'Pergerakan stok berhasil diperbarui.');
    }

    public function destroy(int $movement): RedirectResponse
    {
        abort_unless(auth()->user()->can('stock-movements.delete'), 403);
        DB::transaction(function () use ($movement): void {
            $current = DB::table('stock_movements')->where('id_sm', $movement)->lockForUpdate()->first();
            abort_if($current === null, 404);
            $this->assertWorkOrderMutable($current->wo_number);

            $item = $this->lockItem($current->code_item);
            $this->reverse($current, $item);

            DB::table('stock_movements')->where('id_sm', $movement)->delete();
        });

        return redirect()->route('stock-movements.index')->with('success', 'Pergerakan stok berhasil dihapus dan stok dikembalikan.');
    }

    private function validateMovement(Request $request, bool $updating = false): array
    {
        $requiresWorkOrder = in_array($request->input('tipe'), ['out', 'returned'], true);
        $rules = [
            'wo_number' => $requiresWorkOrder
                ? ['required', 'string', 'max:20', Rule::exists('work_orders', 'wo_number')]
                : ['nullable', 'string', 'max:20'],
            'code_item' => [$updating ? 'nullable' : 'required', 'string', Rule::exists('items', 'code_item')],
            'tipe' => ['required', Rule::in(['in', 'out', 'returned'])],
            'qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];

        $validated = $request->validateWithBag('movement', $rules);
        $validated['wo_number'] = $requiresWorkOrder ? $validated['wo_number'] : null;

        return $validated;
    }

    private function lockItem(string $codeItem): object
    {
        $item = DB::table('items')->where('code_item', $codeItem)->lockForUpdate()->first();

        if ($item === null) {
            $this->fail('code_item', 'Suku cadang tidak ditemukan.');
        }

        return $item;
    }

    private function assertWorkOrderExists(string $workOrder): void
    {
        $record = DB::table('work_orders')
            ->where('wo_number', $workOrder)
            ->lockForUpdate()
            ->first(['wo_number', 'wo_status']);

        if ($record === null) {
            $this->fail('wo_number', 'Work order tidak ditemukan.');
        }

        if ($record->wo_status === 'finished') {
            $this->fail('wo_number', 'Work order yang sudah selesai tidak dapat menerima pergerakan stok manual.');
        }
    }

    private function assertWorkOrderMutable(?string $workOrder): void
    {
        if ($workOrder === null) {
            return;
        }

        $status = DB::table('work_orders')
            ->where('wo_number', $workOrder)
            ->lockForUpdate()
            ->value('wo_status');

        if ($status === 'finished') {
            $this->fail('movement', 'Riwayat stok work order selesai tidak dapat diubah atau dihapus.');
        }
    }

    private function apply(
        object $item,
        array $movement,
        ?string $preferredSerial = null,
        ?int $excludedReturnMovement = null,
    ): ?array {
        $serialized = (bool) $item->is_serialized;
        $qty = (int) $movement['qty'];
        $serialNumbers = null;

        if ($serialized) {
            if ($movement['tipe'] === 'in') {
                $serialNumber = trim((string) ($movement['serial_number'] ?? ''));
                $year = $movement['tahun_produksi'] ?? null;
                if ($serialNumber === '' || $year === null) {
                    $this->fail('tipe', 'Tambahkan unit serial melalui halaman edit suku cadang; stok masuk dan riwayatnya dicatat otomatis.');
                }

                $this->units->receive($item->code_item, $serialNumber, (int) $year);
                $serialNumbers = [$serialNumber];
            } elseif ($movement['tipe'] === 'out') {
                $serialNumbers = $this->availableSerials($item->code_item, $qty, $preferredSerial);
                $this->units->transitionMany($item->code_item, $serialNumbers, 'available', 'used');
            } else {
                $serialNumbers = $this->returnableSerials(
                    $item->code_item,
                    $movement['wo_number'],
                    $qty,
                    $excludedReturnMovement,
                );
                $this->units->transitionMany($item->code_item, $serialNumbers, 'used', 'available');
            }
        }

        $delta = $movement['tipe'] === 'out' ? -$qty : $qty;
        $nextStock = (int) $item->stock + $delta;

        if ($nextStock < (int) $item->reserved_stock) {
            $this->fail('qty', 'Jumlah stok keluar melebihi stok tersedia setelah dikurangi stok yang sudah dipesan.');
        }

        DB::table('items')->where('code_item', $item->code_item)->update([
            'stock' => $nextStock,
            'updated_at' => now(),
        ]);
        $item->stock = $nextStock;

        return $serialNumbers;
    }

    private function availableSerials(string $codeItem, int $qty, ?string $preferredSerial): array
    {
        $serialNumbers = [];

        if ($preferredSerial !== null) {
            $isAvailable = DB::table('item_units')
                ->where('code_item', $codeItem)
                ->where('serial_number', $preferredSerial)
                ->where('status', 'available')
                ->lockForUpdate()
                ->exists();
            if ($isAvailable) {
                $serialNumbers[] = $preferredSerial;
            }
        }

        $remaining = $qty - count($serialNumbers);
        if ($remaining > 0) {
            $serialNumbers = array_merge($serialNumbers, DB::table('item_units')
                ->where('code_item', $codeItem)
                ->where('status', 'available')
                ->when($preferredSerial !== null, fn ($query) => $query->where('serial_number', '!=', $preferredSerial))
                ->orderBy('serial_number')
                ->lockForUpdate()
                ->limit($remaining)
                ->pluck('serial_number')
                ->all());
        }

        if (count($serialNumbers) !== $qty) {
            $this->fail('qty', 'Jumlah stok serial yang tersedia tidak mencukupi.');
        }

        return $serialNumbers;
    }

    private function returnableSerials(
        string $codeItem,
        string $workOrder,
        int $qty,
        ?int $excludedReturnMovement,
    ): array {
        $query = DB::table('stock_movements as issued')
            ->join('item_units', 'item_units.serial_number', '=', 'issued.serial_number')
            ->where('issued.wo_number', $workOrder)
            ->where('issued.code_item', $codeItem)
            ->where('issued.tipe', 'out')
            ->where('item_units.status', 'used')
            ->whereNotNull('issued.serial_number')
            ->whereNotExists(function ($query) use ($workOrder, $codeItem, $excludedReturnMovement): void {
                $query->selectRaw('1')
                    ->from('stock_movements as returned')
                    ->where('returned.wo_number', $workOrder)
                    ->where('returned.code_item', $codeItem)
                    ->where('returned.tipe', 'returned')
                    ->whereColumn('returned.serial_number', 'issued.serial_number')
                    ->when($excludedReturnMovement !== null, function ($query) use ($excludedReturnMovement): void {
                        $query->where('returned.id_sm', '!=', $excludedReturnMovement);
                    });
            })
            ->orderBy('issued.id_sm')
            ->lockForUpdate()
            ->limit($qty);
        $serialNumbers = $query->pluck('issued.serial_number')->all();

        if (count($serialNumbers) !== $qty) {
            $this->fail('qty', 'Jumlah unit yang dapat dikembalikan untuk work order ini tidak mencukupi.');
        }

        return $serialNumbers;
    }

    private function reverse(object $movement, object $item): void
    {
        $qty = (int) $movement->qty;
        $serialized = (bool) $item->is_serialized;
        if ($serialized) {
            if ($qty !== 1 || $movement->serial_number === null) {
                $this->fail('movement', 'Pergerakan unit serial ini tidak dapat dibalik karena data serialnya tidak lengkap.');
            }

            if ($movement->tipe === 'in') {
                $this->units->removeReceived($item->code_item, $movement->serial_number, (int) $movement->id_sm);
            } elseif ($movement->tipe === 'out') {
                $this->units->transition($item->code_item, $movement->serial_number, 'used', 'available');
            } else {
                $this->units->transition($item->code_item, $movement->serial_number, 'available', 'used');
            }
        }

        $delta = $movement->tipe === 'out' ? $qty : -$qty;
        $nextStock = (int) $item->stock + $delta;

        if ($nextStock < (int) $item->reserved_stock) {
            $this->fail('movement', 'Pergerakan tidak dapat dibalik karena stoknya sudah digunakan atau dipesan.');
        }

        DB::table('items')->where('code_item', $item->code_item)->update([
            'stock' => $nextStock,
            'updated_at' => now(),
        ]);
        $item->stock = $nextStock;

        if ($serialized && $movement->tipe === 'in') {
            DB::table('stock_movements')->where('id_sm', $movement->id_sm)->update(['serial_number' => null]);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message])->errorBag('movement');
    }

    private function movementQuery()
    {
        return DB::table('stock_movements as movement')
            ->join('items', 'items.code_item', '=', 'movement.code_item')
            ->leftJoin('work_orders', 'work_orders.wo_number', '=', 'movement.wo_number')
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
                'items.is_serialized',
                'work_orders.wo_status',
            );
    }
}
