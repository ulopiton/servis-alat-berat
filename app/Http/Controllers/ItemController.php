<?php

namespace App\Http\Controllers;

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
        $search = trim((string) $request->query('search', ''));

        $items = DB::table('items')
            ->select(
                'code_item',
                'nama_item',
                'kategori_item',
                'satuan_item',
                'is_serialized',
                'stock',
                'reserved_stock',
            )
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code_item', 'like', "%{$search}%")
                        ->orWhere('nama_item', 'like', "%{$search}%")
                        ->orWhere('kategori_item', 'like', "%{$search}%")
                        ->orWhere('satuan_item', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_item')
            ->paginate(10)
            ->withQueryString();

        $summary = DB::table('items')
            ->selectRaw('COUNT(*) as item_count, COALESCE(SUM(stock), 0) as total_stock')
            ->selectRaw('SUM(CASE WHEN stock <= reserved_stock THEN 1 ELSE 0 END) as unavailable_count')
            ->first();

        return view('stock.items.index', compact('items', 'summary', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $serials = $this->normalizeSerialInput($request);
        $validated = $request->validateWithBag('item', [
            'code_item' => ['required', 'string', 'max:20', 'unique:items,code_item'],
            'nama_item' => ['required', 'string', 'max:255'],
            'kategori_item' => ['required', 'string', 'max:255'],
            'satuan_item' => ['required', 'string', 'max:50'],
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
                'stock' => 0,
                'reserved_stock' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($serials !== []) {
                $this->receiveSerials($validated['code_item'], $serials);
            }
        });

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil ditambahkan.');
    }

    public function storeUnits(Request $request, string $item): RedirectResponse
    {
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

            if ((int) $existingItem->stock + count($serials) > 2147483647) {
                throw ValidationException::withMessages([
                    'serials' => 'Jumlah stok melebihi kapasitas kolom stok.',
                ])->errorBag('item');
            }

            $this->receiveSerials($item, $serials);
        });

        return redirect()->route('items.edit', $item)->with('success', 'Unit serial berhasil ditambahkan dan stok diperbarui.');
    }

    public function edit(string $item): View
    {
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
        $existingItem = DB::table('items')->where('code_item', $item)->first([
            'code_item',
            'is_serialized',
            'stock',
            'reserved_stock',
        ]);
        abort_if($existingItem === null, 404);

        $validated = $request->validateWithBag('item', [
            'nama_item' => ['required', 'string', 'max:255'],
            'kategori_item' => ['required', 'string', 'max:255'],
            'satuan_item' => ['required', 'string', 'max:50'],
            'is_serialized' => ['nullable', 'boolean'],
        ]);

        $updated = DB::transaction(function () use ($item, $validated, $request): bool {
            $current = DB::table('items')
                ->where('code_item', $item)
                ->lockForUpdate()
                ->first(['code_item', 'is_serialized', 'stock', 'reserved_stock']);
            abort_if($current === null, 404);

            $hasUnits = Schema::hasTable('item_units')
                && DB::table('item_units')->where('code_item', $item)->exists();
            $serializationChanged = (bool) $current->is_serialized !== $request->boolean('is_serialized');

            if ($serializationChanged && ($hasUnits || (int) $current->stock > 0 || (int) $current->reserved_stock > 0)) {
                return false;
            }

            DB::table('items')->where('code_item', $item)->update([
                'nama_item' => $validated['nama_item'],
                'kategori_item' => $validated['kategori_item'],
                'satuan_item' => $validated['satuan_item'],
                'is_serialized' => $request->boolean('is_serialized'),
                'updated_at' => now(),
            ]);

            return true;
        });

        if (! $updated) {
            return back()->withInput()->withErrors([
                'is_serialized' => 'Jenis stok tidak dapat diubah karena suku cadang sudah memiliki stok atau riwayat unit serial.',
            ], 'item');
        }

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil diperbarui.');
    }

    public function destroy(string $item): RedirectResponse
    {
        $result = DB::transaction(function () use ($item): string {
            $existingItem = DB::table('items')
                ->where('code_item', $item)
                ->lockForUpdate()
                ->first(['code_item', 'stock', 'reserved_stock']);
            abort_if($existingItem === null, 404);

            if ((int) $existingItem->stock > 0 || (int) $existingItem->reserved_stock > 0) {
                return 'has-stock';
            }

            $referenceQueries = [];
            foreach (['item_units' => 'code_item', 'stock_movements' => 'code_item', 'service_request_items' => 'item_code'] as $table => $column) {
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
            return redirect()->route('items.index')
                ->with('error', 'Suku cadang dengan stok tersedia atau dipesan tidak dapat dihapus.');
        }

        if ($result === 'referenced') {
            return redirect()->route('items.index')
                ->with('error', 'Suku cadang tidak dapat dihapus karena sudah digunakan pada data operasional.');
        }

        return redirect()->route('items.index')->with('success', 'Suku cadang berhasil dihapus.');
    }

    private function normalizeSerialInput(Request $request): array
    {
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

        $request->merge(['serials' => $serials]);

        return $serials;
    }

    private function receiveSerials(string $codeItem, array $serials): void
    {
        $now = now();
        $units = array_map(static fn (array $serial): array => [
            'serial_number' => trim($serial['serial_number']),
            'code_item' => $codeItem,
            'tahun_produksi' => $serial['tahun_produksi'],
            'status' => 'available',
            'created_at' => $now,
            'updated_at' => $now,
        ], $serials);
        $movements = array_map(static fn (array $serial): array => [
            'wo_number' => null,
            'code_item' => $codeItem,
            'serial_number' => trim($serial['serial_number']),
            'tipe' => 'in',
            'qty' => 1,
            'created_at' => $now,
        ], $serials);

        if ($units !== []) {
            DB::table('item_units')->insert($units);
            DB::table('stock_movements')->insert($movements);
        }

        if ($units !== []) {
            DB::table('items')->where('code_item', $codeItem)->update([
                'stock' => DB::raw('stock + '.count($units)),
                'updated_at' => $now,
            ]);
        }
    }
}
