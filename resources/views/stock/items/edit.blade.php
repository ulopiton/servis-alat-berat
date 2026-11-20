@extends('layouts.master')

@section('title', 'Edit Suku Cadang')

@section('content')
    <section class="bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-3xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Edit suku cadang</h1>
                <p class="mt-1 text-sm text-gray-500">Perbarui informasi suku cadang dan kelola unit serialnya.</p>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            @if ($errors->item->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->item->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('items.update', $item->code_item) }}"
                class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                @include('stock.items._form', ['creating' => false])
                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('items.index') }}"
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                        Simpan perubahan
                    </button>
                </div>
            </form>

            @if ($item->is_serialized)
                <section class="mt-5 space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Tambah unit serial</h2>
                        <p class="mt-1 text-sm text-gray-500">Setiap unit yang ditambahkan otomatis menambah stok dan
                            membuat riwayat stok masuk.</p>
                    </div>
                    <form method="POST" action="{{ route('items.units.store', $item->code_item) }}" data-serial-form>
                        @csrf
                        <div class="space-y-3" data-serial-entries>
                            @foreach (old('serials', [[]]) as $index => $serial)
                                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_180px_auto]"
                                    data-serial-entry>
                                    <div>
                                        <label for="serial-number-{{ $index }}"
                                            class="mb-1 block text-xs font-medium text-gray-700">Nomor serial</label>
                                        <input id="serial-number-{{ $index }}"
                                            name="serials[{{ $index }}][serial_number]"
                                            value="{{ $serial['serial_number'] ?? '' }}" maxlength="30" required
                                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                                    </div>
                                    <div>
                                        <label for="serial-year-{{ $index }}"
                                            class="mb-1 block text-xs font-medium text-gray-700">Tahun produksi</label>
                                        <input id="serial-year-{{ $index }}"
                                            name="serials[{{ $index }}][tahun_produksi]"
                                            value="{{ $serial['tahun_produksi'] ?? '' }}" type="number" min="1900"
                                            max="{{ now()->year + 1 }}" required
                                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                                    </div>
                                    <button type="button" data-remove-serial-row
                                        class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </div>
                            @endforeach
                        </div>
                        <template data-serial-row-template>
                            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_180px_auto]" data-serial-entry>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700" data-serial-label>Nomor
                                        serial</label>
                                    <input name="serials[__INDEX__][serial_number]" maxlength="30" required
                                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700" data-year-label>Tahun
                                        produksi</label>
                                    <input name="serials[__INDEX__][tahun_produksi]" type="number" min="1900"
                                        max="{{ now()->year + 1 }}" required
                                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                                </div>
                                <button type="button" data-remove-serial-row
                                    class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Hapus
                                </button>
                            </div>
                        </template>
                        @error('serials', 'item')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('serials.0.serial_number', 'item')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('serials.0.tahun_produksi', 'item')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <button type="button" data-add-serial-row
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                Tambah baris serial
                            </button>
                            <button type="submit"
                                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                                Tambah unit ke stok
                            </button>
                        </div>
                    </form>

                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-900">Unit terdaftar ({{ $units->count() }})</h3>
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="w-full min-w-120 text-left text-sm text-gray-600">
                                <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                                    <tr>
                                        <th class="px-4 py-3">Nomor serial</th>
                                        <th class="px-4 py-3">Tahun produksi</th>
                                        <th class="px-4 py-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($units as $unit)
                                        <tr>
                                            <td class="px-4 py-3">{{ $unit->serial_number }}</td>
                                            <td class="px-4 py-3">{{ $unit->tahun_produksi }}</td>
                                            <td class="px-4 py-3">{{ ucfirst($unit->status) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-5 text-center text-gray-500">Belum ada unit
                                                serial.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </section>
@endsection
