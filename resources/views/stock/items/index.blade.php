@extends('layouts.master')

@section('title', 'Suku Cadang')

@section('content')
    @php
        $editingItemCode = old('editing_item_id');
        $createHasErrors = $errors->item->any() && blank($editingItemCode);
    @endphp
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Suku cadang kendaraan</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola data suku cadang dan unit nomor serinya.</p>
                </div>
                @can('items.create')
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-modal-open="item-create-modal" data-modal-reset-form="item-create-modal"
                            class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Tambah suku cadang</button>
                        <x-masterdata-import-modal entity="items" title="Suku Cadang"
                            endpoint="{{ route('masterdata.import', 'items') }}"
                            :columns="[
                                ['key' => 'code_item', 'label' => 'Kode Suku Cadang', 'required' => true, 'type' => 'string', 'example' => 'SC-MSN-0001'],
                                ['key' => 'nama_item', 'label' => 'Nama Suku Cadang', 'required' => true, 'type' => 'string', 'example' => 'Fuel Injector'],
                                ['key' => 'kategori_item', 'label' => 'Kategori', 'required' => true, 'type' => 'string', 'example' => 'Filter'],
                                ['key' => 'satuan_item', 'label' => 'Satuan', 'required' => true, 'type' => 'string', 'example' => 'pcs'],
                                ['key' => 'is_serialized', 'label' => 'Memiliki Nomor Seri', 'required' => false, 'type' => 'boolean', 'example' => 'TRUE / FALSE'],
                                ['key' => 'serial_number', 'label' => 'Nomor Seri', 'required' => false, 'requiredWhen' => ['key' => 'is_serialized', 'value' => true], 'emptyValues' => ['-'], 'type' => 'string', 'example' => 'SN-MSN-2026-503798'],
                                ['key' => 'tahun_produksi', 'label' => 'Tahun Produksi', 'required' => false, 'requiredWhen' => ['key' => 'is_serialized', 'value' => true], 'emptyValues' => ['-'], 'type' => 'number', 'example' => '2026'],
                            ]" />
                    </div>
                @endcan
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->item->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->item->first() }}
                </div>
            @endif

            <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Jenis suku cadang</p>
                    <p class="mt-3 text-3xl font-semibold text-gray-800">{{ number_format($summary->item_count) }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Total unit berserial</p>
                    <p class="mt-3 text-3xl font-semibold text-gray-800">{{ number_format($summary->total_stock) }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Unit tidak tersedia</p>
                    <p class="mt-3 text-3xl font-semibold text-amber-700">{{ number_format($summary->unavailable_count) }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Unit berstatus reserved atau used</p>
                </article>
            </div>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div
                    class="flex flex-col items-start justify-between gap-4 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800">Daftar suku cadang</h2>
                        <p class="mt-1 text-xs text-gray-500">Stok unit dihitung dari tabel unit serial.</p>
                    </div>
                    <form method="GET" action="{{ route('items.index') }}" class="flex w-full gap-2 sm:max-w-md">
                        <label for="item-search" class="sr-only">Cari suku cadang</label> <x-icon name="search"
                            class="w-8 h-10 stroke-1 fill-gray-500" /> <input id="item-search" name="search" type="search"
                            value="{{ $search }}" placeholder="Cari nama, kode, atau kategori"
                            class="block w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        <button
                            class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700">Cari</button>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-200 text-left text-sm text-gray-600">
                        <thead class="border-y border-gray-100 bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Suku cadang</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Unit tersedia</th>
                                <th class="px-4 py-3">Satuan</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($items as $item)
                                <tr>
                                    <th class="px-5 py-4 font-medium text-gray-800"><span
                                            class="block">{{ $item->nama_item }}</span><span
                                            class="mt-1 block text-xs font-normal text-gray-400">{{ $item->code_item }}</span>
                                    </th>
                                    <td class="px-4 py-4">{{ $item->kategori_item }}</td>
                                    <td class="px-4 py-4">{{ number_format($item->available_stock) }} /
                                        {{ number_format($item->stock) }}</td>
                                    <td class="px-4 py-4">{{ $item->satuan_item }}</td>
                                    <td class="px-4 py-4">{{ $item->is_serialized ? 'Nomor seri' : 'Umum' }}
                                        @unless ($item->is_active)
                                            <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Nonaktif</span>
                                        @endunless
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex justify-end gap-3">
                                            @can('items.update')
                                                <button type="button" data-modal-open="item-edit-{{ $loop->index }}"
                                                    class="btn-edit"><x-icon name="edit" class="h-4 w-4" /> Edit</button>
                                            @endcan
                                            @can('items.update')
                                                <form method="POST" action="{{ route('items.toggle-active', $item->code_item) }}"
                                                    data-confirm="{{ $item->is_active ? 'Nonaktifkan suku cadang ini?' : 'Aktifkan suku cadang ini?' }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn-edit">
                                                        @if ($item->is_active)<x-icon name="disable" class="h-4 w-4" />@endif
                                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan
                                            @can('items.delete')
                                                <form method="POST" action="{{ route('items.destroy', $item->code_item) }}"
                                                    data-confirm="Hapus suku cadang ini?">@csrf
                                                    @method('DELETE')<button type="submit" class="btn-hapus"><x-icon
                                                            name="hapus" class="h-4 w-4" /> Hapus</button></form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada suku cadang
                                        yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div
                    class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-gray-500">Menampilkan
                        {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data</p>
                    {{ $items->links() }}
                </div>
            </section>
        </div>

        @can('items.create')
            <dialog id="item-create-modal" data-auto-open="{{ $createHasErrors ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-center justify-between border-b border-gray-200 p-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Tambah suku cadang</h2>
                        <p class="mt-1 text-sm text-gray-500">Isi data suku cadang dan unit berserial jika diperlukan.</p>
                    </div><button type="button" data-modal-close="item-create-modal" class="rounded-lg p-2 text-gray-500"
                        aria-label="Tutup">&times;</button>
                </div>
                <form method="POST" action="{{ route('items.store') }}" class="space-y-5 p-5" data-item-form
                    data-reset-on-open>@csrf<input type="hidden" name="editing_item_id" value="">
                    @include('stock.items._form', [
                        'creating' => true,
                        'formKey' => 'create-item',
                        'useOldInput' => $createHasErrors,
                    ])
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-4"><button type="button"
                            data-modal-close="item-create-modal"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm">Batal</button><button
                            class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white">Simpan suku
                            cadang</button></div>
                </form>
            </dialog>
        @endcan

        @can('items.update')
            @foreach ($items as $item)
                @php($editHasErrors = $errors->item->any() && (string) $editingItemCode === (string) $item->code_item)
                <dialog id="item-edit-{{ $loop->index }}" data-auto-open="{{ $editHasErrors ? 'true' : 'false' }}"
                    class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                    <div class="flex items-center justify-between border-b border-gray-200 p-5">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Edit suku cadang</h2>
                            <p class="mt-1 text-sm text-gray-500">{{ $item->nama_item }} · {{ $item->code_item }}</p>
                        </div><button type="button" data-modal-close="item-edit-{{ $loop->index }}"
                            class="rounded-lg p-2 text-gray-500" aria-label="Tutup">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('items.update', $item->code_item) }}" class="space-y-5 p-5"
                        data-item-form>@csrf @method('PUT')<input type="hidden" name="editing_item_id"
                            value="{{ $item->code_item }}">
                        @include('stock.items._form', [
                            'creating' => false,
                            'item' => $item,
                            'formKey' => 'edit-item-' . $loop->index,
                            'useOldInput' => $editHasErrors,
                        ])
                        @if ($item->is_serialized)
                            <div class="rounded-lg border border-gray-200 p-4">
                                <h3 class="mb-3 text-sm font-semibold text-gray-900">Unit terdaftar</h3>
                                <div class="max-h-40 overflow-y-auto text-sm">
                                    <table class="w-full text-left">
                                        <thead class="sticky top-0 bg-gray-50 text-xs text-gray-500">
                                            <tr>
                                                <th class="p-2">Nomor seri</th>
                                                <th class="p-2">Tahun</th>
                                                <th class="p-2">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @forelse (($unitsByItem[$item->code_item] ?? collect()) as $unit)
                                                <tr>
                                                    <td class="p-2">{{ $unit->serial_number }}</td>
                                                    <td class="p-2">{{ $unit->tahun_produksi }}</td>
                                                    <td class="p-2">{{ ucfirst($unit->status) }}</td>
                                            </tr>@empty<tr>
                                                    <td colspan="3" class="p-3 text-center text-gray-500">Belum ada unit
                                                        serial.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                        <div class="flex justify-end gap-3 border-t border-gray-100 pt-4"><button type="button"
                                data-modal-close="item-edit-{{ $loop->index }}"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm">Batal</button><button
                                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white">Simpan
                                perubahan</button></div>
                    </form>
                </dialog>
            @endforeach
        @endcan
    </section>

    <script nonce="{{ $cspNonce }}">
        document.querySelectorAll('[data-modal-open]').forEach((button) => button.addEventListener('click', () => document
            .getElementById(button.dataset.modalOpen)?.showModal()));
        document.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', () => document
            .getElementById(button.dataset.modalClose)?.close()));
        document.querySelectorAll('dialog[data-auto-open="true"]').forEach((dialog) => dialog.showModal());
        document.querySelectorAll('dialog').forEach((dialog) => {
            dialog.addEventListener('cancel', (event) => event.preventDefault());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) event.preventDefault();
            });
        });
    </script>
@endsection
