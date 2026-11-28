<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('items.view'), 403);
        $search = trim((string) $request->query('search', ''));

        $items = DB::table('items')
            ->leftJoinSub(
                DB::table('item_units')
                    ->select('code_item')
                    ->selectRaw('COUNT(*) as stock')
                    ->selectRaw("SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved_stock")
                    ->selectRaw("SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_stock")
                    ->groupBy('code_item'),
                'unit_totals',
                'unit_totals.code_item',
                '=',
                'items.code_item',
            )
            ->select(
                'items.code_item',
                'items.nama_item',
                'items.kategori_item',
                'items.satuan_item',
                'items.is_serialized',
                'items.is_active',
                DB::raw('COALESCE(unit_totals.stock, 0) as stock'),
                DB::raw('COALESCE(unit_totals.reserved_stock, 0) as reserved_stock'),
                DB::raw('COALESCE(unit_totals.available_stock, 0) as available_stock'),
            )
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('items.code_item', 'like', "%{$search}%")
                        ->orWhere('items.nama_item', 'like', "%{$search}%")
                        ->orWhere('items.kategori_item', 'like', "%{$search}%")
                        ->orWhere('items.satuan_item', 'like', "%{$search}%");
                });
            })
            ->orderBy('items.nama_item')
            ->paginate(10)
            ->withQueryString();

        $summary = (object) [
            'item_count' => DB::table('items')->count(),
            'total_stock' => DB::table('item_units')->count(),
            'unavailable_count' => DB::table('item_units')->where('status', '!=', 'available')->count(),
        ];

        $unitsByItem = DB::table('item_units')
            ->whereIn('code_item', $items->getCollection()->pluck('code_item'))
            ->orderBy('serial_number')
            ->get(['code_item', 'serial_number', 'tahun_produksi', 'status'])
            ->groupBy('code_item');

        return view('stock.items.index', compact('items', 'summary', 'search', 'unitsByItem'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('items.create'), 403);
        $serials = $this->normalizeSerialInput($request);
        $validated = $request->validateWithBag('item', [
            'code_item' => ['required', 'string', 'max:20', 'unique:items,code_item'],
            'nama_item' => ['required', 'string', 'max:255'],
            'kategori_item' => ['required', 'string', 'max:255'],
            'satuan_item' => ['required', 'string', 'max:20'],
            'is_serialized' => ['nullable', 'boolean'],
            'serials' => ['nullable', 'array', 'max:100', 'prohibited_unless:is_serialized,1'],
            'serials.*.serial_number' => ['required', 'string', 'max:30', 'distinct', 'unique:item_units,serial_number'],
            'serials.*.tahun_produksi' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
        ]);

        DB::transaction(function () use ($validated, $request, $serials): void {
            DB::table('items')->insert([
                'code_item' => $validated['code_item'],
                'nama_item' => $validated['nama_item'],
                'kategori_item' => $validated['kategori_item'],
                'satuan_item' => $validated['satuan_item'],
                'is_serialized' => $request->boolean('is_serialized'),
            ]);

            if ($serials !== []) {
                $this->receiveSerials($validated['code_item'], $serials);
            }
        });

        session()->forget('_old_input');

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil ditambahkan.');
    }

    public function storeUnits(Request $request, string $item): RedirectResponse
    {
        abort_unless($request->user()->can('items.update'), 403);
        $serials = $this->normalizeSerialInput($request);
        $request->validateWithBag('item', [
            'serials' => ['required', 'array', 'min:1', 'max:100'],
            'serials.*.serial_number' => ['required', 'string', 'max:30', 'distinct', 'unique:item_units,serial_number'],
            'serials.*.tahun_produksi' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
        ]);

        DB::transaction(function () use ($item, $serials): void {
            $existingItem = DB::table('items')->where('code_item', $item)->lockForUpdate()->first();
            abort_if($existingItem === null, 404);

            if (! $existingItem->is_serialized) {
                throw ValidationException::withMessages([
                    'serials' => 'Nomor serial hanya dapat ditambahkan ke suku cadang berserial.',
                ])->errorBag('item');
            }

            $this->receiveSerials($item, $serials);
        });

        return redirect()->route('items.edit', $item)->with('success', 'Unit serial berhasil ditambahkan dan stok diperbarui.');
    }

    public function edit(string $item): View
    {
        abort_unless(auth()->user()->can('items.update'), 403);
        $item = DB::table('items')->where('code_item', $item)->first();

        abort_if($item === null, 404);

        $units = DB::table('item_units')
            ->where('code_item', $item->code_item)
            ->orderBy('serial_number')
            ->get(['serial_number', 'tahun_produksi', 'status']);

        return view('stock.items.edit', compact('item', 'units'));
    }

    public function update(Request $request, string $item): RedirectResponse
    {
        abort_unless($request->user()->can('items.update'), 403);
        $existingItem = DB::table('items')->where('code_item', $item)->first([
            'code_item',
            'is_serialized',
        ]);
        abort_if($existingItem === null, 404);

        $serials = $this->normalizeSerialInput($request);
        $validated = $request->validateWithBag('item', [
            'nama_item' => ['required', 'string', 'max:255'],
            'kategori_item' => ['required', 'string', 'max:255'],
            'satuan_item' => ['required', 'string', 'max:20'],
            'is_serialized' => ['nullable', 'boolean'],
            'serials' => ['nullable', 'array', 'max:100', 'prohibited_unless:is_serialized,1'],
            'serials.*.serial_number' => ['required', 'string', 'max:30', 'distinct', 'unique:item_units,serial_number'],
            'serials.*.tahun_produksi' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
        ]);

        $updated = DB::transaction(function () use ($item, $validated, $request, $serials): bool {
            $current = DB::table('items')
                ->where('code_item', $item)
                ->lockForUpdate()
                ->first(['code_item', 'is_serialized']);
            abort_if($current === null, 404);

            $hasUnits = Schema::hasTable('item_units')
                && DB::table('item_units')->where('code_item', $item)->exists();
            $serializationChanged = (bool) $current->is_serialized !== $request->boolean('is_serialized');

            if ($serializationChanged && $hasUnits) {
                return false;
            }

            DB::table('items')->where('code_item', $item)->update([
                'nama_item' => $validated['nama_item'],
                'kategori_item' => $validated['kategori_item'],
                'satuan_item' => $validated['satuan_item'],
                'is_serialized' => $request->boolean('is_serialized'),
            ]);

            if ($serials !== []) {
                $this->receiveSerials($item, $serials);
            }

            return true;
        });

        if (! $updated) {
            return back()->withInput()->withErrors([
                'is_serialized' => 'Jenis stok tidak dapat diubah karena suku cadang sudah memiliki stok atau riwayat unit serial.',
            ], 'item');
        }

        session()->forget('_old_input');

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil diperbarui.');
    }

    public function toggleActive(string $item): RedirectResponse
    {
        abort_unless(auth()->user()->can('items.update'), 403);

        $active = DB::transaction(function () use ($item): bool {
            $current = DB::table('items')->where('code_item', $item)->lockForUpdate()->first(['is_active']);
            abort_if($current === null, 404);
            DB::table('items')->where('code_item', $item)->update(['is_active' => ! $current->is_active, 'updated_at' => now()]);

            return ! $current->is_active;
        });
        AuditLog::record('item.active_toggled', 'item', $item, 'success', ['is_active' => $active]);

        return redirect()->route('items.index')->with('success', $active ? 'Suku cadang diaktifkan.' : 'Suku cadang dinonaktifkan.');
    }

    public function destroy(string $item): RedirectResponse
    {
        abort_unless(auth()->user()->can('items.delete'), 403);
        $result = DB::transaction(function () use ($item): string {
            $existingItem = DB::table('items')
                ->where('code_item', $item)
                ->lockForUpdate()
                ->first(['code_item']);
            abort_if($existingItem === null, 404);

            if (DB::table('item_units')->where('code_item', $item)->exists()) {
                return 'has-stock';
            }

            $referenceQueries = [];
            foreach (['stock_movements' => 'code_item', 'work_order_items' => 'code_item', 'service_request_items' => 'item_code'] as $table => $column) {
                if (Schema::hasTable($table)) {
                    $referenceQueries[] = DB::table($table)->selectRaw('1')->where($column, $item);
                }
            }

            if ($referenceQueries !== []) {
                $references = array_shift($referenceQueries);
                foreach ($referenceQueries as $query) {
                    $references->unionAll($query);
                }

                if ($references->exists()) {
                    return 'referenced';
                }
            }

            DB::table('items')->where('code_item', $item)->delete();

            return 'deleted';
        });

        if ($result === 'has-stock') {
            AuditLog::record('item.deleted', 'item', $item, 'blocked', ['reason' => $result]);

            return redirect()->route('items.index')
                ->with('error', 'Suku cadang dengan stok tersedia atau dipesan tidak dapat dihapus.');
        }

        if ($result === 'referenced') {
            AuditLog::record('item.deleted', 'item', $item, 'blocked', ['reason' => $result]);

            return redirect()->route('items.index')
                ->with('error', 'Suku cadang tidak dapat dihapus karena sudah digunakan pada data operasional.');
        }

        AuditLog::record('item.deleted', 'item', $item);

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil dihapus.');
    }

    private function normalizeSerialInput(Request $request): array
    {
        $hasSerialInput = $request->exists('serials');
        $serials = $request->input('serials', []);

        if (! is_array($serials)) {
            return [];
        }

        $serials = array_values(array_filter(array_map(static function ($serial) {
            if (is_array($serial) && is_string($serial['serial_number'] ?? null)) {
                $serial['serial_number'] = trim($serial['serial_number']);
            }

            return $serial;
        }, $serials), static function ($serial): bool {
            return ! is_array($serial)
                || filled($serial['serial_number'] ?? null)
                || filled($serial['tahun_produksi'] ?? null);
        }));

        if ($hasSerialInput) {
            $request->merge(['serials' => $serials]);
        }

        return $serials;
    }

    private function receiveSerials(string $codeItem, array $serials): void
    {
        $units = array_map(static fn (array $serial): array => [
            'serial_number' => trim($serial['serial_number']),
            'code_item' => $codeItem,
            'tahun_produksi' => $serial['tahun_produksi'],
            'status' => 'available',
        ], $serials);

        if ($units !== []) {
            DB::table('item_units')->insert($units);
            DB::table('items')->where('code_item', $codeItem)->increment('stock', count($units), [
                'updated_at' => now(),
            ]);
        }
    }
}
