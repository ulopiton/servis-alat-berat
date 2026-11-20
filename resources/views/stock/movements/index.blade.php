@extends('layouts.master')

@section('title', 'Stok Suku Cadang')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Stok suku cadang</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Pantau mutasi manual dan penggunaan suku cadang dari work order yang selesai.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (auth()->user()->can('stock-movements.create'))
                        <a href="{{ route('items.index') }}"
                            class="rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Data suku cadang
                        </a>
                    @endif
                </div>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            @if ($errors->movement->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    {{ $errors->movement->first() }}</div>
            @endif

            @if (auth()->user()->can('stock-movements.create'))
                <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article class="rounded-xl border border-teal-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-teal-50 text-2xl font-semibold text-teal-700"
                            aria-hidden="true">↓</div>
                        <h2 class="text-base font-semibold text-gray-900">Stok masuk</h2>
                        <p class="mt-2 text-2xl font-semibold text-teal-700">
                            <span data-movement-count="in">{{ number_format($movementCounts->stock_in) }}</span>
                            <span class="text-sm font-medium text-gray-500">total barang masuk</span>
                        </p>
                        <p class="mt-1 min-h-10 text-sm text-gray-500">Catat penerimaan suku cadang ke dalam gudang.</p>
                        <button type="button" data-modal-target="stock-movement-modal"
                            data-modal-toggle="stock-movement-modal" data-movement-type-trigger="in"
                            class="mt-4 w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                            Catat stok masuk
                        </button>
                    </article>
                    <article class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-orange-50 text-2xl font-semibold text-orange-700"
                            aria-hidden="true">↑</div>
                        <h2 class="text-base font-semibold text-gray-900">Stok keluar</h2>
                        <p class="mt-2 text-2xl font-semibold text-orange-700">
                            <span data-movement-count="out">{{ number_format($movementCounts->stock_out) }}</span>
                            <span class="text-sm font-medium text-gray-500">total barang keluar</span>
                        </p>
                        <p class="mt-1 min-h-10 text-sm text-gray-500">Catat penggunaan suku cadang untuk work order.</p>
                        <button type="button" data-modal-target="stock-movement-modal"
                            data-modal-toggle="stock-movement-modal" data-movement-type-trigger="out"
                            class="mt-4 w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-orange-700">
                            Catat stok keluar
                        </button>
                    </article>
                    <article class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-2xl font-semibold text-blue-700"
                            aria-hidden="true">↩</div>
                        <h2 class="text-base font-semibold text-gray-900">Stok dikembalikan</h2>
                        <p class="mt-2 text-2xl font-semibold text-blue-700">
                            <span data-movement-count="returned">{{ number_format($movementCounts->stock_returned) }}</span>
                            <span class="text-sm font-medium text-gray-500">total barang dikembalikan</span>
                        </p>
                        <p class="mt-1 min-h-10 text-sm text-gray-500">Catat pengembalian suku cadang dari work order.</p>
                        <button type="button" data-modal-target="stock-movement-modal"
                            data-modal-toggle="stock-movement-modal" data-movement-type-trigger="returned"
                            class="mt-4 w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                            Catat pengembalian
                        </button>
                    </article>
                </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-212.5 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Tanggal dan waktu</th>
                                <th scope="col" class="px-4 py-3">Suku cadang</th>
                                <th scope="col" class="px-4 py-3">Work order</th>
                                <th scope="col" class="px-4 py-3">Jenis</th>
                                <th scope="col" class="px-4 py-3">Jumlah</th>
                                @if (auth()->user()->can('stock-movements.update') || auth()->user()->can('stock-movements.delete'))
                                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        {{ \Illuminate\Support\Carbon::parse($movement->created_at)->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="font-medium text-gray-900">{{ $movement->nama_item }}</span>
                                        <span class="mt-1 block text-xs text-gray-400">{{ $movement->code_item }}</span>
                                        @if ($movement->serial_number)
                                            <span class="mt-1 block text-xs text-gray-500">Serial:
                                                {{ $movement->serial_number }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">{{ $movement->wo_number ?? 'Tidak ada' }}</td>
                                    <td class="px-4 py-4">
                                        @if ($movement->tipe === 'out' && $movement->wo_number)
                                            <span
                                                class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">Penggunaan
                                                WO</span>
                                        @else
                                            {{ ['in' => 'Masuk', 'out' => 'Keluar', 'returned' => 'Dikembalikan'][$movement->tipe] ?? $movement->tipe }}
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium">
                                        {{ $movement->tipe === 'out' ? '−' : '+' }}{{ $movement->qty }}
                                        {{ $movement->satuan_item }}
                                    </td>
                                    @if (auth()->user()->can('stock-movements.update') || auth()->user()->can('stock-movements.delete'))
                                        <td class="px-4 py-4">
                                            @if ($movement->wo_status === 'finished')
                                                <span class="block text-right text-xs text-gray-400">Riwayat WO
                                                    selesai</span>
                                            @else
                                                <div class="flex justify-end gap-3">
                                                    @can('stock-movements.update')
                                                        <a href="{{ route('stock-movements.edit', $movement->id_sm) }}"
                                                            class="btn-edit">
                                                            <x-icon name="edit" class="w-4 h-4" /> Edit
                                                        </a>
                                                    @endcan
                                                    @can('stock-movements.delete')
                                                        <form method="POST"
                                                            action="{{ route('stock-movements.destroy', $movement->id_sm) }}"
                                                            onsubmit="return confirm('Hapus pergerakan ini dan kembalikan stok?')">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn-hapus"><x-icon name="hapus"
                                                                    class="w-4 h-4" /> Hapus</button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->can('stock-movements.update') || auth()->user()->can('stock-movements.delete') ? 6 : 5 }}"
                                        class="px-5 py-10 text-center text-gray-500">
                                        Belum ada riwayat pergerakan stok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($movements->hasPages())
                    <div class="border-t border-gray-100 px-5 py-4">{{ $movements->links() }}</div>
                @endif
            </div>
        </div>
    </section>

    @if (auth()->user()->can('stock-movements.create'))
        <div id="stock-movement-modal" tabindex="-1" data-modal-backdrop="static"
            aria-hidden="{{ $errors->movement->any() ? 'false' : 'true' }}"
            class="{{ $errors->movement->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center overflow-y-auto overflow-x-hidden bg-gray-900/50 p-4">
            <div class="relative max-h-full w-full max-w-2xl">
                <div class="relative rounded-xl border border-gray-200 bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-gray-200 p-5">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Catat pergerakan stok</h2>
                            <p class="mt-1 text-sm text-gray-500">Work order wajib untuk stok keluar dan dikembalikan,
                                tetapi tidak diperlukan untuk stok masuk.</p>
                        </div>
                        <button type="button" data-modal-hide="stock-movement-modal"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900" aria-label="Tutup">
                            <span aria-hidden="true">×</span>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('stock-movements.store') }}" class="space-y-4 p-5">
                        @csrf
                        <div data-work-order-fields>
                            <label for="movement-wo" class="mb-2 block text-sm font-medium text-gray-900">Work
                                order</label>
                            <select id="movement-wo" name="wo_number" data-movement-work-order
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Pilih work order</option>
                                @foreach ($workOrders as $workOrder)
                                    <option value="{{ $workOrder->wo_number }}" @selected(old('wo_number') === $workOrder->wo_number)>
                                        {{ $workOrder->wo_number }} · {{ $workOrder->request_number }}
                                    </option>
                                @endforeach
                            </select>
                            @error('wo_number', 'movement')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            @if ($workOrders->isEmpty())
                                <p class="mt-1 text-sm text-amber-700">Belum ada work order. Work order diperlukan untuk
                                    stok keluar atau dikembalikan.</p>
                            @endif
                        </div>
                        <div>
                            <label for="movement-item" class="mb-2 block text-sm font-medium text-gray-900">Suku
                                cadang</label>
                            <select id="movement-item" name="code_item" required data-movement-item
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Pilih suku cadang</option>
                                @foreach ($movementItems as $item)
                                    <option value="{{ $item->code_item }}" data-serialized="{{ $item->is_serialized }}"
                                        @selected(old('code_item') === $item->code_item)>
                                        {{ $item->nama_item }} ({{ $item->code_item }}) ·
                                        {{ $item->stock - $item->reserved_stock }} {{ $item->satuan_item }}
                                    </option>
                                @endforeach
                            </select>
                            @error('code_item', 'movement')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="movement-type" class="mb-2 block text-sm font-medium text-gray-900">Jenis
                                pergerakan</label>
                            <select id="movement-type" name="tipe" required data-movement-type
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                <option value="in" @selected(old('tipe', 'in') === 'in')>Stok masuk</option>
                                <option value="out" @selected(old('tipe') === 'out')>Stok keluar</option>
                                <option value="returned" @selected(old('tipe') === 'returned')>Stok dikembalikan</option>
                            </select>
                            <p class="mt-1 hidden text-xs text-amber-700" data-serialized-incoming-help>
                                Untuk suku cadang berserial, tambahkan unit beserta nomor serial melalui halaman edit suku
                                cadang.
                            </p>
                        </div>
                        <div>
                            <label for="movement-qty" class="mb-2 block text-sm font-medium text-gray-900">Jumlah</label>
                            <input id="movement-qty" name="qty" type="number" min="1" step="1"
                                value="{{ old('qty', 1) }}" required data-movement-qty
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                            @error('qty', 'movement')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @if ($errors->movement->has('movement'))
                            <p class="text-sm text-red-600">{{ $errors->movement->first('movement') }}</p>
                        @endif
                        <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                            <button type="button" data-modal-hide="stock-movement-modal"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit"
                                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50">
                                Simpan pergerakan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
