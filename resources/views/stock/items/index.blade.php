@extends('layouts.master')

@section('title', 'Suku Cadang')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Suku cadang kendaraan</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola data, kategori, satuan, dan jenis suku cadang.</p>
                </div>
                <button type="button" data-modal-target="item-create-modal" data-modal-toggle="item-create-modal"
                    data-modal-reset-form="item-create-modal"
                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-3.5 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-teal-700">
                    <span class="text-lg leading-none">+</span>
                    Tambah suku cadang
                </button>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->item->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->item->first() }}</div>
            @endif

            <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Jenis suku cadang</p>
                    <p class="mt-3 text-3xl font-semibold text-gray-800">{{ number_format($summary->item_count) }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Total stok fisik</p>
                    <p class="mt-3 text-3xl font-semibold text-gray-800">{{ number_format($summary->total_stock) }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Tidak tersedia</p>
                    <p class="mt-3 text-3xl font-semibold text-amber-700">{{ number_format($summary->unavailable_count ?? 0) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Stok habis atau seluruh stok sedang dipesan</p>
                </article>
            </div>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-col items-start justify-between gap-4 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800">Daftar suku cadang kendaraan</h2>
                        <p class="mt-1 text-xs text-gray-500">Data aktual dari gudang dan unit serial.</p>
                    </div>
                    <form method="GET" action="{{ route('items.index') }}" class="flex w-full gap-2 sm:max-w-md">
                        <label for="item-search" class="sr-only">Cari suku cadang</label>
                        <input id="item-search" name="search" type="search" value="{{ $search }}"
                            placeholder="Cari nama, kode, atau kategori"
                            class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 placeholder:text-gray-400 focus:border-teal-500 focus:ring-teal-100">
                        <button type="submit"
                            class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-212.5 text-left text-sm text-gray-600">
                        <thead class="border-y border-gray-100 bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Suku cadang</th>
                                <th scope="col" class="px-4 py-3">Kategori</th>
                                <th scope="col" class="px-4 py-3">Stok tersedia</th>
                                <th scope="col" class="px-4 py-3">Satuan</th>
                                <th scope="col" class="px-4 py-3">Jenis</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($items as $item)
                                @php($available = max(0, $item->stock - $item->reserved_stock))
                                <tr class="bg-white transition-colors hover:bg-gray-50">
                                    <th scope="row" class="px-5 py-4 font-medium text-gray-800">
                                        <span class="block">{{ $item->nama_item }}</span>
                                        <span class="mt-1 block text-xs font-normal text-gray-400">{{ $item->code_item }}</span>
                                    </th>
                                    <td class="px-4 py-4">{{ $item->kategori_item }}</td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <span class="font-semibold {{ $available > 0 ? 'text-gray-800' : 'text-red-600' }}">
                                            {{ number_format($available) }}
                                        </span>
                                        @if ($item->reserved_stock > 0)
                                            <span class="block text-xs text-gray-400">{{ number_format($item->reserved_stock) }} dipesan</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">{{ $item->satuan_item }}</td>
                                    <td class="px-4 py-4">
                                        @if ($item->is_serialized)
                                            <span class="rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">Serial</span>
                                        @else
                                            <span class="rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">Umum</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex justify-end gap-3">
                                            <a href="{{ route('items.edit', $item->code_item) }}"
                                                class="font-medium text-teal-700 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('items.destroy', $item->code_item) }}"
                                                onsubmit="return confirm('Hapus suku cadang ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-700 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada suku cadang yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-gray-500">
                        Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data
                    </p>
                    {{ $items->links() }}
                </div>
            </section>
        </div>
    </section>

    <div id="item-create-modal" tabindex="-1" data-modal-backdrop="static"
        aria-hidden="{{ $errors->item->any() ? 'false' : 'true' }}"
        class="{{ $errors->item->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center overflow-y-auto overflow-x-hidden bg-gray-900/50 p-4">
        <div class="relative max-h-full w-full max-w-2xl">
            <div class="relative rounded-xl border border-gray-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 p-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Tambah suku cadang</h2>
                        <p class="mt-1 text-sm text-gray-500">Stok awal dibuat nol; catat jumlah melalui pergerakan stok.</p>
                    </div>
                    <button type="button" data-modal-hide="item-create-modal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900" aria-label="Tutup">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('items.store') }}" class="space-y-4 p-5" data-serial-form
                    data-reset-on-open>
                    @csrf
                    @include('stock.items._form', ['creating' => true])
                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" data-modal-hide="item-create-modal"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                            Simpan suku cadang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
