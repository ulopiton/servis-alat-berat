<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    @if ($creating)
        <div>
            <label for="code_item" class="mb-2 block text-sm font-medium text-gray-900">Kode suku cadang</label>
            <input id="code_item" name="code_item" type="text" maxlength="20" required
                value="{{ old('code_item') }}"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            @error('code_item', 'item')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @else
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-900">Kode suku cadang</label>
            <p class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-600">
                {{ $item->code_item }}
            </p>
        </div>
    @endif
    <div>
        <label for="nama_item" class="mb-2 block text-sm font-medium text-gray-900">Nama suku cadang</label>
        <input id="nama_item" name="nama_item" type="text" maxlength="255" required
            value="{{ old('nama_item', $item->nama_item ?? '') }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        @error('nama_item', 'item')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="kategori_item" class="mb-2 block text-sm font-medium text-gray-900">Kategori</label>
        <input id="kategori_item" name="kategori_item" type="text" maxlength="255" required
            value="{{ old('kategori_item', $item->kategori_item ?? '') }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        @error('kategori_item', 'item')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="satuan_item" class="mb-2 block text-sm font-medium text-gray-900">Satuan</label>
        <input id="satuan_item" name="satuan_item" type="text" maxlength="50" required
            value="{{ old('satuan_item', $item->satuan_item ?? '') }}"
            placeholder="Contoh: pcs, liter, set"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        @error('satuan_item', 'item')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-3">
            <input name="is_serialized" type="checkbox" value="1" data-serialized-toggle
                @checked((bool) old('is_serialized', $item->is_serialized ?? false))
                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-teal-600 focus:ring-teal-500">
            <span>
                <span class="block text-sm font-medium text-gray-900">Suku cadang memiliki nomor serial</span>
                <span class="mt-1 block text-xs text-gray-500">Nomor serial dan tahun produksi dicatat per unit.</span>
            </span>
        </label>
        @error('is_serialized', 'item')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @if ($creating)
            <div class="{{ old('is_serialized') ? '' : 'hidden' }} mt-4 rounded-lg border border-gray-200 p-4"
                data-serial-entry-section>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Unit serial awal</h3>
                        <p class="mt-1 text-xs text-gray-500">Tambahkan satu baris untuk setiap unit yang tersedia. Stok masuk dan riwayatnya dibuat otomatis.</p>
                    </div>
                    <button type="button" data-add-serial-row
                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Tambah nomor serial
                    </button>
                </div>
                <div class="space-y-3" data-serial-entries>
                    @foreach (old('serials', []) as $index => $serial)
                        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_180px_auto]" data-serial-entry>
                            <div>
                                <label for="serial-number-{{ $index }}" class="mb-1 block text-xs font-medium text-gray-700">Nomor serial</label>
                                <input id="serial-number-{{ $index }}" name="serials[{{ $index }}][serial_number]"
                                    value="{{ $serial['serial_number'] ?? '' }}" maxlength="30" data-serial-number-input
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                            </div>
                            <div>
                                <label for="serial-year-{{ $index }}" class="mb-1 block text-xs font-medium text-gray-700">Tahun produksi</label>
                                <input id="serial-year-{{ $index }}" name="serials[{{ $index }}][tahun_produksi]"
                                    value="{{ $serial['tahun_produksi'] ?? '' }}" type="number" min="1900"
                                    max="{{ now()->year + 1 }}" data-serial-year-input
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
                            <label class="mb-1 block text-xs font-medium text-gray-700" data-serial-label>Nomor serial</label>
                            <input name="serials[__INDEX__][serial_number]" maxlength="30" data-serial-number-input
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700" data-year-label>Tahun produksi</label>
                            <input name="serials[__INDEX__][tahun_produksi]" type="number" min="1900"
                                max="{{ now()->year + 1 }}" data-serial-year-input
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
            </div>
        @else
            <p class="mt-2 text-xs text-gray-500">
                Stok {{ number_format($item->stock) }} {{ $item->satuan_item }} ·
                Dipesan {{ number_format($item->reserved_stock) }}. Stok hanya diubah melalui pergerakan.
            </p>
        @endif
    </div>
</div>
