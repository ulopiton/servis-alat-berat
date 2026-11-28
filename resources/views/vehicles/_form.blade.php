@php
    $formIdPrefix = $formIdPrefix ?? 'vehicle';
    $useOldInput = $useOldInput ?? true;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="{{ $formIdPrefix }}-plat_kendaraan" class="mb-2 block text-sm font-medium text-gray-900">Plat
            kendaraan</label>
        <input id="{{ $formIdPrefix }}-plat_kendaraan" name="plat_kendaraan" type="text" maxlength="11"
            data-license-plate data-original-value="{{ $vehicle->plat_kendaraan ?? '' }}" autocomplete="off"
            placeholder="Ex. BE 1234 ABC" required
            value="{{ $useOldInput ? old('plat_kendaraan', $vehicle->plat_kendaraan ?? '') : $vehicle->plat_kendaraan ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 uppercase focus:border-teal-500 focus:ring-teal-500">
        @if ($useOldInput)
            @error('plat_kendaraan')
                <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div>
        <label for="{{ $formIdPrefix }}-nomor_body" class="mb-2 block text-sm font-medium text-gray-900">Nomor
            body</label>
        <input id="{{ $formIdPrefix }}-nomor_body" name="nomor_body" type="text" maxlength="11"
            data-original-value="{{ $vehicle->nomor_body ?? '' }}" placeholder="Ex. NB-01" required
            value="{{ $useOldInput ? old('nomor_body', $vehicle->nomor_body ?? '') : $vehicle->nomor_body ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 uppercase focus:border-teal-500 focus:ring-teal-500">
        @if ($useOldInput)
            @error('nomor_body')
                <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div>
        <label for="{{ $formIdPrefix }}-merek_kendaraan" class="mb-2 block text-sm font-medium text-gray-900">Merek
            kendaraan</label>
        <input id="{{ $formIdPrefix }}-merek_kendaraan" name="merek_kendaraan" type="text" maxlength="255"
            data-original-value="{{ $vehicle->merek_kendaraan ?? '' }}" placeholder="Ex. Hino Colt Diesel" required
            value="{{ $useOldInput ? old('merek_kendaraan', $vehicle->merek_kendaraan ?? '') : $vehicle->merek_kendaraan ?? '' }}"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        @if ($useOldInput)
            @error('merek_kendaraan')
                <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div>
        @php($selectedDriverId = (string) ($useOldInput ? old('id_driver', $vehicle->id_driver ?? '') : $vehicle->id_driver ?? ''))
        <label for="{{ $formIdPrefix }}-id_driver" class="mb-2 block text-sm font-medium text-gray-900">Driver <span class="font-normal text-gray-500">(opsional)</span></label>
        <select id="{{ $formIdPrefix }}-id_driver" name="id_driver"
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
            <option value="" @selected($selectedDriverId === '')>Tidak ditetapkan</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver->id_driver }}" @selected($selectedDriverId === (string) $driver->id_driver)
                    @disabled(! $driver->is_active && $selectedDriverId !== (string) $driver->id_driver)>
                    {{ $driver->nama_driver }}{{ $driver->is_active ? '' : ' (nonaktif)' }}
                </option>
            @endforeach
        </select>
        @if ($useOldInput)
            @error('id_driver')
                <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>
</div>

<div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
    @if ($inModal ?? false)
        <button type="button" data-modal-close="{{ $modalId }}"
            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Batal
        </button>
    @else
        <a href="{{ route('vehicles.index') }}"
            class="rounded-lg border border-gray-300 px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
            Batal
        </a>
    @endif
    <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
        {{ $submitLabel }}
    </button>
</div>
