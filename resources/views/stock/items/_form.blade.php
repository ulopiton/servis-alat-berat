@php
    $formKey = $formKey ?? 'item';
    $useOldInput = $useOldInput ?? true;
    $serializedValue = $useOldInput
        ? old('is_serialized', $item->is_serialized ?? false)
        : $item->is_serialized ?? false;
    $serialRows = $useOldInput ? old('serials', []) : [];
    $serialRows = is_array($serialRows) ? $serialRows : [];
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    @if ($creating)
        <div>
            <label for="{{ $formKey }}-code_item" class="mb-2 block text-sm font-medium text-gray-900">Kode suku
                cadang</label>
            <input id="{{ $formKey }}-code_item" name="code_item" type="text" maxlength="20" required
                value="{{ $useOldInput ? old('code_item') : '' }}"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            @if ($useOldInput)
                @error('code_item', 'item')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </div>
    @else
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-900">Kode suku cadang</label>
            <p class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-600">
                {{ $item->code_item }}</p>
        </div>
    @endif

    <div>
        <label for="{{ $formKey }}-nama_item" class="mb-2 block text-sm font-medium text-gray-900">Nama suku
            cadang</label>
        <input id="{{ $formKey }}-nama_item" name="nama_item" maxlength="255" required
            value="{{ $useOldInput ? old('nama_item', $item->nama_item ?? '') : $item->nama_item ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
        @if ($useOldInput)
            @error('nama_item', 'item')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>
    <div>
        <label for="{{ $formKey }}-kategori_item"
            class="mb-2 block text-sm font-medium text-gray-900">Kategori</label>
        <input id="{{ $formKey }}-kategori_item" name="kategori_item" maxlength="255" required
            value="{{ $useOldInput ? old('kategori_item', $item->kategori_item ?? '') : $item->kategori_item ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
        @if ($useOldInput)
            @error('kategori_item', 'item')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>
    <div>
        <label for="{{ $formKey }}-satuan_item"
            class="mb-2 block text-sm font-medium text-gray-900">Satuan</label>
        <input id="{{ $formKey }}-satuan_item" name="satuan_item" maxlength="20" required
            placeholder="Contoh: pcs, liter, set"
            value="{{ $useOldInput ? old('satuan_item', $item->satuan_item ?? '') : $item->satuan_item ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
        @if ($useOldInput)
            @error('satuan_item', 'item')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div class="sm:col-span-2">
        <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-3">
            <input name="is_serialized" type="checkbox" value="1" data-serialized-toggle
                @checked((bool) $serializedValue) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-teal-600">
            <span><span class="block text-sm font-medium text-gray-900">Suku cadang memiliki nomor seri</span>
                <span class="mt-1 block text-xs text-gray-500">Jika dicentang, isi nomor seri dan tahun produksi setiap
                    unit.</span></span>
        </label>
        @if ($useOldInput)
            @error('is_serialized', 'item')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif

        <div data-serial-entry-section
            class="{{ $serializedValue ? '' : 'hidden' }} mt-4 rounded-lg border border-gray-200 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Nomor seri dan tahun produksi</h3>
                    <p class="mt-1 text-xs text-gray-500">Satu baris untuk setiap unit. Boleh dikosongkan dan
                        ditambahkan nanti.</p>
                </div>
                <button type="button" data-add-serial-row
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700">Tambah
                    baris</button>
            </div>
            <div class="space-y-3" data-serial-entries>
                @foreach ($serialRows as $index => $serial)
                    <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_180px_auto]" data-serial-entry>
                        <div><label for="{{ $formKey }}-serial-{{ $index }}"
                                class="mb-1 block text-xs font-medium text-gray-700">Nomor seri</label>
                            <input id="{{ $formKey }}-serial-{{ $index }}"
                                name="serials[{{ $index }}][serial_number]"
                                value="{{ $serial['serial_number'] ?? '' }}" maxlength="30" data-serial-number-input
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm">
                        </div>
                        <div><label for="{{ $formKey }}-year-{{ $index }}"
                                class="mb-1 block text-xs font-medium text-gray-700">Tahun produksi</label>
                            <input id="{{ $formKey }}-year-{{ $index }}"
                                name="serials[{{ $index }}][tahun_produksi]"
                                value="{{ $serial['tahun_produksi'] ?? '' }}" type="number" min="1900"
                                max="{{ now()->year + 1 }}" data-serial-year-input
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm">
                        </div>
                        <button type="button" data-remove-serial-row
                            class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700">Hapus</button>
                    </div>
                @endforeach
            </div>
            <template data-serial-row-template>
                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_180px_auto]" data-serial-entry>
                    <div><label class="mb-1 block text-xs font-medium text-gray-700" data-serial-label>Nomor
                            seri</label><input name="serials[__INDEX__][serial_number]" maxlength="30"
                            data-serial-number-input
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm"></div>
                    <div><label class="mb-1 block text-xs font-medium text-gray-700" data-year-label>Tahun
                            produksi</label><input name="serials[__INDEX__][tahun_produksi]" type="number"
                            min="1900" max="{{ now()->year + 1 }}" data-serial-year-input
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm"></div>
                    <button type="button" data-remove-serial-row
                        class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700">Hapus</button>
                </div>
            </template>
            @if ($useOldInput)
                @error('serials', 'item')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('serials.0.serial_number', 'item')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('serials.0.tahun_produksi', 'item')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </div>
    </div>
</div>
