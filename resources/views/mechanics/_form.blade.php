@php
    $formIdPrefix = $formIdPrefix ?? 'mechanic';
    $useOldInput = $useOldInput ?? true;
    $mechanicName = $mechanic->mechanic_name ?? '';
    $mechanicNik = $mechanic->mechanic_nik ?? '';
    $mechanicIsActive = (bool) ($mechanic->is_active ?? true);
@endphp

<div>
    <label for="{{ $formIdPrefix }}-mechanic_name" class="mb-2 block text-sm font-medium text-gray-900">Nama
        mekanik</label>
    <input id="{{ $formIdPrefix }}-mechanic_name" name="mechanic_name" type="text" maxlength="255"
        data-original-value="{{ $mechanicName }}" autocomplete="off" placeholder="Masukkan nama mekanik" required pattern="[A-Za-z\s]+" title="Nama hanya boleh berisi huruf dan spasi"
        value="{{ $useOldInput ? old('mechanic_name', $mechanicName) : $mechanicName }}"
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
    @if ($useOldInput)
        @error('mechanic_name')
            <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div>
    <label for="{{ $formIdPrefix }}-mechanic_nik" class="mb-2 block text-sm font-medium text-gray-900">NIK</label>
    <input id="{{ $formIdPrefix }}-mechanic_nik" name="mechanic_nik" type="text" maxlength="16" inputmode="numeric"
        data-original-value="{{ $mechanicNik }}" autocomplete="off" placeholder="16 digit"
        required pattern="[0-9]{16}" title="NIK harus terdiri dari 16 digit"
        value="{{ $useOldInput ? old('mechanic_nik', $mechanicNik) : $mechanicNik }}"
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
    @if ($useOldInput)
        @error('mechanic_nik')
            <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div class="flex items-center gap-3">
    <input id="{{ $formIdPrefix }}-is_active" name="is_active" type="checkbox" value="1"
        data-original-checked="{{ $mechanicIsActive ? 'true' : 'false' }}"
        @checked($useOldInput ? old('is_active', $mechanicIsActive) : $mechanicIsActive)
        class="h-4 w-4 rounded border-gray-300 text-teal-600 focus:ring-teal-500">
    <label for="{{ $formIdPrefix }}-is_active" class="text-sm font-medium text-gray-900">Mekanik aktif</label>
    @if ($useOldInput)
        @error('is_active')
            <p data-validation-error class="text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
    <button type="button" data-modal-close="{{ $modalId }}"
        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Batal
    </button>
    <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
        {{ $submitLabel }}
    </button>
</div>
