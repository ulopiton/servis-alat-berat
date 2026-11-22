@extends('layouts.master')

@section('title', 'Riwayat Pergerakan Stok')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Riwayat pergerakan stok</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Pergerakan tercatat otomatis saat work order selesai atau saat retur dicatat.
                        Riwayat ini tidak dapat diubah atau dihapus.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('stock-returns.index') }}"
                        class="rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Retur suku cadang
                    </a>
                    @can('items.view')
                        <a href="{{ route('items.index') }}"
                            class="rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Data suku cadang
                        </a>
                    @endcan
                </div>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif

            <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                <article class="rounded-xl border border-teal-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Stok masuk</h2>
                    <p class="mt-2 text-2xl font-semibold text-teal-700">
                        {{ number_format($movementCounts->stock_in) }}
                        <span class="text-sm font-medium text-gray-500">total unit masuk</span>
                    </p>
                </article>
                <article class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Dipakai (work order selesai)</h2>
                    <p class="mt-2 text-2xl font-semibold text-orange-700">
                        {{ number_format($movementCounts->stock_out) }}
                        <span class="text-sm font-medium text-gray-500">total barang dipakai</span>
                    </p>
                </article>
                <article class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Dikembalikan</h2>
                    <p class="mt-2 text-2xl font-semibold text-blue-700">
                        {{ number_format($movementCounts->stock_returned) }}
                        <span class="text-sm font-medium text-gray-500">total barang diretur</span>
                    </p>
                </article>
            </div>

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
                                        {{ ['in' => 'Masuk', 'out' => 'Dipakai (WO)', 'returned' => 'Dikembalikan'][$movement->tipe] ?? $movement->tipe }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium">
                                        {{ $movement->tipe === 'out' ? '−' : '+' }}{{ $movement->qty }}
                                        {{ $movement->satuan_item }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-gray-500">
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
@endsection
