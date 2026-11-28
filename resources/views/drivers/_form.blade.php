@php
    $driver = $driver ?? null;
    $useOldInput = $useOldInput ?? false;
    $showErrors = $showErrors ?? false;
    $nameValue = $useOldInput ? old('nama_driver', $driver->nama_driver ?? '') : ($driver->nama_driver ?? '');
    $nikValue = $useOldInput ? old('nik_driver', $driver->nik_driver ?? '') : ($driver->nik_driver ?? '');
    $activeValue = $useOldInput ? old('is_active', $driver->is_active ?? true) : ($driver->is_active ?? true);
@endphp

<div>
    <label for="driver-name-{{ $formKey }}" class="mb-2 block text-sm font-medium text-gray-900">Nama driver</label>
    <input id="driver-name-{{ $formKey }}" name="nama_driver" maxlength="255" required pattern="[A-Za-z\s]+" title="Nama hanya boleh berisi huruf dan spasi" value="{{ $nameValue }}"
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
    @if ($showErrors)
        @error('nama_driver', 'driver')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    @endif
</div>

<div>
    <label for="driver-nik-{{ $formKey }}" class="mb-2 block text-sm font-medium text-gray-900">NIK</label>
    <input id="driver-nik-{{ $formKey }}" name="nik_driver" maxlength="16" inputmode="numeric" required pattern="[0-9]+" title="NIK hanya boleh berisi angka" value="{{ $nikValue }}"
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
    @if ($showErrors)
        @error('nik_driver', 'driver')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    @endif
</div>

<div>
    <label class="flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="is_active" value="1" @checked((bool) $activeValue)
            class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
        Driver aktif
    </label>
    @if ($showErrors)
        @error('is_active', 'driver')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    @endif
</div>
